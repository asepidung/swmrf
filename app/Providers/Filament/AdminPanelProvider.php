<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use App\Filament\Auth\Login;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->databaseTransactions()
            ->path('admin')
            ->login(Login::class)
            ->userMenuItems([
                'profile' => \Filament\Navigation\MenuItem::make()
                    ->label(fn() => auth()->user()->name)
                    ->url(fn (): string => \App\Filament\Admin\Pages\MyProfile::getUrl())
                    ->icon('heroicon-o-user'),
            ])
            ->navigationItems([
                // Namanya sengaja menyebut ERROR, bukan "Log Viewer".
                //
                // "Log Viewer" tidak memberi tahu gunanya apa, sehingga alat ini
                // nyaris tidak pernah dibuka. Padahal ia satu-satunya tempat
                // kegagalan yang SENGAJA ditelan try/catch bisa terlihat --
                // misalnya push notification, yang dibungkus supaya tidak
                // menggagalkan penyimpanan dokumen dan karenanya tidak pernah
                // muncul di layar.
                \Filament\Navigation\NavigationItem::make('Log Viewer')
                    ->label(fn (): string => __('System Error Log'))
                    ->url(fn (): string => route('log-viewer.index'))
                    ->icon('heroicon-o-document-text')
                    ->group(fn() => __('SYSTEM'))
                    ->visible(fn (): bool => auth()->user() && auth()->user()->hasPermission('view_activity_logs'))
                    ->sort(100),
            ])
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make('REQUEST')->label(fn() => __('REQUEST')),
                \Filament\Navigation\NavigationGroup::make('PURCHASE ORDER')->label(fn() => __('PURCHASE ORDER')),
                \Filament\Navigation\NavigationGroup::make('GOODS RECEIPT')->label(fn() => __('GOODS RECEIPT')),
                \Filament\Navigation\NavigationGroup::make('CATTLE')->label(fn() => __('CATTLE')),
                \Filament\Navigation\NavigationGroup::make('PRODUCTION')->label(fn() => __('PRODUCTION')),
                \Filament\Navigation\NavigationGroup::make('WAREHOUSE')->label(fn() => __('WAREHOUSE')),
                \Filament\Navigation\NavigationGroup::make('STOCKS')->label(fn() => __('STOCKS')),
                \Filament\Navigation\NavigationGroup::make('DISTRIBUTION')->label(fn() => __('DISTRIBUTION')),
                \Filament\Navigation\NavigationGroup::make('SALES')->label(fn() => __('SALES')),
                \Filament\Navigation\NavigationGroup::make('FINANCE')->label(fn() => __('FINANCE')),
                // ACCOUNTING sempat TIDAK terdaftar di sini, padahal empat
                // Resource memakainya. Grup tak terdaftar tetap tampil, tapi
                // tanpa posisi urutan -- dan tidak ada yang menyadarinya
                // karena Filament tidak mengeluh. Ada test yang menjaganya.
                \Filament\Navigation\NavigationGroup::make('ACCOUNTING')->label(fn() => __('ACCOUNTING')),
                \Filament\Navigation\NavigationGroup::make('QC')->label(fn() => __('QC')),
                \Filament\Navigation\NavigationGroup::make('REPORTS')->label(fn() => __('REPORTS')),
                \Filament\Navigation\NavigationGroup::make('MASTER DATA')->label(fn() => __('MASTER DATA')),
                \Filament\Navigation\NavigationGroup::make('SYSTEM')->label(fn() => __('SYSTEM')),
            ])
            // Kolom search di topbar dimatikan (Owner, 5 Oktober 2026: "gak guna")
            ->globalSearch(false)
            ->brandName(config('app.name', 'WijayaApps'))
            ->brandLogo(asset('img/light.png'))
            ->darkModeBrandLogo(asset('img/dark.png'))
            ->brandLogoHeight('2.5rem')
            ->homeUrl(fn (): string => \App\Filament\Admin\Pages\Dashboard::getUrl())
            ->favicon(asset('img/light.png'))
            // Shade 600 dipakai Filament untuk latar tombol berisi (teks putih) dan untuk teks
            // berwarna di atas latar terang. Amber-600 hanya 3,2:1 terhadap putih dan Green-600
            // 3,3:1 (batas 4,5:1), jadi keduanya diganti shade 700 (5,0:1). Hanya slot 600 yang
            // berganti; palet lainnya tetap bawaan. Audit UI/UX 6 November 2026 (#808).
            ->colors([
                'primary' => array_replace(Color::Amber, [600 => Color::Amber[700]]),
                'success' => array_replace(Color::Green, [600 => Color::Green[700]]),
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                \App\Filament\Admin\Pages\Dashboard::class,
            ])
            // Dashboard minimalis: widget bawaan Filament (AccountWidget,
            // FilamentInfoWidget) sengaja TIDAK didaftarkan. Isinya cuma
            // sapaan dan tombol Sign out yang sudah ada di user menu topbar.
            // Dijaga WidgetRegistrationTest.
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                \App\Http\Middleware\CheckActiveUser::class,
                \App\Http\Middleware\CheckPasswordChange::class,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_START,
                fn (): string => '<style>
                    /*
                     * Skala tampilan menurut lebar layar (Owner, 3 November 2026, dicoba dengan zoom browser 100/90/80/75%).
                     * Seluruh ukuran Filament memakai rem, jadi cukup mengubah ukuran akar: teks, jarak, dan tombol mengecil
                     * bersama seperti zoom. Layar lebar tetap 100%; di bawah 85% dianggap terlalu kecil untuk dibaca seharian.
                     */
                    @media (max-width: 1599px) { html { font-size: 90%; } }
                    @media (max-width: 1279px) { html { font-size: 85%; } }
                    /*
                     * Di HP (di bawah 768px) skala 85% itu terlalu kecil: label 11,9px, tombol setinggi 31px.
                     * Keputusan skala di atas diuji dengan zoom di desktop, bukan di HP (audit UI/UX 6 November
                     * 2026, #808). Tablet dan desktop tetap memakai skala di atas; hanya HP kembali 100%.
                     */
                    @media (max-width: 767px) { html { font-size: 100%; } }

                    /*
                     * Kontras tombol berisi (audit UI/UX 6 November 2026, #808). Latar tombol memakai shade 600
                     * (sudah digelapkan di ->colors()) dan teks putih. Dua celah yang tersisa ditutup di sini:
                     *  1. Hover terang: Filament menyalakan shade 500 yang lebih muda, sehingga teks putih turun
                     *     ke sekitar 2:1. Hover dibuat lebih tua, bukan lebih muda.
                     *  2. Mode gelap: latarnya shade 500 yang terang; teks putih di atasnya hanya 2,2:1, jadi
                     *     teksnya gelap. Hanya tombol berisi (kelas text-white), bukan tombol garis tepi atau tautan.
                     */
                    :root:not(.dark) .fi-btn.text-white.fi-btn-color-primary:hover { background-color: rgb(var(--primary-800)); }
                    :root:not(.dark) .fi-btn.text-white.fi-btn-color-success:hover { background-color: rgb(var(--success-800)); }
                    .dark .fi-btn.text-white.fi-btn-color-primary,
                    .dark .fi-btn.text-white.fi-btn-color-success { color: #1c1917; }

                    /*
                     * Fokus keyboard (audit UI/UX 6 November 2026, #808). Cincin bawaan Filament hanya 2px
                     * warna utama transparan 50%, sekitar 1,5:1 terhadap latar putih (batas 3:1) dan nyaris
                     * hilang di tombol oranye. Diganti garis pekat. Hanya untuk fokus lewat keyboard
                     * (:focus-visible); klik mouse tidak terpengaruh. Kolom isian tidak disentuh: cincinnya
                     * ada di pembungkus dan memakai shade 600 yang sudah digelapkan.
                     */
                    .fi-btn:focus-visible,
                    .fi-link:focus-visible,
                    .fi-icon-btn:focus-visible,
                    .fi-tabs-item:focus-visible,
                    .fi-sidebar-item-button:focus-visible,
                    .fi-dropdown-list-item:focus-visible,
                    .fi-breadcrumbs a:focus-visible { outline: 2px solid rgb(var(--primary-700)); outline-offset: 2px; }
                    .dark .fi-btn:focus-visible,
                    .dark .fi-link:focus-visible,
                    .dark .fi-icon-btn:focus-visible,
                    .dark .fi-tabs-item:focus-visible,
                    .dark .fi-sidebar-item-button:focus-visible,
                    .dark .fi-dropdown-list-item:focus-visible,
                    .dark .fi-breadcrumbs a:focus-visible { outline-color: rgb(var(--primary-400)); }

                    /*
                     * Dua pengikut skala di atas (Owner, 3 November 2026).
                     *  1. Lebar isi halaman dibatasi max-w-7xl (80rem); karena rem ikut mengecil, sisi kiri-kanan jadi
                     *     kosong. Di layar kecil isi dibiarkan memenuhi lebar; layar lebar tetap dibatasi.
                     *  2. Tinggi baris tabel bawaan Filament (py-4 per sel) dirapatkan ke py-2, sekitar tinggi baris judul grup.
                     */
                    @media (max-width: 1599px) { .fi-main.max-w-7xl { max-width: none; } }
                    /* :where() menjaga kekhususan nol, agar gaya rapat khusus Stock Overview (stock-overview-table-style) tetap menang. */
                    :where(.fi-ta-cell .px-3.py-4) { padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; }

                    /*
                     * Tombol aksi header (mis. Ekspor Data) dan baris cari/filter dijadikan satu baris
                     * (Owner, 3 November 2026). [hidden] ditegaskan lagi karena display:flex di bawah
                     * mengalahkan atribut hidden bawaan.
                     */
                    @media (min-width: 0px) {
                        .fi-ta-header-ctn { display: flex; flex-wrap: wrap; align-items: center; }
                        .fi-ta-header-ctn[hidden] { display: none; }
                        .fi-ta-header-ctn > * { border-top-width: 0; }
                        .fi-ta-header-ctn > .fi-ta-header { flex: 0 0 auto; padding-top: 1rem; padding-bottom: 1rem; }
                        .fi-ta-header-ctn > .fi-ta-header-toolbar { flex: 1 1 12rem; padding-top: 1rem; padding-bottom: 1rem; }
                        .fi-ta-header-ctn > .fi-ta-filters-above-content-ctn { flex: 0 0 100%; }
                    }
                    /* Compact sidebar spacing */
                    .fi-sidebar-nav-groups { gap: 0.15rem !important; }
                    .fi-sidebar-group { margin-top: 0.1rem !important; }
                    .fi-sidebar-group-items { gap: 0.1rem !important; }
                    .fi-sidebar-group-label { margin-bottom: 0 !important; padding-top: 0.1rem !important; padding-bottom: 0.1rem !important; text-transform: uppercase !important; font-size: 0.875rem !important; }
                    .fi-sidebar-item { margin-top: 0 !important; margin-bottom: 0 !important; }
                    .fi-sidebar-item-button { padding-top: 0.25rem !important; padding-bottom: 0.25rem !important; min-height: 2rem !important; gap: 0.4rem !important; }
                    .fi-sidebar-item-label { font-size: 0.875rem !important; }
                    .fi-sidebar-item-icon { width: 1rem !important; height: 1rem !important; }

                    /*
                     * Tab di dalam FORM harus terbaca di layar sempit.
                     *
                     * Bawaan Filament: satu baris dengan overflow-x-auto. Dengan
                     * 12 tab hak akses, di HP hanya 2-3 yang terlihat -- dan tab
                     * yang sedang AKTIF bisa berada di luar layar, sehingga
                     * pengguna tidak tahu sedang membuka bagian yang mana.
                     *
                     * Dibungkus ke beberapa baris supaya semuanya tampak
                     * sekaligus. Sengaja dibatasi pada .fi-fo-tabs (tab form),
                     * bukan seluruh tab aplikasi, supaya halaman lain yang belum
                     * diperiksa tidak ikut berubah tata letaknya.
                     */
                    @media (max-width: 1023px) {
                        .fi-fo-tabs .fi-tabs {
                            flex-wrap: wrap !important;
                            overflow-x: visible !important;
                            row-gap: 0.375rem !important;
                        }
                    }

                    /*
                     * Toast notifikasi (sukses/gagal) bawaan Filament muncul
                     * di ATAS layar. Di HP itu menutupi topbar -- pengguna
                     * harus menutupnya dulu sebelum bisa pindah menu.
                     * Keputusan Owner, 7 September 2026: cukup pindah ke
                     * bawah KHUSUS di HP, desktop dibiarkan seperti bawaan.
                     *
                     * Filament sendiri punya API resminya
                     * (`Notifications::verticalAlignment()`), tapi itu
                     * SATU nilai untuk semua ukuran layar -- tidak ada
                     * versi "beda di HP, beda di desktop". Container
                     * notifikasi (`.fi-no`) sudah `fixed inset-4` (menempel
                     * ke seluruh sisi viewport); yang benar-benar membedakan
                     * "dari atas" vs "dari bawah" cuma `flex-direction`
                     * (`column-reverse` vs `column`) -- `justify-content`
                     * sama-sama `flex-end` di kedua pengaturan Filament.
                     * Jadi cukup dibalik SATU properti itu, KHUSUS di bawah
                     * breakpoint `md`, tanpa menyentuh konfigurasi PHP-nya
                     * sama sekali.
                     */
                    @media (max-width: 767px) {
                        .fi-no {
                            flex-direction: column !important;
                        }
                    }
                </style>' . '
                <script>
                    document.addEventListener("alpine:initialized", () => {
                        const sidebar = window.Alpine.store("sidebar");
                        if (sidebar) {
                            sidebar.toggleCollapsedGroup = function (group) {
                                const isCurrentlyCollapsed = this.collapsedGroups.includes(group);
                                const allGroups = Array.from(document.querySelectorAll(".fi-sidebar-group"))
                                    .map(el => el.getAttribute("data-group-label"))
                                    .filter(Boolean);
                                
                                if (isCurrentlyCollapsed) {
                                    // Open this group, close all others
                                    this.collapsedGroups = allGroups.filter(g => g !== group);
                                } else {
                                    // Close this group, meaning all are closed
                                    this.collapsedGroups = allGroups;
                                }
                            };
                        }
                    });
                </script>',
            )

            // Kelas warna yang dipakai blade aplikasi ini tapi tidak ada di CSS
            // Filament. Dimuat di HEAD_END supaya berada SESUDAH stylesheet
            // Filament. Penjelasan lengkapnya ada di dalam view-nya.
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): \Illuminate\Contracts\View\View => view('filament.admin.missing-color-utilities'),
            )

            // Daftar dropdown master disimpan di browser (lihat view-nya).
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): \Illuminate\Contracts\View\View => view('filament.admin.master-select-script'),
            )

            // Tampilan tabel Stock Overview. Dulu tinggal di dalam salinan
            // view tabel Filament; seratus lima baris CSS yang tidak ada
            // urusannya dengan versi Filament. Penjelasan lengkapnya di
            // dalam view-nya.
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): \Illuminate\Contracts\View\View => view('filament.admin.stock-overview-table-style'),
            )

            // Posisi scroll halaman edit Costing dipulihkan setelah tiap harga diketik (lihat view-nya).
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => (request()->routeIs('filament.admin.resources.costings.edit', 'filament.admin.resources.costings.view')
                        ? view('filament.admin.costing-summary-style')->render()
                        : '')
                    .(request()->routeIs('filament.admin.resources.costings.edit')
                        ? view('filament.admin.costing-scroll-restore')->render()
                        : ''),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::FOOTER,
                fn (): \Illuminate\Contracts\View\View => view('filament.admin.footer'),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                // Hanya untuk yang sudah login: di halaman login komponen ini menembak server tiap 10 detik, dan di peramban
                // yang sesinya tidak terbawa (Chrome Arif, 28 Oktober 2026) tembakan itu 419 lalu memuat ulang halaman
                // di tengah orang mengetik sandi.
                fn (): string => auth()->check()
                    ? \Illuminate\Support\Facades\Blade::render('<livewire:global-task-poller />')
                    : '',
            )
            // Sesi habis (419 dari Livewire): kotak sendiri menggantikan kotak bawaan peramban. Hanya yang sudah login.
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => auth()->check()
                    ? view('filament.admin.session-expired')->render()
                    : '',
            )
            // Riwayat versi (klik "Ver ..." di footer) dan jendela "Yang baru" sekali per versi. Hanya yang sudah login.
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn (): string => auth()->check()
                    ? \Illuminate\Support\Facades\Blade::render('<livewire:version-notice />')
                    : '',
            )
            // Tombol berlangganan notifikasi perangkat, di topbar.
            ->renderHook(
                \Filament\View\PanelsRenderHook::USER_MENU_BEFORE,
                fn (): \Illuminate\Contracts\View\View => view('push.subscribe'),
            );
    }
}
