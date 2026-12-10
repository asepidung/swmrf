<?php

namespace App\Filament\Support;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Product;
use App\Models\Supplier;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Dropdown ke master yang TERUS BERTAMBAH -- Product, Material, Supplier,
 * Customer -- dengan pencarian ke SERVER (issue #512, keluhan Owner 8 Oktober
 * 2026).
 *
 * Dulu dropdown semacam ini memuat seluruh pilihan SEKALI saat halaman dibuka
 * (`->options(fn () => X::pluck(...))`, atau `->preload()`), dan `searchable()`
 * hanya menyaring daftar itu di browser. Item yang baru dibuat di tab lain tidak
 * muncul tanpa me-refresh halaman -- dan me-refresh berarti mengisi ulang form
 * dari awal. Sekarang pencariannya ke database:
 *
 *  - tidak peka huruf besar/kecil, cocok ke KODE maupun NAMA;
 *  - hasil dibatasi `LIMIT`, urut nama;
 *  - pilihan BARU hanya yang aktif, tetapi label nilai yang sudah tersimpan
 *    tetap tampil walau recordnya kini nonaktif (`getOptionLabelUsing` tidak
 *    memfilter);
 *  - di dalam Repeater, item yang sudah dipilih di baris lain tidak bisa dipilih
 *    lagi, di layar dan di server (`unique`).
 *
 * Sejak 10 Desember 2026 daftarnya disimpan di browser dan disegarkan di latar
 * (`master-select-script.blade.php`), karena menunggu server tiap dibuka dan
 * tiap ketikan terasa lemot. Server tetap ditanya kalau tidak ada yang cocok.
 *
 * Master kecil yang jarang bertambah (gudang, grade, satuan, kategori, ...)
 * TIDAK memakai ini; mereka boleh dimuat sekaligus. Penjaganya:
 * `MasterDropdownGuardTest`.
 */
class MasterSelect
{
    /** Banyak hasil maksimum per pencarian. */
    public const LIMIT = 50;

    /** Banyak pilihan maksimum yang disimpan di browser untuk satu dropdown. */
    public const LIMIT_SIMPAN = 2000;

    public static function material(string $name = 'material_id', bool $activeOnly = true, bool $withCode = false): Select
    {
        return self::server(Select::make($name), Material::class, $activeOnly, withCode: $withCode);
    }

    /** Material yang tampil di daftar stok saja (`show_in_stock`): untuk Pemakaian Material manual (Owner, 24 Oktober 2026). */
    public static function stockedMaterial(string $name = 'material_id'): Select
    {
        return self::server(Select::make($name), Material::class, true, fn (Builder $query) => $query->where('show_in_stock', true), dependsOn: []);
    }

    /** Material bahan penolong saja (`is_auxiliary`): untuk BOM dan Material Waste (Owner, 23 Oktober 2026). */
    public static function auxiliaryMaterial(string $name = 'material_id', bool $withCode = false): Select
    {
        return self::server(Select::make($name), Material::class, true, fn (Builder $query) => $query->where('is_auxiliary', true), withCode: $withCode, dependsOn: []);
    }

    public static function product(string $name = 'product_id', bool $activeOnly = true, bool $withCode = false): Select
    {
        return self::server(Select::make($name), Product::class, $activeOnly, withCode: $withCode);
    }

    public static function supplier(string $name = 'supplier_id', bool $activeOnly = true): Select
    {
        return self::server(Select::make($name), Supplier::class, $activeOnly);
    }

    public static function customer(string $name = 'customer_id', bool $activeOnly = true): Select
    {
        return self::server(Select::make($name), Customer::class, $activeOnly);
    }

    /** Saringan tabel (`SelectFilter`) yang mencari ke server. */
    public static function filter(SelectFilter $filter, string $model, bool $activeOnly = false): SelectFilter
    {
        return self::server($filter, $model, $activeOnly);
    }

