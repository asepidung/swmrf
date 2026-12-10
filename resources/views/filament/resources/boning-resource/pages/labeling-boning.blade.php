<x-filament-panels::page>
    <style>
        .fi-header {
            display: none !important;
        }

        /* Auto hide sidebar and expand main content on this page */
        aside.fi-sidebar {
            display: none !important;
        }
        .fi-main-ctn {
            padding-inline-start: 0 !important;
        }
        :root {
            --sidebar-width: 0px !important;
            --collapsed-sidebar-width: 0px !important;
        }

        table.fi-ta-table th,
        table.fi-ta-table tbody td {
            padding-top: 0.25rem !important;
            padding-bottom: 0.25rem !important;
            padding-left: 8px !important;
            padding-right: 8px !important;
            height: auto !important;
        }

        table.fi-ta-table tbody td>div,
        table.fi-ta-table tbody td>div>div,
        table.fi-ta-table tbody td>div>div>div {
            padding-top: 2px !important;
            padding-bottom: 2px !important;
            min-height: unset !important;
            line-height: 1.2 !important;
            gap: 0 !important;
        }

        .fi-ta-text,
        .fi-ta-text-item,
        .fi-ta-text-item-label {
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            line-height: 1.1 !important;
            font-size: 13px !important;
            white-space: nowrap !important;
            letter-spacing: -0.1px !important;
        }

        .fi-badge {
            padding: 2px 6px !important;
            min-height: 18px !important;
            line-height: 18px !important;
            font-size: 11px !important;
        }

        .fi-ta-actions {
            gap: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            justify-content: center !important;
        }

        .fi-ta-actions button {
            padding: 4px !important;
            min-height: 24px !important;
            height: 24px !important;
            width: 24px !important;
            margin: 0 !important;
        }

        .fi-ta-actions button svg {
            width: 16px !important;
            height: 16px !important;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>

    @include('filament.admin.partials.mobile-not-supported-warning', [
        'backUrl' => \App\Filament\Admin\Resources\BoningResource::getUrl('index'),
    ])

    <div class="mb-6 flex items-center justify-between rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <x-filament::button
            href="{{ \App\Filament\Admin\Resources\BoningResource::getUrl('index') }}"
            tag="a"
            color="gray"
            icon="heroicon-m-arrow-left">
            {{ __('DATA BONING') }}
        </x-filament::button>

        <div class="text-lg font-bold uppercase tracking-wider text-gray-950 dark:text-white">
            {{ __('BATCH') }}: <span class="text-primary-600 dark:text-primary-400">{{ $record->doc_no }}</span>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 32% 1fr; gap: 1.5rem; align-items: start; width: 100%;">

        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="position: sticky; top: 1.5rem;">
            @if($record->kunci)
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">{{ __('Production Summary') }}</h3>
                    <x-filament::button wire:click="exportExcel" icon="heroicon-o-document-arrow-down" color="success">
                        {{ __('Export to Excel') }}
                    </x-filament::button>
                </div>
                @include('filament.resources.boning-resource.pages.view-summary', ['summary' => $this->getProductionSummary()])
            @else
                <form wire:submit.prevent="create">

                    {{ $this->form }}

                    <div class="mt-6 w-full">
                        <x-filament::button
                            id="submit_btn_label"
                            type="submit"
                            size="xl"
                            class="w-full">
                            {{ __('PRINT & SAVE LABEL') }}
                        </x-filament::button>
                    </div>

                </form>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            {{ $this->table }}
        </div>

    </div>

    <script>
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                const activeEl = document.activeElement;
                if (activeEl && activeEl.closest('.product-select-container')) {
                    e.preventDefault();
                    const qtyInput = document.getElementById('qty_input_field');
                    if (qtyInput) qtyInput.focus();
                }
            }
        });

        // Sesudah simpan DAN sesudah dialog cetak tertutup, kursor kembali ke Barang (keluhan Ayah, 8 Desember 2026).
        // Dropdown Barang memakai Choices.js: yang bisa difokus adalah div `.choices`, bukan input di dalamnya.
        //
        // window.focus() dulu: cetak dijalankan di iframe tersembunyi, dan fokus keyboard tertinggal di sana sesudah dialog
        // cetak tertutup. Tanpa itu kursor tampak di Barang tetapi ketikan tidak masuk (keluhan boning, 10 Desember 2026).
        function fokusKeBarang() {
            setTimeout(() => {
                window.focus();
                const pilihan = document.querySelector('.product-select-container .choices');
                if (! pilihan) return;

                // Buka daftarnya: kotak pencarian langsung terfokus dan berkedip, sama seperti saat halaman baru dibuka.
                // Sekadar memfokus `.choices` tidak menampilkan kursor, dan huruf pertama tidak ikut menyaring daftar.
                const select = window.Alpine ? Alpine.$data(pilihan).select : null;

                sorotanDigeser = false;

                if (select) {
                    // Jangan ditutup dulu: tutup dan buka Choices.js memakai requestAnimationFrame dan saling membatalkan.
                    if (select.dropdown.isActive) {
                        select.input.focus();
                    } else {
                        select.clearInput(); // sisa ketikan label sebelumnya
                        select.showDropdown();
                    }
                } else {
                    pilihan.focus();
                }
            }, 100);
        }

        // Daftar yang baru terbuka menyorot barang PERTAMA, bukan barang terpilih: Enter tanpa mengetik akan mengganti barang
        // diam-diam dan labelnya salah. Enter di kotak kosong berarti "barang tetap", lanjut ke kolom berat.
        let sorotanDigeser = false;

        document.addEventListener('keydown', function (e) {
            const pilihan = e.target.closest && e.target.closest('.product-select-container .choices');
            if (! pilihan) return;

            if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown'].includes(e.key)) sorotanDigeser = true;
            if (e.key !== 'Enter' || sorotanDigeser) return;

            const cari = pilihan.querySelector('input.choices__input--cloned');
            const select = window.Alpine ? Alpine.$data(pilihan).select : null;
            if (! select || ! select.getValue(true) || (cari && cari.value.trim() !== '')) return;

            e.preventDefault();
            e.stopImmediatePropagation();
            select.hideDropdown(true);
            document.getElementById('qty_input_field')?.focus();
        }, true);

        // Hanya sesudah cetak selesai, TIDAK saat tabel disegarkan: saat itu label sedang disiapkan untuk dicetak.
        document.addEventListener('label-printed', fokusKeBarang);

    </script>
    @include('partials.auto-print-label')

</x-filament-panels::page>