    /**
     * Pasang pencarian ke server pada Select/SelectFilter.
     *
     * @param  Select|SelectFilter  $field
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  Closure|null  $scope  tambahan batasan untuk PILIHAN BARU:
     *                               fn (Builder $query, $livewire, Get $get): void
     * @param  bool  $withCode  label "kode - nama" (hanya bila modelnya punya kode)
     * @param  array<int, string>|null  $dependsOn  isi form yang menentukan `$scope` (mis. `data.customer_id`, `data.items.*.product_id`;
     *                                              [] = tidak bergantung isi form). Bila diisi, daftarnya disimpan di browser per nilai itu;
     *                                              null = selalu bertanya ke server
     */
    public static function server($field, string $model, bool $activeOnly = true, ?Closure $scope = null, bool $withCode = false, ?array $dependsOn = null)
    {
        // Batasan yang bergantung isi form bisa berubah kapan saja: tetap bertanya ke server.
        $cached = $scope === null || $dependsOn !== null;
        $full = $scope
            ? fn ($livewire, Get $get): array => self::search($model, '', $activeOnly, self::bind($scope, $livewire, $get), $withCode, self::LIMIT_SIMPAN)
            : fn (): array => self::search($model, '', $activeOnly, null, $withCode, self::LIMIT_SIMPAN);

        // Injeksi $livewire/$get hanya bila ada batasan tambahan: keduanya butuh
        // komponen yang sudah terpasang di sebuah form.
        $initial = $scope
            ? fn ($livewire, Get $get): array => self::search($model, '', $activeOnly, self::bind($scope, $livewire, $get), $withCode)
            : fn (): array => self::search($model, '', $activeOnly, null, $withCode);

        $searching = $scope
            ? fn (string $search, $livewire, Get $get): array => self::search($model, $search, $activeOnly, self::bind($scope, $livewire, $get), $withCode)
            : fn (string $search): array => self::search($model, $search, $activeOnly, null, $withCode);

        $field
            ->searchable()
            // Pilihan awal saat dropdown dibuka: LIMIT pertama (urut nama, yang
            // aktif), supaya tidak membuka daftar kosong yang baru terisi setelah
            // mengetik. Mengetik tetap mencari ke SERVER, jadi item yang lahir
            // sesudah halaman dibuka tetap ketemu.
            ->options($initial)
            ->getSearchResultsUsing($searching)
            ->getOptionLabelUsing(fn ($value): ?string => self::label($model, $value, $withCode))
            // Pilihan ganda (`multiple()`) membaca label nilai terpilihnya lewat sini.
            ->getOptionLabelsUsing(fn (array $values): array => self::labels($model, $values, $withCode));

        if ($cached) {
            $field instanceof Select
                ? $field->options($full)->view('filament.forms.components.master-select', ['dependsOn' => $dependsOn ?? []])
                : $field->modifyFormFieldUsing(fn (Select $field): Select => $field->options($full)->searchDebounce(50)->view('filament.forms.components.master-select'));
        }

        // Pesan prompt hanya ada di Select, tidak di SelectFilter.
        if ($field instanceof Select) {
            $field
                // Bawaan Filament menunggu 1 detik sesudah ketikan terakhir sebelum bertanya ke server; ditambah
                // perjalanan ke server terasa 2-3 detik per label di Labeling Boning (Ayah, 8 Desember 2026).
                ->searchDebounce($cached ? 50 : 250)
                ->searchPrompt(__('Type to search...'))
                ->noSearchResultsMessage(__('Nothing found. If it is new, add it first, then search again here.'));
        }

        return $field;
    }

    /** Membungkus batasan tambahan dengan $livewire dan $get dari komponennya. */
    private static function bind(?Closure $scope, $livewire, Get $get): ?Closure
    {
        return $scope ? fn (Builder $query) => $scope($query, $livewire, $get) : null;
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @return array<int|string, string>
     */
    public static function search(string $model, string $search, bool $activeOnly = true, ?Closure $scope = null, bool $withCode = false, int $limit = self::LIMIT): array
    {
        // `!` sebagai karakter escape (ESCAPE '!'), bukan backslash: backslash
        // diperlakukan berbeda oleh MySQL dan SQLite.
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($search))).'%';

        return $model::query()
            ->when($activeOnly, fn (Builder $query) => $query->where('is_active', true))
            ->when($scope, fn (Builder $query) => $scope($query))
            ->where(function (Builder $query) use ($term, $model): void {
                $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$term]);

                // Product dan Material punya kolom kode; Supplier dan Customer tidak.
                if (Schema::hasColumn((new $model)->getTable(), 'code')) {
                    $query->orWhereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$term]);
                }
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn ($row): array => [$row->getKey() => self::text($row, $withCode)])
            ->all();
    }

    /**
     * Label beberapa nilai sekaligus (pilihan ganda), tanpa filter aktif.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  array<int, int|string>  $values
     * @return array<int|string, string>
     */
    public static function labels(string $model, array $values, bool $withCode = false): array
    {
        // Urutan pilihan dipertahankan: tanpa ini label kembali urut id dan chip/baris ikut berpindah.
        $urutan = array_flip(array_map('strval', $values));

        return $model::query()->whereKey($values)->get()
            ->sortBy(fn ($row): int => $urutan[(string) $row->getKey()] ?? PHP_INT_MAX)
            ->mapWithKeys(fn ($row): array => [$row->getKey() => self::text($row, $withCode)])
            ->all();
    }

    /** Teks sebuah pilihan: nama, atau "kode - nama" bila diminta dan ada kodenya. */
    private static function text($row, bool $withCode): string
    {
        return $withCode && filled($row->getAttribute('code'))
            ? $row->getAttribute('code').' - '.$row->name
            : (string) $row->name;
    }

    /**
     * Label sebuah nilai yang SUDAH tersimpan -- sengaja tanpa filter aktif,
     * supaya record yang kini nonaktif tetap terbaca di halaman Edit.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    public static function label(string $model, mixed $value, bool $withCode = false): ?string
    {
        $row = filled($value) ? $model::query()->whereKey($value)->first() : null;

        return $row ? self::text($row, $withCode) : null;
    }
}
