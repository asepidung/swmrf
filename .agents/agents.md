# Catatan Agen — Wijaya Meat (SWM)

> **Untuk agen/implementor yang baru masuk.** Dokumen ini menjelaskan **apa yang sudah diputuskan dan kenapa**.
>
> - Aturan main yang wajib dipatuhi ada di [`project.md`](../project.md).
>
> **Repositori ini sengaja tidak punya `CLAUDE.md`.** Konsekuensinya dokumen ini tidak termuat otomatis di sesi baru, jadi Project Owner yang akan mengarahkan agen membacanya. Kalau suatu saat itu terasa merepotkan, cukup buat `CLAUDE.md` berisi beberapa baris penunjuk ke sini.
> - Penjelasan rinci tiap modul ada di [`docs/modules/`](../docs/modules/).
> - Pekerjaan yang **sengaja ditunda** ada di [`tertunda.md`](tertunda.md), termasuk izin yang menunggu dicentang Owner.
> - Bacaan dokumen HPP -- costing, carcass, boning, PO -- beserta pertanyaan yang **masih menunggu jawaban accounting** ada di [`hpp.md`](hpp.md). Jangan menurunkan ulang rumusnya dari nol; sudah diuji ke berkas aslinya.
> - Masalah barcode 26 digit untuk label offal/kulit/bone yang beratnya ratusan-ribuan kilo -- data produksi dan rencana solusi (belum dikerjakan) ada di [`barcode-berat.md`](barcode-berat.md).
> - Isi basis data legacy PRODUKSI (90 tabel, jumlah baris, kolom, dan fakta yang mengubah asumsi -- price list, grup pelanggan, BOM) ada di [`legacy-db.md`](legacy-db.md). Bahan sesi import master data; legacy **hanya boleh dibaca**.
> - Dokumen ini adalah **konteks**: alasan, riwayat, dan jebakan yang sudah pernah kami tabrak.
>
> **Perbarui dokumen ini setiap kali sebuah keputusan diambil.** Tujuannya supaya sesi berikutnya tidak perlu menggali ulang dari nol atau mengulang perdebatan yang sudah selesai.

---

## 0. Tenggat, dan siapa mengerjakan apa

**15 September 2026 aplikasi mulai diperkenalkan ke pengguna. 20 September
batas mutlak.** Keputusan Owner, 6 September 2026.

Sejak 7 September Owner **menyusur modul satu per satu sendiri** dan
mengumpulkan daftar bug dari pemakaian sungguhan. Konsekuensinya bagi
implementor:

- Perubahan bisa datang dari beberapa sesi sekaligus, dan bisa dari model yang
  berbeda. **Setiap perubahan wajib ditulis di sini** -- itu satu-satunya
  tempat yang dibaca semua sesi.
- Hal yang rumit (HPP, BOM, waste) dibahas Owner di sesi tersendiri. Kalau
  sebuah keputusan terasa besar dan belum ada catatannya, ia memang belum
  diputuskan -- jangan ditebak.
- Sebelum tenggat, dahulukan yang menghalangi pengguna memakai aplikasi
  (izin yang belum dicentang, alur yang buntu) di atas kerapian.

### Siapa dipanggil apa

Keputusan Owner, 7 September 2026, supaya instruksinya gampang diarahkan:

| Panggilan | Sesi |
|---|---|
| **Hafizh** | sesi Opus, memegang HPP/BOM dan menjadi tempat bertanya |
| **Ruby** | sesi Sonnet, menyusur modul dan mengerjakan perbaikan |

Kalau Owner menulis "suruh Ruby kerjain" atau "tanya Hafizh", itu yang
dimaksud. Nama ini melekat pada perannya, bukan pada nomor sesinya -- sesi
boleh berganti, perannya tetap.

### Satu direktori kerja, dipakai bersama

Kedua sesi bekerja di `D:/WebApps/swmrf` yang SAMA. Tidak ada worktree
terpisah -- keputusan Owner, 7 September 2026: "nunggu ruby beres nanti
naekin aja biar aman".

**Konsekuensinya: periksa `git status` sebelum menyentuh git sama sekali.**
Kalau ada berkas yang belum di-commit dan bukan milik lu, berhenti -- jangan
berpindah branch, jangan `pull`, jangan `commit`.

Ini sudah nyaris terjadi: sebuah sesi berpindah branch dua kali sementara sesi
lain memegang tujuh belas berkas yang belum di-commit. Kali itu selamat karena
tidak ada berkas yang bertabrakan, dan itu keberuntungan, bukan pengaman.
Kalau keduanya kebetulan menyentuh berkas yang sama, `git checkout` akan
menolak -- atau lebih buruk, salah satu pekerjaan hilang.

### Pelimpahan merge, 7 September 2026

Owner melimpahkan merge dan deploy sepenuhnya: "klo udah ok langsung gas
deploy aja bro, dan kalau ada yang perlu di tanyakan, pakai pilihan yang
menurut lu paling baik aja". Jadi PR dari Ruby yang suitenya hijau langsung
di-merge tanpa menunggu Owner.

Tiga hal tetap ditahan: suite merah tidak pernah diakali, setelan izin tidak
disentuh, dan apa pun yang membalik keputusan Owner atau menabrak `project.md`
tetap ditanyakan lebih dulu -- itu sudah sekali menyelamatkan sapuan 42 titik
filter tanggal dari salah arah.

### Merge ke `main` lewat satu pintu

**Keputusan Owner, 7 September 2026.** Sampai tenggat lewat, sebuah sesi
mengerjakan sampai **membuka PR**, lalu **menyebutkan nomor PR-nya kepada
Owner**. Yang me-merge dan men-deploy adalah sesi yang ditunjuk Owner untuk
itu -- setelah menjalankan suite PENUH di branch tersebut.

Alasannya bukan ketidakpercayaan. Mendekati tenggat, satu pasang mata sebelum
`main` itu murah, sementara satu kekeliruan yang lolos ke `main` mahal --
apalagi karena hosting menarik `main` secara langsung.

Kalau sebuah sesi ditolak izin `gh pr merge` oleh classifier auto mode, itu
sejalan dengan aturan ini, bukan penghalang yang perlu diakali. **Tindakan
yang ditolak untuk satu sesi tidak boleh dialihkan lewat sesi lain** --
termasuk dengan meminta sesi lain menjalankannya. Sampaikan ke Owner; dia
yang memutuskan.

Sebab teknis penolakan itu, kalau suatu saat ingin diubah: blok
`autoMode.environment` di `~/.claude/settings.json` menjelaskan proyek
**lain** (`D:/WebApps/absen`, privat), bukan `swmrf` (publik), dan memuat
baris *"treat default branch as protected out of caution"*. Briefing itu
tampaknya diambil sebagai potret saat sesi dimulai, sehingga sesi yang mulai
sebelum 2 September 2026 tidak terkena. Owner memutuskan **tidak mengubahnya**
untuk sekarang.

### Ruby menjadi pintu merge dan deploy, 7 Oktober 2026

**Keputusan Owner, 7 Oktober 2026.** Ruby kini menjadi pintu merge dan deploy
swmrf, menggantikan penunjukan Hafizh pada bagian "Merge ke `main` lewat satu
pintu" di atas. Pintunya tetap **satu**; hanya pemegangnya yang berganti.

- Ruby me-merge PR ke `main` setelah suite PENUH hijau di branch tersebut,
  lalu men-deploy sesuai `project.md` (SSH `-tt`, `git --no-pager pull`,
  `migrate --force`, `optimize:clear`, cache warming; lokal dan hosting
  sama-sama sudah migrate).
- Sesi lain (termasuk sesi cloud) tetap hanya membuka PR dan menyebutkan
  nomornya; tidak merge, tidak deploy.
- Batasan lama tidak berubah: suite merah tidak diakali, setelan izin tidak
  disentuh, dan apa pun yang membalik keputusan Owner atau menabrak
  `project.md` ditanyakan dulu.
- Hafizh tetap memegang HPP/BOM dan sesi import master bersama Owner; yang
  berpindah hanya merge dan deploy.

### Cloud session (Sonnet), mulai 4 Oktober 2026

Owner membuat sesi **cloud** yang mengerjakan swmrf di salinan repo sendiri
(PR #489, #490, #491 -- barcode 28 digit dan Policy -- dari sana, di-merge
atas perintah Owner). Sesi cloud **bisa mengirim pesan ke Hafizh, tetapi
Hafizh tidak bisa membalas langsung**; balasan untuknya ditulis di sini.

Aturannya sama dengan sesi lain: kerja di branch, buka PR, sebutkan nomornya
ke Owner, **tidak deploy**, tidak `migrate:fresh`, tidak `db:seed`. Merge dan
deploy tetap lewat satu pintu (Hafizh atau Owner). Ruby (sesi lokal) dibuat
standby selama sesi cloud bekerja supaya dua agen tidak menyentuh berkas yang
sama bersamaan.

#### Jawaban Hafizh atas pertanyaan sesi cloud, 4 Oktober 2026

**Lima catatannya:**
1. `max_label_weight` OFFAL/KULIT/BONE kosong -- benar, jangan ditebak
   migrasi. Owner mengisinya di master produk setelah produk diimpor dari
   legacy (`legacy:import-master`, belum dijalankan).
2. Pecah label hanya di Boning -- cukup. Label gabungan offal/kulit/bone hanya
   lahir dari boning.
3. Pcs 0 hasil pecah -- tidak ada aturan di hilir yang menolak `qty_pcs = 0`
   (sudah diperiksa).
4. Deploy dan migrate -- dikerjakan Hafizh.
5. `project.md` baris deploy -- diperbarui (PR ini), atas izin Owner.

**a) Keputusan Owner HPP/BOM yang mungkin belum terbaca** -- semuanya sudah
tertulis; yang paling mudah terlewat:
- Data HPP (grup acuan, price list, trading terms) **sengaja dikesampingkan**:
  mesin dibangun dengan data sementara, angka sungguhan menunggu import
  (`hpp.md` §15, issue #480).
- **Susut TETAP di dalam HPP.** `financial_losses` susut TIMBANG sapi tetap
  mengikuti aturannya sendiri. **Susut KIRIM dinilai rupiah sejak 10 November
  2026 (Owner, membalik "Rp 0 selamanya")**: kg susut x harga pokok karton yang
  dikirim, lewat `DeliveryShrinkValuator`; hanya diisi bila SEMUA karton produk
  itu bernilai (tidak ditebak), selebihnya tetap "belum dinilai" dan diisi
  ulang otomatis saat Costing dikunci (`revalueAllPending`) atau lewat
  `costing:nilai-susut-kirim`. Angka ini tampilan kerugian, bukan biaya
  tambahan di atas HPP: jangan dijumlah dengan HPP.
- Financial Loss retur **sudah** bernilai rupiah: selisih klaim - fisik x
  harga kredit, bukan HPP (`docs/modules/sales-return.md`).
- Sapi dalam satu karkas **ditimbang semua atau tidak sama sekali** (Owner
  20 Sep) -- jangan menghidupkan lagi aturan rendemen "-" per ekor.
- Overhead per costing bisa disetel, bawaan = costing terakhir; hanya
  memotong laba, tidak masuk HPP.
- BOM **mengusulkan, manusia memutuskan**: tombol "Fill from BOM" mengisi,
  qty tetap bisa diubah sebelum disimpan (#485). Jangan membuat pemotongan
  stok bahan otomatis tanpa layar itu.
- Bahan penolong masuk HPP atau tetap memotong laba: **menunggu accounting**
  (`hpp.md` §12.3). Jangan dikerjakan.
- "Killing Lost"/"Lost Cost": tidak ada keputusan Owner sama sekali -- kalau
  muncul di catatan lain, tanyakan ke Owner dulu.

**b) Pembagian kerja** -- sesi cloud boleh mengambil penyisiran Material Usage
dan BOM sesuai usulannya. Hafizh memegang: merge/deploy, sesi import master
bersama Owner (dump legacy hanya ada di mesin lokal, gitignored), dan apa pun
yang menyentuh server.

**c) Jebakan yang perlu diketahui:**
- `MaterialUsage` memotong stok di event model `created`/`updated` (selisih
  qty), bukan di halaman. Mengubah qty lewat jalur lain tetap memotong stok;
  menghapus baris tanpa melewati model tidak mengembalikannya.
- Repeater `->relationship()` di halaman Material Usage: mengisi lewat
  `$this->form->fill()` memicu hidrasi ulang dari relasi dan **melenyapkan
  baris yang belum tersimpan** -- tulis langsung ke
  `$this->data['materialUsages']` (#485).
- Qty material bilangan bulat (#325) -- jangan kembalikan desimal.
- Costing: `k` dihitung presisi penuh sampai perkalian akhir per produk;
  pembulatan dini menggeser HPP SEMUA produk (`hpp.md` §11.3). Harga di-snapshot
  saat costing dibuat. Item `NO_PRICE` menahan Lock. Hanya satu grup boleh
  bertanda `is_general_price_reference`.
- SQLite di test menerima kolom yang sudah tidak ada sebagai teks (jebakan
  DQS, `rules/aturan-kerja.md`) -- query ke kolom yang dihapus bisa hijau di
  test dan meledak di MySQL.
- `canAccess()` halaman Filament harus diuji lewat HTTP (`$this->get()`), bukan
  `Livewire::test()->mount()` -- yang terakhir melewati hook otorisasi.

---

## 1. Ini proyek apa

ERP untuk **Wijaya Meat**, produsen daging sapi. Alurnya mengikuti perjalanan barang secara fisik:

```
Sapi hidup → Terima & Timbang → Karkas → Boning → Repack/Relabel → Stok → Tally → Delivery Order → Invoice → Piutang
```

Sedang dimigrasikan dari sistem PHP prosedural ke Laravel 12 + Filament v3 dengan **Strangler Pattern**, jadi selama masa transisi kedua sistem berbagi database yang sama. Itulah alasan banyak nama tabel dan konvensi terasa "warisan" — memang sengaja, jangan dirapikan sepihak.

### Lingkungan

| Lingkungan | Keterangan |
|---|---|
| Lokal | MySQL `swmv2`, dipakai untuk pengembangan |
| Uji coba | `coba.wijayameat.co.id` (shared hosting Hostinger), **deploy dikerjakan sendiri lewat SSH**, isinya **data dummy** |
| Produksi | **VPS terpisah**, di luar jangkauan pekerjaan sehari-hari |

**Sejak 24 Agustus 2026, deploy otomatis DIMATIKAN.** Koneksi SSH dari GitHub Actions ke Hostinger berulang kali gagal dengan `dial tcp: i/o timeout` (setidaknya dua kali), sehingga merge ke `main` kadang tidak benar-benar sampai ke server tanpa ada yang menyadarinya. Auto-deploy bawaan Hostinger juga dimatikan Owner.

**Konsekuensinya: merge saja tidak membuat perubahan sampai ke server.** Setelah merge, deploy manual lewat SSH:

```
cd <folder aplikasi di hosting coba>
git pull origin main
composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Migrasi tetap ikut jalan di langkah itu, jadi tulis migrasi yang aman. Workflow GitHub Actions dipertahankan tapi hanya bisa dipicu manual dari tab Actions.

**DEPLOY BELUM SELESAI SEBELUM LOKAL IKUT DIMIGRASI, DAN ITU PEKERJAAN KITA --
BUKAN PEKERJAAN OWNER.** Keputusan Owner, 4 September 2026: "pokoknya saya
terima beres". Kedua lingkungan diserahkan sepenuhnya; keduanya percobaan.

Jadi setiap kali sebuah PR di-merge, KEDUA sisi diselesaikan sendiri:

```
# 1. PR-nya DI-MERGE lebih dulu -- ini yang paling sering terlewat
gh pr merge <nomor> --merge --delete-branch

# 2. lokal (direktori kerja ini sendiri)
git checkout main && git pull origin main
php artisan migrate            # bila PR-nya membawa migrasi

# 3. hosting -- TIDAK menunggu klon otomatis
# Perintah dikirim langsung, MULAI OTOMATIS di public_html coba (tidak perlu cd). Shell interaktif ditolak.
# Alias lama (`ssh -p 65002 ...`, `ssh swm-legacy`) ditolak untuk sesi ini; akses dipersempit ke folder coba (IT Lead, disetujui Owner, 6 November 2026).
ssh -tt coba-hosting 'git --no-pager pull && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache'
```

**`Already up to date` di server BUKAN kegagalan.** Hosting hanya menarik
`main`. Selama PR-nya masih terbuka, `main` memang belum berubah, dan jawaban
itu justru benar.

Kejadian 7 September 2026: sebuah perbaikan sudah di-commit, sudah di-push,
PR-nya sudah dibuka dan MERGEABLE -- tetapi tidak pernah di-merge. Server
menjawab `Already up to date`, dan itu terbaca sebagai "tidak bisa push ke
hosting". Padahal servernya sehat; yang putus satu langkah sebelumnya.

Cara memastikannya dalam satu tarikan, sebelum menyalahkan server:

```
git --no-pager log --oneline -1 origin/main     # apa yang seharusnya ada di sana
gh pr list --state open                          # ada yang belum di-merge?
```

Kalau keduanya cocok dan daftar PR kosong, server memang sudah mutakhir.

Lalu laporkan keduanya sudah sama -- commit yang sama, migrasi yang sama.
Jangan menyuruh Owner menjalankan apa pun.

Ini bukan formalitas. **3 September 2026** lokal Owner tertinggal empat migrasi
sekaligus karena tidak pernah sekali pun disebut, dan baru ketahuan saat ia
membukanya: dashboard langsung Internal Server Error karena
`scheduled_run_marks` belum ada.

Akibatnya jauh lebih besar daripada satu halaman error. **Produksi berjalan
dengan `APP_DEBUG=false`, jadi satu-satunya tempat Owner bisa melihat pesan
kesalahan yang utuh adalah lokalnya.** Membiarkan lokal itu basi berarti
mencabut satu-satunya alat diagnosis yang ia punya, tepat pada saat ia paling
membutuhkannya.

**404 TIDAK PERNAH MASUK LOG.** `NotFoundHttpException` dan
`ModelNotFoundException` ada di daftar `dontReport` bawaan Laravel, jadi
halaman yang menjawab 404 di produksi tidak meninggalkan jejak apa pun di Log
Viewer. Jangan menyimpulkan "tidak ada error di log, berarti tidak ada
masalah" -- untuk 404, log memang selalu kosong.

`migrate:fresh` **tidak pernah** dijalankan otomatis, dan memang dilarang.

---

## 2. Keputusan yang sudah diambil

### Master data WAJIB punya index unique; barcode transaksional TIDAK

Dua aturan ini berlawanan dan gampang tertukar, jadi perhatikan bedanya.

**Master data** — nama, kode, prefix, username, nomor rekening — **wajib** punya index unique di database. Validasi `->unique()` di form Filament saja tidak mengikat: dua permintaan yang tiba bersamaan bisa sama-sama lolos, dan penyisipan lewat seeder, import, atau tinker melewatinya sama sekali.

Sebelum 24 Agustus 2026, `suppliers.name`, `customers.name`, dan `materials.name` hanya dijaga di form tanpa pengaman database, sementara `warehouses.name` tidak dijaga sama sekali. Sudah ditutup.

**Pengecualian yang disengaja: `users.name`.** Dua orang boleh bernama sama; yang menjadi identitas adalah `username`, dan kolom itu sudah unique. Ada test yang menegaskan ini keputusan, bukan kelalaian.

`MasterDataUniquenessTest` memeriksa 19 kolom identitas sekaligus. Saat menambah master data baru, daftarkan kolom identitasnya di test itu.

### Barcode sengaja tanpa index unique

Kolom `barcode` pada `sales_return_items`, `mutation_items`, `repack_results`, dan `repack_materials` **sengaja tidak diberi index unique**.

**Kenapa:** tabel-tabel itu transaksional. Satu barang fisik bisa keluar-masuk berkali-kali — diretur, dimutasi, di-repack ulang — sehingga barcode yang sama sah muncul berulang lintas dokumen. Unique global justru memblokir alur bisnis yang benar.

Bandingkan supaya tidak keliru menyamakan:

| Tabel | Bentuk | Alasan |
|---|---|---|
| `beef_stocks` | `unique(barcode)` | Tabel stok berjalan: satu baris per barang yang sedang ada di gudang, dihapus saat keluar |
| `tally_items` | `unique(tally_id, barcode)` | Unique berlingkup dokumen |
| `stock_take_items` | `unique(stock_take_id, barcode)` | Unique berlingkup dokumen |
| `sales_return_items`, `mutation_items`, `repack_results`, `repack_materials` | tanpa unique | Transaksional, barang berulang lintas dokumen |

**Konsekuensinya:** pencegahan duplikat sepenuhnya ada di level aplikasi dan **wajib berlingkup per dokumen**. Jangan pernah mengusulkan unique index global di kolom-kolom itu; usulan itu sudah pernah diajukan dan ditolak.

### Pola konkurensi: fast-path plus penjagaan berkunci

Untuk scan barcode dan mutasi stok, polanya:

1. Cek duplikat **di luar** transaksi sebagai *fast-path* — hanya untuk memberi pesan ramah dan spesifik ke operator.
2. Cek duplikat **di dalam** `DB::transaction()` dengan `->lockForUpdate()` — inilah penjagaan yang mengikat.

**Kenapa tidak sekadar memindahkan cek ke dalam transaksi** (seperti saran audit lama): memindahkannya menurunkan kualitas pesan, dari notifikasi *warning* spesifik ("Barang Sudah Terinput") menjadi *error* generik. Operator gudang bekerja cepat; pesan yang jelas itu penting.

### Nomor invoice dan kosakata status

- **Nomor invoice:** `SWM-INV#260001` (format sistem baru). Legacy memakai `INV-SWM/23/VIII/00323`; Project Owner memutuskan **tetap memakai format baru**.
- **Status invoice yang hidup di kode:** `Belum Dibayar`, `Belum TF`, `Sudah TF`, `Lunas`.

**Alur bisnisnya:**

- Customer **tanpa** tukar faktur: `Belum Dibayar` sampai dibayar atau dicicil.
- Customer **dengan** tukar faktur: mulai dari `Belum TF`, karena diksi "Belum Dibayar" belum relevan sebelum fakturnya ditukar. **Setelah tukar faktur, jatuh tempo baru dihitung mulai dari tanggal tukar faktur** (bukan tanggal invoice). Setelah dibayar, keduanya sama saja.

**Yang masih terbuka:** cicilan belum punya status sendiri meski alur bisnisnya ada — lihat komentar ragu di `ReceivePayment.php`. Usulan yang belum diajukan resmi: pisahkan sumbu pembayaran (`Belum Dibayar` → `Cicilan` → `Lunas`) dari sumbu tukar faktur, karena status TF sebenarnya sudah bisa diturunkan dari kolom `invoice_exchange_date` (null berarti belum ditukar). Project Owner ingin menjajal ulang aplikasinya dulu sebelum memutuskan diksi.

**Sumber kebenaran `due_date`:** hook `saving()` di `app/Models/Invoice.php` adalah **satu-satunya** pemilik logika perhitungan `due_date`. Ia bercabang berdasarkan `status`. Jangan menghitung `due_date` di tempat lain — pernah ada dua perhitungan paralel dan keduanya saling menimpa.

### Sub-menu cluster wajib di atas, bukan di samping

Keputusan Owner: sub-menu sebuah Cluster harus tampil sebagai **tab horizontal di bagian atas** halaman, bukan daftar vertikal di sisi kiri.

```php
protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
```

**Pasang di setiap RESOURCE di dalam cluster, bukan di kelas Cluster.** Filament membacanya lewat `Resource::getSubNavigationPosition()`; menyetelnya di kelas Cluster saja **tidak mengubah tampilan sama sekali**. Ini sempat menipu: percobaan pertama hanya menyetel di kelas Cluster, test-nya hijau karena ikut memeriksa lapis yang salah, tapi menunya tetap di samping. Pelajarannya — kalau menguji perilaku UI, pastikan test memeriksa lapis yang benar-benar dibaca framework.

**Status per 24 Agustus 2026: seluruh Resource di semua cluster sudah menyetelnya.** Karena yang menentukan tampilan adalah Resource, tidak ada lagi cluster yang sub-menunya di samping.

Saat menambah Resource baru ke dalam cluster mana pun, jangan lupa menyetel properti ini — ada test yang menjaganya.

### Jangan number_format() nilai yang masuk ke field ->numeric()

Field `->numeric()` dirender sebagai `<input type="number">`, yang **tidak bisa menampung string ber-pemisah ribuan** seperti `"1.234,50"`. Browser menolaknya dan fieldnya tampil **kosong** — bukan error, jadi gejalanya menyesatkan.

Terjadi di halaman View Request Beef dan Request Material: `mutateFormDataBeforeFill()` memformat `qty`, `price`, dan `item_total` dengan `number_format()`, sehingga ketiganya kosong saat halaman dibuka. Kirim angka mentah ke form; pemformatan adalah urusan tampilan, bukan isian.

Ada test yang menjaganya (`RequisitionViewFormTest`).

### Laravel 12, dan kenapa BUKAN Laravel 13 atau Filament 5

Diputuskan 24 Agustus 2026 setelah `composer audit` melaporkan 21 advisory.

**Yang dikerjakan:** naik ke `laravel/framework` ^12.0 plus dompdf 3.1.6, guzzle 7.15.5, commonmark 2.10.0. Hasilnya `composer audit` bersih, nol advisory.

**Kenapa Laravel 11 harus ditinggalkan:** ketiga advisory Laravel menyebut versi terdampak `<12.60.0`, salah satunya eksplisit `>=11.0.0,<12.0.0`. **Tidak ada rilis 11.x yang memperbaikinya** — v11.56.0 pun masih terdampak. Laravel 11 sudah lewat masa dukungan keamanan, jadi kerentanan berikutnya pun tidak akan dapat perbaikan.

**Kenapa belum Laravel 13:** terhalang `laravel/tinker`. Versi stabil terakhirnya (v2.11.1) baru mendukung sampai Laravel 12; yang mendukung 13 masih `2.x-dev` yang di bawah minimum-stability. **Periksa lagi nanti** — begitu tinker rilis stabil untuk 13, jalannya terbuka. Filament v3.3.54 sendiri sudah mendukung `^13.0`.

**Kenapa belum Filament 5 — ini yang paling perlu dipahami sebelum tergoda:**

Filament 5 memang sudah ada (v5.7.6), dan Owner berminat. Tapi dari 3 ke 5 itu **dua versi mayor**, dan permukaannya di proyek ini besar sekali:

| | Jumlah |
|---|---|
| Resource | 48 |
| Halaman kustom | 188 |
| Total berkas Filament | 275 |
| Baris kode Filament | **28.310** |

Filament 4 memindahkan hampir seluruh namespace form dan menyatukan API schema, jadi hampir semua baris itu perlu disentuh — lalu diulang untuk versi 5. Test kita 166 tapi cakupannya baru sebagian; sebagian besar kerusakan hanya ketahuan dengan mengklik 48 modul satu per satu.

**Yang menentukan: Filament 5 BUKAN kebutuhan keamanan.** Filament v3.3.54 sudah mendukung Laravel 12 dan 13, jadi kita bisa sepenuhnya bebas advisory tanpa menyentuhnya. Layak dikejar sebagai proyek terjadwal tersendiri, jangan disisipkan di tengah penyisiran modul — kalau dipaksakan, penyisiran berhenti berminggu-minggu dan aplikasi tidak bisa dipakai di tengah jalan.

**Cara memverifikasi upgrade tanpa data:** 27 template di `resources/views/exports/` dirender penuh lewat dompdf dan semuanya menghasilkan `%PDF`; 64 view cetak dan Filament dikompilasi Blade tanpa error; 23 halaman modul diakses lewat browser dan semuanya 200. Pola ini berguna diulang untuk upgrade berikutnya.

### Notifikasi: Web Push (PWA), bukan toast lintas-pengguna

Keputusan Owner, 24 Agustus 2026, untuk poin 6 pada #77.

**Yang diganti:** toast yang muncul di layar ORANG LAIN — pemberitahuan antar-peran seperti "ada request beef baru" untuk purchasing. Dulu dipancarkan `GlobalTaskPoller` yang mem-polling setiap 5 detik.

**Yang TIDAK diganti:** toast bawaan Filament untuk pelaku aksinya sendiri — "berhasil disimpan", "gagal". Itu umpan balik untuk dirinya sendiri, bukan pemberitahuan untuk orang lain. Peringatan statis di Dashboard juga dipertahankan.

**Dikerjakan bertahap.** Baru modul Request Beef yang dipindahkan; 15 toast milik modul lain masih di poller dan menyusul sambil disisir.

Paket: `laravel-notification-channels/webpush`, terpasang di `^10.0` (v10.5.0). **Alasan aslinya sudah tidak berlaku:** dulu ^11.0 dihindari karena mensyaratkan Laravel 12/13 sementara proyek masih Laravel 11 — sejak naik ke Laravel 12, penghalang itu hilang. Pin `^10.0` dipertahankan karena v10.5.0 sendiri sudah mendukung `illuminate/notifications ^11.0|^12.0|^13.0`, jadi naik ke 11.x atau 12.x sifatnya opsional, bukan kebutuhan keamanan.

**Keputusan ShouldQueue: TIDAK dipakai.** `QUEUE_CONNECTION` masih `sync` dan tidak ada queue worker di shared hosting. Notifikasi yang diantre tanpa worker justru menumpuk diam-diam tanpa error — persis jebakan yang diperingatkan Owner dari proyek sebelumnya. Penerimanya pun cuma segelintir orang. Bila kelak jumlah penerima membengkak atau approve terasa lambat, pindah ke queue **berbarengan** dengan menyiapkan workernya, jangan salah satu saja.

Pengiriman dibungkus try/catch di `TaskNotifier`: **notifikasi tidak boleh menggagalkan aksi bisnis yang memicunya.** Kalau layanan push mati, dokumen tetap harus tersimpan.

**Penghitung langganan di Dashboard adalah bagian penting, bukan hiasan.** Pelajaran Owner dari proyek presensi: fiturnya sempurna secara teknis, tetapi hanya **3 dari 193 orang** yang menekan "Izinkan" — berbulan-bulan tidak ada notifikasi yang sampai ke siapa pun dan tidak ada yang menyadarinya karena tidak ada yang menghitung. `PushSubscriptionCoverageWidget` menampilkan angkanya sejak hari pertama.

**Izin sengaja TIDAK diminta saat halaman dibuka.** Browser hanya memberi satu kesempatan: begitu pengguna menekan "Blokir", tidak ada cara memintanya lagi dari kode. Karena itu izin diminta lewat tombol lonceng di topbar, setelah pengguna sadar sedang menyalakan sesuatu.

**Syarat yang tidak bisa ditawar:** HTTPS wajib (kecuali localhost), iOS baru bisa sejak 16.4 dan **hanya bila aplikasinya dipasang ke layar utama** — dibuka lewat Safari biasa notifikasi tidak akan pernah muncul meski kodenya benar.

**Kunci VAPID bersifat rahasia** dan hanya ada di `.env` masing-masing lingkungan. `.env.example` sengaja diisi placeholder kosong. Membuatnya: `php artisan webpush:vapid`. Di Windows/Laragon perintah itu gagal dengan "Unable to create the key" bila `OPENSSL_CONF` belum diset ke `openssl.cnf` bawaan PHP.

#### Kunci VAPID rusak: gagal senyap, dan pengguna terkunci tanpa jalan keluar

Ditemukan 26 Agustus 2026 saat Owner menguji notifikasi di HP untuk pertama kalinya. Layak dibaca utuh, karena tiga lapis penyamarannya menumpuk.

**Gejalanya menyesatkan.** Penerima sudah menekan lonceng dan mengizinkan, langganannya tersimpan benar, tetapi tidak ada notifikasi yang muncul. Di layar tidak ada error apa pun — dokumennya tersimpan normal.

**Sebabnya `VAPID_PRIVATE_KEY` di `.env` server rusak**: 81 karakter dan mengandung karakter di luar alfabet base64url, sehingga `Base64Url::decode()` menolaknya dengan `Invalid data provided`. **Kunci VAPID private yang sah panjangnya 43 karakter, public 87.** Angka itu layak dihafal — memeriksanya butuh dua detik dan langsung menjawab.

Kegagalannya senyap karena pengiriman memang dibungkus `try/catch` (dan itu benar — notifikasi tidak boleh menggagalkan aksi bisnis). Satu-satunya jejaknya satu baris di `laravel.log`. **Saat notifikasi tidak sampai, baca log server lebih dulu, jangan menebak dari kode.**

**Jebakan lanjutan yang lebih penting daripada kunci rusaknya:** mengganti kunci VAPID membuat **seluruh langganan lama tidak berlaku**, karena langganan terikat pada `applicationServerKey` yang dipakai saat dibuat. Padahal tombol lonceng menghilang begitu izin diberikan, dan dulu `init()` cuma membaca `Notification.permission` tanpa pernah memeriksa apakah langganannya masih ada dan masih cocok. Pengguna yang sudah pernah mengizinkan jadi **tidak punya cara berlangganan ulang lewat aplikasi sama sekali** — satu-satunya jalan keluar menghapus data situs.

Sekarang tombol loncengnya menyembuhkan diri: saat halaman dibuka dan izin sudah `granted`, langganan yang sebenarnya ada di browser diperiksa, lalu dibuat ulang bila hilang atau terikat kunci yang berbeda. Tanpa prompt, karena izinnya memang sudah ada. Kunci yang dipakai diingat di `localStorage`. Bila pemulihannya gagal, loncengnya muncul kembali supaya pengguna tidak terkunci diam-diam.

**Penghitung langganan di Dashboard tidak menangkap masalah ini** — ia menghitung baris, dan barisnya ada. Angka sehat di Dashboard bukan bukti notifikasi bisa sampai.

#### Ikon PWA: satu file tidak boleh merangkap `any` dan `maskable`

`manifest.json` sempat mendaftarkan satu file yang sama sebagai `"purpose": "any maskable"` untuk ukuran 192 maupun 512, padahal filenya cuma satu berukuran 512x512.

`maskable` menyuruh sistem memotong ikon ke bentuk mask dan hanya menjamin **lingkaran di tengah, sekitar 80% kanvas**. Logo Wijaya Meat membentang penuh dari tepi ke tepi, jadi sisi kiri-kanannya pasti terpotong di layar utama dan splash screen.

Bentuk yang benar: ikon `any` memakai logo apa adanya, ikon `maskable` dibuat **tersendiri** dengan logo diperkecil ke 70% lebar kanvas di atas latar putih penuh. Ukuran yang didaftarkan juga harus benar-benar ukuran filenya. Ada test yang menjaga ketiganya, termasuk memeriksa piksel tepi ikon maskable benar-benar kosong.

`apple-touch-icon` ikut diarahkan ke versi berlatar penuh: iOS menaruh **hitam** di belakang bagian transparan, sehingga logo bertepi transparan tampil bersudut hitam di layar utama.

#### Notifikasi: pasang `icon` eksplisit agar tidak diganti huruf oleh browser

Dulu diputuskan tidak mengisi `icon` karena logo akan tampil ganda (di kiri dan kanan). Namun ternyata jika `icon` kosong, Android Chrome akan otomatis membuat avatar huruf berdasarkan nama domain (misal huruf **C** dari *coba.wijayameat.co.id*). 
Huruf ini disangka sebagai inisial nama pengirim oleh pengguna, sehingga membingungkan. Keputusannya: **tetap isi `icon` dengan logo aplikasi**, lebih baik tampil ganda daripada memunculkan huruf yang menyesatkan. Teks notifikasi tetap ditulis sependek mungkin.

**Bahasa notifikasi mengikuti locale PENGIRIM, bukan penerima**, karena `__()` dievaluasi saat aksi dijalankan. Penerima berbahasa Indonesia bisa menerima notifikasi berbahasa Inggris bila yang memicunya sedang memakai EN. Belum diputuskan apakah ini perlu diubah.

**Saat sebuah keputusan dibatalkan, balik juga test-nya.** Keputusan "jangan isi `icon`" sempat dikunci sebuah test yang memastikan `icon:` TIDAK ada di `sw.js`. Setelah keputusannya dibatalkan, test itu tetap hijau — dan yang dijaganya justru kebalikan dari aturan yang berlaku. Lebih buruk lagi, `TaskAlert` sudah dikembalikan mengirim `icon` sementara service worker masih membuangnya, jadi perbaikannya tidak berefek apa pun sampai kedua sisi disamakan. **Test yang menjaga keputusan lama tidak akan pernah memberitahu bahwa keputusannya sudah berubah.**

Sekarang test-nya memeriksa **dua sisi sekaligus**: `TaskAlert` mengirim `icon`, DAN `sw.js` membacanya. Mengirim tanpa membaca sama saja dengan tidak mengirim.

**Ikon notifikasi wajib memakai versi BERALAS.** Android memotong ikon besar notifikasi menjadi **lingkaran**. Versi `any` (`pwalogo-192.png`) isinya membentang penuh sampai tepi kanvas, jadi sisi kiri-kanannya pasti terpangkas. Yang dipakai `pwalogo-maskable-192.png` — versi dengan area aman yang dibuat untuk keperluan ini. Aturan ringkasnya: **di mana pun sebuah ikon bisa dipotong bentuk (lingkaran, squircle, mask peluncur), pakai versi beralas.**

**Ikon di layar utama disimpan Android saat PWA dipasang.** Perubahan `manifest.json` tidak langsung terlihat pada perangkat yang sudah memasang aplikasinya — harus dihapus dari layar utama (atau di-uninstall lewat App Info) lalu dipasang ulang, idealnya sesudah membersihkan data situs di Chrome supaya `manifest.json` yang lama tidak ikut tersimpan di cache HTTP browser. **Diverifikasi 26 Agustus 2026:** md5sum file dan isi `manifest.json` di server sama persis dengan lokal — jadi kalau ikon masih terlihat terpotong padahal filenya sudah benar, itu instalasi lama yang belum di-refresh, bukan kode atau deploy yang salah. Desktop yang baru memasang PWA-nya langsung menampilkan ikon yang benar, mengonfirmasi ini murni soal cache instalasi, bukan berkasnya.

#### Ikon notifikasi ganda: sudah dicoba dilepas DUA KALI, dua kali gagal

Owner menanyakannya lagi 31 Agustus 2026: kenapa notifikasi menampilkan logo
dua kali, di kiri dan di kanan. Pertanyaan yang sama yang melahirkan
keputusan pertama.

**Percobaan kedua dilakukan dengan dasar yang masuk akal:** aplikasinya kini
sudah TERPASANG sebagai PWA, sehingga diduga Android akan memakai ikon
aplikasinya sendiri dan huruf tidak akan muncul. Diuji langsung di perangkat
Owner setelah deploy.

**Hasilnya: huruf "C" tetap muncul.** Status terpasang tidak mengubah apa
pun. Dugaan itu salah, dan `icon` dikembalikan pada hari yang sama.

**Kesimpulan yang berlaku dan jangan diulang:** logo tampil dua kali adalah
perilaku bawaan Android untuk notifikasi web. Itu lebih baik daripada avatar
huruf yang disangka inisial nama pengirim. Jangan mencoba melepasnya untuk
ketiga kalinya tanpa alasan baru yang benar-benar kuat -- dan kalau dicoba,
uji di perangkat sungguhan sebelum menganggapnya berhasil.

**Yang justru berhasil dari sesi itu:** ikon status bar. Owner menanyakan
kenapa ia cuma bentuk putih tanpa logo -- itu memang tidak bisa diperbaiki
dengan memasang logo, karena Android HANYA membaca kanal alpha lalu
mewarnainya sendiri. Yang bisa diperbaiki cuma bentuk siluetnya: dari
perisai luar logo (yang pada ~24px kehilangan seluruh detail dan tampil
sebagai bidang penuh) menjadi **siluet kepala sapi** -- tanduk melengkung,
telinga mendatar, moncong membulat -- yang masih terbaca pada ukuran itu.

Asetnya dibangkitkan dari kode (Pillow), jadi proporsinya bisa disetel ulang
tanpa berkas desain terpisah.

#### Badge notifikasi butuh aset TERSENDIRI, bukan logo berwarna

Ditemukan 26 Agustus 2026, setelah ikon besar (`icon`) dibereskan tapi ikon kecil di status bar (`badge`) masih tampil sebagai blok padat yang terlihat "terpotong".

**Android hanya membaca KANAL ALPHA gambar `badge`, lalu mewarnainya sendiri** (biasanya putih) dan memotongnya ke lingkaran kecil di status bar. `icon` dan `badge` bukan skala berbeda dari gambar yang sama — keduanya perlu **desain berbeda**. Memberinya `pwalogo-maskable-192.png` (logo berwarna penuh, berlatar **putih solid**) membuat seluruh kanvas dianggap "isi" karena alpha-nya seragam, sehingga badge-nya tampil sebagai blok padat tanpa detail, bukan siluet yang bisa dikenali.

**Aset baru `pwalogo-badge-192.png`**: siluet putih di atas latar **transparan**, dibuat dari kanal alpha `pwalogo.png` asli (bukan versi maskable) lalu warnanya dipaksa putih penyeluruh. `icon` tetap memakai `pwalogo-maskable-192.png` (perlu warna dan area aman, karena itu memang ikon besar berwarna). `badge` memakai aset baru ini.

Ada test yang menjaga keduanya sekaligus: `icon` wajib mengandung "maskable", `badge` wajib **TIDAK** mengandung "maskable" dan wajib benar-benar punya piksel transparan (bukan sekadar nama file yang benar — isinya diperiksa piksel per piksel).

#### Alur notifikasi Request Beef, dan siapa penerimanya

Dikunci `RequisitionNotificationFlowTest`, seluruhnya lewat aksi UI sungguhan.

| Tahap | Penerima |
|---|---|
| Request dibuat | pemegang `review_product_requisitions` (purchasing) |
| Ditolak purchasing | **pemohon**, lewat `TaskNotifier::notifyUser()` |
| Disetujui purchasing | pemegang `approve_product_requisitions` (finance) |
| Dikembalikan finance | purchasing |
| Disetujui finance, PO terbit | purchasing |

Yang dijaga bukan sekadar "ada notifikasi terkirim", melainkan **siapa** yang menerima di tiap tahap. Salah sasaran tidak menimbulkan error apa pun: dokumennya tetap tersimpan, dan orang yang seharusnya bertindak cuma tidak pernah tahu ada yang menunggunya. Ada pula test yang memastikan PO tetap terbit meski layanan push mati.

**Request Material memakai alur yang sama persis**, disamakan 26 Agustus 2026 atas permintaan Owner. Statusnya kembar (`Requested`, `Pending Finance`, `Returned to Purchasing`, `PO Created`, `Rejected`), permission-nya sepola (`review_material_requisitions`, `approve_material_requisitions`), jadi tabel di atas berlaku sama dengan mengganti kata Beef menjadi Material. Dikunci `MaterialRequisitionNotificationFlowTest`. Sebelumnya modul itu **tidak punya notifikasi sama sekali**, bahkan toast untuk pelakunya sendiri.

`RequisitionTranslationCoverageTest` kini memindai **kedua** modul. Alurnya kembar sehingga teksnya tumbuh berbarengan, dan lubang bahasa yang sama gampang terulang di sebelahnya.

**Dan lubang itu memang terulang, 28 Agustus 2026.** Alur notifikasi diperluas (pemohon ikut diberi tahu saat purchasing approve, plus notifikasi resubmit) dengan **enam kunci baru yang tidak didaftarkan**, ditambah grup navigasi `ACCOUNTING`. Test-nya menangkapnya — itu memang gunanya.

**Temuan lanjutan yang lebih luas:** `lang/id.json` punya **173 kunci yang tidak ada di `lang/en.json`**, sementara sebaliknya nol. Dampak nyatanya kecil karena Laravel menampilkan kuncinya sendiri (yang kebetulan sudah bahasa Inggris), tetapi itu melanggar konvensi yang sengaja dipilih proyek ini: kunci Inggris tetap didaftarkan meski nilainya sama, supaya penyeragaman istilah nanti cukup mengubah berkas bahasa tanpa menyentuh kode. **Menyisir 173 kunci itu pekerjaan tersendiri dan BELUM dikerjakan.**

Yang sudah ditutup baru yang ada di cakupan kerja sekarang: sebelas kunci pada halaman **View PO Product, View PO Material, dan View Payable**. Ketiganya kini dijaga `it_registers_every_payment_page_string_in_both_languages`, yang memeriksa **seluruh** `__()` di halaman itu — bukan cuma teks notifikasi seperti pemindai modul Request. Bisa seketat itu karena ketiga halaman itu masih baru dan bersih.

#### Notifikasi kini juga mengabari PEMOHON saat request-nya maju

Keputusan Project Owner 27 Agustus 2026 (`515c2a8`). Sebelumnya pemohon hanya dikabari saat ditolak; kalau disetujui ia tidak mendengar apa-apa sampai PO terbit, jadi tidak tahu pengajuannya sudah bergerak.

Sekarang purchasing approve mengirim **dua** notifikasi: ke finance (giliran bertindak) dan ke pemohon (kabar bahwa request-nya maju). Berlaku di kedua modul, dan ditambah notifikasi saat request yang ditolak diajukan ulang.

Test lama justru menegaskan pemohon TIDAK diberi tahu di tahap itu, sehingga gagal begitu keputusannya berubah — persis fungsinya. Sudah diperbarui.

#### `GlobalTaskPoller` sekarang bisu total

`a4dfd22` mengosongkannya: seluruh toast lintas-pengguna dihapus karena tugas itu sudah sepenuhnya diambil alih Web Push PWA. Membiarkan keduanya hidup membuat pemberitahuan yang sama muncul dua kali lewat jalur berbeda.

Komponennya sengaja **dipertahankan** (masih ada `wire:poll`), hanya isinya dikosongkan. Dua test lama yang menyetel properti checkpoint (`lastSalesOrderCheckAt` dan kawan-kawan) diganti menjadi penjagaan atas keputusannya: poller boleh ada, tapi tidak boleh memancarkan notifikasi apa pun, dan properti `*CheckAt` tidak boleh hidup lagi.

**Toast buatan tangan untuk PELAKU aksinya sendiri dihapus, 26 Agustus 2026.** `c766adf` sempat menambah toast eksplisit ("Approved successfully", "PO Generated successfully", "Returned successfully", "Rejected successfully") di keempat halaman keputusan (Review dan Finance, kedua modul). Keputusan Owner: dihapus — push notification sudah cukup memberi tahu **orang lain** yang harus bertindak berikutnya, dan toast buatan tangan ini dianggap berlebihan bagi pelaku aksinya sendiri.

**Toast BAWAAN Filament tetap ada dan sengaja tidak disentuh** — misalnya toast "Created" saat `CreateRecord` menyimpan. Bedanya: toast bawaan itu melekat pada siklus hidup record (create/save) yang memang jadi tanggung jawab Filament, sedangkan yang dihapus adalah `Notification::make()` yang sengaja ditulis manual di dalam `action()` sebuah `Actions\Action`. Toast **penjagaan** (warning/danger — status tidak valid, request kosong, harga belum lengkap) juga sengaja dipertahankan; itu bukan konfirmasi "berhasil", melainkan alasan kenapa aksinya diblokir.

Dikunci `RequisitionActorToastTest`, delapan kombinasi (2 modul × 2 halaman × approve/reject), memanggil aksinya lewat `callAction()` sungguhan lalu memeriksa `session('filament.notifications')` tidak memuat keempat judul itu. Sudah diverifikasi test-nya gagal saat salah satu toast dikembalikan.

#### Belum ada buku besar; `bank_transactions` baru dipakai separuh

Ditanyakan Owner 26 Agustus 2026. Kondisi sebenarnya:

- **`payables` ADA** — utang lengkap dengan `amount`, `paid_amount`, `balance`, `due_date`, `status`, dan sumber polimorfik.
- **Tabel jurnal TIDAK ADA.** Tidak ada chart of accounts, tidak ada journal entry berpasangan.
- **`bank_transactions` ADA tapi baru dipakai satu sisi**: hanya `ReceivePayment` yang menulisnya (`type => 'in'`). Itulah kenapa terasa tidak ada gunanya.

**Celah yang sudah pasti bug, apa pun keputusan desainnya:** `SupplierPayment` **tidak menulis `bank_transactions` sama sekali**, sehingga uang muka yang dibayar lewat transfer tidak mengurangi saldo bank di mana pun. Sisi piutang sudah benar; sisi supplier belum punya pasangan `type => 'out'`-nya.

**Kenapa DP tidak boleh dicatat sebagai utang:** DP dibayar saat order, barangnya belum diterima. Uang sudah keluar dan supplier justru berutang barang — itu **aset** (Uang Muka Pembelian), bukan kewajiban. Utang usaha baru lahir saat barang diterima. Membuat baris `payables` saat PO terbit akan menggelembungkan neraca di dua sisi sekaligus.

**Arah yang disepakati Owner:** laporan keuangan sesederhana mungkin, uang dan barang punya buku besar dan laporan masing-masing. `bank_transactions` dipromosikan menjadi buku kas tunggal — **dikerjakan 26 Agustus 2026**, meski buku besar penuh (chart of accounts, journal entry berpasangan, laporan laba rugi/neraca) tetap ditunda.

#### DP ke supplier sekarang tercatat sebagai pengeluaran

Dikerjakan 26 Agustus 2026, menutup celah di atas. Owner tegas: DP tetap uang yang sungguh-sungguh keluar dan wajib tercatat, terlepas dari kapan utangnya lahir.

**Ditaruh sebagai model event, bukan dipanggil manual di tiap halaman.** `SupplierPayment::booted()` mendengarkan `created` dan langsung menulis `BankTransaction` (`type => 'out'`) plus mengurangi `bank_accounts.balance`. Pilihan ini disengaja — memanggilnya manual di tiap pemanggil gampang lupa disalin ke jalur baru; menaruhnya di model membuatnya berlaku otomatis dari jalur mana pun DP itu lahir, sekarang maupun nanti.

**Metode transfer memakai rekening yang dipilih finance.** Metode tunai memakai **satu akun KAS tunggal**, dibuat lewat `BankAccount::cashAccount()` — `bank_transactions.bank_account_id` tidak boleh NULL, dan sebuah kas tunai memang sebuah akun, sama seperti rekening bank. Helper itu dikunci `->lockForUpdate()` mengikuti pola generator dokumen lain di proyek ini, supaya dua pembayaran tunai bersamaan tidak menciptakan dua baris KAS. Didaftarkan juga di `DatabaseSeeder` supaya barisnya sudah terlihat sejak awal.

**Ditemukan sekaligus dibereskan:** modal pembayaran finance di Request Material belum punya pemisah ribuan maupun batas atas nilai (padahal Request Beef sudah, sejak #99). Disamakan persis — termasuk batas atasnya ikut menghitung pajak pembelian material lewat `Supplier::is_tax_11`, bukan `has_tax` milik Product. **Jangan tertukar nama kolomnya**, keduanya sama-sama menandai "supplier ini kena pajak" tapi di modul yang berbeda.

**Yang masih di luar cakupan ini, sengaja tidak disentuh:** `BankAccountResource` tetap `canAccess() => false` (tiga modul finance dimatikan atas instruksi Owner). Tidak ada satu pun bank_accounts row selain KAS di database mana pun — jadi metode transfer di modal pembayaran akan menemukan dropdown Bank Account kosong sampai Owner memutuskan mengaktifkan Resource itu atau menambah rekening lewat cara lain.

#### Teks notifikasi wajib terdaftar dua bahasa, dan ada test yang menjaganya

Satu alur notifikasi sempat ditambahkan lengkap dengan sepuluh teks ber-`__()` tanpa satu pun didaftarkan di berkas bahasa. Tidak ada error: Laravel menampilkan kuncinya apa adanya, sehingga pengguna yang memilih Indonesia tetap melihat kalimat bahasa Inggris dan tidak ada yang menyadarinya.

`RequisitionTranslationCoverageTest` kini memindai argumen `TaskNotifier::notify*` dan judul/isi toast Filament di modul Request Beef, lalu memastikan setiap kuncinya terdaftar di `id.json` **dan** `en.json`.

**Sengaja dibatasi pada teks notifikasi.** Label formulir modul ini sudah lama banyak yang belum terdaftar — sekitar 20 kunci pada berkas ID dan lebih banyak lagi pada EN, termasuk `Header Information`, `Due Date`, `Item Details`, `Price`, `Summary`, dan `Rejection Info`. Membereskannya pekerjaan tersendiri dan belum dikerjakan; jangan menganggapnya sudah beres hanya karena test ini hijau.

### Uang muka ke supplier: dokumen tersendiri, bukan kolom di request

Keputusan Owner, 24 Agustus 2026, untuk poin 5 pada #77.

**Fakta yang menentukan bentuknya:** utang (`Payable`) lahir saat barang **DITERIMA**, sementara DP dibayar saat **ORDER**. Jadi saat DP dicatat, utangnya belum ada.

Kalau DP disimpan sebagai kolom di tabel request, saat barang datang sistem akan membuat utang sebesar **nilai penuh** tanpa ada yang tahu DP sudah dibayar. Kesalahan itu **tidak menimbulkan error apa pun** dan baru ketahuan saat supplier menagih — jenis kesalahan paling mahal karena tampak benar.

**Bentuk yang dipakai:**

- Tabel `supplier_payments` berdiri sendiri, sumbernya polimorfik (`source_type`/`source_id`) supaya kelak bisa dipakai dari PO, Goods Receipt, atau modul hutang tanpa mengubah struktur.
- Finance mengisinya saat approve — tetap praktis, sesuai maunya Owner.
- Saat `Payable::generateForGoodsReceipt*()` berjalan, uang muka **ditelusuri lewat rantai dokumen** `Goods Receipt → PO → Request` lalu dipotongkan ke utangnya.
- Selisih `amount` dan `allocated_amount` adalah uang muka yang masih menggantung.

**Bila nilai pembayaran 0, seluruh bagian itu dilewati** — tidak ada dokumen pembayaran bernilai nol. Dokumen murni jadi utang dan TOP mulai berjalan saat barang diterima.

**Uang muka dibatasi nilai tagihannya sendiri.** Kelebihan bayar tidak menimbulkan error apa pun: ia baru terasa jauh kemudian, saat utang dihitung dan `allocated_amount` tidak pernah terpakai habis, lalu menggantung selamanya sebagai uang muka semu. Batasnya dihitung dari isi **form**, bukan record tersimpan, dengan alasan yang sama seperti pemeriksaan harga — finance boleh memperbaiki harga di halaman itu dan batasnya harus ikut angka terbaru. Perhitungan pajaknya mengikuti `updateTotalAmount()` supaya batasnya sama persis dengan nilai yang kelak menjadi utang.

Kolomnya memakai `$money($input, ',', '.', 0)`. **Aman karena berada di form modal, bukan di dalam Repeater** — larangan `$money()` hanya berlaku di dalam Repeater. Formatnya wajib gaya Indonesia; format gaya Inggris (`1,000,000`) justru terbaca `parseNumber()` sebagai 1,0 dan uang mukanya menyusut tanpa error.

#### `save(false)` masih memunculkan toast "Saved"

Tanda tangannya `save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true)`. Menulis `save(false)` hanya mematikan redirect-nya; toast "Saved" tetap terkirim, sehingga pengguna melihat **dua toast sekaligus** — "Saved" dari penyimpanan dan pesan hasil aksinya sendiri. Yang benar `save(false, false)`. Ada test yang menjaganya.

**Catatan penting soal `payments` yang sudah ada:** tabel itu untuk **terima uang dari customer** (`customer_group_id`, beralokasi ke `invoice_id`), bukan bayar ke supplier. Jangan tertukar. Sebelum ini, sisi pembayaran ke supplier belum ada sama sekali — kolom `paid_amount` di `payables` ada tapi tidak pernah ada yang mengisinya.

Ada test yang menjaga uang muka tidak terpakai dua kali bila utang dihitung ulang, dan tidak terpakai melebihi nilai utangnya.

### Satu jalur per tahap keputusan — halaman View wajib baca-saja

Penjagaan tidak ada gunanya bila ada jalur pintas yang melewatinya. Ini pernah terjadi dan memakan waktu untuk ketahuan.

Modul Requisition dulu punya **dua jalur** untuk tiap tahap:

1. Halaman khusus (`ReviewXxx`, `ApproveFinanceXxx`) — form bisa diedit, ada validasi
2. **Modal di halaman View** — menulis status langsung, tanpa validasi apa pun

Yang dipakai operator justru yang kedua, karena tombolnya ada di halaman yang dia buka. Padahal di halaman View harga tidak bisa dilihat apalagi diperbaiki, sehingga dokumen berharga nol lolos ke finance meski penjagaannya sudah dipasang.

Lebih parah: **`ApproveFinanceProductRequisition` dan `ApproveFinanceMaterialRequisition` tidak terdaftar di `getPages()`** sehingga tidak punya rute sama sekali. Seluruh isinya, termasuk penjagaan harga, adalah kode mati. Semua persetujuan finance mengalir lewat modal View.

**Aturannya sekarang:** halaman View murni baca-saja. Tombol keputusan **mengarahkan** ke halaman khususnya, tidak membuka modal. Keputusan yang bergantung pada data harus diambil di tempat data itu bisa dilihat dan diperbaiki.

Ada test yang menjaga dua hal sekaligus: halaman View tidak boleh menulis `Pending Finance` atau `PO Created`, dan halaman Finance Approval wajib punya rute terdaftar.

**Pelajaran umum:** saat memasang validasi, cari dulu **semua** jalur yang bisa mengubah status yang sama. Grep `'status' =>` di seluruh modul, jangan cuma di halaman yang sedang dikerjakan.

### Halaman keputusan wajib menjaga statusnya sendiri, dan penjagaan wajib menutup dokumen kosong

Lanjutan langsung dari keputusan di atas, ditemukan 26 Agustus 2026 saat menyisir Request Beef. Menyembunyikan tombol saja ternyata belum menutup jalurnya.

**Menyembunyikan tombol bukan penjagaan.** Halaman View sudah menyembunyikan tombol Review dan Finance Approval menurut status, tetapi kedua halamannya sendiri tidak memeriksa status sama sekali dan tetap bisa dicapai dengan mengetik URL. Akibatnya dokumen ber-status `PO Created` masih bisa dibuka di halaman finance lalu di-Approve lagi: **PO kedua terbit berikut dokumen uang muka kedua, tanpa error apa pun.** Sekarang setiap halaman keputusan memeriksa statusnya di `mount()` dan memantulkan pengguna ke halaman View. `generatePurchaseOrder()` menolak bila PO-nya sudah ada, sebagai lapis kedua supaya penjagaannya tidak bergantung pada satu halaman. PO yang sudah di-soft-delete sengaja tidak dihitung agar dokumen yang dibatalkan masih bisa diterbitkan ulang.

**Penjagaan yang hanya memeriksa baris berisi akan meloloskan dokumen kosong.** `itemsMissingPrice()` hanya menelusuri baris yang punya `product_id`. Bila seluruh baris dikosongkan, daftar "harga kosong" ikut kosong dan dokumen dianggap lulus — lalu naik ke Finance dengan **0 item dan total 0**, persis PO bernilai nol yang penjagaan harga dibangun untuk mencegahnya. Saat menulis penjagaan berbasis daftar, periksa juga kasus daftarnya kosong; "tidak ada yang salah" dan "tidak ada apa-apa" bukan hal yang sama.

**Baris yang tidak bisa diklik bisa mematikan sebuah alur.** `recordUrl()` mengembalikan `null` untuk status `Rejected`, sementara tombol **Resubmit** hanya ada di halaman View. Jalur "ditolak → perbaiki → ajukan ulang" jadi buntu tanpa ada pesan apa pun. Aturannya sekarang: **pemohon selalu boleh membuka dokumennya sendiri, apa pun statusnya.** Pemegang permission review/approve juga boleh — dokumen yang ditolak adalah arsip keputusan mereka.

**Nama relasi yang salah pada export tidak menghasilkan kolom kosong, melainkan gagal fatal.** Export Excel pada halaman Detail memanggil `$record->requisition`, padahal relasinya bernama `productRequisition`; versi PDF-nya sejak awal benar. Gejalanya `Attempt to read property on null` setiap kali tombolnya ditekan. Karena kedua export dirawat terpisah, perubahan pada salah satunya perlu diperiksa di dua tempat.

**Yang sudah dipastikan TIDAK bermasalah:** redirect kembali ke Index setelah approve purchasing berjalan normal pada jalur wajar — diuji langsung lewat `callAction()`. Bila gejala poin 3 daftar Owner muncul lagi, pemicunya bukan redirect yang hilang melainkan `$this->save(false)` yang gagal validasi lebih dulu.

### Harga kosong di Request: purchasing yang mengisi, bukan pemohon

Keputusan Owner, 24 Agustus 2026. Tiga situasi yang dulu dipaksa masuk dua tombol:

| Situasi | Yang terjadi |
|---|---|
| Harga kosong, barang benar | **Purchasing mengisi sendiri** — dialah yang tahu harga supplier |
| Barang atau qty salah | Reject dengan catatan |
| Memang tidak jadi dibeli | Reject |

Owner memutuskan **tidak** menambah tombol "Kembalikan ke Pemohon"; Reject dianggap cukup.

**Penyempurnaan skema (keputusan lanjutan Owner):** harga adalah tanggung jawab **purchasing**, bukan pemohon. Kolom harga tetap ada di form pemohon sebagai perkiraan opsional, tetapi di halaman review purchasing kolom itu **wajib** terisi dan tidak boleh nol — ditandai `required` sehingga kesalahannya muncul langsung di kolomnya, bukan sekadar toast setelah menekan Approve. Dengan begitu finance tidak pernah menerima dokumen berharga kosong.

Catatan penting soal alur: **tombol "reject" di halaman finance sebenarnya BUKAN reject.** Ia menyetel status ke `Returned to Purchasing`, jadi jalur pulang ke purchasing sudah tersedia. Kalau kunci di finance sampai berbunyi karena data lama, finance tinggal memakai tombol itu.

Tombol Approve dikunci selama masih ada harga 0, **di purchasing maupun di finance**. Finance dikunci sebagai lapis kedua karena data lama atau perubahan langsung lewat database bisa lolos dari lapis pertama, dan PO bernilai nol akan menciptakan utang palsu yang mengacaukan perhitungan TOP.

Pemeriksaan membaca isi **form**, bukan record di database, supaya harga yang baru diketik purchasing langsung terhitung tanpa perlu menyimpan lebih dulu. Pesannya menyebut nama barang yang kosong, bukan sekadar "ada harga yang belum diisi".

### Desimal di papan ketik ponsel

Pemformat dikunci ke satu format (titik ribuan, koma desimal) dan **tidak** ikut setelan perangkat, jadi tampilannya konsisten di mana pun. Justru `<input type="number">` yang perilakunya ikut regional — satu alasan lagi untuk tidak memakainya.

Sisa risikonya cuma satu: papan ketik angka sebagian perangkat mengeluarkan `.` sebagai tombol desimal. Karena itu titik yang diketik pengguna pada field qty diubah menjadi koma lewat `x-on:keydown`, supaya pemformat cukup mengenal satu bentuk desimal.

### RENCANA BERIKUTNYA: modul Request Beef

Daftar dari Owner, 24 Agustus 2026. Nomor 2 sudah selesai; sisanya menunggu.

| No | Kebutuhan | Ukuran |
|---|---|---|
| 1 | ~~Pemisah ribuan otomatis pada input price~~ | **selesai** |
| 2 | ~~Qty tidak ter-load di halaman View~~ | **selesai** |
| 3 | ~~Setelah approve purchasing dan approve finance, balik ke Index~~ | **selesai** — redirect tertahan bila `save()` gagal validasi (itu wajar), dan sekarang ditambahkan toast sukses di akhir blok sehingga jelas bila proses berhasil. |
| 4 | ~~Cara menolak bila ada barang tanpa harga~~ | **selesai** — purchasing mengisi sendiri, Approve dikunci di dua tahap |
| 5 | ~~Input pembayaran saat approve finance~~ | **selesai** — tersimpan sebagai dokumen `supplier_payments` dan otomatis memotong utang |
| 6 | ~~Notifikasi PWA~~ | **selesai untuk modul ini** — alur penuh: pemohon diberitahu jika ditolak purchasing; finance diberitahu jika disetujui purchasing; purchasing diberitahu jika finance menolak atau menyetujui (PO terbit). |

Owner menyebut masih ada satu hal umum lagi yang belum teringat.

### UTANG TEKNIS: urutan Tab belum wajar di banyak form

**Belum dibereskan. Perlu satu sapuan tersendiri, jangan ditambal per modul.**

Gejalanya terlihat di form Create Beef, dan hampir pasti terulang di form lain: kursor mendarat di satu field, lalu menekan Tab melompat ke tempat yang tidak diduga — bahkan langsung ke tombol Create sebelum semua field terlewati.

Penyebabnya kombinasi tiga hal:

1. **`->columns(2)`** membuat susunan visual dua kolom, sementara Tab tetap mengikuti urutan DOM. Yang terlihat berdampingan justru tidak berurutan saat di-Tab.
2. **`autofocus()` bisa mendarat di tengah form**, sehingga field di atasnya tidak pernah terjangkau lewat keyboard.
3. **Field `disabled()`** (misalnya `code` yang terisi otomatis) dilewati browser, jadi lompatannya terasa makin jauh.

Owner menilai membetulkannya satu per satu per modul akan makan waktu terlalu lama, jadi sengaja ditunda. Saat dikerjakan nanti, perlakukan sebagai **satu pekerjaan lintas modul**: tentukan dulu urutan baku entri data, baru sesuaikan susunan field dan kolomnya.

Penambal yang sudah dipasang di **seluruh master data**: toggle **Set Active dihilangkan dari halaman Create** (hanya muncul di Edit). Data master yang baru dibuat sudah pasti aktif, seluruh kolom `is_active` memang `DEFAULT 1` di database, dan togglenya cuma menambah satu perhentian Tab yang tidak berguna.

Berlaku di: BankAccount, Grade, Material, Supplier, User, Warehouse, Customer, dan Product. Ada test yang menjaganya.

### autofocus wajib di field pertama, bukan sekadar ada

Di form Create Beef, `->autofocus()` sempat terpasang di field `name` yang berada di urutan keempat. Akibatnya kursor mendarat di tengah form, dan menekan Tab dari sana **melewatkan tiga field di atasnya** lalu langsung menuju tombol — pengguna tidak pernah sampai ke `structure_type`, `parent_id`, dan `category_id` lewat keyboard.

Aturan di `project.md` menyebut "field pertama", dan inilah alasannya: bukan soal kenyamanan, tapi karena autofocus di tengah form secara efektif **menyembunyikan field-field di atasnya** dari alur keyboard.

**Pengecualian yang berlaku sekarang:** di form Create Beef, Owner ingin kursor mendarat di **Beef Name**, bukan di field pertama. Itu keputusan Owner dan dipertahankan; konsekuensinya field di atas Beef Name tidak terjangkau lewat Tab, dan itu bagian dari utang teknis urutan Tab di atas.

### Bilingual dijaga otomatis, bukan diaudit manual

**Sejak 28 Agustus 2026 dijaga menyeluruh, bukan lagi per modul.** `BilingualParityTest` memastikan `id.json` dan `en.json` memuat kunci yang **sama persis** — dua arah. Sebelumnya ada 162 kunci yang hanya hidup di `id.json`; sekarang nol, dan keduanya berisi 689 kunci.

Gejalanya dulu tidak pernah terlihat sebagai error: Laravel menampilkan **kuncinya sendiri** saat terjemahan tidak ditemukan, jadi teksnya tetap muncul — hanya dalam bahasa yang salah, dan tidak ada yang menyadarinya.

#### Kunci WAJIB ditulis dalam Bahasa Inggris

Ini yang paling sering keliru dipahami. Mendaftarkan kunci berbahasa Indonesia ke `en.json` **tidak memperbaiki apa pun** — pengguna yang memilih bahasa Inggris tetap melihat teks Indonesia, karena nilainya sama dengan kuncinya. Yang benar: **ganti kuncinya di KODE** menjadi Bahasa Inggris, lalu daftarkan terjemahan Indonesianya di `id.json`.

Dua puluh empat kunci sudah dipindahkan begitu (40 penggantian di 15 berkas), misalnya `Gagal Scan` → `Scan Failed`, `Selisih` → `Variance`, `Armada` → `Fleet`. Tampilan bahasa Indonesia **tidak berubah sama sekali** — nilai `id.json`-nya dipertahankan persis seperti teks yang selama ini dilihat operator.

Ditemukan sekalian: `Nomor Segel` ternyata **duplikat** — `Seal Number` sudah ada dengan terjemahan yang tepat, hanya saja kodenya memakai kunci Indonesia. Enam entri lain sudah mati (sisa `GlobalTaskPoller` yang dikosongkan, konfirmasi Stock Opname yang berganti awalan, dan teks polos di blade cetak yang memang tidak lewat `__()`).

#### Utang yang tersisa: 43 kunci, dijaga ratchet

Masih ada **73 kunci berbahasa Indonesia** yang sudah terdaftar di kedua berkas, tersebar sampai ke modul yang belum disisir (Repack, Sales Return, Cattle Weighing, Boning). Membereskannya pekerjaan tersendiri dan **belum dikerjakan**.

Daftarnya dicatat di `tests/Fixtures/indonesian-translation-keys.json` sebagai register utang yang terlihat, dan `no_new_indonesian_translation_keys_are_introduced` menjaganya sebagai **ratchet**: kunci Indonesia BARU langsung gagal, sementara yang lama dibiarkan sampai gilirannya. Saat ada yang dibereskan, test itu justru gagal juga bila barisnya lupa dihapus dari baseline — supaya utang yang sudah lunas tidak bisa diam-diam kembali.

**Blade cetak sengaja tidak disentuh.** Teks di `resources/views/print/` dan `exports/` sebagian besar hardcode dan tidak lewat `__()` sama sekali. Membuatnya bilingual adalah pekerjaan tersendiri yang belum diputuskan perlu atau tidak — dokumen cetak untuk supplier/customer lokal mungkin memang tidak perlu.


`NavigationTerminologyTest` memindai seluruh `__()` pada modul Produk Sapi, Grade, dan Warehouse, lalu memastikan setiap kuncinya terdaftar di `lang/id.json` **dan** `lang/en.json`.

Kunci bahasa Inggris sengaja didaftarkan meski nilainya sama dengan kuncinya sendiri. Gunanya bukan menerjemahkan, melainkan supaya penyeragaman istilah Inggris nanti cukup mengubah berkas bahasa tanpa menyentuh kode.

Pola ini layak ditiru saat menyisir modul lain: lebih murah daripada mengaudit manual, dan tidak bisa lupa.

### Istilah menu: "Beef Product" (dulu "Cattle Products"), Indonesia tetap "Produk Sapi"

Produk di sistem ini adalah hasil pemotongan sapi: **daging, tulang, offal, dan kulit**. Menu ini dulu sengaja disebut "Cattle Products" karena dua istilah lain sama-sama meleset:

- **"Beef"** terlalu sempit — tulang, offal, dan kulit bukan daging.
- **"Products"** terlalu luas — tidak membedakannya dari `Material` (bahan penolong).

**Keputusan Owner, 7 September 2026: label menunya (cluster `ProductsCluster`) diganti ke "Beef Product"**, dikonfirmasi ulang setelah alasan "Cattle Products" di atas disampaikan kembali — jadi ini keputusan sadar, bukan lupa. Cakupan datanya TIDAK berubah (tulang, offal, kulit tetap masuk modul yang sama); yang berubah cuma istilah menu bahasa Inggrisnya. Istilah Indonesia tetap **"Produk Sapi"**, tidak ikut berubah.

**Jebakan yang wajib dihindari: jangan pernah memakai "Stok Sapi".** Sistem ini juga menangani sapi hidup (PO Cattle, Cattle Receiving), sehingga "Stok Sapi" ambigu antara sapi hidup dan barang hasil potong. Bentuk yang benar **"Stok Produk Sapi"**. Ada test yang menjaga ini (`NavigationTerminologyTest`).

Nama kelas PHP tetap `Product*` dan tidak ikut diubah — itu lapisan kode, dan justru berguna sebagai lawan dari `Material`. Yang diseragamkan hanya yang dilihat pengguna.

**Masih berjalan:** label bahasa Inggris di resource bagian dalam sebagian masih "Beef" (untuk item individual, bukan menu payungnya). Penyeragaman penuhnya menunggu Project Owner menelusuri aplikasi dan mencatat di layar mana kata itu terasa janggal.

### nonPKP: invoice tanpa PPN

Wijaya Meat berstatus **nonPKP**, jadi invoice dan penjualan **tidak dikenai PPN**. Pajak hanya relevan pada pembelian material.

Absennya perhitungan pajak di `InvoiceResource::updateTotals()` **bukan bug dan bukan fitur yang tertinggal** — pernah keliru dicatat begitu, lalu dibatalkan. Kolom `invoices.tax` dan flag `customers.is_taxable` adalah sisa desain lama yang tidak terpakai di sisi penjualan.

### Password bawaan wajib `1234`

Repositori ini **publik**. Akun superuser (programmer) diseed dengan password `1234` justru karena sepele: middleware `CheckPasswordChange` mendeteksinya dan memaksa penggantian pada login pertama, sebelum pengguna sempat membuka menu apa pun.

Sebelumnya seeder memakai password sungguhan yang juga tertulis di `project.md`. Password itu **sudah permanen di riwayat git** dan harus dianggap bocor.

### `composer.lock` dilacak

Sempat masuk `.gitignore`. Itu keliru: pipeline deploy menjalankan `composer install`, yang tanpa lock file berperilaku seperti `composer update` dan me-resolve versi paket dari nol setiap deploy. Terbukti lokal dan server sempat punya versi dependensi berbeda tanpa ada yang menyadarinya.

### Perubahan Modul PO & Pembayaran (Agustus 2026)

#### Uang muka pindah ke halaman PO, dan apa yang ikut terbawa

**Pemindahan itu MEMUTUS rantai DP ke utang, dan baru ketahuan 30 Agustus 2026.**

`Payable::requisitionBehind()` menelusuri GR → PO → **Request**, lalu mencari uang muka yang menempel pada Request saja. Setelah DP pindah ke halaman PO, uang mukanya tersimpan dengan `source_type = PurchaseProduct` — **tidak pernah ketemu, tidak pernah dipotong**. Utang lahir sebesar nilai penuh seolah belum ada yang dibayar.

Terbukti: DP Rp 4.000.000 di PO, barang diterima Rp 10.000.000 → utang tetap Rp 10.000.000, `paid_amount` nol, status `unpaid`.

Ini persis peringatan yang sudah tertulis di bagian "Uang muka ke supplier" di bawah: *"sistem akan membuat utang sebesar nilai penuh tanpa ada yang tahu DP sudah dibayar… baru ketahuan saat supplier menagih."* Peringatannya benar; yang tidak terduga adalah pemicunya bukan desain awal, melainkan **pemindahan lokasi form** yang tampak tidak berhubungan.

**`SupplierAdvancePaymentTest` tetap hijau sepanjang itu**, karena membuat pembayaran dengan `source_type => ProductRequisition::class` — source yang sudah tidak dipakai kode mana pun. Contoh lain dari "test hijau bukan jaminan fitur jalan": test yang tidak ikut berpindah saat fiturnya berpindah.

**Perbaikannya:** `advanceSourcesBehind()` mengembalikan **seluruh** dokumen di belakang GR (PO dan Request), dan `applyAdvancesBehind()` memotongkan dari semuanya. DP lama yang menempel di Request tetap terpotong, DP baru di PO ikut terpotong, dan gabungan keduanya tidak pernah melebihi nilai utang — sisanya menggantung menunggu utang berikutnya, bukan hangus.

**Kalau kelak DP bisa dibayar dari dokumen lain lagi, tambahkan sumbernya di `advanceSourcesBehind()`** — jangan menambah pemanggilan `applyAdvancesFrom()` terpisah, supaya tidak ada jalur yang lupa disambungkan.

#### Membuka kunci GR: uang muka WAJIB dilepas, dan utangnya dipulihkan bukan dibuat ulang

Dua bug pada alur buka-kunci, ditemukan 30 Agustus 2026 saat menyisir sisa jahitan Payable. Keduanya menyentuh uang.

**Uang muka hilang permanen.** `SupplierPayment::allocateTo()` hanya MENAMBAH `allocated_amount`; tidak ada cara melepasnya. Sementara kode unlock menghapus utangnya begitu saja. Akibatnya DP tercatat "sudah terpakai" untuk utang yang sudah tidak ada — dan karena `unallocatedFor()` menyaring `allocated_amount < amount`, DP itu tidak akan pernah muncul lagi. Utang berikutnya lahir sebesar nilai penuh seolah DP-nya tidak pernah dibayar.

Sekarang `Payable::releaseAdvances()` mengembalikannya ke kolam, dan **wajib dipanggil sebelum utangnya dihapus**. Sudah dipasang di kedua Resource GR.

**GR yang sudah dibuka tidak bisa dikunci ulang.** `Payable` memakai soft delete, sehingga `$gr->payable` tidak menemukannya lagi dan `generateForGoodsReceipt*()` membuat baris BARU dengan `document_number` yang sama (nomor GR) — langsung kena unique constraint. Alur buka-kunci jadi jalan buntu. Sekarang utang yang ter-soft-delete **dipulihkan** lewat `withTrashed()`, bukan dibuatkan baris baru.

**Batas yang disengaja pada pelepasan:** bila satu utang menyerap beberapa uang muka sekaligus, pembagian per-dokumen saat dilepas bisa berbeda dari saat dialokasikan. **Total yang kembali ke kolam selalu tepat**, dan hanya itu yang menentukan perhitungan utang berikutnya — jadi tidak ada dampak pada angka utang mana pun. Yang bisa berbeda hanya laporan alokasi per pembayaran. Kalau kelak laporan itu dibutuhkan, barulah perlu tabel alokasi tersendiri (mirip `payment_allocations` di sisi piutang); jangan menambalnya dengan tebakan.



Dicatat 28 Agustus 2026 saat menyelaraskan test dengan perubahan ini.

**Lokasi barunya:** aksi `pay_down_payment` di **View PO Product / View PO Material**, bukan lagi form di dalam modal Approve & Generate PO pada halaman Finance Approval. Ini lurus dengan akuntansi: DP dibayar saat order, dan PO adalah dokumen order itu sendiri. `PayableResource` juga menerima pembayaran dengan bentuk aksi yang sama untuk pelunasan hutang.

**Yang selamat tanpa disentuh sama sekali: pencatatan DP ke buku kas.** `recordCashOutflow()` dipasang sebagai **model event** pada `SupplierPayment::created`, bukan dipanggil manual di halaman pembuatnya. Ketika form DP dipindah ke tiga halaman yang sama sekali berbeda, pencatatan kas ikut otomatis tanpa satu baris pun ditambahkan. **Ini alasan konkret kenapa aturan lintas-dokumen sebaiknya hidup di model, bukan di halaman** — halaman berpindah, model tidak.

**Bedanya dengan versi lama yang perlu diketahui:**

| | Versi lama (Finance Approval) | Versi sekarang (View PO) |
|---|---|---|
| Nama field | `payment_amount` | `amount_input` |
| Pemformat | `RawJs::make('$money(...)')` | listener Alpine `Intl.NumberFormat("id-ID")` |
| Parser | `parseNumber()` | `(float) str_replace('.', '', $value)` |
| Batas atas | tagihan dari isi FORM | `$this->record->total_amount` milik PO |
| Batas bawah | tidak ada | wajib `> 0` |

Parser barunya lebih sederhana dan aman untuk nilai rupiah bulat, tetapi **tidak menangani desimal koma** seperti `parseNumber()`. Selama kolom itu hanya menerima digit (listener-nya membuang non-digit), keduanya setara. Kalau kelak kolom itu perlu menerima desimal, pindahkan ke `parseNumber()` — jangan tambal `str_replace` lagi.


Disepakati dan dikerjakan beberapa perbaikan terkait PO dan Uang Muka:
- **Tombol Hapus PO:** Sengaja ditambahkan di halaman *View Purchase Product* (berlaku juga untuk Material). **Aturan bisnis:** PO hanya boleh dihapus JIKA barang belum pernah diterima sama sekali (`goodsReceipts()->count() === 0`). Bila sudah ada barang masuk, PO terkunci demi integritas data. Jika PO dihapus, status Request terkaitnya akan dikembalikan ke `Pending Finance`.
- **Cetak PO & Tampilan DP:** Cetakan PO (`resources/views/print/po-*.blade.php`) dimodifikasi menggunakan CSS `white-space: nowrap` agar tata letaknya tidak berantakan/terpotong saat menampilkan teks DP. Juga ditambahkan baris **Ringkasan DP dan Sisa Tagihan** agar supplier tahu persis sisa pembayaran. Nama penandatangan (Reviewer) juga sudah dinamis.
- **Pemisah Ribuan pada Form Pembayaran:** Semua input nominal pembayaran (baik DP di PO maupun pelunasan di *PayableResource*) menggunakan pemisah ribuan gaya Indonesia (`number_format` & Alpine `x-mask`). Nilai akhirnya dikonversi menggunakan logika `str_replace` / `parseNumber()` sebelum divalidasi dan disimpan untuk mencegah nilai terpotong.
- **Bilingual & Lokalisasi (UI Finance):** Semua string statis (awalnya di-*hardcode* bahasa Indonesia) di tombol, tabel Relation Manager, dan form pembayaran sudah dikembalikan ke praktik standar yaitu dibungkus dengan `__()` memakai *key* bahasa Inggris (contoh: `__('Pay Down Payment')`), lalu terjemahannya didaftarkan di `lang/id.json`. Praktik *hardcoding* langsung dengan bahasa Indonesia di kode PHP **tidak disarankan** karena melanggar uji *NavigationTerminologyTest* dan menyulitkan lokalisasi di masa depan.

### Perbaikan Alur Goods Receipt & UI Sidebar (Agustus 2026)

- **Modal Pilihan Tindakan Lanjutan di GR:** Sebelumnya, menyimpan header *Goods Receipt Product* hanya menahan *user* di halaman "parkir" (Input). Sekarang, ketika tombol *Save* diklik dan berhasil, sistem akan memunculkan sebuah **Modal Pilihan** yang memberi 3 jalur: Mulai *Scan* Barcode, Mulai *Labeling* Manual, atau Nanti Saja (Kembali ke Daftar).
- **Tujuan Tombol Back (Scan & Labeling):** Tombol *Back* di halaman *Scan* dan *Labeling* GR diubah arahnya ke halaman **Daftar Index GR**, BUKAN kembali ke halaman Input (agar tidak membingungkan/terjebak *loop*).
- **Bug Sidebar yang Persisten (Global Minimize):** Halaman *Scan* (GR, Stock Take, Tally) sebelumnya menggunakan baris Javascript `window.Alpine.store('sidebar').close()` untuk meminimize sidebar secara paksa. Hal ini menyebabkan Filament **menyimpan preferensi ini ke *localStorage***, sehingga sidebar akan terus mengecil di semua halaman aplikasi. **Solusi:** JS tersebut dihapus total. Sebagai gantinya, sidebar disembunyikan HANYA secara visual menggunakan CSS `display: none !important;` di masing-masing halaman *Scan*, sehingga preferensi global pengguna tidak terganggu.
- **Fitur Buka Kunci GR:** Ikon gembok di index GR dibuat dinamis. *Unlock* GR diperbolehkan HANYA JIKA hutang (*Payable*) yang terbentuk belum pernah dicicil/dibayar. Jika di-*unlock*, draft hutang tersebut akan otomatis dihapus. Jika sudah ada pembayaran, sistem akan melempar *Exception* penolakan.
- **Sistem Kunci GR Material:** Kolom `is_locked` ditambahkan ke `goods_receipt_materials`. *Payable* kini HANYA di-*generate* saat GR dikunci, bukan lagi saat disimpan (*Create*/*Edit*). Tombol *Delete* juga disembunyikan apabila GR Material sudah memiliki item data atau sudah dikunci, sama seperti logika di GR Product.

---

### Log Viewer DIPERTAHANKAN — ia satu-satunya jendela ke error yang ditelan

Owner sempat menganggapnya tidak berguna dan ingin dihapus (28 Agustus 2026). Diperiksa dulu di server, dan datanya justru sebaliknya.

`laravel.log` berisi **11 ERROR**, dan sebagian besar merekam bug yang Owner sendiri perbaiki sehari sebelumnya: `An attempt was made to evaluate a closure for [Filament\Forms\Component...]` (yang menghasilkan `6bc755b`) dan `Unable to find component: [...RelationManager...]` (yang menghasilkan `db233a9`). Alatnya bekerja; yang tidak terjadi adalah ada yang membukanya.

**Alasan yang lebih menentukan: aplikasi ini SENGAJA menelan sebagian error.** `TaskNotifier` dibungkus `try/catch` supaya kegagalan notifikasi tidak pernah menggagalkan penyimpanan dokumen — itu keputusan yang benar dan tetap dipertahankan. Konsekuensinya kegagalan push **tidak muncul di layar sama sekali**. Saat notifikasi tidak sampai ke ruby, satu-satunya bukti adalah satu baris `production.WARNING` di log itu. Menghapus log viewer membuat seluruh kelas kegagalan tersebut permanen tak terlihat, dan memaksa SSH tiap kali — mustahil dari HP.

**Keluhan Owner yang sebenarnya bukan "tidak berguna" melainkan "tidak tahu gunanya apa".** Nama menunya, "Log Viewer", memang tidak memberi tahu apa-apa. Diganti menjadi `System Error Log` / **Log Error Sistem**.

**Tautan pihak ketiga di dalamnya dimatikan** atas permintaan Owner — di aplikasi internal, tombol donasi ke pembuat paket membingungkan karena disangka bagian dari aplikasi:

- Tombol **"Buy me a coffee"** punya flag resmi: `config('log-viewer.show_support_link') => false`. Selesai dengan satu opsi.
- **Ikon GitHub** tidak punya opsi apa pun — hardcode di komponen Vue yang sudah terkompilasi ke `app.js`. Disembunyikan lewat CSS di view timpaan `resources/views/vendor/log-viewer/index.blade.php`, memakai selektor **atribut href** (bukan kelas) supaya tetap bekerja meski paketnya mengubah nama kelas.

**Perhatian saat menaikkan versi paket:** view timpaan itu salinan penuh, jadi perubahan view dari paket tidak ikut. Bandingkan dengan berkas aslinya setelah upgrade. Ada test yang menjaga view timpaannya masih dipakai — kalau terhapus, Laravel diam-diam kembali ke view bawaan dan ikonnya muncul lagi tanpa ada yang menyadarinya.

**Ditemukan saat mengerjakannya:** view timpaan yang sudah ada ternyata salinan versi paket yang **lebih tua** — ia memuat aset dengan path hardcode (`asset('vendor/log-viewer/app.css')`), bukan logika `$assetsPublished` + `mix()` yang dipakai paket sekarang. Disalin ulang dari paket terpasang supaya selaras. Asetnya sudah ter-publish di `public/vendor/log-viewer/` lengkap dengan `mix-manifest.json` di lokal maupun server, jadi jalur `mix()` bekerja. Ada test yang benar-benar me-render halamannya, bukan sekadar memeriksa isi berkas.


#### Permission ganda di seeder menimpa diam-diam

Ditemukan sambil memeriksa Log Viewer. `permissions.name` unique dan seeder memakai `updateOrCreate`, sehingga **entri kedua menimpa yang pertama tanpa error apa pun**.

`view_activity_logs` didaftarkan dua kali dengan `module_name` berbeda — `Activity Logs` dan `System` — dan yang belakangan menang. Akibatnya modul `Activity Logs` tidak pernah benar-benar ada, dan `System` hanya berisi permission duplikat itu. Empat permission `*_stock_takes` juga terdaftar dua kali, meski nilainya identik sehingga tidak berakibat apa-apa.

`no_permission_is_seeded_more_than_once` kini menjaganya. Gejalanya cuma satu modul hilang diam-diam dari form hak akses — jenis kesalahan yang tidak akan pernah ketahuan tanpa ada yang memeriksanya.

### Melihat dokumen ≠ menggerakkan uang

Ditanyakan Project Owner 30 Agustus 2026: modul Accounting hanya punya `view` dan `view_deleted`, padahal seharusnya ada hak khusus untuk membayar atau mencicil. Diperiksa, dan kekhawatirannya benar — bahkan lebih luas.

**Keempat aksi yang memindahkan uang tidak satu pun memeriksa hak akses:**

| Halaman | Aksi | Penjagaan lama |
|---|---|---|
| `ViewPayable` | bayar/cicil utang supplier | hanya `balance > 0` |
| `ViewPurchaseProduct` | DP di PO Beef | tidak ada |
| `ViewPurchaseMaterial` | DP di PO Material | tidak ada |
| `ReceivePayment` | terima pembayaran piutang | tidak ada |

Artinya siapa pun yang diberi hak **melihat** sebuah PO atau utang otomatis bisa **mengeluarkan uang perusahaan**.

**Yang paling menyesatkan:** `ViewPurchaseProduct` memang punya satu `hasPermission`, tetapi itu untuk tombol **Print** — bukan untuk pembayarannya. Sekilas halamannya tampak sudah dijaga. Saat memeriksa penjagaan, jangan berhenti pada "ada `hasPermission`" — periksa ia menjaga aksi yang mana.

Empat permission baru: `pay_payables`, `pay_purchase_products`, `pay_purchase_materials`, `receive_receivables`.

**`ReceivePayment` dijaga di tingkat HALAMAN**, bukan cuma tombolnya — rutenya bisa dicapai dengan mengetik URL. Pelajaran yang sama dengan halaman keputusan Request.

**Penjagaan polanya yang terpenting:** `MoneyActionPermissionTest` memindai **seluruh** halaman Filament, dan halaman mana pun yang membuat `SupplierPayment` atau `Payment` wajib menyebut sebuah permission di berkas yang sama. Menjaga empat halaman yang sudah diketahui saja tidak cukup — yang berikutnya akan lolos dengan cara yang persis sama.

Ditemukan sekalian: tombolnya memakai kunci berbahasa Indonesia (`Terima Pembayaran`) yang lolos dari daftar kata pada ratchet bahasa — bukti bahwa heuristik kata memang tidak menangkap semuanya. Sudah dipindahkan ke kunci Inggris.

### Nama grup navigasi hidup di TIGA tempat — dijaga test, bukan diingat

Ditemukan 30 Agustus 2026 saat Owner melaporkan tab ACCOUNTING tidak muncul di form hak akses, lalu bertanya: *"ini bikin pusing, kalau menu berubah lagi yang lain harus diubah lagi — best practice-nya gimana?"*

Pertanyaan yang tepat, karena nama grup memang hidup di tiga tempat yang saling bebas:

1. `navigationGroups()` di `AdminPanelProvider` — urutan resmi di sidebar
2. `getNavigationGroup()` tiap Resource — penempatan sebenarnya
3. `Permission::moduleGroups()` — tab di form hak akses

**Tidak ada apa pun di framework yang memaksa ketiganya cocok.** Filament menerima begitu saja Resource yang menunjuk grup tak terdaftar: menunya tetap tampil, hanya kehilangan posisi urutannya. Tidak ada error, tidak ada peringatan.

Itulah yang terjadi: empat Resource (`BankAccount`, `Payable`, `Receivable`, `FinancialLoss`) memakai `ACCOUNTING` sementara panel hanya mendeklarasikan `FINANCE`, dan peta permission menaruh keempatnya di `FINANCE`. Sidebar menampilkan "Akuntansi", form hak akses menampilkan "Keuangan".

**Jawaban atas pertanyaannya: jangan mengandalkan pemeriksaan ulang di akhir — buat penyimpangannya GAGAL SEKETIKA.** `NavigationGroupConsistencyTest` memastikan setiap grup yang dipakai Resource terdaftar di panel, setiap grup di peta permission benar-benar ada, dan modul keuangan berada di grup yang sama dengan Resource-nya. Mengganti nama grup kini langsung menggagalkan test dengan pesan yang menyebut apa yang harus ikut diubah.

Pemeriksaan menyeluruh di akhir hanya menemukan yang terpikir untuk dicari; penjaga otomatis menemukannya pada commit yang merusaknya. Dua bug DP pekan ini — rantai putus saat form pindah, dan uang muka hilang saat GR dibuka — dua-duanya lolos berhari-hari justru karena mengandalkan pemeriksaan manual.

**Sisi Inggris label grup juga dibereskan:** `PRODUCTION`, `FINANCE`, `ACCOUNTING` di `en.json` nilainya masih kunci mentah (huruf besar semua) sehingga berteriak di antara tetangganya yang Title Case.

### Form hak akses User dikelompokkan ke tab mengikuti sidebar

Keputusan Project Owner, 28 Agustus 2026.

Sebelumnya form Create/Edit User menumpuk **46 seksi modul** secara vertikal. Masalahnya bukan sekadar tidak nyaman: memilih satu per satu dari 46 seksi itu melelahkan, sehingga lebih gampang mencentang semuanya — dan begitulah akun uji `rafi` dan `coba` berakhir dengan **181 permission**. **Form yang menyulitkan pemberian hak secara selektif akan melahirkan pemberian hak yang serampangan.** Merapikan formnya sekaligus memperbaiki disiplin hak akses.

Sekarang 46 modul dikelompokkan ke **12 tab yang urutannya sama persis dengan grup sidebar**. Kesamaan urutan itu disengaja: admin yang memberi hak sedang membayangkan menu apa yang nanti dilihat pengguna, jadi susunan yang sama membuat hasilnya bisa ditebak tanpa mencoba dulu.

Petanya ada di `Permission::moduleGroups()` — ditaruh di model, bukan di form, karena itu pengetahuan domain tentang permission dan bukan urusan tata letak.

**Modul yang belum dipetakan sengaja TIDAK dibuang.** Ia tetap tampil di tab cadangan `LAINNYA`. Kalau dibuang, haknya tidak bisa diberikan sama sekali dan tidak ada yang menyadarinya — persis jenis kegagalan senyap yang paling mahal. Ada test yang memastikan seluruh modul yang di-seed sudah terpeta, jadi modul baru yang lupa didaftarkan langsung gagal, bukan diam-diam terdampar di tab cadangan.

**Tab bawaan Filament tidak terbaca di HP.** `nav.fi-tabs` memakai satu baris ber-`overflow-x-auto`. Dengan 12 tab, di layar HP hanya 2-3 yang terlihat — dan **tab yang sedang aktif bisa berada di luar layar**, sehingga pengguna tidak tahu sedang membuka bagian yang mana. Ditambahkan CSS di `AdminPanelProvider` agar strip tab **membungkus ke beberapa baris** di bawah 1024px. Sengaja dibatasi pada `.fi-fo-tabs` (tab di dalam form), bukan seluruh tab aplikasi, supaya halaman lain yang belum diperiksa tidak ikut berubah.

Gejalanya **tidak terlihat sama sekali di desktop**, jadi gampang hilang tanpa ada yang menyadarinya — karena itu ada test yang menjaganya.

**Yang wajib diperiksa saat mengubah form ini:** penyimpanan hak akses membaca kunci `permissions_*` dari `$this->form->getRawState()`. `Tabs` dan `Section` adalah komponen **tata letak** — keduanya tidak menyarangkan state, jadi kuncinya tetap datar di tingkat atas. Ada test yang menyimpan hak dari **dua tab berbeda** sekaligus untuk membuktikannya, karena kalau salah, gejalanya menyesatkan: form tampak berhasil disimpan tapi centangnya hilang.

### Policy ditemukan lewat nama MODEL, bukan nama Resource

Ditemukan 28 Agustus 2026 saat Owner melaporkan menu Sales dan Accounting terlihat terbuka untuk semua.

**Sebagian besar laporannya ternyata bukan bug.** Diverifikasi dengan me-render navigasi sungguhan: pengguna tanpa permission melihat menu **kosong**, dan `ruby` (12 permission) hanya melihat grup Permintaan. Yang membuatnya tampak terbuka adalah akun uji `rafi` dan `coba` yang memang punya **181 permission** — praktis seluruhnya.

**Tapi ada dua yang benar-benar bocor.** `PriceListResource` dan `ReceivableResource` sama-sama memakai `$model = CustomerGroup::class`. Laravel menemukan Policy lewat **nama model**, jadi keduanya jatuh ke `CustomerGroupPolicy` — `PriceListPolicy` dan `ReceivablePolicy` **tidak pernah dipanggil sama sekali** dan selama ini kode mati. Akibatnya siapa pun yang punya `view_customer_groups` ikut melihat menu Price List dan seluruh data piutang.

Terbukti pada `ahkmad`, yang diberi hak Master Data tapi ikut melihat kedua menu itu tanpa punya `view_price_lists` maupun `view_receivables`.

**Aturannya sekarang:** sebuah Resource yang **menumpang model milik modul lain** wajib mendeklarasikan `canViewAny()` dan `shouldRegisterNavigation()` sendiri. Selama nama Resource sejalan dengan modelnya (`MaterialResource` → `Material` → `MaterialPolicy`), Policy otomatis memang tepat sasaran dan tidak perlu ditimpa.

Ada tujuh Resource yang namanya tidak cocok dengan modelnya, dan kini **ketujuhnya** punya gerbang sendiri. `ResourceAccessGateTest` menjaga polanya, bukan cuma dua yang kemarin bocor — Resource baru yang menumpang model milik modul lain akan langsung gagal.

**Pelajarannya:** membuat Policy tidak ada gunanya bila Laravel tidak pernah menemukannya. Saat sebuah Resource memakai model milik modul lain, `canViewAny()` di Resource adalah satu-satunya penjagaan yang benar-benar berlaku.

## 3. Jebakan yang sudah pernah menggigit

### Pemisah ribuan di dalam Repeater: BISA, asal listenernya di luar baris

Aturan lama di `project.md` menyiratkan pemformatan hidup mustahil di dalam Repeater. **Itu keliru** — yang terlarang hanya caranya, bukan tujuannya.

`RawJs::make('$money(...)')` memasang Alpine `x-mask` pada **setiap input di dalam baris**. Itulah yang tersangkut saat baris dihapus.

Cara yang benar, dan sudah lama dipakai `SalesOrderResource` tanpa masalah: **satu listener `x-on:input` pada `Section` pembungkus**, di luar baris Repeater, yang memformat berdasarkan CSS class lewat event delegation. Alpine tidak pernah menempel ke elemen baris, jadi tidak ada yang perlu di-teardown dan bug zombie tidak pernah terjadi.

Dua hal yang wajib ikut, kalau tidak justru menimbulkan bug baru:

1. **Lepas `->numeric()`** dari field yang diformat. Itu membuat `<input type="number">`, dan browser **menolak** pemisah ribuan di dalamnya sehingga fieldnya tampil kosong. Ganti dengan `->extraInputAttributes(['inputmode' => 'numeric'])`.
2. **Parse nilai sebelum disimpan.** PHP membaca `"250.000"` sebagai `250.0`, jadi harga 250 ribu menyusut jadi 250 **tanpa error apa pun**. Di Request Beef ada empat halaman yang menyimpan item — Create, Edit, Review, ApproveFinance — dan keempatnya wajib memakai `parseNumber()`.

Sudah diverifikasi langsung di browser: mengetik `250000` menjadi `250.000` per ketikan, dan menghapus baris tidak menyisakan baris zombie.

**Request Material sempat tidak memakai pola ini sama sekali** — ditemukan 26 Agustus 2026 saat Owner mengujinya. `qty` dan `price` masih `->numeric()` polos (bahkan `->numeric()` tertulis dua kali berturut-turut, sisa salin-tempel dari Product), tanpa listener apa pun. Disamakan persis dengan Product.

**Jebakan yang nyaris terulang saat membenahinya:** menambahkan mask TANPA membenahi titik simpannya lebih berbahaya daripada tidak menambahkannya sama sekali. Selama field itu `->numeric()`, keempat halaman penyimpan (Create, Edit, Review, ApproveFinance) aman menulis `$item['qty'] ?? 0` mentah — browser tidak akan pernah mengirim string ber-pemisah ribuan. Begitu mask dipasang, browser mulai mengirim `"15.000"`, dan tanpa `parseNumber()` di titik simpannya, nilai itu tersimpan menyusut jadi `15` tanpa error apa pun. **Kedua sisi — mask di form dan `parseNumber()` di titik simpan — wajib berubah bersamaan, tidak boleh salah satu duluan.** Sudah diverifikasi test-nya gagal saat `parseNumber()` dilepas dari salah satu dari keempat halaman itu.

### Bug baris "zombie" di Repeater

`RawJs::make('$money(...)')` **di dalam `Repeater`** memicu bug Livewire Morphdom: baris terhapus di sisi server, tapi elemen HTML-nya tertahan proses teardown AlpineJS sehingga menyisakan baris kosong yang tidak bisa dihilangkan di browser. Di dalam Repeater cukup `->numeric()`. Di form biasa, mask aman dipakai.

### Migrasi bersintaks MySQL mematikan seluruh test suite

`phpunit.xml` memakai SQLite `:memory:`. Dua migrasi pernah memakai `CREATE OR REPLACE VIEW` yang khusus MySQL, dan SQLite tersedak di kata `OR`. Akibatnya **setiap** test ber-`RefreshDatabase` mati di tahap migrasi: 73 gagal, 2 lolos. Satu masalah menjatuhkan semuanya.

Solusinya `DROP VIEW IF EXISTS` + `CREATE VIEW`, yang didukung kedua driver. **Selalu tulis migrasi dengan sintaks lintas-driver.**

### Test hijau bukan jaminan fitur jalan

Beberapa test lolos padahal fiturnya rusak, karena test-nya **menirukan** logika alih-alih memanggil aksi yang sebenarnya. Contoh paling mahal: `it_processes_tukar_faktur_and_updates_due_date` melakukan `$invoice->update(['status' => 'Sudah TF', ...])` sendiri, sehingga yang teruji hook model — bukan aksi Tukar Faktur yang dipakai pengguna. Aksi aslinya ternyata tidak pernah menetapkan jatuh tempo selama berbulan-bulan.

**Untuk fitur yang dipicu dari UI, panggil aksinya sungguhan** lewat `callTableAction()` atau `callAction()`.

### `assertNotified()` menguras notifikasi

Helper Filament itu memakai `session()->pull()`, sehingga **hanya panggilan pertama yang melihat isinya**. Untuk memeriksa beberapa notifikasi sekaligus, baca `session('filament.notifications')` langsung.

### Error 419 / Page Expired

Jangan mencampur `localhost` dengan `127.0.0.1` dalam satu sesi. Samakan dengan `APP_URL`.

---

## 4. Cara Project Owner ingin bekerja

- **Owner mengarahkan, implementor mengeksekusi.** Kutipan langsung: *"biar tugas saya hanya mengarahkan"*. Jangan menyodorkan langkah manual yang bisa dikerjakan sendiri — kerjakan, lalu laporkan hasilnya.
- **Alur wajib:** Implementation Plan (Bahasa Indonesia) → persetujuan Owner → coding di branch → test → PR → merge → verifikasi di server.
- **Persetujuan atas rencana bukan persetujuan atas hasil.** Tetap test sebelum merge.
- **Jangan jadi yes-man.** Owner secara eksplisit meminta keberatan disampaikan bila ada pendekatan yang lebih baik.
- **`project.md` bukan dogma.** Kutipan: *"jika ada aturan yang lebih baik dari project.md mending pake aturan lebih baik saja"*. Tapi sebutkan penyimpangannya, jangan diam-diam.
- **Diksi diserahkan ke implementor.** Pilih sendiri label/status yang paling relevan, lalu sebutkan pilihannya.
- **Cerita Owner soal alur bisnis itu berharga.** Bug Tukar Faktur ditemukan justru karena Owner menceritakan alur yang seharusnya — bukan dari membaca kode, karena test-nya hijau.

### Akses server uji coba

Owner memberi akses SSH penuh ke server uji coba (bukan produksi):

```
# Perintah dikirim langsung, MULAI OTOMATIS di public_html coba (tidak perlu cd). Shell interaktif ditolak.
# Alias lama (`ssh -p 65002 ...`, `ssh swm-legacy`) ditolak untuk sesi ini; akses dipersempit ke folder coba (IT Lead, disetujui Owner, 6 November 2026).
ssh -tt coba-hosting '<perintah>'
```

#### WAJIB pakai `-tt`. Tanpa itu SSH tampak "rusak" padahal tidak.

Ditemukan 30 Agustus 2026, setelah sempat salah didiagnosa dan membuat Owner menjalankan deploy manual berkali-kali.

Server **menolak eksekusi perintah tanpa PTY**. Gejalanya sangat menyesatkan karena semua lapisan awal berhasil:

| Lapisan | Hasil |
|---|---|
| TCP + handshake SSH | sehat |
| Autentikasi publickey | sehat — `Authenticated using publickey` |
| Kanal sesi terbuka | sehat |
| `ssh -N` (tanpa shell) | bertahan penuh, transport normal |
| Begitu perintah dieksekusi | **`Connection reset by peer` seketika** |

Karena `Connection reset by peer` muncul berulang di banyak percobaan beruntun, gejalanya **mirip sekali dengan IP yang kena rate-limit** — dan sempat disimpulkan begitu. Itu keliru. Perbaikannya cuma satu flag: `-tt` (memaksa alokasi PTY).

**Cara mendiagnosa ulang bila terulang**, berurutan dari yang paling murah:

1. `ssh -v ...` — kalau muncul `Authenticated using publickey`, autentikasi bukan masalahnya.
2. `timeout 20 ssh -N ...` — kalau bertahan sampai timeout (exit 124), transport sehat dan masalahnya ada di eksekusi shell.
3. `ssh -tt ... 'echo ok'` — kalau ini berhasil, penyebabnya memang PTY.

**Pelajarannya:** jangan menyimpulkan "diblokir" dari gejala berulang. Turunkan satu per satu lapisannya; di sini transport, autentikasi, dan kanal sesi semuanya sehat, dan yang rusak cuma satu lapis paling atas.

**Catatan praktis dengan `-tt`:** keluaran membawa kode warna ANSI dan akhiran baris CRLF. Untuk keluaran yang perlu dibaca mesin, tambahkan `TERM=dumb` di sisi remote dan saring dengan `sed 's/\x1b\[[0-9;?]*[a-zA-Z]//g'`.

Boleh dipakai untuk diagnosa dan perbaikan. Tetap konfirmasi sebelum aksi destruktif yang tidak bisa dibalik, meski itu data dummy — menyiapkan ulang data uji itu merepotkan.

#### Perintah git di server WAJIB `--no-pager`

Ditemukan 30 Agustus 2026, dan gejalanya menghabiskan tujuh belas menit Owner
tanpa satu pun tanda apa yang terjadi.

`git log` di server membuka pager. Dengan `-tt` ada PTY, jadi pager merasa
punya terminal dan menunggu tombol RETURN yang tidak akan pernah datang.
Sesinya menggantung selamanya: tidak ada error, tidak ada keluaran, tidak ada
timeout. Yang terlihat di sisi Owner cuma indikator "running tools" yang terus
berjalan -- dan karena kebetulan sedang membahas test yang lambat, wajar saja
ia disangka test yang belum selesai.

Aturannya: **setiap perintah git di sisi remote memakai `git --no-pager`**.
Berlaku juga untuk perintah lain yang bisa memanggil pager.

**Pelajaran yang lebih umum:** perintah yang menggantung lebih buruk daripada
perintah yang gagal. Yang gagal memberi tahu; yang menggantung menyamar
sebagai pekerjaan yang sedang berjalan. Bila sebuah perintah remote tidak
mengembalikan apa pun dalam waktu yang wajar, curigai pager atau prompt lebih
dulu, jangan menunggu.

#### Auto-deploy Hostinger ternyata MASIH aktif

Dicatat 30 Agustus 2026, mengoreksi keyakinan yang selama ini dipakai.

Sebelum sempat `git pull`, server sudah berada di commit yang baru saja
di-push. `git reflog` di server cuma berisi dua baris -- `clone: from
https://github.com/asepidung/swmrf.git` lalu `checkout` ke commit itu -- dan
reponya `grafted` (shallow). Jadi Hostinger **meng-clone ulang seluruh repo**
tiap kali `main` berubah, bukan `git pull`.

Yang dimatikan Owner adalah auto-deploy dari GitHub Actions; yang bawaan
Hostinger ternyata masih hidup.

**Konsekuensi praktis, dan ini bagian yang penting:** clone ulang itu **tidak
menjalankan `migrate` dan tidak membersihkan cache**. Jadi kode memang sampai
sendiri, tetapi migrasi dan cache tetap tanggung jawab implementor. Merge yang
tidak diikuti langkah itu menghasilkan server yang kodenya baru tetapi
perilakunya lama -- persis jenis kegagalan senyap yang berulang di proyek ini.

**Dulu ada aturan "jangan `git pull` manual" di sini. Aturan itu DICABUT
6 September 2026 atas keputusan Owner: "gak usah auto clone lu aja manual pake
ssh".**

**17 September 2026: auto-deploy bawaan Hostinger DIMATIKAN Owner.** Gejala
yang menuntunnya: tiap kali `main` berubah, server sudah berada di commit itu
sebelum implementor `git pull`, dan HEAD-nya lepas dari `main` (detached).
Sekarang satu-satunya jalan kode sampai ke server adalah `git pull` manual
lewat SSH, diikuti `migrate --force` dan pembangunan ulang cache. Kalau
suatu saat server kembali "sudah ter-pull duluan", berarti ada yang
menyalakannya lagi -- periksa panel Hostinger, jangan menebak.

Alasan aturan lamanya nyata dan tetap perlu diketahui: percobaan pertama gagal
dengan `fatal: not a git repository` karena menabrak clone ulang yang sedang
berjalan -- `.git` sedang diganti saat itu juga. Tetapi menunggu klon otomatis
punya biayanya sendiri, dan biayanya justru muncul di saat yang paling buruk:
deploy berhenti setengah jalan sambil menunggu sesuatu yang tidak bisa
dipastikan kapan datangnya, dan yang menunggu mudah mengira pekerjaannya sudah
selesai. Itu sudah terjadi pada #344 -- `migrate` dijalankan di commit lama dan
menjawab "Nothing to migrate", jawaban yang terlihat persis seperti berhasil.

Sekarang: `git pull` sendiri, langsung setelah merge. Kalau ia menabrak clone
ulang yang kebetulan sedang berjalan, gejalanya jelas (`fatal: not a git
repository`) dan jalan keluarnya cuma mengulang -- kegagalan yang berteriak,
bukan yang menyamar.

### Test lambat itu I/O, bukan test-nya

Diukur 30 Agustus 2026 setelah Owner menegur bahwa menghapus satu widget pun
memakan waktu terlalu lama. Teguran itu tepat, dan angkanya membenarkannya.

| Perintah | Waktu |
|---|---|
| Suite penuh -- dilaporkan PHPUnit | 43 detik |
| Suite penuh -- wall clock sebenarnya | **7 menit 26 detik** |
| `--filter` satu test, run dingin | 2 menit 37 detik |
| `--filter` satu test, run kedua | 1,4 detik |
| `php artisan test tests/Feature/NamaTest.php` | 1,7 detik |
| Suite penuh setelah Defender dikecualikan | **1 menit 41 detik** |

Dua hal yang terbaca dari tabel itu:

**Angka PHPUnit menyembunyikan hampir seluruh waktu tunggu.** Ia melaporkan 43
detik untuk sesuatu yang sebenarnya memakan 7 menit 26 detik. Karena itu
laporan durasi PHPUnit **tidak boleh dipakai** untuk menilai apakah test terasa
lambat -- pakai wall clock.

**Baris ketiga dan keempat adalah buktinya:** perintah yang sama persis, 2m37s
saat dingin dan 1,4 detik saat diulang. Kodenya identik; yang berubah cuma
cache filesystem. Itu tanda pemindaian antivirus atas `vendor/`, bukan test
yang berat.

Perbaikannya di luar repo: `Add-MpPreference -ExclusionPath` untuk folder
proyek dan folder PHP, plus `-ExclusionProcess` untuk `php.exe`. Dijalankan
Owner sendiri karena butuh hak admin. Hasilnya 7m26s menjadi 1m41s, 270 test
tetap lolos. **Kalau kelak test terasa lambat lagi di mesin lain, periksa ini
lebih dulu sebelum menyalahkan test-nya.**

`--parallel` (paratest) sengaja **tidak** diambil: sisa 100 detik itu murni
eksekusi test, dan sehari-hari kita menjalankan satu berkas yang cuma 1,7
detik. Menambah dependensi dan risiko test rewel saat paralel tidak sepadan
untuk sekarang.


---

### Uang: saldo diturunkan dari mutasi, TIDAK disimpan di master data

Keputusan Project Owner, 31 Agustus 2026, dengan analogi yang menentukan bentuknya: *"kalo product atau beef kita punya stock, harusnya uang pun ada bisa ditelusuri ada dimana"*, dan *"jangan menyimpan saldo atau stock di master data"*.

Sejajarannya begini:

| | Posisi sekarang | Kartu mutasi | Koreksi |
|---|---|---|---|
| Barang | `beef_stocks` | `beef_stock_movements` | Stock Opname |
| Uang | dihitung dari mutasi | `bank_transactions` (Buku Kas) | Penyesuaian Kas |

**Kolom `bank_accounts.balance` DIHAPUS**, bukan sekadar tidak dipakai lagi. Selama ia ada, seseorang akan menulisinya lagi. Dulu kolom itu di-increment dan di-decrement tiap ada pembayaran, sehingga ada **dua angka yang sama-sama mengaku benar**: kolomnya, dan jumlah baris buku kas. Selama keduanya cocok tidak ada yang terasa; begitu berbeda, tidak ada cara menentukan mana yang salah tanpa memeriksa satu per satu.

Aman dilakukan: `bank_accounts` tabel sistem baru, tidak dipakai sistem lama, dan nilainya memang sudah persis sama dengan jumlah mutasinya (diverifikasi di server sebelum dihapus: selisih nol di ketiga rekening).

**Konsekuensi yang paling berharga:** pembayaran kini menggeser saldo semata-mata karena menambah baris di buku kas. Tidak ada lagi kode terpisah yang mengurangi sebuah kolom, jadi **jalur pembayaran baru mana pun otomatis benar dan tidak bisa lupa**. Saldo dibaca lewat `BankAccount::currentBalance()`; untuk tabel pakai `withSum` supaya tidak satu query per baris.

#### Saldo awal SEKALI; koreksi berikutnya adalah Penyesuaian

Sebelum ini tidak ada cara memasukkan uang ke sistem sama sekali -- uang hanya bisa keluar, sehingga saldo di server minus di dua rekening. Ibarat kartu stok rapi yang tidak pernah punya penerimaan barang pertama.

| | Saldo Awal | Penyesuaian Kas |
|---|---|---|
| Berapa kali | sekali per rekening | berkali-kali |
| Maksudnya | titik mulai pembukuan | koreksi selisih dengan rekening koran |
| Alasan | opsional | **wajib** |
| Arah | masuk | masuk atau keluar |
| Padanan di barang | penerimaan pertama | Stock Opname |
| Permission | `set_opening_balance` | `adjust_cash_balance` |

Keduanya tersimpan sebagai baris `bank_transactions` dengan `reference_type` `opening_balance` / `adjustment`.

**Aturan penguncian, dan kesalahan yang sempat dibuat.** Percobaan pertama mengunci saldo awal begitu rekening punya mutasi. Itu salah: yang berbahaya bukan MEMBUAT saldo awal belakangan, melainkan MENGGESER titik awal yang sudah jadi dasar perhitungan. Padahal membuatnya belakangan justru kondisi normal proyek ini -- sistem ini refactor dari aplikasi lama, hutang dan piutang sudah berjalan, jadi pembukuan memang dimulai dari tengah dengan tanggal mundur ke cut-off. Akibatnya dua rekening di server tidak bisa diberi saldo awal sama sekali.

Aturan yang berlaku: boleh diset kapan pun selama **belum pernah diset**; sesudahnya masih boleh diperbaiki sampai ada mutasi lain menumpuk di atasnya; setelah itu terkunci permanen dan koreksi lewat Penyesuaian.

**Alasan penyesuaian wajib diisi** dan ikut tersimpan di keterangan barisnya. Itu yang membedakan koreksi dari menulis ulang angka diam-diam: selisih tanpa alasan tidak bisa diperiksa siapa pun nanti, dan justru itulah yang paling sering perlu ditelusuri ulang.

#### Buku Kas read-only, dan kenapa tanpa saldo berjalan

`CashBookResource` sengaja read-only: tiap barisnya adalah JEJAK dari dokumen lain. Membolehkan orang mengetik baris kas langsung akan memutus hubungan itu dan membuat buku kas berbeda dari dokumen yang melahirkannya, tanpa ada yang bisa menunjukkan mana yang benar.

Namanya "Buku Kas", bukan "Bank Transactions", karena tabelnya juga menampung akun KAS tunai.

**Tidak ada kolom saldo berjalan.** Tabel ini tidak menyimpan saldo per baris, jadi saldo berjalan harus diakumulasi dari awal -- dan begitu difilter tanggal (yang wajib untuk modul transaksional), angkanya salah karena baris sebelum rentang tidak ikut terhitung. Saldo yang salah lebih berbahaya daripada tidak ada saldo. Kalau kelak dibutuhkan, jawabannya menyimpan saldo per baris saat transaksinya dibuat, bukan menambal kolom.

#### Penjaga aksi uang kini mencakup BankTransaction

Karena saldo diturunkan dari buku kas, siapa pun yang bisa menulis baris di sana bisa **menciptakan uang**, bukan sekadar mencatat perpindahannya. `MoneyActionPermissionTest` menolak halaman mana pun yang membuat `BankTransaction` tanpa memeriksa hak akses.

#### Peta "uang ada di mana"

Ditanyakan Owner. Kondisinya per 31 Agustus 2026:

| Uangnya di mana | Tabel | Status |
|---|---|---|
| Kas dan rekening bank | `bank_transactions` | ada, ada layarnya |
| Di tangan customer (piutang) | `receivables` / invoice | ada, ada layarnya |
| Di tangan supplier (DP belum terpakai) | `supplier_payments` (`amount` - `allocated_amount`) | datanya ada, **belum ada layarnya** |
| Kewajiban ke supplier | `payables` | ada, ada layarnya |
| Berbentuk barang | `beef_stocks`, `material_stocks` | qty ada; nilai rupiahnya belum diperiksa |

DP menggantung sengaja **belum** dibuatkan layar (keputusan Owner, tidak mendesak). Kalau kelak dibuat: DP yang menggantung tidak pernah menimbulkan error -- PO batal atau barang datang kurang membuat sisanya tercatat selamanya tanpa ada yang menagih.

### Permission BARU dikirim lewat MIGRASI, bukan `db:seed`

Ditemukan 30 Agustus 2026 saat hendak mengirim `view_cash_book` ke server.

`DatabaseSeeder` menyetel ulang password akun superuser menjadi `1234` **tanpa syarat** setiap kali dijalankan. Menjalankannya di server hidup akan melempar pemiliknya ke alur penggantian password.

Karena deploy sudah menjalankan `migrate --force`, permission baru dikirim lewat migrasi kecil ber-`updateOrInsert` (aman diulang, didukung MySQL maupun SQLite). Tetap didaftarkan juga di `DatabaseSeeder` untuk lingkungan yang dibangun dari nol.

### Kelas warna Tailwind tidak menghasilkan CSS

Ditemukan 30 Agustus 2026 dari gejala sepele: tombol "Damaged Label" tampil polos tanpa warna.

Filament hanya menyertakan kelas utilitas yang dipakai kode Filament **sendiri**, dan proyek ini tidak mengompilasi tema Filament kustom. Jadi `bg-warning-500`, `text-success-700`, `divide-y`, dan `bg-gradient-to-r` tidak menghasilkan CSS apa pun.

Kegagalannya tidak pernah terasa sebagai kegagalan: elemennya tetap ada, tetap bisa diklik, hanya tidak berwarna -- dan garis pemisah tabel hilang tanpa ada yang menyadarinya. Setelah dipindai betul-betul: **75 kelas di 14 berkas**.

**Kenapa bukan tema Filament kustom**, meski itu jawaban yang lebih rapi: ia butuh `npm run build`, sementara server **tidak punya node** dan `public/build` tidak masuk repo. Artinya setiap perubahan tampilan jadi bergantung pada langkah build yang bisa terlupakan, dan lupa build berarti perubahan tidak sampai TANPA GEJALA APA PUN.

Yang dipakai: Filament sudah menyuntikkan variabel warnanya (`--warning-500` dan seterusnya) ke setiap halaman panel, jadi kelas yang kurang cukup didefinisikan sekali di `resources/views/filament/admin/missing-color-utilities.blade.php` memakai variabel itu -- ikut palet dan tema gelap, tanpa kompilasi. `MissingColorUtilitiesTest` memindai ulang seluruh blade, jadi kelas baru yang tidak tercakup langsung gagal.

**Kalau kelak ingin memakai kelas warna baru:** tambahkan di berkas itu, atau pakai komponen Filament (`<x-filament::button color="warning">`) yang sudah punya CSS-nya sendiri.

### Jebakan: test hak akses dengan user `programmer` tidak menguji apa pun

`User::hasPermission()` mengembalikan `true` untuk peran `programmer` tanpa memeriksa apa pun. Sebuah test yang memakai user seperti itu untuk memastikan sebuah aksi terjaga akan **selalu lulus** -- yang diujinya cuma "superuser bisa melakukan segalanya".

Terjadi 31 Agustus 2026 saat menulis test permission Penyesuaian Kas. Test hak akses wajib memakai user berperan `employee`.

### Nama relasi salah menyamar jadi teks yang wajar

Tiga bug 30 Agustus 2026 dengan bentuk yang sama, semuanya dilaporkan Owner dari layar aplikasi -- tidak satu pun menimbulkan error:

| Tempat | Salahnya | Tampilnya |
|---|---|---|
| Cetak PO Product | `$item->Beef->name`, relasinya `product()` | kolom nama produk selalu `-` |
| Cetak PO Product | `$record->approvedBy->name`, di model ini namanya `approver()` | penandatangan selalu "FINANCE" |
| View PO Product/Material | `TextInput::make('relasi.kolom')` | field selalu kosong |

Dua yang pertama disamarkan operator `??`, yang mengubah null menjadi tampilan masuk akal. **Fallback berupa kata yang terbaca sebagai data menyembunyikan kerusakan** -- 'FINANCE' terbaca seperti format yang disengaja. Fallback sekarang `-`.

Yang ketiga bentuknya berbeda dan layak diingat sendiri: **halaman View mengisi form dari `attributesToArray()`, yang hanya memuat kolom tabel tanpa relasi**, jadi field bernama jalur relasi TIDAK PERNAH terisi. Ada di sembilan tempat pada lima Resource. Pakai nama datar plus `->formatStateUsing(fn ($record) => data_get($record, 'relasi.kolom'))`. Dijaga `no_form_field_is_named_after_a_relation_path`.

### navigationSort kembar = urutan yang tidak dipilih siapa pun

Beef Stock terdampar di posisi ketiga cluster bukan karena ada yang memilihnya, melainkan karena ia dan BeefStockAging sama-sama bernilai 3 sehingga urutannya diputuskan tie-break. Test-nya menolak nilai kembar, bukan sekadar memeriksa posisi -- kalau cuma posisi yang dijaga, penyebabnya bisa kembali lewat halaman baru yang menyalin nilai tetangganya.

## 5. Status Saat Ini

- **Test suite: 268 lolos, 0 gagal** (1361 assertion, diverifikasi 30 Agustus 2026). Sebelumnya praktis mati total. Jaga tetap hijau.
- **Modul yang benar-benar belum ada:** QC/QA Monitoring Produksi; Killing Lost dan Lost Cost; serta laporan Fast Moving Products, Sales Report, dan Stock Gudang. (UI Warehouse dan Grade **sudah ada** sejak 24 Agustus 2026 — lihat bagian di bawah.) Status lengkap ada di `checklist_modul.md` (file lokal, tidak masuk repo).

### Modul Keuangan (ACCOUNTING) diparkir sementara

Disepakati pada 28 Agustus 2026. Prioritas utama saat ini adalah mematangkan **alur operasional fisik barang** (mulai dari Request, PO, Goods Receipt, Stok, hingga Delivery).

- Masalah pencatatan keuangan yang kompleks (buku besar, jurnal berpasangan lengkap) ditunda pengerjaannya.
- **Resource yang sempat dimatikan kini SUDAH DIAKTIFKAN kembali:** `BankAccountResource`, `PayableResource`, dan `ReceivableResource` sudah dimunculkan (`canAccess` false dihapus) dan disatukan di dalam grup navigasi `ACCOUNTING` beserta `FinancialLossResource`.
- Meskipun menu-menu tersebut sudah bisa diakses, pengerjaan lebih jauh untuk melengkapi alur mutasi dan penjurnalan diparkir sementara. Biarkan modul ini bertindak sebagai penerima data pasif dari alur operasional (misalnya hutang yang lahir otomatis dari penerimaan barang, atau catatan DP yang tercatat lewat halaman PO).

### Financial Loss baru menampung satu jenis kerugian

`FinancialLoss` hanya ditulis dari satu tempat: `CattleWeighing::financialLoss()` dengan `transaction_type = 'Cattle Weighing'` (susut timbang ulang sapi). Filter di `FinancialLossResource` pun cuma punya satu opsi, dengan komentar *"More can be added here later"*.

Karena `canCreate()` mengembalikan `false` dan tidak ada halaman Create, jenis kerugian lain — Killing Lost dan Lost Cost — **tidak bisa masuk sama sekali, bahkan secara manual**. Modul ini praktis baru separuh jalan meski di checklist lama tertulis selesai.

### Warehouse dan Grade: sudah punya UI, dan ID grade dikunci

**Sudah dibereskan.** Keduanya kini punya Resource sendiri di grup MASTER DATA, lengkap dengan permission, Policy, activity log, dan export Excel.

Hal terpenting yang harus dijaga: **id pada tabel `grades` dikunci dan tidak boleh berubah.** Digit grade pada barcode 26 karakter mengacu langsung ke id itu, sehingga menukar urutannya membuat seluruh barcode lama salah arti. Seeder menetapkannya secara eksplisit:

| id | Grade |
|---|---|
| 1 | CHILL |
| 2 | FROZEN |
| 3 | A |
| 4 | B |
| 5 | R |

Sebelumnya blok seeder ini dikomentari dengan alasan "to avoid ID conflicts during data migration", dan karena tidak ada UI-nya, `migrate:fresh` akan menghasilkan **nol grade tanpa cara memulihkannya dari aplikasi** — aplikasi jadi buntu karena setiap `BeefStock`, `TallyItem`, dan `BoningItem` wajib punya `grade_id`. Ada test yang mengunci id ini (`MasterDataGradeWarehouseTest`); kalau test itu gagal, jangan diperbaiki dengan mengubah ekspektasinya.

### Catatan lama: Warehouse dan Grade tidak punya UI

Keduanya master data yang dipakai hampir di seluruh transaksi (setiap baris stok punya `warehouse_id` dan `grade_id`), tapi tidak ada Resource untuk mengelolanya. Warehouse hanya di-*seed* dua baris (`JONGGOL`, `PERUM`), sedangkan blok seeder Grade masih dikomentari. Menambah gudang atau grade baru saat ini harus lewat database langsung.
### Halaman cetak masih bergantung pada CDN (ditunda)

Aset panel Filament sudah lokal, dan **Tailwind tidak lewat CDN** — satu-satunya jejak "tailwindcss.com" cuma komentar di dalam CSS terkompilasi yang di-*inline* ke `welcome.blade.php`, halaman bawaan Laravel yang tidak dipakai.

Yang benar-benar memuat dari CDN semuanya ada di `resources/views/print/`:

| Pustaka | Dipakai di | Jumlah view |
|---|---|---|
| JsBarcode (jsdelivr) | Label barcode: beef stock, boning, GR product, repack, sales return, stock take, tally | 7 |
| Bootstrap 4.6.2 (jsdelivr) | Print invoice dan sales order | 3 |
| Font Awesome 5.15.4 (cdnjs) | Print invoice dan sales order | 2 |

**JsBarcode yang berisiko.** Bila jsdelivr tidak terjangkau, **label barcode tercetak kosong** — dan gejalanya menyesatkan karena halamannya tetap terbuka normal, hanya barcode-nya yang hilang. Di lantai produksi yang sedang menimbang dan melabeli daging, itu menghentikan pekerjaan.

Perbaikannya sepele: unduh pustakanya ke `public/js` dan `public/css`, lalu ganti tautannya jadi lokal. **Ditunda atas keputusan Owner** — dicatat supaya tidak hilang.

- **Utang teknis yang diketahui:** kolom skalar `invoices.charge` sudah mati — digantikan repeater relasi `additionalCharges` — tetapi masih diekspor `InvoiceExporter`, sehingga kolom itu selalu bernilai nol di hasil ekspor.
- **Langkah berikutnya:** menyisir setiap modul satu per satu untuk pengecekan dan perbaikan.

### Alur menyisir modul

Disepakati 23 Agustus 2026. **Project Owner yang menentukan modul mana digarap, satu per satu** — jangan memilih sendiri urutannya.

Pembagian tugas per modul:

| Siapa | Mengerjakan apa |
|---|---|
| Implementor | Menyisir kode dan **menulis test otomatis** untuk alur yang belum tercakup |
| Project Owner | **Memverifikasi langsung di browser** |

Langkah untuk tiap modul:

1. Baca `docs/modules/<modul>.md` lebih dulu.
2. Telusuri Resource, Pages, Model, dan Policy terkait.
3. Periksa kepatuhan terhadap standar wajib di `project.md` — silent date filter, export Excel/PDF, clickable rows, permission, activity log, aturan Repeater, pola konkurensi.
4. **Tulis test otomatis** untuk alur yang belum terjaga. Untuk fitur yang dipicu dari UI, panggil aksinya sungguhan lewat `callTableAction()` atau `callAction()`, jangan menirukan logikanya — lihat jebakan "test hijau bukan jaminan fitur jalan" di atas.
5. Laporkan temuan ke Owner, lalu Owner memverifikasi perilakunya di browser.

Alasan pembagian ini: bug Tukar Faktur membuktikan membaca kode saja tidak cukup, sementara Owner memang perlu membuka aplikasinya sendiri untuk menyegarkan ingatan terhadap alur bisnis. Keduanya saling menutupi titik buta.

---

## 6. Serah Terima — posisi per 30 Agustus 2026

Ditulis di akhir sesi panjang, supaya sesi berikutnya tidak perlu menggali ulang.

### Modul yang SUDAH disisir

Daftar ini WAJIB diperbarui tiap kali sebuah modul selesai disisir. Tanpa
itu, sesi berikutnya akan memeriksa ulang modul yang sudah bersih dan
membuang waktu Project Owner.

| Modul | Kapan | Catatan |
|---|---|---|
| Master Data | 24 Agu 2026 | unique index identitas |
| Request Beef | 26 Agu 2026 | harga, notifikasi, uang muka |
| Request Material | 26 Agu 2026 | disamakan dengan Request Beef |
| PO Beef | 30 Agu 2026 | jahitan ke Payable |
| PO Material | 30 Agu 2026 | jahitan ke Payable |
| GR Beef | 30 Agu 2026 | buka-kunci, pelepasan uang muka |
| GR Material | 30 Agu 2026 | sistem kunci |
| Payable | 31 Agu 2026 | kategori pembelian, pengingat jatuh tempo |
| Bank Account / Buku Kas | 31 Agu 2026 | saldo turunan, saldo awal, penyesuaian |
| PO Cattle | 31 Agu 2026 | penomoran, subtotal semu, ekspor |
| Cattle Receiving | 31 Agu 2026 | eartag unik, hutang otomatis, batas berat |
| Cattle Weighing | 31 Agu 2026 | berat 0 = kerugian penuh, ekspor |
| Carcass | 31 Agu 2026 | total vs bobot sapi, selisih belahan |
| Boning | 31 Agu 2026 | penomoran dari count, pH, ikon gembok |
| Repack | 31 Agu 2026 | neraca bahan vs hasil, warna terbalik |
| Price List + Customer | 31 Agu 2026 | tawaran price list untuk grup baru |
| Sales Order (harga & diskon) | 31 Agu 2026 | diskon persen tanpa penjaga, log debug |
| Diskon pelanggan | 31 Agu 2026 | 2% Lion DC pindah dari cocok-nama ke data |
| Tally (halaman pindai) | 1 Sep 2026 | relabel POD, tata letak pemindai |
| Delivery Order | 1 Sep 2026 | ringkasan total, berat diterima, daftar tolakan |
| Delivery Plan | 1 Sep 2026 | jadwal hilang di akhir hari kirim |
| Dashboard (notifikasi) | 1 Sep 2026 | seragam, bilingual, GR belum dikunci |
| Hutang (kompensasi) | 1 Sep 2026 | potongan total, saldo satu rumus |
| Mutation | 5 Sep 2026 | nomor mutasi bisa dobel, mutasi kosong bisa dikirim |
| Stock Take | 5 Sep 2026 (#283) | hapus stok tanpa izin, gudang beku nyangkut, penomoran barcode, umur simpan |
| Sales Return | 4 Sep 2026 | izin approve/unlock dipisah, alur retur lintas-pengiriman dirombak, snapshot harga -- penyisiran paling dalam sejauh ini |
| Invoice | 3 Sep 2026 | rumus tagihan disatukan ke `InvoiceTotals`; susulan 7 Sep (weight/qty salah parse) |
| Carcass | 31 Agu 2026 + koreksi 4-5 Sep | rendemen karkas &amp; offal sempat hilang saat ditulis ulang, sudah dipulihkan |
| QC / QC Report | 6-8 Sep 2026, direstrukturisasi 8 Sep | modul pendamping baru (Carcass, Boning, GR Beef, Tally, Repack, Sales Return, Stock Take); belum ada `docs/modules/qc.md` |
| Fleet (Driver/Vehicle) | 8-12 Sep 2026, ditinjau 13 Sep | baru, lahir bersama restrukturisasi Delivery Plan; belum ada `docs/modules/fleet.md` |
| Financial Loss | 6-7 Sep 2026 + 13 Sep (susut Repack) | lihat §"Menunggu HPP" di `tertunda.md` untuk sisa nilai rupiahnya |
| Activity Log | 14 Sep 2026 (#390) | silent date filter ternyata tidak diam, N+1 query subject/causer |
| Beef Stock (Aging) | 15 Sep 2026 (#392) | docblock basi, barcode aging bocor tanpa mask, Policy kode mati dihapus |
| User &amp; Warehouse | 15 Sep 2026 (#394) | menu User tersembunyi untuk siapa pun yang login, audit log sinkron izin, dropdown gudang nonaktif |
| Receivable | 15 Sep 2026 (#397, #402) | `$money()` keluar dari Repeater deductions (akar baris hantu), lockForUpdate saat terima pembayaran, ekspor Excel/PDF |
| Material Stock Take | 15 Sep 2026 (#400) | izin halaman Input Stock, silent date filter, cetakan baca kolom salah, route print tanpa izin |
| Material Stock cluster | 15 Sep 2026 (#403) | LogsActivity di MaterialFinding, silent date filter, badge warna dibetulkan |
| User (form Edit) | 15 Sep 2026 (#404) | cegah eskalasi izin lewat form Edit User, izin `manage_user_permissions` dipisah dari `edit_users` |
| Customers cluster | 15 Sep 2026 (#406) | konsolidasi 13 izin baru (customers/groups/segments/receivables), hapus dibungkus MasterDataDeletion |
| Grade &amp; Supplier | 15 Sep 2026 (#408) | Delete dibungkus MasterDataDeletion, Supplier ditolak jika masih dipakai |
| BankAccount | 15 Sep 2026 (#410) | otorisasi aksi saldo diperketat, race saldo awal dikunci |
| Delivery Order | 15 Sep 2026 (#415) | otorisasi Approve DO dan penguncian disisir susulan |
| Invoice | 15 Sep 2026 (#416) | otorisasi, lock saldo, dan ForceDelete crash mentah ditambal |
| Payable | 15 Sep 2026 (#417) | race kondisi ganda Pay/Compensation ditutup + otorisasi |
| Stock Take | 15 Sep 2026 (#418) | penguncian dan kelengkapan data disisir susulan |
| Tally | 15 Sep 2026 (#424) | penguncian unscan susulan, izin aksi scan (sebelumnya `view_tallies` cukup untuk memakai stok lewat scan) |
| Boning | 15 Sep 2026 (#425) | izin Labeling, penguncian, dan rendemen karkas partial disisir |
| Mutation | 15 Sep 2026 (#426) | penguncian tujuan susulan dan izin unscan |
| Repack | 15 Sep 2026 (#427) | penguncian model, izin akses halaman, dan barcode ganda |
| Sales Order | 15 Sep 2026 (#428) | tombol Print, ForceDelete ramah, item tidak boleh kosong |
| Sistemik (~50 Policy) | 17 Sep 2026 (#433) | `deleteAny`/`forceDeleteAny`/`restoreAny` (bulk delete tabel) sebelumnya tidak dijaga izin apa pun di seluruh Resource |
| Stock Take (daging) | 17 Sep 2026 (#429) | `canAccess()` ScanStockTake ditambal, TOCTOU finish vs scan ditutup |
| Carcass | 17 Sep 2026 (#434) | `save()` ditolak di server, bulk delete ramah, cegah sapi tercatat dobel |
| GR Beef | 17 Sep 2026 (#430) | izin scan/label/lock, kunci barcode, tolak stok tanpa harga |
| GR Material | 17 Sep 2026 (#431) | izin create, baris terkunci tak bisa diedit, nomor terkunci |
| Material Stock Take | 17 Sep 2026 (#432, #437) | input hitung butuh `edit_material_stock_takes`, `applyToStock()` idempoten, Complete hanya dari REVIEW + aksi "Minta Hitung Ulang" |
| Purchasing (PO Material/Product) | 17 Sep 2026, batch 4 (#444) | uang muka tidak boleh melebihi sisa tagihan |
| Material/Product Requisition | 17 Sep 2026, batch 4 (#445) | terkunci begitu lewat tahap Requested |
| Cattle Weighing &amp; Receiving | 17 Sep 2026, batch 5 (#446) | terkunci setelah tahap berikutnya |
| **Material Usage** | 17 Sep 2026, batch 5 (#447) | `MaterialUsageHeaderPolicy` baru -- sebelumnya TANPA Policy sama sekali, Filament meloloskan siapa pun yang login |
| Master Data (kategori/satuan Material &amp; Product) | 17 Sep 2026, batch 6 (#448) | hapus kategori/satuan tidak lagi ikut menghapus produk/materialnya diam-diam (FK cascade -&gt; restrict) |
| Route print/export (`routes/web.php`) | 17 Sep 2026, batch 7 (#449) | 20 dari 30 route cetak/ekspor sebelumnya tanpa izin sama sekali, terbuka lewat tebak ID |
| **Plan Sales Return** (modul baru) + rombak Sales Return | 19 Sep 2026, issue #451 (#461-#465) | retur dipecah plan (klaim, sales) + fisik (gudang); kredit ikut klaim per produk bukan fisik; sales-return.label/.pdf (sisa batch 7) akhirnya ditutup; lihat `docs/modules/sales-return.md` |
| **Expense** (modul baru) | 20 Sep 2026, issue #453 (#467-#470) | pengeluaran kas kecil (advance/kasbon &amp; reimburse) TANPA approval; kontrolnya keterlihatan (tab "Open Advances") + siapa-memberi-ke-siapa tercatat, bukan persetujuan; setiap pergerakan kas adalah `BankTransaction`; lihat `docs/modules/expenses.md` |
| **Costing / Mesin HPP** (modul baru) | 20 Sep 2026, issue #480 (#481-#484) | HPP per lot boning lewat metode Relative Sales Value (`k = biaya beli / total nilai jual`); margin% sama untuk SETIAP produk (keterbatasan metode, bukan bug); susut kirim &amp; timbang sapi tetap terbenam di dalam HPP, `financial_losses`-nya sengaja Rp 0 selamanya; rendemen karkas (`Carcass::yieldPercent()`) pindah pembagi dari timbang ulang ke berat terima, `hasUnweighedCattle()` dihapus; lihat `docs/modules/costing.md` dan `.agents/hpp.md` §16 |
| **HPP tahap 2: nilai per barcode, repack, laporan** | 11 Okt 2026, issue #522 (#523-#526 + dokumentasi) | tabel `barcode_costs` (satu baris per barcode; NULL = belum bernilai, tidak pernah nol) diisi saat costing dikunci -- mundur ke barcode yang sudah terjual/jadi bahan repack -- dan merambat ke relabel dan repack; GR = harga PO, retur/temuan = nilai sendiri atau rata-rata produk di stok, stok awal = costing terkunci terakhir; valuasi repack (susut x rata-rata = Financial Loss rupiah, sisa biaya menurut nilai jual acuan, contoh TL/CR/FQ lulus); layar Nilai Barcode + laporan Nilai Stok dan HPP Penjualan; izin baru `manage_barcode_costs` dan `view_cost_reports` (`tertunda.md` §G); lihat `.agents/hpp.md` §17 dan `docs/modules/costing.md` §12 |
| **Batch barang, relabel, opname, Found Item** | 5 Okt 2026, issue #497 | batch = nomor dokumen induk produksi, disimpan sebagai KOLOM `batch_no` (barcode tetap 28 digit); relabel Tally membawa origin ASLI + `tally_items.original_barcode`; `BarcodeSequence` melihat semua tabel barcode; nomor opname `ST#26001`; catatan Found Item wajib; kolom search topbar dimatikan; lihat `.agents/barcode-berat.md` |

**Diperbarui 20 September 2026** (baris di atas sempat berhenti di 13 Sep;
jangan percaya paragraf ini tanpa mengecek tanggalnya kalau membaca versi
lama file ini). **Material Usage yang tadinya "belum pernah disisir sama
sekali" sudah disisir per #447** -- Policy-nya sekarang ada, meski BOM-nya
sendiri masih menunggu (lihat `tertunda.md` §B). **Modul resmi yang MASIH
BENAR-BENAR belum pernah disisir: tidak ada lagi** yang diketahui sampai
hari ini; kalau ada yang ditemukan, catat di sini. **Baru SEBAGIAN, jangan
dikira selesai:** Sales Order (baru bagian harga &amp; diskon plus tombol
Print/ForceDelete, mengikuti alur price list -- sisanya belum) dan Tally
(baru halaman pindainya plus penguncian unscan; halaman Draft, View, dan
cetaknya belum). Delivery Order disisir pada ringkasan, halaman Approve,
dan daftar tolakannya (urutan kolom index &amp; bug Detail List ditambal 7
Sep; otorisasi Approve DO ditambal susulan 15 Sep #415).

### Pelajaran yang berulang, sapuan 14-17 September 2026 (#390-#449)

Empat pola yang muncul lagi dan lagi di hampir setiap PR susulan ini,
dicatat sekali di sini supaya sesi berikutnya tidak perlu menemukannya
ulang dari nol tiap kali menyisir modul baru.

**1. `visible()`/`hidden()` (tombol) bukan `authorize()` (aksi).**
Menyembunyikan tombol tidak menutup alamatnya. Pola yang ditemukan
berulang: sebuah aksi/tombol sudah `->visible(fn () => ...->hasPermission(...))`,
kelihatan aman dari layar, tetapi metode Livewire/aksi di baliknya
(`lockGr()`, `saveGr()`, `processSave()`, metode scan `ScanTally`/
`ScanMutation`, dst) tidak punya `->authorize()` atau pemeriksaan
`hasPermission()` sendiri -- bisa dipanggil langsung lewat protokol wire
Livewire oleh siapa pun yang tombolnya kebetulan tersembunyi, bukan yang
benar-benar tidak berhak. Gejalanya selalu sama: aman kalau diuji lewat
klik di layar, jebol kalau diuji lewat pemanggilan method langsung.

**2. `Livewire::test()` bisa menyesatkan; verifikasi HTTP asli.**
`Livewire::test()->assertForbidden()` kadang lolos padahal `abort()` yang
sesungguhnya tidak pernah terjadi di jalur permintaan HTTP nyata -- dan
sebaliknya, sebuah gerbang bisa terlihat berjalan di `Livewire::test()`
padahal tidak pernah ditembus lewat request sungguhan sampai dicoba.
**Untuk Resource** (halaman `EditRecord`/`ListRecords`/dll bawaan
Filament): `canAccess()` HANYA kosmetik untuk nav, gerbang sesungguhnya
`authorizeAccess()` yang dipanggil di `mount()` -- verifikasi pakai
`$this->actingAs($user)->get(route(...))->assertForbidden()`, bukan
`Livewire::test()->canAccess()`. **Untuk Page** (`Filament\Pages\Page`
custom seperti `SalesReport`/`FastMovingProducts`): BEDA -- trait
`CanAuthorizeAccess` membuat Livewire memanggil
`mountCanAuthorizeAccess()`/`hydrateCanAuthorizeAccess()` secara otomatis
di SETIAP mount dan hydrate, jadi `canAccess()` Page sekaligus jadi
gerbang HTTP sungguhan, bukan cuma kosmetik nav seperti pada Resource.
Diverifikasi empiris lewat probe HTTP asli (susulan batch 7, 17 Sep):
pegawai tanpa izin memang menerima 403 sungguhan pada `SalesReport`/
`FastMovingProducts`, bukan cuma nav yang tersembunyi. **Jangan
menyamakan keduanya** -- yang benar untuk Resource belum tentu benar
untuk Page, dan sebaliknya.

**3. FK `cascadeOnDelete()` melewati event model Eloquent sepenuhnya.**
Guard `deleting()` di model, atau pembungkus `MasterDataDeletion::attempt()`
yang menerjemahkan galat SQL, TIDAK PERNAH tergigit kalau FK anaknya
sendiri masih `cascadeOnDelete()` -- penghapusan beranak terjadi di dalam
mesin basis data, bukan lewat Eloquent, dan tidak ada event apa pun yang
bisa menahannya. Ditemukan headline batch 6: menghapus kategori
material/produk yang masih dipakai "berhasil" tanpa Exception sambil diam-
diam menghapus PERMANEN material/produknya (keduanya tidak soft-delete).
**Kalau relasi itu semestinya tidak boleh dihapus selagi masih dipakai,
FK-nya sendiri harus `restrictOnDelete()`** -- guard di kode itu lapis
kedua, bukan pengganti lapis pertama di skema. SQLite dan MySQL juga
melempar kode error BERBEDA untuk pelanggaran FK restrict yang sama
(SQLSTATE 23000/error 1451 di MySQL, kode 19 di SQLite) -- migrasi FK
restrict harus diuji di MySQL sungguhan, bukan SQLite saja.

**4. Laravel Policy yang TIDAK TERDAFTAR meloloskan semua orang, diam-diam.**
Tanpa Policy terdaftar untuk sebuah model dan tanpa `Gate::before`,
`authorizeAccess()` bawaan Filament jatuh ke `Response::allow()` --
SIAPA PUN yang login, terlepas dari izin apa pun, bisa membuka halamannya
dan melakukan aksi sungguhan (batch 5: `MaterialUsageHeaderPolicy` tidak
ada sama sekali, siapa pun bisa memposting penyesuaian stok material
lewat "Create Manual Usage"). Ini FAIL-OPEN, bukan fail-closed -- kebalikan
dari asumsi wajar bahwa "tidak ada Policy" berarti "ditolak". `ResourceHasPolicyTest`
(dibuat #447) sekarang menyapu SELURUH Resource Admin + Cluster mencari
`Gate::getPolicyFor($model)` yang kosong, supaya kelalaian ini tidak
terulang untuk Resource baru.

**Sesi 1 September 2026 berhenti di sini.** Berikutnya **Delivery Order**,
lalu ingatkan Owner mengerjakan **plandev**. Tata letak halaman Scan Tally
ditutup dengan pembagian kolom 7:5; 8:4 sudah dicoba lebih dulu dan Owner
memilih 7:5.

**Catatan untuk sesi berikutnya:** dua hal di Repack sengaja ditinggalkan
dan sudah disepakati Owner -- ambang persen susut menunggu data pemakaian
beberapa minggu, dan penataan ulang tampilan halaman Input Bahan/Hasil
belum dikerjakan. Metode input Material Usage juga masih terbuka; lihat
bagian tersendiri di atas.

Satu temuan dari penyisiran Price List sengaja TIDAK dikerjakan karena
modulnya belum gilirannya:

- **pH masih memakai `->numeric()`** di GR Product labeling, Sales Return,
  Stock Take, dan Found Item Scanner. Owner sudah memutuskan pH tidak boleh
  bertombol panah saat modul Boning disisir; keputusan yang sama belum
  diterapkan di keempat tempat itu, dan pH ikut masuk ke barcode 26 karakter.

### Panel admin TIDAK memuat CSS hasil build aplikasi

`FilamentAsset::register` di `AppServiceProvider` sengaja dinonaktifkan, jadi
yang berlaku di panel hanya CSS bawaan Filament -- dan Filament hanya
menyertakan kelas yang **ia sendiri** pakai. Kelas Tailwind yang ditulis di
blade aplikasi **belum tentu ada wujudnya**, dan kegagalannya sepenuhnya
senyap: tidak ada error, elemennya sekadar tampil tanpa gaya.

**Contoh yang sudah menggigit dua kali di halaman Scan Tally:** `grid-cols-2`
yang polos TIDAK ADA di CSS Filament; yang ada hanya varian ber-breakpoint
seperti `md:grid-cols-2`. Menulis `<div class="grid grid-cols-2">`
menghasilkan grid tanpa definisi kolom, sehingga isinya menumpuk ke bawah.
Karena itu tata letak dua kolom di halaman itu ditulis sebagai **style
langsung**, bukan kelas -- dan penulis aslinya rupanya sudah menabrak hal yang
sama, karena kode lamanya juga memakai style langsung.

**Sebelum memakai kelas Tailwind di blade panel, pastikan ia benar-benar ada:**

```
grep -c "\.nama-kelas[^a-zA-Z0-9_-]" public/css/filament/filament/app.css
```

Perhatikan bahwa sebagian kelas memakai selektor gabungan (`space-y-6` menjadi
`.space-y-6>:not([hidden])~:not([hidden])`), jadi pencocokan yang terlalu ketat
bisa memberi hasil negatif palsu.

**Utang yang sudah diketahui, belum dikerjakan.** Pemindaian halaman Scan Tally
menemukan **22 dari 68 kelas** tidak menghasilkan CSS apa pun. Tujuh di
antaranya diperbaiki saat itu; enam belas sisanya sudah ada sejak sebelumnya --
antara lain `dark:bg-gray-900`, `dark:text-white`, `focus:ring-primary-500`,
`ring-gray-950/5`, bahkan `mb-1`. Halamannya tetap terlihat wajar karena
Filament sudah punya warna bawaan yang masuk akal untuk mode gelap, sehingga
tidak ada yang menyadarinya.

Memperbaikinya menyeluruh berarti menyentuh cara aset dimuat untuk **seluruh**
panel -- entah dengan mendaftarkan build Vite aplikasi, atau dengan memperluas
`missing-color-utilities.blade.php` menjadi berkas utilitas umum. Sudah
disepakati Owner sebagai pekerjaan tersendiri, bukan disisipkan sambil lalu.

### Penagihan berat: invoice memakai berat DO Receipt APA ADANYA

**Jangan memasang pembatas otomatis di invoice.** Pernah dipasang
(`min(diterima, PO)`) dan langsung dicabut lagi atas koreksi Owner.

Aturan pelanggan memang berbunyi: berat kurang ditagih sesuai yang diterima,
berat lebih ditagih sesuai PO. Tetapi **penyesuaiannya dikerjakan MANUSIA di
DO Receipt**, bukan oleh rumus di invoice.

Alurnya: barang datang 52 kg untuk PO 50 kg, petugas menurunkan angkanya
menjadi 50 di DO Receipt, dan selisih 2 kg tercatat sebagai Financial Loss
lewat perbandingan berat kirim lawan berat terima yang sudah ada di halaman
Approve.

Membatasinya otomatis merusak dua hal sekaligus: penyesuaian yang seharusnya
terlihat menjadi tersembunyi, dan kerugian 2 kg itu tidak pernah tercatat sama
sekali. Kodenya yang sekarang terlihat "salah" bila hanya dibaca sepintas --
karena itu alasannya ditulis di dalam `InvoiceResource` dan dikunci oleh
`InvoiceBillableWeightTest`.

### HPP belum ada, karena itu susut kirim tercatat Rp 0

`FinancialLoss` untuk susut kirim sengaja dicatat dengan `amount => 0.00`;
jumlah kilonya hanya ditulis di catatan.

Alasannya, disampaikan Owner: harga di Sales Order adalah **harga jual**,
bukan HPP, sehingga memakainya untuk menilai kerugian akan melebih-lebihkan
angkanya. Sistem ini belum punya cara menghitung HPP sama sekali; tempatnya
semestinya di modul Boning. **Sudah disepakati sebagai sesi tersendiri**,
jangan dikerjakan sambil lalu.

### Awalan nomor DO dan nomor resi punya satu rumah

Nomor resi diturunkan dari nomor DO dengan mengganti awalannya, supaya
keduanya mudah dipasangkan saat dilihat manusia. Kedua awalan ada di
`DeliveryOrder::NUMBER_PREFIX` dan `DeliveryOrder::RECEIPT_NUMBER_PREFIX`.

Dulu awalannya diketik ulang sebagai teks di halaman Approve. Kalau awalan di
model diubah dan salinan itu tertinggal, penggantian teksnya tidak menemukan
apa pun dan **nomor resi menjadi sama persis dengan nomor DO** -- tanpa error,
dan tanpa apa pun yang menahannya, karena index unique pada `receipt_number`
sudah dilepas pada migrasi 1 Juli 2026.

### Jadwal kirim hilang di AKHIR HARI KIRIM, bukan pada peristiwa dokumen

Delivery Plan adalah alat kerja petugas distribusi: jadwal muncul begitu
Sales Order dibuat, dan dibagikan H-1 sekitar pukul sepuluh malam.

Sebelum 1 September 2026 jadwalnya **tidak pernah hilang** -- daftarnya
memuat seluruh jadwal yang pernah dibuat sejak sistem berdiri.

Ketiga peristiwa dokumen ditolak Owner, masing-masing dengan alasannya:

| Penanda | Kenapa keliru |
|---|---|
| Surat jalan dibuat | Kadang dibuat sehari sebelum berangkat, jadi jadwalnya hilang padahal barangnya belum ke mana-mana |
| Resi penerimaan dibuat | Berarti sopir sudah pulang, jauh sesudah jadwalnya tidak relevan |
| Lewat dari hari kirim | Pengiriman sore hilang sejak pagi |

**Perhatikan:** status `on_delivery` pada Sales Order dipasang saat surat
jalan DIBUAT (`DeliveryOrder::created`), bukan saat truk berangkat. Jadi
status itu pun bukan penanda yang dicari, dan sistem ini memang tidak punya
penanda "truk berangkat".

**Aturan yang dipakai:** hari kirim itu sendiri. Sebuah jadwal berhenti
menjadi jadwal ketika harinya habis, sehingga pengiriman sore tetap terlihat
sepanjang hari itu.

**Ditambah satu klausa yang menutup lubangnya:** jadwal yang harinya sudah
lewat tetapi Sales Order-nya belum selesai TETAP ditampilkan, ditandai merah.
Tanpa itu, pengiriman yang tertunda lenyap diam-diam pada tengah malam justru
ketika ia paling perlu dilihat.

Ada di `DeliveryPlan::scopeStillRelevant()`, dipasang sebagai **saringan
bawaan** dan bukan batasan tetap pada `getEloquentQuery()` -- mematikan
saringannya mengembalikan riwayat lengkapnya.

### Kompensasi pemasok: potongan TOTAL, dan TIDAK menyentuh kerugian

Kejadian di lapangan: sapi datang dengan surat jalan 100 kg, harga 50.000, jadi
tagihan 5 juta. Ditimbang ulang hanya 90 kg -- susut 10 kg, tercatat rugi 500
ribu. Lalu purchasing komplen karena mutunya jelek: lemaknya terlalu banyak,
hasil dagingnya sedikit. Pemasok memberi kompensasi, dan hutangnya berkurang.

**Bentuknya potongan TOTAL, bukan potongan per kilo.** Keputusan Owner. Yang
sebenarnya dinegosiasikan memang angka bulat, dan menurunkannya menjadi harga
per kilo adalah ketelitian yang dikarang -- lagi pula itu memaksa menghitung
ulang setiap baris hutang, merambat ke dokumen yang mungkin sudah disetujui.

**Harga di Purchase Order TIDAK diubah.** PO adalah catatan kesepakatan.
Menurunkan harganya di belakang menghapus selisih antara yang disepakati dan
yang akhirnya dibayar. `payables.amount` tetap utuh:

```
balance = amount - compensation - paid_amount
```

**KOMPENSASI TIDAK PERNAH MENYENTUH KERUGIAN.** Ini keputusan yang paling
penting di sini, dan ia menggantikan rancangan sebelumnya.

Rancangan pertama membedakan kompensasi karena BERAT dan karena KUALITAS, dan
yang karena berat ikut mengurangi kerugian susut. Penjelasan Owner membatalkan
dasarnya: **komplainnya selalu soal mutu.** Pemasok tidak pernah mengganti
karena beratnya kurang; susut timbang adalah urusan lain yang sudah tercatat
sendiri, dan berat yang dicatat diterima tetap mengikuti surat jalan pemasok --
itu keputusan bisnis tersendiri.

Artinya pembedaan itu **membedakan sesuatu yang tidak dibedakan di lapangan**,
dan justru pembedaan itulah bagian yang berbahaya: salah memilih alasan
menghapus kerugian susut yang nyata, tanpa satu pun gejala. **Jangan dipasang
lagi.**

Susut 10 kg tetap tercatat 500 ribu karena beratnya memang tidak pernah sampai.
Kompensasi didapat karena hal lain. Gambaran utuhnya terbaca dari kedua angka
yang berdiri sendiri, dan menetralkannya lebih dulu justru menyembunyikan
dua-duanya.

Pertanyaan Owner "bagaimana kalau kompensasinya lebih besar daripada
kerugiannya" ikut hilang dengan sendirinya: tidak ada yang perlu dibatasi.
**Satu-satunya batas yang tersisa adalah sisa tagihan** -- kompensasi yang
melebihi itu berarti pemasok berhutang kepada kita, dan itu dokumen lain.

Alasannya tetap dicatat sebagai **keterangan bebas**, berguna untuk ditelusuri
tetapi tidak mengubah angka apa pun.

Haknya terpisah: `record_payable_compensations`. Mencatat kompensasi mengurangi
yang dibayar perusahaan -- itu keputusan uang, beda dari melihat daftar hutang
dan beda dari membayar.

**Belum ada cara membatalkan kompensasi.** Owner sudah diberi tahu; menunggu
pembahasan tersendiri.

### Pemetaan kolom Filament TIDAK simetris, dan itu merusak layar HP

**3 September 2026.** Owner mengirim tangkapan layar Create Invoice dari HP:
fieldnya mengerut jadi kotak-kotak sempit yang tidak bisa dibaca maupun diisi.

Sebabnya ada di Filament sendiri, dan halus:

```php
->columns(12)      // -> ['lg' => 12]      HANYA dari lg ke atas
->columnSpan(3)    // -> ['default' => 3]  SEMUA ukuran
```

`Grid::columns(int)` dipetakan ke breakpoint **lg**, sementara
`columnSpan(int)` dipetakan ke **default**. Jadi di layar sempit gridnya
menjadi satu kolom sementara isinya tetap meminta rentang tiga.

Dan CSS tidak mengabaikan permintaan itu: kolom eksplisitnya cuma satu, jadi
browser membuat kolom implisit untuk menampung rentangnya, dan kolom implisit
berukuran `auto` -- menyusut ke isinya. Itulah kotak-kotak sempit yang
berjajar di kiri pada tangkapan layar Owner.

**Aturannya: kalau `columns()` disebut per breakpoint, `columnSpan()` juga
harus.**

```php
->columns(['default' => 1, 'lg' => 12])
->columnSpan(['default' => 'full', 'lg' => 3])
```

Untuk menempatkan sesuatu di kanan, pakai `->columnStart(['lg' => 8])` --
BUKAN Placeholder kosong sebagai pengganjal. Di layar sempit pengganjal
seperti itu berubah menjadi baris kosong yang ikut memakan tempat.

Baris judul kolom palsu di atas repeater hanya masuk akal saat kolomnya
berjajar. Kelas `.swm-wide-only` di `missing-color-utilities.blade.php`
menyembunyikannya di bawah 1024px, ambang yang sama dengan lg milik Filament.

**MASIH TERBUKA di dua belas Resource lain**, dan SUDAH PERNAH DICOBA DISAPU
SEKALIGUS LALU DIBATALKAN. Baca bagian di bawah sebelum mencobanya lagi.

### Sapuan tata letak serentak DIBATALKAN, 3 September 2026

Sembilan belas berkas pernah dirapikan sekaligus lewat PR #204: seluruh
`columnSpan(N)` telanjang diubah menjadi `['default' => 'full', 'lg' => N]`,
lengkap dengan penjaga polanya. Semua test hijau, dan tidak ada satu pun
halaman yang pernah dilihat di layar sungguhan sebelum dirilis.

Owner memeriksa satu halaman -- **Create Request Material** -- dan hasilnya
**lebih berantakan daripada sebelumnya**. PR itu di-revert utuh.

**Pelajarannya bukan bahwa perbaikannya salah, melainkan bahwa bentuk
pekerjaannya salah.** Test bisa membuktikan rentangnya sudah per breakpoint;
tidak ada test yang bisa membuktikan halamannya enak dilihat. Tata letak hanya
bisa dinilai dengan mata, di layar sungguhan, satu halaman pada satu waktu.

Satu dugaan penyebabnya, karena ini ikut terbawa dalam sapuan yang sama:
sepuluh berkas menyembunyikan baris judul repeaternya dengan

```php
->extraAttributes(['class' => 'hidden md:grid'])
```

`md:grid` termasuk kelas yang **tidak ada CSS-nya** di panel ini -- lihat
bagian "Panel admin TIDAK memuat CSS hasil build aplikasi". Yang benar-benar
berlaku hanya `hidden`, dan tidak ada apa pun yang membatalkannya di layar
lebar. Artinya baris judul itu **tidak pernah tampil di ukuran layar mana
pun**, termasuk di layar lebar tempat ia dibutuhkan, sejak hari ia ditulis.

Memperbaikinya berarti **memunculkan baris judul yang belum pernah ada** di
sepuluh form sekaligus. Kalau lebar kolomnya tidak pas dengan isinya, hasilnya
justru lebih kacau daripada tidak ada judul sama sekali. Itu bug yang nyata dan
tetap perlu dibereskan -- tapi satu per satu, sambil dilihat.

**Cara mengerjakannya nanti:** ikut giliran modulnya. Saat sebuah modul
disisir, rapikan rentangnya, munculkan baris judulnya, lalu MINTA OWNER
MELIHATNYA sebelum lanjut. Persis cara Invoice dikerjakan, dan itu berhasil.

Kelas `.swm-wide-only` di `missing-color-utilities.blade.php` tetap ada dan
sudah dipakai Invoice; itu pengganti `hidden md:grid` yang benar.

**Halaman pemindai sengaja DILUAR semua ini.** Scan Tally, Scan GR Product,
Scan Mutation, dan Found Item Scanner memang menyembunyikan sidebar dan
dirancang untuk layar lebar dengan alat pemindai di tangan, bukan untuk HP.
Keputusan Owner: pastikan nyaman di layar lebar, layar kecil ditangani nanti
kalau memang perlu.

### Deposit yang tidak bisa dilihat sama saja dengan uang yang hilang

**4 September 2026.** Owner bertanya di mana deposit pelanggan bisa dilihat.
Jawabannya waktu itu: hanya di halaman Terima Pembayaran, dan hanya untuk grup
yang sedang dibuka.

Dua akibatnya, dan yang kedua jauh lebih buruk:

- tidak ada satu pun layar yang bisa menjawab **"pelanggan mana saja yang
  masih punya deposit"**;
- grup yang seluruh invoicenya SUDAH LUNAS **lenyap sama sekali** dari daftar
  piutang, karena daftarnya menyaring "punya invoice belum lunas" -- berikut
  uang perusahaan yang dipegang atas namanya.

Yang kedua itu bentuk kegagalan yang sama persis dengan yang diberantas
sepanjang hari: uang yang tidak punya tempat untuk terlihat.

Sekarang:

- **kolom Deposit di daftar piutang**, dihitung lewat dua subkueri agregat
  pada kueri tabelnya -- menambah grup tidak menambah kueri;
- **daftarnya ikut memuat grup yang tidak berutang tetapi menyimpan deposit**,
  lewat `EXISTS` pada pembayaran yang belum habis teralokasi;
- **kolom Deposit per pembayaran** di daftar pembayaran grup, supaya terlihat
  dari pembayaran MANA depositnya berasal.

Begitu depositnya habis DAN tagihannya lunas, grupnya baru boleh hilang dari
daftar. Ada test untuk ketiga keadaan itu.

### Lebih bayar menjadi DEPOSIT PELANGGAN

**4 September 2026, keputusan Project Owner** -- pertanyaan terakhir dari lima
yang lama menggantung. Kelebihan transfer dulu ditolak di pintu karena tidak
ada tempat menaruhnya, sehingga harus diurus di luar sistem.

Bentuknya mencerminkan uang muka pemasok yang sudah lebih dulu bekerja di sisi
pembelian: uang yang sudah benar-benar diterima, belum menempel ke tagihan
mana pun, menunggu invoice berikutnya.

**Bedanya satu, dan disengaja: depositnya DIHITUNG, bukan disimpan.** Sisi
pemasok menyimpannya di kolom `allocated_amount`; kolom semacam itu selalu
bisa melenceng dari baris alokasinya sendiri tanpa ada yang menyadarinya. Di
sini alokasinya yang menjadi satu-satunya kebenaran, jadi tidak ada kolom baru
sama sekali -- dan tidak ada migrasi.

**Deposit dipakai LEBIH DULU**, sebelum uang yang masuk hari ini. Itu membuat
deposit tidak menumpuk, dan membuat pertanyaan "kenapa pelanggan ini masih
punya deposit padahal tagihannya banyak" tidak pernah muncul.

**Alokasinya melekat pada pembayaran yang MEMBERI uangnya**, bukan pada
pembayaran yang kebetulan sedang dicatat. Itu yang membuat deposit terpakai
tetap bisa ditelusuri ke asalnya -- dan yang membuat membatalkan pembayaran
lama otomatis mengembalikan tagihan yang ditutupnya belakangan.

**Aturan keseimbangannya berubah bentuk**, dari "harus sama persis" menjadi
dua batas:

- alokasi tidak boleh MELEBIHI uang yang ada (termasuk deposit);
- alokasi tidak boleh KURANG dari potongannya. Potongan diberikan justru
  karena ada tagihan yang dianggap lunas tanpa uangnya masuk; potongan yang
  tidak menempel ke tagihan mana pun berarti uang hilang tanpa sebab.

**Pembayaran bernominal NOL kini sah, asal ada depositnya.** Melunasi tagihan
sepenuhnya dari deposit memang berbentuk begitu: tidak ada uang baru hari ini,
yang dipakai uang yang sudah lama diterima. Penjaga lama menolak semua
nominal nol dan sempat menutup jalur ini.

Buku kas tidak berubah perlakuannya: yang masuk tetap seluruh uang yang
diterima, potongannya tetap keluar. Deposit bukan peristiwa kas -- uangnya
sudah masuk sejak hari pembayarannya.

### Pembayaran pelanggan bisa DIBATALKAN -- membalik, bukan menghapus

**4 September 2026, keputusan Project Owner** -- jawaban atas pertanyaan
nomor 4 dari lima yang lama menggantung.

Sampai hari itu tidak ada jalan mundur sama sekali. Salah ketik nominal --
5.500.000 menjadi 55.000.000 -- hanya bisa diperbaiki lewat basis data
langsung.

**MENYUNTING SENGAJA TIDAK DIBUAT, dan Owner menyetujuinya.** Bukti terima
`PR#...` sudah dicetak dan diserahkan kepada pelanggan; kalau angkanya bisa
disunting diam-diam, kertas yang dipegang pelanggan dan catatan di sistem bisa
berbeda TANPA JEJAK bahwa pernah berbeda. Yang benar: batalkan lalu catat
ulang, supaya riwayatnya terbaca.

**Membatalkan berarti membalik LIMA hal**, dan melewatkan satu saja membuat
saldo bank atau piutang salah tanpa gejala:

1. alokasi ke tiap invoice -- `paid_amount` turun kembali;
2. sisa tagihan dan status invoice -- lewat `recalculate()`;
3. baris buku kas yang masuk -- dibalik dengan baris keluar;
4. baris buku kas potongannya -- dibalik dengan baris masuk;
5. pembayarannya sendiri -- DITANDAI batal, bukan dihapus.

**Baris buku kas aslinya TIDAK disentuh.** Menghapusnya membuat buku kas
berbohong tentang masa lalu; yang benar menambahkan lawannya, supaya keduanya
terbaca dan selisihnya nol.

Baris pembalik memakai penanda tersendiri, `Payment::CANCELLATION_REFERENCE` --
mengikuti pola `BankAccount::OPENING_BALANCE_REFERENCE`. Tanpa penanda itu
baris pembalik tidak bisa dibedakan dari baris aslinya, dan pembatalan
berikutnya akan ikut membalik baris pembaliknya sendiri.

**Nomor dokumennya tetap terpakai.** Nomor yang sudah terbit tidak boleh
dipakai ulang, dan penomoran kita memang sudah menghitung yang terhapus.

**Izinnya sendiri: `cancel_receivable_payments`**, tidak menumpang
`receive_receivables`. Mencatat uang masuk dan membatalkannya dua kewenangan
yang berbeda, dan biasanya orangnya juga berbeda.

**Penjaga hapus invoice ikut disesuaikan.** Alokasi milik pembayaran yang sudah
dibatalkan tidak lagi menahan penghapusan -- kalau ikut dihitung, satu kali
salah catat akan mengunci invoicenya selamanya walaupun pembayarannya sudah
dibalik.

**Jebakan yang sempat menghantam:** metode pembantu tidak boleh dinamai seperti
relasi. `bankTransactions()` yang mengembalikan Collection membuat Eloquent
melemparnya sebagai `LogicException` begitu diakses sebagai properti. Namanya
kini `cashBookLines()`.

**Setiap penjumlahan uang wajib lewat `Payment::scopeActive()`.** Yang
dibatalkan tetap ada -- itu inti dari membalik alih-alih menghapus -- jadi
tanpa penyaring itu ia ikut terhitung dan angkanya terlalu besar tanpa satu
pun gejala.

### Potongan akhirnya punya rumah: MASUK seluruh tagihan, KELUAR potongannya

**4 September 2026, keputusan Project Owner** -- jawaban atas pertanyaan
nomor 2 dari lima yang lama menggantung.

```
masuk   6.000.000   seluruh tagihan yang lunas
keluar    500.000   potongannya
─────────────────
saldo   5.500.000   sama dengan rekening sungguhan
```

**Usul pertamanya justru salah, dan sempat hampir dipakai:** mencatat MASUK
5,5 juta lalu KELUAR 500 ribu membuat saldonya 5 juta, padahal di bank ada 5,5
juta. Potongannya terhitung dua kali -- sekali karena tidak pernah masuk,
sekali lagi karena dicatat keluar. Saldo rekening di sistem ini memang
diturunkan dari `total masuk - total keluar`; lihat `BankAccount::currentBalance()`.

Ini menutup dua lubang sekaligus:

- **Potongan tidak lagi menguap.** Sebelumnya kas bertambah 5,5 juta, piutang
  berkurang 6 juta, dan 500 ribunya tidak ke mana-mana -- tidak ada laporan
  yang bisa menjawab "bulan ini biaya bank berapa, promo berapa". Sekarang
  tinggal menjumlahkan baris keluarnya per jenis.
- **Pembayaran yang SELURUHNYA potongan meninggalkan jejak.** Dulu baris buku
  kas hanya dibuat kalau uang riilnya lebih dari nol, jadi tagihan yang
  dilunasi penuh oleh promo lenyap dari piutang tanpa satu baris pun di buku
  kas.

**Harganya disepakati di muka:** rekening koran menampilkan SATU baris 5,5
juta sementara buku kas menampilkan DUA. Karena itu kedua barisnya membawa
NOMOR DOKUMEN YANG SAMA, supaya sekali lihat terbaca sebagai satu peristiwa
dan bukan dua transfer. Ada test yang menjaga itu.

Satu baris keluar PER POTONGAN, bukan satu baris gabungan -- jenisnya
berbeda-beda, dan justru per jenis itulah yang nanti ditanyakan.

### Potongan pembayaran punya JENIS, dan boleh menunjuk satu invoice

**4 September 2026.** Owner bertanya bagaimana potongan diperlakukan bila ada
tiga invoice -- 1jt, 3jt, 5jt -- dan pelanggan mentransfer 5.500.000 dengan
potongan.

Jawaban sistem waktu itu: potongan **larut ke kantong** uang yang membayar,
lalu dibagi tertua-dulu bersama uang riilnya. Untuk contoh itu 500 ribunya
mendarat di invoice 5jt -- tempat uangnya kebetulan habis.

**Untuk biaya bank itu benar; untuk promo tidak.**

| Jenis | Milik siapa | Perlakuan |
|---|---|---|
| Biaya admin bank | TRANSFERNYA | larut ke kantong -- pelanggan bermaksud bayar penuh, banknya memotong di jalan |
| Klaim promo | SATU INVOICE tertentu | menempel pada invoice itu |

Melarutkan promo membuat totalnya tetap benar tetapi **catatan invoice MANA
yang sebenarnya didiskon menjadi salah**, dan salahnya bergantung pada hal
yang sama sekali tidak relevan: di invoice mana uangnya kebetulan habis.

Sekarang tiap baris potongan punya:

- **`type`** -- Biaya Bank / Promo / Lainnya;
- **`invoice_id`** yang BOLEH KOSONG. Kosong adalah pernyataan, bukan
  kelalaian: "potongan ini milik transfernya".

`autoAllocate()` memasang potongan bertujuan lebih dulu ke invoicenya, baru
membagi sisa uangnya tertua-dulu. Penjaga keseimbangannya tidak berubah sama
sekali -- total alokasi tetap wajib sama dengan uang masuk ditambah SELURUH
potongan.

Ada penjaga tambahan: potongan bertujuan tidak boleh lebih besar daripada
tagihan invoice yang ditunjuknya. Kalau dibiarkan, kelebihannya diam-diam
menutup tagihan invoice LAIN -- persis kekacauan yang hendak dihindari dengan
menunjuknya.

**`type` baru DICATAT, belum dibukukan.** Ke akun mana biaya bank dan promo
mendarat masih pertanyaan terbuka -- lihat lima pertanyaan skema piutang.
Tanpa itu, potongan masih menguap dari pembukuan: kas bertambah 5,5jt, piutang
berkurang 6jt, dan 500 ribunya tidak ke mana-mana. Yang sudah berubah hanya
ini: sekarang datanya cukup untuk menjawabnya nanti.

### Alokasi pembayaran diisi sendiri, TERTUA DULU menurut TANGGAL INVOICE

**4 September 2026.** Owner bertanya untuk apa alokasi per invoice, dan apakah
memang harus ditempatkan manual.

**Alokasinya memang perlu ada.** Uang masuk dari GRUP, sementara yang punya
jatuh tempo, umur, dan status tukar faktur adalah INVOICE satu per satu. Kalau
pembayaran cuma mengurangi total utang grup tanpa menyebut invoicenya, kolom
"Sudah Jatuh Tempo" kehilangan artinya -- sistem tahu grup itu bersisa sekian,
tetapi tidak tahu dari invoice mana, jadi tidak tahu sudah lewat tempo atau
belum.

**Tetapi manualnya berlebihan.** Hampir selalu jawabannya sama: lunasi yang
paling lama menunggu, lalu turun sampai uangnya habis. Yang benar-benar butuh
keputusan manusia cuma kasus khusus -- pelanggan sedang komplain satu invoice,
atau menyebut sendiri invoice mana yang ia bayar.

Sekarang kotaknya terisi sendiri begitu nominal uang masuk atau potongannya
diisi. Ini **hanya mengisikan, bukan mengunci**: tiap kotak tetap bisa diubah,
dan penjaga keseimbangannya tidak berubah sama sekali.

**Urutannya dari TANGGAL INVOICE, bukan jatuh tempo.** Keputusan Owner, dan
bedanya nyata: invoice tukar faktur yang fakturnya belum ditukar **belum punya
jatuh tempo sama sekali**. Kalau diurutkan dari jatuh tempo ia tersingkir ke
belakang -- padahal justru dialah yang paling lama menunggu. Ada test khusus
untuk kasus itu.

Potongan ikut dihitung sebagai uang yang membayar, karena memang begitu:
tagihan yang dianggap lunas meski uangnya tidak pernah masuk.

### Baris hantu di repeater: nilai menggantung MEMBUAT ULANG baris yang sudah dihapus

**4 September 2026.** Owner menambah beberapa baris potongan di halaman
penerimaan pembayaran, menghapus semuanya, lalu menekan simpan -- dan SATU
baris muncul kembali lengkap dengan pesan kesalahan. Pembayarannya gagal
tersimpan.

Sebabnya di Livewire, bukan di kode kita. Nilai yang diketik dikirim dengan
penundaan (`wire:model` bawaan Filament). Kalau barisnya dihapus sebelum
nilainya sempat terkirim, nilai itu **menumpang permintaan berikutnya** -- dan
menulis properti bersarang ke kunci yang sudah tidak ada **MEMBUAT ULANG**
kuncinya.

Yang lahir kembali bukan barisnya yang utuh, melainkan satu field saja:

```
baris asli  : {"description": null, "amount": null}
baris hantu : {"amount": "5000"}
```

**Pembeda itulah yang dipakai untuk membuangnya**, dan ia aman: baris yang
benar-benar ditambahkan SELALU punya seluruh kunci skemanya sejak lahir.
Baris kosong tetapi utuh TIDAK dibuang -- itu baris yang sungguh ditambahkan
lalu tidak diisi, dan penggunanya berhak diberi tahu.

Diperbaiki dua lapis:

1. **Menghilangkan sebabnya** -- kedua field potongan kini `live(onBlur: true)`,
   jadi tidak ada nilai menggantung saat barisnya dihapus.
2. **Menjaring sisanya** -- `forgetGhostDeductionRows()` membuang baris yang
   tidak punya seluruh kunci skemanya, dijalankan sebelum validasi.

Lapis kedua tetap dipasang meski lapis pertama sudah menutup jalurnya, karena
yang dipertaruhkan uang: baris hantu yang lolos akan tercatat sebagai potongan
yang tidak pernah dimasukkan siapa pun.

**Waspadai pola yang sama di repeater lain.** Aplikasi ini penuh repeater, dan
sebabnya ada di Livewire -- bukan khusus halaman ini. Belum disapu; kerjakan
saat modulnya tiba gilirannya, dan periksa dengan mengetik-lalu-menghapus,
bukan dengan membaca kode.

### Nomor dokumen uang: PR# masuk, PV# keluar -- dan bukti terima yang bisa dicetak

**3-4 September 2026, keputusan Project Owner.**

```
PR#260001   uang masuk dari pelanggan   (Payment Receipt)
PV#260001   uang keluar ke pemasok      (Payment Voucher)
```

Awalannya langsung memberi tahu ARAH uangnya. Bentuk lamanya tidak:
`PAY-0001/IX/26` untuk uang masuk dan `SP#260001` untuk uang keluar -- dua
format berbeda, dan tidak satu pun menyatakan masuk atau keluar.

Bentuk barunya menaruh urutan di UJUNG, sehingga keduanya kini memakai
`DocumentNumber::next()`. Itu sekaligus membereskan dua rakitan penomoran yang
masing-masing punya cara terulang sendiri; `SupplierPayment::generateNumber()`
membaca urutannya dengan `preg_match('/(\d{4})$/')` -- persis batas yang
membuat `DocumentNumber` dibuat.

**Nomor SP# yang SUDAH TERBIT sengaja tidak ditulis ulang.** Menulis ulang
nomor dokumen yang sudah keluar adalah hal yang tidak boleh dilakukan
pembukuan, sekecil apa pun datanya. Urutan PV# berangkat dari awal, dan
keduanya hidup berdampingan karena awalannya berbeda.

**Pembayaran pelanggan yang sudah tercatat dulu TIDAK BISA DILIHAT LAGI.**
Tidak ada Resource, tidak ada daftar, tidak ada halaman. Uang masuk lalu
hilang dari pandangan; keberadaannya hanya bisa disimpulkan dari sisa tagihan
invoice yang berkurang. Kalau pelanggan bertanya "transfer saya tanggal sekian
sudah masuk belum", tidak ada satu pun layar yang bisa menjawabnya -- dan
karena tidak ada tempatnya, tidak ada pula tempat untuk tombol cetaknya.
`PaymentsRelationManager` di halaman piutang grup yang menjawabnya sekarang.

**SATU dokumen, bukan dua.** Keputusan Owner: bagian atas untuk pelanggan
(telah terima dari siapa, berapa, referensi transfernya), rincian alokasi per
invoice di bawahnya untuk keuangan. Dipecah menjadi kwitansi dan bukti bank
masuk yang terpisah hanya kalau nanti diminta.

Potongan ditampilkan terpisah di dokumen itu, dan itu bukan hiasan: uang yang
benar-benar masuk bank LEBIH KECIL daripada tagihan yang lunas, dan tanpa
barisnya pembaca akan mencocokkan kertas dengan rekening koran lalu menemukan
selisih yang tidak dijelaskan apa pun.

**CSS-nya menyatu di berkasnya, tidak memanggil CDN** seperti halaman cetak
lain. Dokumen ini diserahkan kepada pelanggan dan sering dicetak dari gudang;
halaman yang tata letaknya runtuh saat internet lambat bukan bukti pembayaran
yang bisa dipegang. Ketergantungan CDN di halaman cetak lain tetap tercatat
sebagai utang tersendiri.

**BELUM ADA: dokumen cetak untuk uang keluar (PV).** Penomorannya sudah, tetapi
vouchernya belum dibuat. Menunggu Owner memutuskan isinya.

### Daftar piutang: satu aturan, satu kueri, dan nomor yang tidak bisa terulang

**3 September 2026.** Tiga sisa temuan Receivable dibereskan sekaligus.

**Nominal dan hitungan invoice dulu dihitung dengan dua aturan berbeda.**
Nominalnya dijumlahkan lewat `join` mentah -- yang MELEWATI penyaring
hapus-lunak invoice -- sementara hitungan "N Inv" memakai `whereHas` yang
MENERAPKANNYA. Satu grup bisa menampilkan **"Rp 5.000.000 / 0 Inv"**: dua
angka bersebelahan yang saling membantah, dan tidak ada cara tahu mana yang
benar.

Sekarang keduanya berangkat dari relasi yang sama, `CustomerGroup::invoices()`
(`HasManyThrough` ke Invoice lewat Receivable). HasManyThrough menerapkan
penyaring hapus-lunak pada baris piutang MAUPUN invoicenya, jadi pertanyaan
yang sama tidak bisa lagi dijawab dua cara.

**Enam kueri per baris grup.** Tiap kolom punya `getStateUsing` dan
`description` yang berkueri sendiri-sendiri; dua puluh grup berarti seratus
dua puluh kueri hanya untuk membuka satu halaman. Keenamnya kini menjadi
subkueri agregat pada kueri tabelnya -- satu kali untuk seluruh halaman.

Pengujiannya sengaja TIDAK mematok jumlah kueri, melainkan membandingkan lima
grup lawan sepuluh grup dan menuntut angkanya SAMA. Yang dijaga bukan
angkanya, melainkan bahwa menambah baris tidak menambah kueri.

**Nomor pembayaran punya dua cara terulang**, keduanya berakhir crash karena
`payment_number` bertanda unique:

- ia mengambil pembayaran TERAKHIR menurut id lalu membaca urutannya dengan
  regex, dan mengembalikan hitungannya ke **1** begitu nomor baris itu tidak
  cocok -- data lama, impor, apa pun;
- ia tidak menghitung baris yang sudah dihapus lunak, padahal dokumen boleh
  hilang dan nomornya tetap tidak boleh dipakai ulang.

`Payment::nextNumber()` sekarang mengambil urutan TERBESAR di tahun berjalan
dari seluruh baris termasuk yang terhapus, dan tahunnya dibaca dari NOMORNYA
sendiri, bukan dari `created_at` -- dokumen bertanggal mundur akan salah
kelompok kalau dipilah dengan tanggal pembuatannya.

Bentuk `PAY-0001/IX/26` menaruh urutannya di TENGAH, jadi
`DocumentNumber::next()` tidak bisa dipakai apa adanya. Mengubah bentuknya
berarti mengubah nomor dokumen yang dipegang keuangan, dan itu keputusan
Owner -- bukan efek samping perbaikan.

**`Invoice::STATUS_PAID`** kini satu-satunya tempat kata `'Lunas'` ditulis.
Status invoice adalah kolom teks berisi lima nilai campur bahasa, dan "sudah
dibayar atau belum" ditentukan dengan membandingkannya ke teks itu di banyak
tempat; satu salah ketik berarti invoice lunas ikut terhitung sebagai piutang
tanpa satu pun gejala.

### Penjaga bilingual hanya melihat kunci yang SUDAH terdaftar

**3 September 2026.** Owner melaporkan bahasa modul Receivable belum beres.
Pemeriksaannya menemukan 17 kunci berbahasa Indonesia, 22 kunci yang tidak
pernah ada di `id.json`, dan 4 teks yang tidak lewat penerjemah sama sekali.

Yang lebih penting: **`BilingualParityTest` tidak melihat satu pun dari
semuanya.** Penjaga itu hanya memindai kunci yang sudah terdaftar di
`id.json`. Kunci yang berbahasa Indonesia DAN tidak pernah didaftarkan lolos
sepenuhnya -- padahal justru itu kasus yang paling buruk, karena Laravel
menampilkan kuncinya sendiri saat terjemahannya tidak ada. Pengguna yang
memilih bahasa Inggris membaca kalimat Indonesia utuh, tanpa satu pun gejala.

Penjaganya sekarang ikut memindai `app/` dan `resources/views/`. Registernya
naik dari 41 menjadi 75, dan **kenaikan itu bukan utang bertambah melainkan
utang yang akhirnya terlihat**: 34 kunci sudah ada di sana selama ini tanpa
pernah terhitung.

**Pola yang berulang di proyek ini:** penjaga yang memeriksa tempat yang salah
memberi rasa aman yang justru lebih berbahaya daripada tidak ada penjaga.
Sama seperti `TrashedFilter` yang tidak menyaring apa pun saat disembunyikan,
dan `Livewire::test()` yang lulus lewat pintu belakang.

**Istilah utang/piutang hanya untuk PERCAKAPAN dengan Owner**, supaya tidak
tertukar seperti hari itu. Di aplikasinya tetap Payable dan Receivable; Owner
menegaskan penamaan itu tidak bermasalah.

**Ikut dibereskan:** PDF ekspor Payable tidak punya kolom kompensasi, sehingga
di kertas `Total - Telah Dibayar` tidak sama dengan `Sisa` dan pembacanya
tidak punya cara mencocokkannya. Ekspornya tidak ikut diperbarui waktu
kompensasi ditambahkan. Judul dan kepala kolomnya juga campur -- judul
Inggris, kolom Indonesia, tanpa `__()` -- dan kini lewat penerjemah semua.

### Halaman Resource menerima MODEL, bukan angka id -- dan pengujiannya ikut tertipu

**3 September 2026.** Owner melaporkan halaman Receive Payment menjawab
**404 Not Found** di produksi, tanpa keterangan apa pun.

Penyebabnya:

```php
public function mount(int|string $record): void
{
    $this->record = CustomerGroup::findOrFail($record);   // <- 404 di sini
}
```

Filament memasang route binding untuk `{record}` di setiap route Resource,
jadi saat `mount()` berjalan parameternya **sudah berupa objek model**.
`findOrFail()` lalu mencari grup yang idnya berupa OBJEK, tidak pernah
menemukannya, dan menjawab dengan 404.

**Kenapa ini bentuk kegagalan yang paling menyesatkan.** Laravel TIDAK
mencatat 404 ke log -- `ModelNotFoundException` dan `NotFoundHttpException`
ada di daftar `dontReport` bawaan. Jadi di produksi halamannya hanya menjawab
"404 Not Found" tanpa meninggalkan satu baris pun di Log Viewer, dan terlihat
persis seperti halaman yang memang tidak ada -- padahal kodenya berjalan,
routenya terdaftar, dan datanya lengkap.

**DAN PENGUJIANNYA IKUT TERTIPU. Ini bagian terpentingnya.**

```php
Livewire::test($page, ['record' => $do->id]);   // menyerahkan ANGKA
```

Peramban tidak pernah melalui jalur itu. Jadi pengujiannya hijau sementara
halamannya 404 bagi setiap orang yang membukanya. Halaman Approve Delivery
Order punya dua pengujian yang lulus bertahun-tahun dengan cara ini, dan
ternyata **ia juga rusak** -- dibuktikan dengan mengembalikan kodenya sebentar
dan melihat pengujian HTTP yang baru langsung merah.

**Aturannya sekarang:**

- Halaman berparameter record menerima modelnya:
  `mount(int|string|Model $record)` lalu `$record instanceof Model ? $record : Model::findOrFail($record)`.
- Halaman berparameter record **WAJIB diuji lewat HTTP**
  (`$this->get('/admin/.../{id}/aksi')->assertSuccessful()`), bukan hanya
  lewat `Livewire::test()`. `Livewire::test()` boleh dipakai untuk menguji
  aksinya, tetapi serahkan MODEL, bukan id.
- `ResourcePageRecordBindingTest` menjaga polanya.

**Pelajaran yang lebih luas: pengujian yang memasuki lewat pintu belakang
tidak membuktikan pintu depannya terbuka.** Halaman Receive Payment --
halaman yang MENERIMA UANG -- tidak punya satu pun pengujian sampai hari ini,
karena mencobanya dengan tangan menuntut merangkai pelanggan, produk, Sales
Order, tally, surat jalan, bukti terima, dan invoice lebih dulu. Berkas
`ReceivePaymentPageTest` merangkai semuanya dalam hitungan detik; itu yang
seharusnya ada sejak awal.

### Piutang: pembayaran pelanggan berhenti ditimpakan ke kolom tagihan

**3 September 2026, temuan terberat sejauh ini.** Penerimaan piutang MENIMPA
`invoices.balance` dengan sisa tagihan:

```php
$invoice->balance = $invoice->balance - $allocAmount;
```

Kolom yang semula berarti "berapa yang ditagihkan" berubah makna menjadi
"berapa yang masih kurang", dan jumlah aslinya tidak disimpan di mana pun.

Sementara itu form Invoice menghitung ulang **kolom yang sama** dari barang,
biaya, dan uang muka -- tanpa tahu apa-apa tentang pembayaran. Jadi:

> Pelanggan bayar 600rb dari tagihan 1jt, sisa 400rb. Siapa pun membuka
> invoice itu dan mengubah **satu angka apa saja**, sisa tagihan melompat
> kembali ke **1jt**. Pembayarannya lenyap dari tagihan, sementara catatan
> alokasinya tetap ada. Tanpa error, tanpa peringatan.

Sudah dibuktikan lewat halaman Edit yang sungguhan, bukan dibaca dari kode:
`ReceivablePaymentIntegrityTest`.

Ini juga sebabnya penjaga hapus yang dipasang sehari sebelumnya belum cukup.
Invoice yang sudah dibayar memang tidak bisa DIHAPUS, tetapi masih bisa
DISUNTING sampai pembayarannya hilang.

**Sekarang keduanya kolom yang berbeda, mengikuti Payable:**

```
ditagihkan  = subtotal + charge - down_payment   (dihitung, tidak disimpan)
paid_amount = jumlah seluruh alokasi pembayaran   (kolom baru)
balance     = ditagihkan - paid_amount            (turunan, milik model)
```

`Invoice::recalculate()` satu-satunya yang menulis `balance`, dipanggil dari
hook `saving` sehingga berlaku apa pun yang dikirim form. Field `balance` di
form kini `->dehydrated(false)`: ia hanya ditampilkan.

Pembayaran masuk lewat `Invoice::applyPayment()`, yang menambah `paid_amount`
dan membiarkan sisanya menyusul sendiri.

**Migrasi `2026_09_03_160000` sekaligus MEMPERBAIKI data yang sudah rusak.**
`paid_amount` dihitung ulang dari `payment_allocations` -- catatan yang tidak
pernah ditimpa -- lalu `balance` dan `status` diturunkan ulang dari sana.
Invoice yang tadinya tampak lunas hanya karena balancenya pernah tertimpa nol
akan kembali bersisa, dan sebaliknya.

**Jatuh tempo invoice lunas tidak lagi dihitung ulang.** Hook `saving`
sebelumnya menghitung ulang `due_date` untuk status apa pun selain TF, jadi
membayar invoice hasil tukar faktur menggeser jatuh temponya kembali ke
tanggal invoice -- justru pada saat pelanggannya membayar. Status `'Lunas'`
kini melewati perhitungan itu; tanggalnya sudah menjadi riwayat.

Dua penjaga pola: tidak ada berkas selain modelnya yang boleh menulis
`$invoice->balance`, dan field balance di form wajib `dehydrated(false)`.

**Sisa temuan Receivable, BELUM dikerjakan** (kerapian, bukan uang):

- **Nominal dan hitungan invoice di daftar dihitung dengan dua aturan
  berbeda.** Nominalnya memakai `join` mentah yang MELEWATI penyaring
  hapus-lunak invoice; hitungan "N Inv" memakai `whereHas` yang
  MENERAPKANNYA. Satu grup bisa menampilkan "Rp 5.000.000 / 0 Inv".
- **Enam kueri per baris grup.** Tiga kolom, masing-masing punya
  `getStateUsing` dan `description` yang berkueri sendiri.
- **Lunas ditentukan dengan `status != 'Lunas'`** pada kolom teks berisi lima
  nilai campur bahasa.
- **Penomoran pembayaran masih rakitan lama** -- `whereYear` + id terbesar +
  regex, dan bila regexnya tidak cocok nomornya kembali ke 1. `payment_number`
  unique, jadi akibatnya crash. `DocumentNumber::next()` sudah ada.

### Invoice: satu rumus, arti kolom yang dikunci, dan penghapusan yang membereskan jejaknya

**3 September 2026.** Modul Invoice disisir. Temuan pentingnya:

**Rumus tagihan disalin LIMA KALI di satu berkas.** Sekali di `updateTotals()`
dan empat kali lagi sebagai nilai awal `items`, `total_discount`, `subtotal`,
dan `balance`. Salinannya sudah berbeda arah: `subtotal` versi nilai awal
berisi barang SAJA, sementara `updateTotals()` menimpanya dengan barang
DITAMBAH biaya tambahan. **Satu kolom, dua arti, tergantung apakah ada yang
sempat mengetik sesuatu di form** -- dan tidak ada cara membedakannya dari
baris yang sudah tersimpan.

Sekarang semuanya lewat `App\Support\InvoiceTotals`, dan artinya dikunci:

```
subtotal = barang, sesudah diskon barisnya
charge   = biaya tambahan, sesudah diskon barisnya
balance  = subtotal + charge - uang muka
```

Kolom `charge` sudah ada di tabel sejak awal dan tidak pernah diisi. Sekarang
ia yang menampung biaya tambahan, sehingga `subtotal` bisa kembali berarti
subtotal. Migrasi `2026_09_03_120100` menghitung ulang keduanya dari baris
anaknya. **`balance` sengaja TIDAK disentuh** -- itu angka yang benar-benar
ditagihkan, kedua rumus lama menghasilkan nilai yang sama untuknya, dan kalau
ada yang meleset yang meleset itu tagihan.

**Harga berdesimal ditagih seratus kali lipat.** `updateTotals()` membuang
titik dari harga seolah titik itu pemisah ribuan yang dipasang mask -- padahal
di Invoice **tidak ada satu pun mask uang**. Fieldnya cuma `->numeric()`. Ketik
`1234.56` dan tagihannya `123.456`, sementara harga yang tersimpan tetap
1234.56: invoice memperlihatkan harga benar dengan jumlah salah.

Pembersih yang menunggu mask yang tidak pernah ada. Sekarang masknya
benar-benar dipasang lewat `static::money()`, jadi pembersihannya benar dan
koma desimal tidak mungkin lagi masuk. Sekaligus menjawab keluhan Owner
tentang uang tanpa pemisah ribuan dan input bertombol panah.

**Diskon TIDAK dibersihkan seperti uang.** `InvoiceTotals::percent()` sengaja
tidak membuang titik. Field diskon tidak berformat, jadi titik di sana hanya
bisa berarti koma desimal -- membuangnya mengubah 2,5% menjadi 25%, bug yang
sudah pernah terjadi di Sales Order.

**Menghapus invoice dulu meninggalkan piutangnya tetap hidup.** Foreign
key-nya `cascadeOnDelete`, tetapi Invoice memakai SoftDeletes -- dan hapus
lunak adalah UPDATE, bukan DELETE. Cascade itu tidak pernah jalan. Piutangnya
tetap tercatat dan tetap ditagihkan kepada pelanggan untuk invoice yang sudah
tidak ada, dan surat jalan beserta bukti terimanya tetap bertanda 'Invoiced'.

Sekarang `deleting` ikut membatalkan piutangnya dan mengembalikan kedua
dokumen kirim ke 'Approved'; `restored` mengembalikan ketiganya. Ini juga yang
membuat bukti terimanya muncul lagi di daftar Draft Invoice, jadi
penghapusannya bisa dibetulkan.

**Invoice yang sudah dibayar tidak bisa dihapus.** Permintaan Owner, dan
mengikuti penjagaan yang sama pada PO daging dan PO bahan: pembayaran yang
menunjuk ke dokumen yang tidak ada lagi membuat uang yang sudah masuk lenyap
dari jejaknya tanpa satu pun error.

**Nomor DO di daftar bisa diklik ke halaman cetak surat jalannya.** Pemendekan
menjadi enam digit terakhir memang disengaja Owner; yang ditambahkan hanya
tautannya.

**Dashboard memberitahu berapa bukti terima yang belum ditagihkan.** Selama
belum, uangnya tidak pernah diminta -- barangnya sudah sampai, pelanggannya
sudah menandatangani, dan tidak ada tagihan yang berjalan. Hanya terlihat oleh
pemegang `create_invoices`.

**Yang BELUM dikerjakan di modul ini**, dicatat supaya tidak hilang:

- `invoices.additional_charges` (kolom cast array) menganggur berdampingan
  dengan tabel `invoice_additional_charges` yang benar-benar dipakai. Dua
  penyimpanan untuk satu hal.
- Status masih campur bahasa: `'Belum TF'`, `'Sudah TF'`, `'Belum Dibayar'`,
  `'Invoiced'`, `'Lunas'`. Label seperti `__('Proses Invoice')` dan
  `__('Tanggal Tukar Faktur')` dibungkus penerjemah tetapi sumbernya
  Indonesia, jadi tampilan Inggris tetap berbahasa Indonesia.
- `created_by = auth()->id() ?? 1` diam-diam mengatasnamakan pengguna nomor 1.
- Kolom `tax` tetap tidak pernah diisi; Wijaya Meat nonPKP, jadi itu memang
  sisa desain lama.

**JANGAN menjalankan `php artisan db:seed` di server.** `DatabaseSeeder`
mengatur ulang akun superuser dan **menyetel ulang passwordnya ke bawaan**
setiap kali dijalankan. Izin baru ditambahkan lewat MIGRASI, bukan seeder.

### Dokumen terhapus: izinnya dulu menyembunyikan TOMBOL, bukan DATA

**3 September 2026, ditemukan saat menyisir Invoice.** Sepuluh Resource
menulis ini:

```php
return parent::getEloquentQuery()
    ->withoutGlobalScopes([SoftDeletingScope::class]);
```

lalu mengandalkan `TrashedFilter` yang dibungkus
`->visible(fn () => auth()->user()->hasPermission('view_deleted_...'))` untuk
menyaring baris terhapus kembali.

**Filter yang tidak terlihat tidak menyaring apa pun.** Filament membuang
filter yang `isVisible()`-nya false SEBELUM query dijalankan. Jadi izin itu
hanya menyembunyikan tombolnya; datanya tetap masuk. Pengguna tanpa hak
melihat dokumen terhapus bercampur dengan yang hidup, tanpa penanda apa pun.

Sudah dibuktikan dengan pengujian dari sisi pengguna, bukan dibaca dari kode:
`DeletedInvoiceVisibilityTest`.

Menyisir lubang itu memunculkan **dua varian lain dari sebab yang sama**:

**Izin yang tidak mengizinkan apa-apa.** Mutation, Material Stock Take, dan
Stock Take memeriksa haknya dengan `auth()->user()->can('view_deleted_...')`.
Proyek ini tidak mendaftarkan nama izin sebagai Gate dan tidak punya
`Gate::before`, jadi jawabannya **selalu tidak** -- filternya tidak pernah
muncul untuk siapa pun, programmer sekalipun. Izinnya bisa diberikan lewat
User Management, dan pemberiannya tidak berakibat apa-apa. **Selalu
`hasPermission()`, jangan `can()`, untuk nama izin proyek ini.**

**Izin yang tidak pernah dipasang.** `view_deleted_carcasses` ada di seeder
sejak lama tanpa satu pun kode yang membacanya, sementara Carcass dan Sales
Return membuka baris terhapusnya tanpa pemeriksaan sama sekali.
`view_deleted_sales_returns` dan `view_deleted_material_stock_takes` malah
belum pernah ada di seeder, jadi tidak bisa diberikan kepada siapa pun.

Semuanya sekarang lewat `App\Support\TrashedRecords::visibleTo($query, $izin)`.
Izinnya menjadi batas yang sebenarnya, dan `TrashedFilter` kembali menjadi apa
yang seharusnya: kemudahan tampilan, bukan pengaman.

**Catatan yang perlu diingat:** `TrashedFilter` memasang `baseQuery`-nya
sendiri yang mematikan `SoftDeletingScope`, jadi filternya tetap bekerja tanpa
`withoutGlobalScopes` di `getEloquentQuery()`. Yang tetap membutuhkannya adalah
halaman Edit/View -- ia menyelesaikan recordnya lewat `getEloquentQuery()`,
sehingga pemegang izin tidak akan bisa MEMBUKA dokumen terhapus tanpa itu.

Tiga penjaga pola dipasang di `DeletedRecordVisibilityTest`: tidak ada
`withoutGlobalScopes` tanpa pemeriksaan izin, tidak ada `can('view_deleted_*')`,
dan setiap izin `view_deleted_*` yang dipakai kode benar-benar ada di seeder.

### Penanda cron JANGAN disimpan di cache, dan dua widget pengawas kini diam saat sehat

**3 September 2026.** Owner bertanya soal dua notifikasi di Dashboard --
Scheduled Reminders dan Device Notifications -- apakah memang perlu.
Pemeriksaannya menemukan dua hal.

**Yang pertama sebuah bug, dan bug yang tepat merusak alatnya sendiri.** Waktu
jalan terakhir kedua perintah terjadwal disimpan dengan `Cache::forever`.
Namanya menjanjikan selamanya, tetapi langkah deploy kami selalu menjalankan
`php artisan optimize:clear`, dan di dalamnya ada `cache:clear`. Jadi setiap
rilis menghapus penandanya, dan Dashboard mengumumkan **"Never"** walaupun
cron-nya sehat.

Ini bukan sekadar tampilan yang salah. Widget itu dipasang justru untuk
menemukan kegagalan yang tidak bergejala, dan **alarm palsu yang berulang
mengajari orang mengabaikannya**. Saat cron benar-benar mati nanti, tidak akan
ada lagi yang percaya. Alat pendeteksi yang berbohong berkala lebih buruk
daripada tidak ada alat sama sekali.

Penandanya sekarang di tabel `scheduled_run_marks` lewat `App\Support\ScheduledRun`.
Bedanya halus tapi menentukan: **cache boleh hilang karena isinya bisa dihitung
ulang; angka ini tidak bisa.** Kalau ia hilang, yang tersisa cuma
ketidaktahuan, dan ketidaktahuan di sini terbaca sama persis dengan kerusakan.

Dijaga dua test. Yang satu meniru deploy secara harfiah -- jalankan perintah,
`Cache::flush()`, lalu pastikan Dashboard masih menyatakan sehat. Yang satu
lagi menyisir seluruh `app/Console/Commands` dan menolak `Cache::forever`
muncul lagi di sana.

**Yang kedua keputusan tampilan: keduanya hanya muncul saat ada yang salah.**
Sebelumnya masing-masing memakan satu baris penuh setiap hari, dan 99% waktu
isinya "semuanya normal". `3 / 3 (100%)` tidak menyuruh siapa pun melakukan
apa pun. Pengumuman yang tidak menuntut tindakan mengajari orang melewati
baris itu -- **termasuk pada hari isinya berubah**.

Sekarang Scheduled Reminders muncul hanya bila pemeriksaannya belum pernah
jalan atau sudah lewat dua hari, dan Device Notifications hanya bila masih ada
pengguna aktif yang belum berlangganan. **Dashboard yang bersih di kedua
tempat itu berarti sehat.** Yang dijaga tetap sama, kegagalannya terlihat; yang
berubah, keberhasilannya berhenti minta tempat.

Ikut dibuang: kolom "Needing attention" di widget kesehatan, yang menampilkan
hitungan Goods Receipt menggantung padahal `PendingTaskWidget` sudah
menampilkan angka yang sama di halaman yang sama.

**Catatan untuk rilis ini.** Tabelnya berangkat kosong, jadi tepat setelah
deploy widget kesehatan akan berkata "belum pernah berjalan" sampai cron jam
08:00 berikutnya menandainya. Itu jujur dan sengaja dibiarkan: menyetempel
tabelnya dari migrasi berarti menyatakan sesuatu sudah berjalan padahal belum,
dan justru itu yang menyembunyikan cron yang memang tidak terpasang.

### Rumus saldo hutang hanya ada di SATU tempat

`Payable::recalculate()`. Sebelumnya rumus saldo dan status disalin di **enam
tempat** -- lima di model dan satu di halaman pembayaran.

Selama semuanya menghitung hal yang sama, salinan itu tidak terasa. Begitu ada
faktor baru seperti kompensasi, ia hanya berlaku di sebagian, dan **hutang yang
sama menunjukkan angka berbeda tergantung jalur mana yang menyentuhnya
terakhir**. Ada test yang menghitung jumlah salinannya.

### Kerugian penimbangan memakai harga cadangan yang dikarang

Belum diperbaiki, dicatat supaya tidak hilang. `CattleWeighing::calculateAndSaveFinancialLoss()`
mencari harga per class dengan tiga tingkat: harga di PO ini, lalu harga PO
lain dari pemasok yang sama, lalu **rata-rata harga semua class di PO ini**.

Dua tingkat terakhir menghasilkan angka yang tidak pernah disepakati untuk
pembelian itu -- rata-rata antar class sapi yang berbeda khususnya adalah
angka karangan. Hasilnya tetap tampil sebagai rupiah yang meyakinkan di
laporan kerugian.

### Urutan kerja yang diminta Owner, 1 September 2026

Tally, lalu **Delivery Order**, lalu **plandev**. Owner meminta secara khusus
supaya diingatkan mengerjakan plandev setelah Delivery Order selesai --
jangan sampai terlewat.

### Notifikasi web push memang menampilkan dua ikon di Android

Bukan bug, dan **jangan dicoba diperbaiki lagi**. Android Chrome selalu
menggambar dua: `badge` (siluet kecil, status bar dan kepala notifikasi) dan
`icon` (gambar besar berwarna di kanan). Keduanya wajib.

Melepas `icon` supaya tersisa satu **sudah dicoba dua kali** dan dua-duanya
gagal dengan cara yang sama: Android membuat avatar huruf dari nama domain,
sehingga muncul huruf "C" dari `coba.wijayameat.co.id`. Owner melaporkannya
langsung. Percobaan ketiga akan berakhir sama.

Asetnya sendiri sudah benar: `pwalogo-badge-192.png` adalah siluet kepala
sapi berlatar transparan (Android hanya membaca kanal alpha lalu mewarnainya
sendiri), dan `pwalogo-maskable-192.png` yang beralas dipakai sebagai ikon
besar karena Android memotongnya menjadi lingkaran.

Satu-satunya perbaikan yang mungkin adalah membuat ikon besarnya **berbeda**
dari logo -- misalnya gambar yang menjelaskan jenis pekerjaannya -- supaya
tidak terbaca sebagai logo yang sama dua kali. Menghilangkan salah satunya
tidak mungkin.

### Diskon itu persen BULAT di seluruh sistem

`sales_order_items.discount` bertipe bilangan bulat, dan sejak 31 Agustus 2026
`customers.default_discount` disamakan dengannya. Keputusan Owner: persen
bulat saja, karena satu-satunya diskon yang berlaku adalah 2%.

**Kalau suatu saat diskon berkoma dibutuhkan, KEDUA kolom harus dilebarkan
bersamaan.** Melebarkan yang satu saja mengembalikan persoalan yang baru
diberesi.

**Bekas masalahnya, supaya tidak dipasang lagi.** Penyimpanan Sales Order
membuang titik dari nilai diskon, sama seperti yang dilakukannya pada berat
dan harga. Untuk berat dan harga itu BENAR -- JavaScript di form memang
memasang titik sebagai pemisah ribuan. Untuk diskon itu KELIRU, karena form
sengaja tidak memformat kolom itu, sehingga titik di sana hanya mungkin
berarti koma desimal:

```
diketik 2,5%    tersimpan 25%
diketik 12,75%  tersimpan 1275%
```

Validasi tidak menangkapnya: perusakannya terjadi SESUDAH validasi berjalan,
di `afterCreate` dan `afterSave`. Ini pola yang sama dengan temuan-temuan lain
pekan ini -- penjagaan yang ada di tempat yang salah.

**Yang sudah diperiksa dan ternyata aman:** `EditSalesOrder` menghapus lalu
membuat ulang seluruh barisnya setiap kali menyimpan, sehingga ID barisnya
selalu berganti. Tidak ada tabel mana pun yang menyimpan
`sales_order_item_id`; Invoice mencocokkan lewat `sales_order_id` +
`product_id`. Jadi tidak ada yang putus, dan ini bukan bug.

**Masih terbuka, menunggu giliran modul Invoice:** di `InvoiceResource`,
diskon per baris membuang titik sebagai pemisah ribuan sementara diskon pada
baris biaya tambahan memperlakukan titik sebagai desimal. Dua field sejenis,
dua perlakuan berbeda. Dengan persen bulat dampaknya hilang, inkonsistensinya
belum.

### Notifikasi tally saat Sales Order dibuat

SO baru lahir berstatus `waiting`, dan itu persis keadaan yang ditunggu
halaman Draft Tally -- jadi begitu SO tersimpan, pekerjaannya memang sudah
menganggur di meja orang lain. Pemegang `create_tallies` diberi tahu di
`CreateSalesOrder::afterCreate()`.

**Hanya saat dibuat, tidak saat disunting.** Menyunting SO yang sama beberapa
kali tidak melahirkan pekerjaan baru, dan notifikasi berulang hanya membuat
orang berhenti membacanya. Pembuatnya sendiri dikecualikan lewat
`auth()->id()`.

### Diskon pelanggan: di pelanggan, bukan di grup dan bukan di segment

Tiga Distribution Center Lion Superindo (DCA, DCB, DCC) disepakati mendapat
diskon 2%. Dulu aturan itu ada **di dalam kode**: `InvoiceResource` mencocokkan
POTONGAN NAMA pelanggan, di empat tempat terpisah. Sejak 31 Agustus 2026
diskonnya ada di kolom `customers.default_discount`.

**Kenapa di pelanggan.** Grup LION berisi **29 pelanggan** -- tiga DC, sisanya
toko dan kantor. Diskon di tingkat grup akan mengenai 26 toko yang tidak
berhak. Segment juga tidak bisa: ia berlaku lintas perusahaan, sehingga DC
milik pelanggan lain ikut kena tanpa pernah disepakati. Harga tetap di grup
lewat price list, karena harga memang disepakati dengan perusahaannya.

**Aturan umum yang dipakai Owner untuk memilih lapisnya:** yang biasanya SAMA
untuk seluruh grup ditaruh di grup; yang berbeda antar titik kirim ditaruh di
pelanggan. TOP saat ini masih di pelanggan meski sebenarnya seragam per grup;
memindahkannya menyentuh jatuh tempo piutang, jadi ditunda sampai giliran
modul itu -- ia tidak sedang rusak, hanya diisi berulang.

**Yang penting dipahami tentang bekas masalahnya:** penggantian 2% itu terjadi
saat INVOICE dibuat, bukan saat SO dibuat. Jadi maksud "supaya pembuat SO
tidak lupa" tidak pernah tercapai -- SO tetap tertulis 0% sementara invoice
menagih 2%. Dokumen yang dipegang pelanggan tidak cocok dengan tagihannya.
Sekarang Sales Order mengisi diskonnya sendiri dari pelanggan dan
menampilkannya, lalu Invoice memakainya apa adanya.

**Nilai di SO yang menentukan, selamanya.** Kolom di master pelanggan hanya
mengisi nilai awal. Kalau diskon DC suatu saat berubah, SO lama tetap memakai
angka yang berlaku saat itu.

Migrasi `2026_08_31_180100` memindahkan keadaan yang sedang berlaku ke dalam
data supaya tagihannya tidak berubah pada saat pergantian: kolom pelanggan
diisi, dan diskon pada SO yang **belum diinvoice** ikut diisi -- rombongan
itulah yang akan tertagih kurang bila aturan lamanya dicabut begitu saja.
Invoice yang sudah terbit tidak disentuh; ia menyimpan angkanya sendiri di
`invoice_items`.

`CustomerDefaultDiscountTest` memindai seluruh `app/` untuk keputusan yang
diambil dari nama pelanggan, jadi bentuk ini tidak bisa lahir lagi.

**Verifikasinya harus di produksi, bukan di server uji coba.** Saat migrasi ini
dijalankan di `coba.wijayameat.co.id` (31 Agustus 2026) hasilnya nol baris --
server itu hanya berisi satu pelanggan dummy. Data yang sesungguhnya, 302
pelanggan dengan 29 di antaranya grup LION, ada di produksi. Di sanalah
pencocokan `%DCA%` perlu diperiksa hasilnya, karena ia juga akan mengenai
pelanggan lain yang namanya kebetulan memuat huruf itu. Kolom **Diskon** pada
daftar Customer sengaja ditampilkan untuk keperluan itu: yang tidak seharusnya
berdiskon tinggal dinolkan lewat form.

### Perintah artisan di server juga punya pager, bukan cuma git

Sudah tercatat bahwa `git` di sisi server wajib memakai `--no-pager`. Hal yang
sama berlaku untuk **artisan yang mengeluarkan tabel**: `schedule:list`,
`route:list`, dan sejenisnya membuka pager yang menunggu tombol ditekan,
sehingga sesi `ssh -tt` menggantung **selamanya** tanpa gejala apa pun.

Terjadi 1 September 2026 dan menghabiskan 30 menit sebelum Owner
menyadarinya. Salurkan lewat `grep`, `head`, atau `| cat`:

```
php artisan schedule:list | grep notify
```

**Dan jangan mengumumkan deploy selesai hanya karena commit di server sudah
benar.** Pada kejadian itu clone-nya memang sudah sampai, tetapi tugas latar
belakangnya masih menggantung di perintah berikutnya -- cache belum
dihangatkan sama sekali. Periksa tugasnya benar-benar berhenti, bukan hanya
hasil antaranya.

### Jangan mengutip pola terlarang di dalam komentar kodenya sendiri

Test penjaga di proyek ini banyak yang memindai berkas sumber untuk memastikan
sebuah bentuk TIDAK ada lagi. Menuliskan bentuk itu di dalam komentar --
sekadar untuk menjelaskan apa yang dulu salah -- membuat penjaganya menemukan
komentar itu sendiri dan gagal.

Sudah terjadi **empat kali**: pada kelas warna, pada kelas dua-kolom, pada
nama kelas CSS yang tidak berwujud, dan pada pemanggilan penjumlahan relasi.
Jelaskan bentuk lamanya dengan kata-kata, jangan disalin apa adanya.

### Batas angka di Filament tidak membatasi apa pun tanpa aturan numerik

`->minValue(0)->maxValue(100)` **hanya** menghasilkan aturan `min:0` dan
`max:100`. Tanpa aturan numerik yang menyertainya, Laravel memeriksa
**panjang karakter**, bukan nilainya -- `"500"` lolos karena cuma tiga
huruf. Ini ditemukan pada diskon Sales Order, yang dipakai Invoice sebagai
`gross * (discount / 100)`, sehingga diskon 500% menghasilkan baris tagihan
**minus** tanpa satu pun error.

Perbaikannya **tidak boleh** memakai `->numeric()`: pemanggilan itu membuat
`getType()` mengembalikan `number`, lengkap dengan tombol panah yang sudah
dilarang untuk kolom uang dan berat. Tulis aturannya manual:

```php
->rules(['numeric', 'min:0', 'max:100'])
```

`NumericRangeValidationTest` memindai seluruh `app/Filament` untuk bentuk
ini, jadi yang baru tidak bisa lahir diam-diam.

### Pelanggan tanpa grup selalu dibuatkan grup sendiri

Grup adalah satu-satunya jalan menuju harga -- price list dikunci ke
`customer_groups`. Karena itu pelanggan yang grupnya dikosongkan di form
otomatis dibuatkan grup bernama sama dengan dirinya (`ensureCustomerGroup`
pada trait `KeepsCustomerInAGroup`, dipakai bersama oleh halaman Create dan
Edit supaya keduanya tidak bisa berbeda diam-diam).

Konsekuensinya, **setiap pelanggan baru hampir selalu melahirkan grup baru
tanpa harga**, dan setiap Sales Order untuknya terisi Rp 0. Nol itu sendiri
**disengaja** -- keputusan Owner, 31 Agustus 2026: user bebas mengubah harga
saat membuat SO, jadi nol hanyalah titik awal, bukan kegagalan. **Jangan
mengubahnya menjadi penolakan.** Yang diperbaiki adalah momennya:
`PriceListInvitation::offerFor()` menawarkan pembuatan price list tepat
setelah pelanggan atau grupnya disimpan, dan sifatnya hanya menawarkan --
yang membuat pelanggan belum tentu berhak menetapkan harga.

### Yang paling penting dipahami dari sesi ini

Empat bug terpisah pekan ini punya **satu pola yang sama**: penjagaan yang diasumsikan ada padahal tidak pernah dipasang, dan kegagalannya **senyap** — tidak ada error, tidak ada gejala di layar.

| Bug | Kenapa tidak ketahuan |
|---|---|
| DP tidak terpotong dari utang | Rantai putus saat form pindah ke halaman PO; test lama memakai `source_type` yang sudah tidak dipakai |
| DP hilang saat GR dibuka kuncinya | `allocateTo()` tidak punya pasangan pelepas |
| Price List & Receivables bocor | Dua Resource berbagi model, Policy salah sasaran |
| Empat aksi uang tanpa hak akses | `ViewPurchaseProduct` punya `hasPermission` — tapi untuk tombol Print |

**Kesimpulan yang dipakai ke depan:** jangan mengandalkan pemeriksaan menyeluruh di akhir. Pemeriksaan akhir hanya menemukan yang terpikir untuk dicari. Setiap menemukan pola yang bisa menyimpang diam-diam, **pasang penjaganya saat itu juga**.

### Penjaga pola yang sudah terpasang

Semuanya memindai seluruh aplikasi, bukan cuma berkas yang kebetulan disentuh:

| Test | Menjaga |
|---|---|
| `NavigationGroupConsistencyTest` | tiga daftar grup navigasi tetap sepakat |
| `MoneyActionPermissionTest` | halaman mana pun yang membuat pembayaran wajib memeriksa hak akses |
| `ResourceAccessGateTest` | Resource yang menumpang model modul lain wajib punya `canViewAny()` |
| `BilingualParityTest` | `id.json` dan `en.json` memuat kunci yang sama persis |
| `UserPermissionFormTest` | tiap permission hanya di-seed sekali; tiap modul terpeta ke tab |
| `RequisitionTranslationCoverageTest` | teks notifikasi terdaftar dua bahasa |

### TERBUKA: metode input Material Usage perlu dirombak

Project Owner, 31 Agustus 2026, setelah mencoba modul Boning: *"masalah
input material usage ... ini gak bisa dikerjain sekarang harus sesi
tersendiri mungkin akan dihilangkan atau diubah metodenya ... gw butuh
diskusi panjang soal ini"*.

**Belum ada keputusan apa pun.** Jangan menyentuh alur input Material Usage
-- termasuk merapikannya -- sampai pembahasan itu terjadi. Kemungkinan yang
disebut Owner: dihilangkan sama sekali, atau diganti metodenya.

Yang sudah disentuh dan aman: qty pemakaian material kini wajib lebih dari
nol dan tidak lagi memakai input bertombol panah. Itu penjagaan isian, bukan
perubahan alur.

### Utang yang DIKETAHUI dan sengaja ditunda

1. **73 kunci berbahasa Indonesia** masih dipakai sebagai kunci terjemahan, tersebar sampai Repack, Sales Return, Cattle Weighing, Boning. Daftarnya di `tests/Fixtures/indonesian-translation-keys.json`, dijaga ratchet supaya tidak bertambah. **Tidak darurat** — server berjalan di `APP_LOCALE=id`, jadi pengguna sehari-hari melihat teks yang benar.
2. **Label formulir modul Request** banyak yang belum terdaftar bilingual. Pemindainya sengaja dibatasi pada teks notifikasi.
3. **Blade cetak** (`resources/views/print/`, `exports/`) hampir seluruhnya hardcode, tidak lewat `__()`. Belum diputuskan perlu bilingual atau tidak.
4. **Urutan Tab di banyak form** belum wajar — lihat bagian utang teknis di atas.
5. **Alokasi uang muka per pembayaran** tidak dicatat per pasangan. Total selalu tepat; hanya laporan alokasi per pembayaran yang belum mungkin. Kalau kelak dibutuhkan, jawabannya tabel alokasi tersendiri.
6. **B.O.M (Bill of Materials) belum ada sama sekali.** Tidak ada satu pun tempat yang menyatakan "satu unit produk jadi butuh bahan apa saja, berapa banyak". Akibatnya berantai dan diam:
   - Pemakaian bahan penolong dicatat MANUAL di Material Usage, tanpa apa pun yang membandingkannya dengan yang seharusnya terpakai. Salah input sepuluh kali lipat tidak menghasilkan gejala.
   - HPP tidak bisa dihitung utuh, karena porsi bahan penolong per produk tidak diketahui. Ini salah satu sebab susut kirim masih tercatat Rp 0.
   - Boning dan Repack tidak bisa memperkirakan kebutuhan bahan di muka, jadi kekurangan stok baru ketahuan saat produksinya berjalan.

   Belum dikerjakan karena BOM menyentuh Boning, Repack, Material Usage, dan HPP sekaligus. Perlu sesi tersendiri bersama Owner, dan mestinya SESUDAH metode input Material Usage diputuskan — lihat bagian "TERBUKA: metode input Material Usage perlu dirombak".

7. **Modul QC/QA belum ada.** Sudah tercatat `[ ]` di `checklist_modul.md` sejak awal, dan sampai sekarang tidak ada satu pun kode yang menyentuhnya. Yang sekarang berjalan hanya pemeriksaan yang menempel di dokumen lain — pH di Boning dan Goods Receipt, Grade di setiap baris stok — tanpa ada tempat yang menyatakan lulus atau tidaknya suatu batch, siapa yang memeriksanya, dan apa akibatnya kalau gagal.

   Yang membuatnya berutang bukan ketiadaannya, melainkan bahwa **kegagalan mutu saat ini tidak punya jalur**. Kompensasi pemasok sudah ada di Payable, tetapi ia dicatat sesudah kejadian, tanpa dokumen pemeriksaan apa pun yang mendasarinya. Kalau QC/QA kelak dibuat, itulah yang harus menjadi asal-usul kompensasi — bukan angka yang diketik langsung.

### Retur penjualan — keputusan 4 September 2026

**Approve dan Unlock punya izinnya sendiri**, `approve_sales_returns` dan
`unlock_sales_returns`, tidak menumpang `edit_sales_returns`. Keduanya
MENGGERAKKAN STOK: Approve memasukkan tiap barang retur ke gudang, Unlock
menariknya keluar lagi. Sebelumnya keduanya dijaga izin yang sama dengan
membetulkan tanggal.

Dipisah menjadi DUA, bukan satu, karena Unlock **menghapus baris stok yang
sudah ada** -- lebih berbahaya daripada menambah, dan biasanya dipegang lebih
sedikit orang.

**Retur yang sudah disetujui tidak boleh dihapus.** Menghapusnya tidak menarik
stoknya kembali, jadi barangnya tetap di gudang tanpa satu pun dokumen yang
menjelaskan dari mana ia datang. Urutan yang benar: buka kuncinya dulu -- di
situ stoknya ditarik dan jejaknya tercatat -- baru returnya dihapus.

**Tiga pertanyaan sebelum sebuah barcode boleh diretur** (dulu hanya satu,
"pernah ada di Tally?" -- tally mana pun):

1. benarkah barang ini yang kita kirim pada **surat jalan INI**? Dijawab dengan
   mencari barcodenya di tally milik surat jalan retur ini saja;
2. barangnya memang sedang **TIDAK di gudang**? Yang masih tercatat di stok
   berarti belum pernah keluar, dan yang belum keluar tidak bisa kembali. Ini
   juga yang menahan barcode yang sama diretur dua kali;
3. belum tercatat di **retur lain yang masih Draft**? Dua Draft bisa memegang
   barcode yang sama tanpa satu pun menyentuh stok, jadi pertanyaan kedua tidak
   menangkapnya.

Owner sudah menegaskan barang yang diretur BISA saja barang retur pelanggan
lain yang sudah direpack -- itu sebabnya pertanyaannya soal "sedang tidak di
gudang", bukan soal riwayatnya.

**Gudang tidak lagi dipaku ke angka 1.** Barang retur mendarat kembali di
gudang asalnya (`$tallyItem->warehouse_id`); kalau barangnya sendiri tidak
menyebutkan, dipakai gudang aktif pertama, bukan id 1 yang bisa saja sudah
dinonaktifkan. Tesnya sengaja menonaktifkan gudang berid 1.

**Rutin stoknya satu rumah**: `SalesReturn::approve()` dan
`SalesReturn::unlock()`. Rutin itu dulu disalin UTUH di tiga halaman -- Edit,
View, dan Input Barang -- masing-masing dengan penjagaan izin berbeda, sehingga
menambal yang satu meninggalkan dua lainnya terbuka. Pola yang sama sudah
pernah ditemukan pada saldo hutang (6 salinan) dan rumus tagihan (5 salinan).
Dijaga `SalesReturnTest::test_no_sales_return_page_moves_stock_on_its_own`.

`unlock()` memeriksa SEMUA barangnya dulu, baru menarik satu pun. Menarik
separuh lalu berhenti di tengah -- karena satu barang terlanjur dikirim lagi --
meninggalkan stok yang tidak cocok dengan dokumen mana pun.

**Urutan barcode timbang manual** dibaca dari bagian sesudah awalannya dan
diambil yang TERBESAR. Yang lama memakai `strlen >= 26` sebagai penanda sah
(padahal tidak semua barcode 26 karakter) dan membaca baris terakhir menurut
`id`; keduanya bisa melahirkan barcode kembar.

**Gudang PENERIMA dipilih, bukan ditebak.** Sempat diambil dari gudang tempat
barangnya keluar; Project Owner yang menangkapnya -- "kalo diterima dari gudang
lain gimana?". Barang retur tidak selalu mendarat di gudang asalnya. Sekarang ada
Select di tab Scan, diingat per retur, dipakai kedua tab, dengan gudang asal
sebagai nilai bawaan. Sesudah tiap pindaian yang dikosongkan HANYA barcodenya --
mengisi ulang seluruh form menghapus gudang yang baru dipilih.

### Retur memotong tagihan pelanggan -- nomor 1 bagian A, 4 September 2026

Nomor 1 dulu kelihatan tidak bisa disentuh karena dianggap satu paket dengan HPP.
Ternyata **dua urusan yang kecampur**:

- **A -- sisi pelanggan.** Berapa yang dipotong dari tagihan. Angkanya HARGA
  JUAL, dan harga jual ada di invoice. Tidak butuh HPP sama sekali.
- **B -- sisi persediaan.** Nilai barang yang masuk gudang lagi. Ini yang HPP,
  dan ini yang nyangkut boning/repack.

**A sudah dikerjakan. B masih parkir sampai BOM.**

**Bentuknya nota retur, bukan invoice yang diubah.** Invoice yang sudah terbit
ada di tangan pelanggan; menggeser angkanya membuat dokumen yang mereka pegang
tidak cocok dengan tagihan kita. Yang dikurangi `Invoice::billedAmount()` --
satu tempat, seperti biasa -- lewat `Invoice::returnedAmount()`.

Satu mekanisme untuk tiga keadaan:

| Keadaan | Yang terjadi |
|---|---|
| Invoice ada, belum lunas | nilai returnya mengurangi tagihan; sisa tagihan turun sendiri |
| Invoice belum dibuat | returnya MENUNGGU dengan `invoice_id` kosong. `Invoice::collectPendingSalesReturns()` memungutnya saat invoice untuk surat jalan itu lahir -- dipanggil dari `CreateInvoice::afterCreate()` dan dari hook `restored` |
| Invoice sudah dibayar | uangnya sudah masuk, tidak ada yang bisa dipotong. Alokasinya DILEPAS sebesar kelebihannya, dan uang itu kembali menjadi deposit lewat `Payment::unallocatedAmount()` yang sudah ada |

Keadaan ketiga sengaja TIDAK membuat kolam deposit kedua. Dua tempat yang
harus sepakat tentang "berapa uang pelanggan yang belum terpakai" selalu
berselisih pada akhirnya. Yang dilepas alokasi TERBARU dulu, supaya riwayat
pelunasan yang sudah lama tidak ikut terusik.

**Harganya SNAPSHOT.** `sales_return_items.unit_price` dan `line_amount`
direkam saat retur disetujui, dan `sales_returns.credit_amount` menyimpan
nilai nota returnya. Harga bergerak -- lewat Price List, lewat diskon
pelanggan, lewat SO berikutnya -- dan nota retur yang ikut bergerak berarti
angka yang sudah disepakati berubah sendiri di belakang punggung orang.
Dijaga `test_the_credit_does_not_move_when_the_invoice_price_changes_later`.

Sumber harganya dua, urutannya tidak boleh dibalik: baris INVOICE untuk produk
yang sama (`amount / weight`, sudah termasuk diskon barisnya), lalu baris SALES
ORDER lewat `InvoiceTotals::line()` -- rumus yang sama persis dengan
`InvoiceResource::billableLines()`, supaya angkanya tidak bisa berbeda dari
invoice yang akan terbit. Produk yang tidak ketemu di keduanya berharga NOL
dan nolnya terbaca di layar; menebak harganya lebih buruk daripada menunjukkan
bahwa ia belum berharga.

**Invoice yang dihapus MELEPASKAN returnya**, bukan menyeretnya ikut hilang.
Barangnya sudah benar-benar kembali ke gudang; yang hilang cuma invoice yang
dipotongnya, dan invoice pengganti untuk surat jalan yang sama memungutnya lagi.

#### Koreksi 4 September 2026 sore: retur lintas pengiriman

Dua koreksi Project Owner yang mengubah bentuknya.

**Retur TIDAK terjadi sebelum invoice.** "retur itu terjadi bukan di hari kirim
tapi h+1 setelah kirim atau lebih", dan "kadang retur itu terjadi malah seminggu
setelahnya setelah invoice terbit". Jadi keadaan normalnya justru INVOICE SUDAH
ADA, dan bisa juga sudah lunas. Jalur "retur menunggu invoice" tetap ada
-- jendelanya sempit antara bukti terima hari-0 dan invoice H+1 -- tetapi ia
pengecualian, bukan aturan.

**Satu retur bisa dari BEBERAPA kiriman.** "kadang ada customer yang terlalu
oper power contoh lion superindo, kadang dia retur dari beberapa kiriman,
makanya di retur itu ada unindentified delivery".

Andaian "satu retur = satu pengiriman = satu invoice" yang dipakai #234 salah,
dan akibatnya retur tanpa surat jalan tidak berfungsi sama sekali: tidak bisa
dipindai (penjaganya mencari tally lewat surat jalan returnya), dan tiap
barisnya berharga nol tanpa gejala.

**Sekarang tautan invoice ada di KARTONNYA**, bukan di returnya. Barcodenya
yang menjawab: barcode -> tally -> surat jalan -> bukti terima -> invoice, lewat
`SalesReturnItem::originDelivery()` dan `billItWasChargedOn()`. Satu retur bisa
memotong beberapa invoice sekaligus, dan itu terbaca di daftar maupun di
ringkasan barangnya.

Barcode unik **per tally**, bukan global -- satu karton yang pernah diretur lalu
dikirim lagi memakai barcode yang sama. Yang diambil **kiriman TERAKHIR**;
itulah yang sedang dikembalikan. Dijaga
`test_a_carton_shipped_twice_credits_its_latest_delivery`.

Barang **timbang ulang** tidak punya jejak itu: ia diberi barcode BARU berawalan
4 saat diretur, dan barcode baru tidak pernah ada di tally mana pun. Untuk
barang semacam itu yang menjawab surat jalan yang tertulis di returnya. Itu
sebabnya `originDelivery()` punya dua jawaban, bukan satu.

**Penjaga barcode berubah bentuk**, dari "harus ada di DO ini" menjadi: pernah
kita kirim (ada di suatu tally); dan kalau returnya menyebut sebuah surat jalan,
tally itu harus miliknya. Melonggarkannya untuk retur tanpa surat jalan tidak
berarti apa saja boleh masuk -- barcode karangan tetap ditolak.

#### Berat fisik dan berat yang dikreditkan -- koreksi 4 September 2026 malam

Batas berat yang dipasang #236 sempat MENOLAK retur yang normal, dan itu
ketahuan dari penjelasan Project Owner:

> "misal kita kirim 1 box 20kg, customer timbang ulang dan ternyata hanya
> 19.80kg, dan itu yang akan di catat customer dan ukuran pembayaran, jadi pas
> do receipt akan d sesuaikan menjadi 19.80 dasar perhitungan invoice"

Yang terpindai saat retur berat KIRIM kita (20,00, dari tally item), sementara
yang ditagihkan berat TERIMA pelanggan (19,80). Setiap box yang selisih
timbangannya sedikit pun tertolak. Dibuktikan dengan test sebelum diperbaiki.

**Kesalahannya memaksa dua angka yang memang tidak harus sama menjadi satu.**

    weight           berat FISIK yang masuk gudang    -> stok
    credited_weight  berat yang pernah DITAGIHKAN     -> uang

Batasnya berhenti menolak dan menjadi pembatas nilai: sisa jatah per (invoice,
produk) dihitung sekali lalu dipakai bersama oleh semua karton di retur itu --
kalau dibaca ulang per baris, dua karton akan melihat jatah yang sama dan
sama-sama lolos penuh. Dijaga
`test_two_cartons_in_one_return_share_the_same_budget`.

Retur berlebihan yang sungguhan tetap tertahan di PINTU MASUK, bukan di
perhitungan uangnya: barcode yang tidak pernah dikirim ditolak, dan barcode
yang sama tidak bisa dipindai dua kali.

**"Received Weight" TIDAK BOLEH DIKUNCI.** Rencana membuat Rejections
satu-satunya jalan menolak box -- sempat dicatat sebagai utang -- DIBATALKAN.
Field itu memang untuk selisih timbangan, dan mengunci besarnya perubahan akan
merusak alur yang benar. Yang tersisa hanya kemungkinan teoretis bahwa seseorang
memakainya untuk menolak satu box utuh lalu membuatkan Sales Return untuk box
yang sama; menurut Owner itu bukan yang terjadi di lapangan.

#### Barang timbang ulang

> "kadang customer retur banyak barang yang kartonnya gak utuh jadi susah dicari
> kode barcodenya, nah akhirnya di barcode ulang bahkan ditimbang ulang jadi
> barcode itu akan baru"

Barcodenya BARU, jadi tidak menunjuk ke kiriman mana pun. Asalnya dulu diambil
dari surat jalan yang tertulis di returnya -- dan retur lintas pengiriman tidak
menyebut surat jalan apa pun. Justru kombinasi itu yang paling mungkin terjadi:
pelanggan besar mengembalikan banyak barang sekaligus, dan sebagian kartonnya
rusak. Akibatnya barang semacam itu berharga NOL tanpa satu pun gejala.

Sekarang asalnya DITANYAKAN: tab Relabel punya pilihan Surat Jalan Asal
(`sales_return_items.origin_delivery_order_id`), bawaannya surat jalan returnya
kalau ada, dibatasi pada surat jalan pelanggan itu sendiri. Kosong pun boleh --
yang hilang cuma harganya, dan nolnya terbaca di layar.

`SalesReturnItem::originDelivery()` menjawab dengan urutan: yang DITULIS
orangnya, lalu barcodenya, lalu surat jalan returnya.

**Nota returnya memuat harga**, dikelompokkan per invoice, karena retur
terjadi H+1 atau lebih -- sering sesudah invoicenya terbit dan berada di tangan
pelanggan. Selama masih Draft dokumennya tidak memuat angka uang sama sekali:
nol di dokumen pelanggan terbaca "gratis", bukan "belum dihitung".

#### Retur SELALU sesudah bukti terima -- SEDANG DIUJI, belum diputuskan

> "urutannya so - tally - do - do receipt - invoice, retur itu pasti setelah do
> receipt, karena kalo belum di receipt berarti masih dalam pengiriman atau baru
> di cek customer dan itu tidak masuk retur itu masuknya tolakan akan ditangani
> di do receipt"

Aturan ini tidak pernah tertulis di kode sampai sekarang. Barcode yang surat
jalannya BELUM punya bukti terima ditolak di halaman Input Barang, dengan pesan
yang mengarahkan ke Approve DO. Inilah penjaga terakhir untuk dua pintu di
bawah -- pintunya kini benar-benar terpisah oleh WAKTU: sebelum bukti terima
Tolakan, sesudahnya Retur Jual.

Tanpa penjagaan itu, tolakan yang salah pintu memasukkan barang ke stok padahal
fisiknya belum kembali, dan memotong tagihan yang belum pernah terbit.

**JANGAN diperlakukan sebagai keputusan final.** Project Owner, 4 September
2026, sesudah penjaganya terpasang:

> "kalau ini maksudnya gak bisa input barcode kalo do nya belum ada di receipt
> akan ditolak saran gw jangan bro, itu memang bagus tapi dilapangan kita gak
> bisa saklek / tapi sementara biarin gitu dulu nanti mau gw uji sendiri, karena
> aturan itu sebenarnya belum diperlukan untuk ada"

Jadi penjaganya DIBIARKAN untuk diuji Owner sendiri, bukan karena sudah
disepakati. Yang ditunggu satu pertanyaan: apakah ia pernah menghalangi di saat
yang wajar -- misalnya barang balik cepat sementara DO-nya belum sempat
di-approve karena orangnya tidak ada atau POD-nya masih di driver.

Dua kemungkinan hasilnya, keduanya sudah jelas:

- **pernah menghalangi** -> penjaganya DICABUT. Tiga penjaga lain (pernah kita
  kirim / tidak lagi di gudang / tidak ada di retur Draft lain) tetap berdiri
  dan tidak bergantung padanya;
- **tidak pernah** -> dipasang JUGA di tab Relabel, baru ia layak disebut
  aturan.

Sebab bentuknya sekarang belum utuh: ia menutup tab Scan dan MEMBIARKAN tab
Relabel terbuka. Kalau aturannya penting ia harus menutup keduanya; kalau tidak
penting ia tidak boleh menutup satu pun. Setengah penjaga persis pola yang
diberantas sepanjang hari ini -- penjagaan di satu lapisan yang membuat orang
mengira sudah aman.

Untuk diingat: **ada DUA pintu barang kembali**, dan keduanya benar.

| | Rejections (Approve DO) | Sales Return |
|---|---|---|
| Kapan | ditolak SAAT dikirim, driver bawa pulang hari itu | sudah diterima pelanggan, dikembalikan H+1 atau lebih |
| Stok | balik lewat hapus tally item (`DO_REJECT`) | balik lewat approve retur |
| Uang | invoice belum pernah terbit, tidak ada yang dipotong | nota retur memotong invoice |

Keduanya tidak bisa dobel: barang yang sudah lewat Rejections tally itemnya
hilang (penjaga pertama menolak) dan barangnya ada di stok (penjaga kedua
menolak).

#### Jawaban Owner atas daftar ganjalan Retur Jual -- 4 September 2026

| Ganjalan | Keputusan |
|---|---|
| Barang retur langsung siap dijual lagi | Sudah ada penanganannya di lapangan, biasanya masuk jalur **Repack**. Dan **modul QC akan dibuat** -- di situ nanti rumah resminya |
| Grade & pH diwarisi dari tally lama | Sama: Repack atau metode lain **sesuai keputusan QC** |
| Retur berharga nol bisa disetujui tanpa peringatan | Biarkan nol dulu sampai HPP ada |
| HPP barang retur, nilai susut kirim | Menunggu **sesi khusus HPP** |

**Untuk yang membangun modul QC nanti:** barang retur adalah salah satu yang
harus dilewatkannya. Sekarang tiap karton retur masuk stok sebagai `IN_STOCK`
dan langsung bisa dijual lagi, dengan grade dan pH yang disalin dari tally
kiriman lamanya -- padahal justru kondisinya yang berubah, dan itu sebabnya ia
diretur. Owner menyatakan di lapangan sudah ada penanganannya lewat Repack;
yang belum ada adalah tempat di SISTEM yang menyatakan lulus atau tidaknya.

**Status `Canceled` DICABUT dari warna badge.** Ia punya warna tetapi tidak ada
satu pun kode yang menyetelnya. Pembatalan sudah punya jalurnya: retur Draft
dihapus (hapus lunak, masih terlihat oleh pemegang
`view_deleted_sales_returns`), retur Approved dibuka kuncinya dulu supaya
stoknya ditarik dan jejaknya tercatat, baru dihapus. Menambah status Canceled
yang sungguhan berarti membuat jalur KEDUA untuk hal yang sama.

**DICABUT dari daftar ganjalan:** "retur yang menunggu invoice tidak ada yang
mengingatkan". Bukti terima yang belum ditagihkan sudah muncul sendiri di
dashboard lewat `PendingTaskWidget::getDraftInvoiceCount()`, dan mengejar bukti
terima itulah yang menyelesaikan returnya. Peringatan tersendiri hanya akan
menjadi angka kedua untuk hal yang sama.

**Yang sengaja tidak dikerjakan:** alokasi yang sudah dilepas TIDAK dipasang
kembali otomatis saat retur di-unlock. Uangnya menjadi deposit dan dipakai lagi
lewat halaman Terima Pembayaran, sama seperti lebih bayar biasa. Memasangnya
kembali berarti menebak pembayaran mana yang dulu menutup invoice mana,
padahal jejaknya sudah tidak ada.

### Repack: pembanding bahan masuk lawan hasil keluar -- 4 September 2026

Sampai hari ini **tidak ada satu baris pun** yang membandingkan
`Repack::materials()` dengan `Repack::results()`. Tombol Lock hanya menyetel
penanda, jadi dokumen dengan bahan 100 kg dan hasil 500 kg bisa dikunci --
stoknya bertambah 400 kg dari udara, dan permanen karena sesudah terkunci tidak
bisa diubah.

Lebih luas: kata `weight` muncul SATU KALI di seluruh `BoningResource.php`, dan
itu `->weight('bold')` -- ketebalan huruf. `Carcass` bahkan tidak punya kolom
berat. **Boning belum dikerjakan**, dan di sana angka masuknya bahkan belum
tercatat.

**Bentuk penjagaannya**, dari dua tawaran Project Owner sendiri -- tolak keras
membuat pekerjaan berhenti saat kenyataan jomplang, peringatan biasa diabaikan:

| | Aturan |
|---|---|
| Selalu | susutnya DIHITUNG dari barisnya, tidak disimpan |
| Ambangnya | satu angka GLOBAL di tabel `settings`, berlaku untuk semua dokumen -- keputusan Owner: "ambang yang diisi qc jangan per batch, berlaku untuk semua" |
| Belum diisi | gerbangnya BELUM MENYALA -- dokumen tetap bisa dikunci, angkanya tetap tercatat |
| Diisi & dilanggar | tombol Lock MATI untuk pengguna biasa, dengan keterangan -- bukan lenyap |
| Yang menembus | pemegang `override_repack_yield`, dengan alasan tertulis yang tersimpan beserta nama dan waktunya |

Gerbangnya sengaja mati saat ambangnya kosong: belum ada satu pun data susut
yang pernah tersimpan, jadi angka apa pun yang dikarang akan salah.
Menghalangi pekerjaan dengan angka yang tidak dipilih manusia mana pun sudah
menjadi kesalahan pada penjaga berat retur hari ini -- tidak diulang.

**Dua izin sengaja dipisah.** `set_repack_yield_limit` MENENTUKAN apa yang
wajar (keputusan mutu, pemegangnya QC); `override_repack_yield` MELEWATI batas
itu untuk satu dokumen. Digabung berarti siapa pun yang boleh menembus juga
boleh menurunkan ambangnya sampai tidak ada lagi yang perlu ditembus, dan
penjagaannya lenyap tanpa satu pun catatan penembusan.

**Hasil lebih berat daripada bahan selalu di luar batas**, berapa pun
ambangnya. Itu mustahil secara fisik; tidak ada persentase yang membenarkannya.

**Warna kolom `lost` dulu TERBALIK.** Ia menghitung `hasil - bahan` lalu
memberi merah pada negatif dan hijau pada positif -- sehingga dokumen yang
hasilnya lebih berat daripada bahannya, yang hampir pasti salah ketik, terbaca
sebagai kabar baik. Sekarang yang ditampilkan susutnya, dan warnanya mengikuti
apakah ia di dalam batas.

**Aturan legacy yang hilang dikembalikan:** hasil tidak bisa diinput sebelum
bahannya ada. Owner menawarkan mencabutnya bila ada pengganti yang lebih baik;
DIPERTAHANKAN, karena tiap hasil LANGSUNG membuat baris `BeefStock` saat
dipindai, bukan saat dikunci. Penjaga di tombol Lock datang terlambat -- dua
ratus hasil sudah masuk stok sebelum ada yang memberi tahu.

**`settings` adalah tabel baru** untuk angka yang dipilih manusia. Sengaja
kecil: kunci, nilai, siapa yang terakhir mengubah. Batas POD di Tally yang
sekarang memakai `session()` -- sehingga angkanya milik satu peramban dan
berbeda antar orang -- sebaiknya kelak pindah ke sini; tidak dikerjakan
sekarang supaya perubahannya tetap satu urusan.

### Boning: berat karkasnya sudah ada, tidak ada yang membacanya -- 4 September 2026

**KOREKSI catatan sebelumnya.** Sempat tercatat bahwa `Carcass` tidak punya
kolom berat. Itu SALAH, dan salahnya karena hanya melihat tabel induk.
Beratnya ada satu tingkat di bawahnya, di `carcass_items`, per ekor:
`carcass_1`, `carcass_2`, `hides`, `tail`.

**Alur lengkapnya**, dari penjelasan Project Owner: PO Cattle -> sapi datang,
dicatat di Cattle Receiving dengan berat surat jalan per eartag -> ditimbang
ulang, selisihnya menjadi Financial Loss -> dipotong sesuai prosedur RPH,
hasilnya dicatat sebagai Carcass per ekor (belahan A, belahan B, kulit,
buntut) -> dilayukan SEMALAM -> besoknya di-boning.

**Satu dokumen karkas PASTI satu kali boning**, dan satu batch boning WAJIB
selesai dalam sehari (alasan mutu). Jadi tidak ada karkas yang terbelah antar
batch, dan susut per batch selalu utuh.

**Yang masuk boning: belahan A + belahan B + BUNTUT.** Kulit dan jeroan tidak
ikut -- keduanya dijual langsung ke kontraktor dan tidak pernah masuk ruang
boning. Buntut ikut karena ia menjadi oxtail, produk jual yang KELUAR dari
boning; kalau buntutnya tidak dihitung sebagai bahan, oxtail yang keluar
membuat hasil tampak lebih berat daripada bahannya.

#### Rendemen karkas HILANG saat ditulis ulang

Aplikasi lama menghitung `$totalCarcass / $totalLive * 100` dan mencetaknya
sebagai **Carcase Yield**. Diperiksa terhadap laporan sungguhan 27 Agustus
2026: 3.943,32 / 6.856,00 = 57,52%, cocok dengan yang tercetak. Aplikasi baru
tidak menghitungnya sama sekali -- **regresi, bukan fitur yang belum dibuat.**

#### Berat OFFAL adalah kesepakatan, bukan pengukuran

    // Offal = total carcase + total tails
    $offal = $totalCarcass + $totalTails;

Rumus ini sempat dituduh SALAH di catatan ini -- karkas ditambah buntut jelas
bukan jeroan. **Tuduhannya yang keliru, bukan kodenya.** Project Owner,
4 September 2026:

> "ketika sapi di potong, beberapa bagian seperti jeroan hati, usus, kepala,
> kaki dan lain-lain itu dipisahkan menjadi 1 item offal nah untuk beratnya
> TIDAK DITIMBANG ... total berat karkas a dan karkas b ditambah buntut yang
> total beratnya sudah ketahuan ITULAH yang jadi berat offal"

Contohnya: karkas A 100 + karkas B 110 + buntut 40 = **offal 250**. Cara ini
berlaku di rumah potong modern, dan angkanya BUKAN pengukuran melainkan
konvensi.

Jadi satu angka yang sama menjawab dua pertanyaan berbeda: berapa yang masuk
boning, dan berapa berat offal yang dijual. `Carcass::offalWeight()` sengaja
diberi nama sendiri walaupun mengembalikan angka yang sama dengan
`boningInputWeight()` -- yang membacanya menanyakan hal berbeda, dan kalau
kesepakatannya kelak berubah hanya salah satunya yang ikut berubah. **Jangan
digabung menjadi satu metode.**

**Pelajaran untuk yang membaca berikutnya:** pengetahuan umum tentang sebuah
kata ("offal artinya jeroan") bukan dasar yang cukup untuk menyebut kode
salah. Yang tampak seperti kekeliruan penamaan ternyata aturan bisnis yang
disengaja, dan menanyakannya lebih murah daripada memperbaikinya.

#### Alur satu batch boning, apa adanya

Diceritakan Project Owner 5 September 2026, sesudah dua kesimpulan keliru
berturut-turut dari potongan kalimatnya. **Baca ini utuh sebelum menyentuh
Boning.**

Hari ini 10 sapi dipotong. Jadilah karkas, offal, dan kulit -- ketiganya sudah
diketahui beratnya (offal 250, kulit 100, misalnya).

1. Orang produksi membuka modul Boning, **membuat boning dan MEMILIH karkas**
   yang tadi dibuat. Bisa memilih BEBERAPA karkas sekaligus.
2. Di dalam boning itu ia membuat **dua label**: offal 250 kg dan kulit 100 kg.
   Sekarang keduanya punya stok.
3. Gunanya: kulit dan offal **diambil kontraktor hari itu juga**. Untuk membawa
   barang ia butuh DO; untuk DO butuh Sales Order, lalu Tally; dan Tally butuh
   STOK. Label boning inilah yang membuat stoknya ada.
4. DO dibuat, barang dijual, bukti terima dicatat, invoice terbit. Selesai
   untuk hari itu -- dagingnya menunggu proses PELAYUAN semalam.
5. **Besoknya** orang produksi membuka LAGI batch boning yang sama, dan
   melanjutkan membuat label untuk item-item daging yang sudah selesai
   dilayukan.

**Jadi tidak pernah ada boning tanpa karkas.** Syarat itu sempat dicabut karena
disangka kulit dan offal dicatat di dokumen boning tersendiri. Salah baca:
keduanya diberi label DI DALAM boning yang sama. Syaratnya dikembalikan.

**Dan satu dokumen boning hidup DUA HARI** -- label by-product hari pertama,
label daging hari kedua sesudah pelayuan. Yang harus selesai dalam sehari
adalah pekerjaan memotong dagingnya, bukan umur dokumennya.

#### SUSUT BONING TIDAK DIHITUNG -- keputusan, bukan kelalaian

Karena kulit dan offal ikut menjadi label di dalam boning, hasil sebuah batch
memuat barang yang TIDAK berasal dari karkasnya:

    bahan = karkas + buntut
    hasil = daging + offal + kulit

Tiap batch akan terbaca hasilnya jauh melebihi bahannya -- alarm palsu pada
SETIAP dokumen, yang justru mengajari orang mengabaikan alarm.

Bisa diperbaiki dengan menandai produk mana yang by-product karkas, tetapi itu
menambah satu daftar yang harus dirawat manusia demi angka yang memang tidak
dibutuhkan. Project Owner memilih **mencabut fiturnya**, 5 September 2026.

Yang ikut dicabut: kolom `bonings.yield_override_*`, izin
`set_boning_yield_limit` dan `override_boning_yield`, setelan
`boning.max_shrink_percent`, serta kolom susut di daftar Boning. Kolomnya
DIHAPUS, tidak dibiarkan menganggur -- pelajaran dari
`invoices.additional_charges` hari yang sama.

Yang TETAP: `Carcass::yieldPercent()` (rendemen karkas, tidak menyentuh hasil
boning sama sekali) dan `Boning::lock()`/`unlock()` yang mengumpulkan syarat
penguncian ke satu tempat.

`CarcassYieldTest::test_boning_deliberately_has_no_shrinkage_calculation()`
menahannya dihidupkan kembali tanpa sengaja.

**Susut REPACK tetap dihitung** -- di sana bahan dan hasil sama-sama daging,
tidak ada by-product yang menumpang lewat.

#### Angka susut boning yang pertama

Dari dokumen sungguhan 28 Agustus 2026, sesudah OFFAL dan KULIT dikeluarkan
dari daftar produk: bahan 3.968,22 kg, hasil 3.938,38 kg, **susut 0,75%**.
Satu batch belum cukup untuk menetapkan ambang, tetapi ia menunjukkan
besarannya -- jauh lebih berguna daripada tebakan.

#### Bentuknya sama persis dengan Repack

Disengaja: dua proses yang menjawab pertanyaan yang sama sebaiknya dijawab
dengan cara yang sama, supaya yang membaca salah satunya sudah mengerti yang
lain. Ambang global di `settings`, gerbang mati selama ambangnya kosong,
penembusan butuh izin sendiri dan alasan tertulis, tombol Lock MATI dengan
keterangan alih-alih lenyap.

### Gudang & Stok, bagian pertama -- 5 September 2026

**Nomor mutasi bisa terpakai dua kali.** `Mutation` memakai hapus lunak tetapi
penomorannya `static::query()`, bukan `static::withTrashed()`. Dokumen yang
dihapus jadi tak terlihat oleh penomoran, dan mutasi berikutnya memakai nomor
yang sama. Dari **enam belas** model yang memakai `DocumentNumber`, hanya yang
ini tertinggal -- karena itu penjaganya ditulis sebagai PEMINDAI POLA
(`StockGuardsTest`), bukan perbaikan satu berkas. Memperbaiki satu berkas tidak
menahan yang keenam belas berikutnya.

**Mutasi kosong bisa dikirim.** Tombol Complete Scan hanya menyetel status,
tanpa memeriksa apakah ada barang yang dipindai. Sekarang tombolnya mati selama
belum ada isinya, dan aksinya memeriksa ulang.

**Product Tracking MENCETAK STOK.** `FoundItemScanner` bukan halaman baca: ia
membuat baris `BeefStock` baru dari isian orang -- satu-satunya tempat di
aplikasi ini yang menambah persediaan tanpa dokumen asal. Sebelumnya ia hanya
dijaga gerbang clusternya, yang berisi izin MELIHAT. Sekarang punya izin
sendiri: `record_found_items`.

**Bug barcode Retur hidup juga di sini.** `strlen >= 26` sebagai penanda sah,
`substr(-4)` yang putus di 10.000, dan `orderBy('barcode','desc')` yang
mengurutkan sebagai teks. Bentuk yang sama sudah diberantas di
`InputReturnItems` pada #230; menemukannya lagi di berkas lain adalah alasan
penjaganya ditulis sebagai pemindai teks, bukan sekadar perbaikan.

Catatan: `strlen($barcode) >= 26` yang LAIN di berkas itu -- saat mengurai
barcode yang dipindai -- SENGAJA DIBIARKAN. Ia menjaga offset `substr()`, bukan
menilai sah atau tidaknya sebuah barcode. Dua hal berbeda yang kebetulan
berbentuk sama.

**Stock Aging: policy menyebut izin yang tidak pernah ada.**
`create_beef_stock_aging`, `edit_beef_stock_aging`, `delete_beef_stock_aging`
tidak pernah di-seed, dan halamannya hanya punya rute `index`. Tidak berbahaya,
tetapi terbaca seolah menjaga sesuatu. Sekarang resource-nya menolak tegas
seperti `BeefStockMovementResource`.

**TERBUKA:** mengirim dan menerima mutasi belum punya izinnya sendiri; keduanya
menumpang akses halaman. Pola yang sama dengan Approve/Unlock retur sebelum
#230 -- tetapi menambahkannya akan menyembunyikan tombolnya sampai Owner
mencentang, dan mutasi kemungkinan dipakai harian. Menunggu jawaban Owner.

### Pengguna DINONAKTIFKAN, tidak dihapus -- 5 September 2026

Keputusan Project Owner: *"user mah jangan ada hapus aktif non aktif aja"*.

Alasannya bukan sekadar kehati-hatian. Ada **37 kunci asing** yang menunjuk ke
`users`, dan tiga di antaranya dulu memakai **CASCADE**:

    material_requisitions.user_id
    product_requisitions.user_id
    material_findings.created_by

Menghapus satu pengguna akan ikut menghapus permintaan bahan dan permintaan
produk yang pernah ia buat. Saat ditemukan, ada 5 dan 3 dokumen yang berdiri di
atas kunci itu. Lima belas kunci lain memakai `nullOnDelete()`, yang diam-diam
menghapus jejak "siapa yang mengerjakan" dari dokumen yang tetap ada. Dan
`users` TIDAK memakai hapus lunak, jadi tidak ada yang bisa dipulihkan.

`UserPolicy::delete()`, `restore()`, dan `forceDelete()` mengembalikan `false`
untuk SIAPA PUN, termasuk programmer -- berbeda dari hampir semua penjagaan
lain di aplikasi ini. Yang ditahan bukan kewenangan melainkan akibatnya, dan
akibatnya sama saja siapa pun yang menekan. Tombol hapusnya juga dicabut dari
daftar; membiarkannya berdiri sambil ditolak policy hanya menawarkan sesuatu
yang tidak akan pernah berhasil.

Ketiga cascade tetap diubah menjadi RESTRICT, dan definisinya diperbaiki di
migrasi ASLINYA juga -- supaya instalasi baru tidak membangun ulang bahaya yang
sama lalu menambalnya sendiri beberapa langkah kemudian. Penjagaan di policy
bisa dilepas orang berikutnya; kunci asing menolak di lapisan yang tidak bisa
dilewati kode aplikasi mana pun.

#### `hasPermission()` mengingat jawabannya selama satu permintaan

Sebelumnya tiap pemanggilan menembakkan satu kueri, dan pemanggilnya terus
bertambah: hampir tiap tombol yang menggerakkan angka sungguhan dijaga izin.
Sekarang seluruh izinnya diambil SEKALI lalu diingat.

**Akibat yang harus diketahui:** menyematkan izin lalu menanyakannya dalam
permintaan yang SAMA akan menjawab dengan keadaan lama. Di aplikasi hal itu
tidak terjadi -- form User menyimpan lalu memuat ulang halamannya. Di pengujian
ia terjadi, dan jawabannya `actingAs($user->fresh())` atau
`forgetCachedPermissions()`.

Empat test lama tersandung ini, dan satu di antaranya membuka kekeliruan yang
sudah lama ada: `CashBookTest` mengoper `$outsider->fresh()` ke
`CashBookResource::canViewAny()`, yang **tidak menerima argumen sama sekali**.
PHP mengabaikannya tanpa suara, dan testnya lolos hanya karena izin dulu dibaca
ulang dari basis data setiap kali.

#### Yang TIDAK perlu diperbaiki di rumpun ini

`ActivityPolicy` mengembalikan `false` untuk create, update, delete, restore,
dan forceDelete -- persis yang seharusnya untuk catatan audit.
`ForceChangePassword` juga sudah benar. Dicatat supaya tidak ada yang
"merapikan" keduanya di kemudian hari.

### Kerugian menyimpan JUMLAH, bukan hanya rupiah -- 4 September 2026

Susut kirim di halaman Approve DO sudah dicatat sejak lama, tetapi rupiahnya
DIPAKU NOL dan kilogramnya hanya ada di dalam kalimat catatan. Laporan kerugian
menampilkan Rp 0 untuk tiap susut kirim, dan angka kg-nya tidak bisa dijumlah,
disaring, atau diurut.

`financial_losses` sekarang punya `quantity` dan `unit`. Susut kirim mengisinya;
`amount` MASIH nol dan itu disengaja.

**Kenapa bukan dinilai sekarang.** Menilai susut kirim dengan harga jual
melebih-lebihkan -- perusahaan tidak kehilangan sebesar harga jual, melainkan
sebesar modalnya ditambah margin yang tidak jadi didapat. Angka yang benar HPP,
dan HPP menunggu B.O.M. Project Owner memilih memindahkan kuantitasnya sekarang
supaya saat HPP tiba rupiahnya tinggal `quantity x HPP` dari kolom yang sama,
tanpa menggali ulang ratusan catatan lama.

**Yang harus disadari:** sampai HPP ada, laporan kerugian TETAP menampilkan
Rp 0 untuk susut kirim. Kolom ini tidak membuat uangnya benar, ia membuat
datanya siap. `FinancialLoss::isNotPricedYet()` membedakan nol yang berarti
"belum dinilai" dari nol yang berarti "memang tidak rugi", dan tabelnya
menuliskan bedanya.

Cattle Weighing memakai kolom yang sama. Ia sudah menghitung rupiahnya tetapi
membuang berat susutnya begitu saja -- dua modul kerugian di satu aplikasi yang
menyimpan hal berbeda.

### Yang belum sempat diperiksa di jahitan Payable

Alur pelunasan di `ViewPayable` sudah dibaca dan terlihat wajar (memperbarui `paid_amount`, `balance`, `status`, dan pembayarannya otomatis masuk buku kas lewat model event `SupplierPayment::created`) — **tetapi belum ditutup test**. Itu titik lanjut yang paling dekat.

### "Cek" berarti MENYELURUH -- aturan kerja, 5 September 2026

> "pas gw bilang cek tolong cek menyeluruh termasuk bahasa dan cek semua
> bagian, jadi jangan sampe nanti bulak balik, kan kita lagi telusur modul,
> masa nanti kita balik lagi padahal udah dinyatakan beres"

Sebuah modul yang dinyatakan ✅ **tidak boleh dikunjungi ulang** untuk hal yang
seharusnya terlihat pada penyisiran pertama. Karena itu sekali sebuah modul
disisir, yang diperiksa BUKAN hanya temuan yang menarik:

- logika dan penjagaannya;
- **bahasa** -- teks yang ditulis langsung di kode tanpa `__()`, DAN kunci
  terjemahan yang berbahasa Indonesia;
- izin yang menjaganya;
- policy-nya, termasuk izin yang disebut tetapi tidak pernah di-seed;
- penomoran dokumennya bila ada;
- aksi hapus dan akibat berantainya.

Kesalahan yang memicu aturan ini: rumpun Gudang & Stok dinyatakan beres
padahal baru `ScanMutation` yang disisir bahasanya. Tujuh belas teks masih
ditulis langsung di kode dan sebelas kunci masih berbahasa Indonesia di
modul yang sama.

**Utang bahasa itu SUDAH HABIS, 5 September 2026.** Lihat bagian di bawah.

### Sekali sisir, tuntas -- penegasan Owner, 5 September 2026

> "gw tegaskan ya kemungkinan kita gak akan balik ke modul yang udah di sisir,
> jadi ketika sisir modul beresin semua, kecuali gw minta sesuatu ditunda"

Tidak ada lagi kategori "utang yang akan dibereskan saat modulnya disentuh
lagi". Yang tersisa setelah sebuah modul dinyatakan ✅ hanyalah dua hal:
keputusan yang memang sudah diambil, dan pekerjaan yang **Owner sendiri** minta
ditunda. Selain itu, tidak ada.

### Utang bahasa dihabiskan -- #267, 5 September 2026

Registernya mencatat 64 kunci. Yang sebenarnya ada **127**.

Selisihnya bukan kelalaian mencatat, melainkan cacat pada penjaganya.
`BilingualParityTest::indonesianKeys()` menemukan kunci Indonesia dengan
**daftar kata**, dan daftarnya hanya berisi 34 kata. Kunci yang kebetulan tidak
memuat satu pun dari 34 kata itu lolos tanpa gejala: `Tampilkan Exp Date di
Label?`, `Kunci Repack (Final)`, `Stok Aktual`, `Periode Awal`, dan enam puluh
lainnya.

**Angka yang salah lebih berbahaya daripada tidak ada angka sama sekali.** 64
terbaca sebagai utang terukur yang hampir habis, sementara 63 sisanya tidak
terlihat oleh siapa pun -- termasuk oleh penjaga yang seharusnya melihatnya.

Yang dikerjakan: 127 kunci diganti menjadi Bahasa Inggris, 7 kunci mati
dibuang, 21 teks yang ditulis langsung tanpa `__()` dilewatkan `__()`,
registernya **dikosongkan menjadi `[]`**, dan daftar katanya dilebarkan dari 34
menjadi 190 kata.

#### Yang SENGAJA tetap berbahasa Indonesia

Tiga hal di bawah ini bukan utang. Ini keputusan, dan tidak perlu ditinjau
ulang kecuali Owner memintanya.

**1. Dokumen cetak dan ekspor PDF** (`resources/views/print/`,
`resources/views/exports/`) -- 122 baris di 63 berkas. Keputusan Owner: biarkan
Indonesia. Invoice dan surat jalan pergi ke pelanggan Indonesia. Kalau isinya
mengikuti bahasa antarmuka operator, operator yang memilih Bahasa Inggris akan
mencetak invoice berbahasa Inggris untuk pelanggan Indonesia. Bahasa sebuah
dokumen ditentukan oleh siapa yang membacanya, bukan oleh setelan orang yang
menekan tombol cetak.

**2. Teks yang DITULIS KE BASIS DATA** -- catatan pergerakan stok, jejak audit,
alasan pembatalan: `'Mutasi Masuk ' . $nomor`, `'Tolakan dari DO#'`, `'Temuan
Saat Stock Opname'`, dan sejenisnya. Menerjemahkannya saat ditulis berarti isi
basis data mengikuti bahasa orang yang kebetulan menekan tombolnya, sehingga
satu kolom memuat dua bahasa bercampur selamanya. Itu catatan, bukan
antarmuka.

**3. Perintah artisan dan baris log** -- `NotifyDuePayables`, `TaskNotifier`,
dan kawan-kawan. Pembacanya yang merawat sistem, bukan pengguna aplikasi.

#### Penjaga barunya

Ratchet lama hanya mengawasi KUNCI `__('...')`. Teks Indonesia yang ditulis
langsung -- `->label('Alasan Pengembalian')` -- bukan kunci, jadi ia lolos
sepenuhnya. Itulah bentuk yang paling sering muncul.

Sekarang ada dua penjaga tambahan di `BilingualParityTest`: satu memindai
pemanggilan yang menghasilkan teks layar di `app/`, satu lagi memindai teks
mentah di Blade halaman aplikasi. Keduanya mengecualikan `print/` dan
`exports/` sesuai keputusan di atas.

### Stock Overview -- #269, 5 September 2026

Dua resource: `BeefStockResource` (daging) dan `MaterialStockResource` (bahan
penolong). Keduanya laporan; justru itu yang membuat kesalahannya sulit
terlihat -- tidak ada yang gagal, angkanya saja yang salah.

#### Total tidak sama dengan jumlah kolomnya

Keempat kolomnya dipatok mati pada `warehouse_id` 1 dan 2 serta `grade_id` 1
dan 2, di LIMA tempat: query, kolom tabel, baris jumlah per kategori di Blade,
ekspor Excel, dan ekspor PDF. Kolom **Total tidak ikut dipatok** -- ia
menjumlah seluruh baris `IN_STOCK`.

Grade yang aktif ada lima (CHILL, FROZEN, A, B, R) dan setiap form yang membuat
stok menawarkan seluruh grade aktif. Satu karton ber-grade A masuk ke Total
tetapi tidak punya kolom, sehingga Total lebih besar daripada jumlah kolom yang
terlihat dan tidak ada yang bisa menunjuk selisihnya ada di mana.

**Keputusan Owner:** kolomnya tetap per gudang, gradenya lima di tiap gudang
(Jonggol dan Perum sama-sama punya CHILL, FROZEN, A, B, R), dan kolom yang
tidak ada datanya jangan ditampilkan. Owner juga menegaskan gudangnya
kemungkinan besar tetap dua.

Sekarang kolomnya lahir dari `BeefStockResource::stockBuckets()` -- kombinasi
gudang x grade yang benar-benar punya baris `IN_STOCK`. Total selalu sama
dengan jumlah kolom yang terlihat, bukan karena dijaga melainkan karena tidak
ada kombinasi berisi yang bisa kehilangan kolomnya.

#### Halaman read-only yang punya tombol hapus stok

`canCreate/canEdit/canDelete` semuanya `false`, tetapi relation manager-nya
punya aksi hapus baris stok. Tiga hal sekaligus:

- izinnya `delete_beef_stocks`, dan izin itu **tidak pernah dibuat**, sehingga
  hanya akun programmer yang lolos dan tidak ada cara memberikannya kepada
  orang gudang;
- dari 24 pemanggilan `BeefStockMovement::create`, 23 menulis `created_by`.
  Yang satu tidak: justru aksi ini;
- `BeefStock` tidak memakai hapus lunak, jadi barisnya benar-benar hilang dan
  catatan pergerakan itulah satu-satunya yang tersisa.

**Keputusan Owner:** fiturnya memang dibutuhkan -- untuk barang yang tercatat
di sistem tetapi fisiknya tidak ada -- dengan hak akses tersendiri, dan wajib
benar-benar tercatat di `beef_stock_movements`. Izinnya kini dibuat lewat
migrasi, `created_by` ditulis, dan alasannya wajib diisi.

#### Izin yang hanya hidup di seeder tidak pernah sampai ke server

`DatabaseSeeder` mengatur ulang kata sandi superuser, jadi ia TIDAK BOLEH
dijalankan di server. Akibatnya setiap izin yang ditambahkan ke seeder sesudah
penyemaian pertama tidak pernah ada di sana: barisnya tertulis rapi di kode,
tetapi tidak muncul di form Hak Akses dan tidak bisa dicentang siapa pun.

Dua belas izin berada dalam keadaan itu, termasuk `record_payable_compensations`
yang sudah pernah diminta untuk dicentang. Semuanya dibuat lewat migrasi.

**Aturannya sejak sekarang: izin baru dibuat lewat MIGRASI.** Seeder hanya
untuk pemasangan pertama. Dijaga
`StockOverviewTest::test_every_permission_the_code_asks_for_actually_exists`.

Tiga belas izin lain disebut policy tetapi tidak pernah ada -- `create_beef_stocks`,
`edit_beef_stock_movements`, `delete_receivables`, dan seterusnya. Semuanya
diganti `false` apa adanya. Perilakunya tidak berubah sedikit pun (izin yang
tidak ada selalu menjawab `false`); yang berubah hanya kejujurannya, karena
sebelumnya terbaca seolah ada hak yang bisa diberikan.

#### Penyamaran yang punya pintu belakang

Saat opname material berjalan, kolom stok di layar menjadi `***`. Tetapi kedua
tombol ekspor mencetak angka aslinya, dan filter "Below Min. Stock" tetap
menyaring memakai angka asli -- daftar yang tersisa sudah menjawab pertanyaan
yang seharusnya dijawab oleh hitungan fisik.

Aturannya juga ditulis empat kali di satu berkas. Sekarang satu rumah:
`MaterialStockTake::isCounting()`.

Yang TIDAK diubah: `WarehouseFreezeService` menganggap opname berjalan hanya
saat `IN_PROGRESS`, sementara penyamaran memakai DRAFT/IN_PROGRESS/REVIEW. Itu
dua pertanyaan yang berbeda -- membekukan transaksi lain daripada menyembunyikan
angka -- dan kapan transaksi dibekukan adalah keputusan modul Stock Take yang
belum disisir.

Perlu dicatat juga: opname DAGING memakai DRAFT/IN_PROGRESS tanpa REVIEW, dan
itu bukan ketidakkonsistenan. Hanya opname material yang punya tahap REVIEW.

#### PDF Stok Material mencetak strip semua

Seluruh kolomnya membaca `$record->material->...`, padahal resource-nya
mengirim model `Material` yang tidak punya relasi bernama `material` --
template itu ditulis untuk baris `MaterialStock`, lalu model resource-nya
berubah dan templatenya tertinggal.

Karena setiap pembacaannya berakhir `?? '-'`, tidak ada satu pun error: PDF-nya
terbit rapi, isinya strip semua, min stock selalu 0,00, dan penanda merah "di
bawah minimum" tidak pernah menyala karena membandingkan `qty < 0`.

#### Klik baris ditolak

Model kedua resource ini `Product` dan `Material`, bukan `BeefStock` dan
`MaterialStock`. `canViewAny()` ditulis sendiri memakai `view_beef_stocks`,
tetapi `canView()` yang tidak ditulis jatuh ke `ProductPolicy` dan meminta
`view_products`. Orang gudang melihat daftarnya, mengeklik barisnya -- yang
memang dibuat bisa diklik -- lalu menemukan 403.

#### Utang yang dicatat, tidak dikerjakan

`resources/views/filament/admin/resources/beef-stock/table.blade.php` adalah
salinan view bawaan Filament sepanjang 1449 baris yang sudah meleset 163 baris
dari aslinya. Sebagian besar selisihnya `<style>` yang memang tidak bisa
ditulis sebagai kelas Tailwind (panel admin tidak memuat hasil build CSS
aplikasi), sisanya memindahkan header action ke baris toolbar dan baris jumlah
per kategori. Upgrade Filament tidak akan menyentuh berkas ini.

### Stok hanya tahu SEKARANG; riwayatnya di buku besar -- #273, 5 September 2026

> Keputusan Owner: "stock itu memang hanya mencatat stock sekarang jika ada
> yang keluar dihapus, tujuannya biar itu enteng aja, tapi riwayatnya ada di
> stock movement"

`beef_stocks` bukan tabel riwayat dan memang tidak dirancang begitu. Barang
yang keluar DIHAPUS barisnya -- Tally, Repack, dan Mutasi semuanya begitu --
supaya tabel yang dibaca sepanjang hari tetap ringan.

Konsekuensinya satu: seluruh riwayat bergantung pada `beef_stock_movements`.
Dua hal yang membuatnya sanggup memikul itu, dan keduanya sudah diperiksa:

- **29 titik** yang mengubah stok, seluruhnya menulis catatan pergerakan;
- baris stok **tidak pernah disunting**. Tidak ada satu pun perubahan
  `weight`, `qty_pcs`, `warehouse_id`, atau `grade_id` pada baris yang sudah
  ada. Sekali lahir, angkanya tetap sampai barisnya dihapus.

Sifat kedua itu yang paling berharga: tidak ada perubahan diam-diam yang bisa
lolos dari buku besar.

#### Yang TIDAK bisa dijawab kode

Apakah buku besarnya utuh di data yang sudah berjalan. Untuk itu ada
`php artisan stock:reconcile` -- hanya membaca, aman dijalankan di server.

Ujinya satu kalimat: **menghitung ulang sampai sekarang harus sama persis
dengan isi `beef_stocks`.** Kalau cocok, posisi tanggal mundur bisa dipercaya.

Perintahnya juga menghitung tersendiri **barang di stok yang barcodenya tidak
pernah punya catatan masuk** -- stok yang sudah ada sebelum buku besarnya mulai
mencatat. Tanpa dipisahkan, ia terbaca seolah bukunya bolong, padahal yang
kurang justru titik awalnya, dan salah membaca sebabnya membuat orang mencari
kesalahan di tempat yang keliru.

#### Batas yang harus ikut setiap kali angka tanggal mundur dicetak

`beef_stock_movements` hanya punya `created_at`. **Tidak ada kolom tanggal
dokumen.** Barang yang datang Senin tetapi baru diinput Selasa terhitung di
hari Selasa. Untuk posisi akhir bulan biasanya cukup; untuk rekonsiliasi
harian yang ketat, tidak.

Peringatan itu dicetak setiap kali `--date` dipakai, dan ada test yang
memastikan ia tidak bisa hilang. Angka yang benar tetapi disalahpahami sama
merugikannya dengan angka yang salah.

Halaman "Posisi Stok per Tanggal" menunggu hasil `stock:reconcile` bersih
lebih dulu. Membuat laporan tanggal mundur sebelum ada buktinya berarti
menerbitkan angka yang belum tentu benar dengan tampilan yang meyakinkan.

### Posisi stok per tanggal: filter di ATAS tabel yang sama -- #279, 5 September 2026

Percobaan pertama (#277) membuatnya sebagai halaman tersendiri. Itu salah
bentuk, dan Owner membetulkannya:

> "posisi stock pertanggal lu bikin cluster baru ya? maksud gw sih bukan
> seperti itu / diatas tabel stock nya ada filter tanggal jadi datanya akan
> berubah sesuai tanggal"

Satu tabel, satu tempat. Halamannya beserta view dan test-nya dihapus.

- **Kosong (bawaan)** = posisi sekarang, dibaca dari `beef_stocks`. Tabel itu
  yang memegang kebenaran tentang stok hari ini, dan tidak diganti hanya
  karena buku besarnya juga bisa menjawab.
- **Diisi tanggal** = posisi AKHIR HARI itu (23:59:59), dihitung ulang dari
  `beef_stock_movements`. `beef_stocks` tidak bisa menjawabnya sama sekali:
  barang yang keluar dihapus barisnya.

Peringatan "tanggalnya waktu input, bukan tanggal dokumen" muncul di atas
tabel HANYA saat tanggal mundur dipilih. Memasangnya sepanjang hari untuk
angka yang memang milik hari ini hanya melatih orang mengabaikannya.

#### Dua jebakan yang harus diingat kalau bagian ini disentuh lagi

**1. Tanggalnya menentukan KOLOM, bukan hanya baris.** Kombinasi gudang x
grade yang ditampilkan adalah yang ada isinya pada tanggal itu. Ini yang
membuat filter tanggal di sini berbeda dari filter biasa.

**2. Filament membangun tabelnya SEKALI, di `bootedInteractsWithTable()`, dan
boot berjalan sebelum nilai properti yang baru dipasang.** Untuk filter biasa
itu tidak masalah -- nilainya dibaca saat query dijalankan, jadi selalu
mutakhir. Untuk kolom, tidak: kolomnya sudah terbentuk sejak boot.

Percobaan memasang tanggalnya di `booted()` halaman daftar GAGAL persis karena
itu, dan gagalnya halus -- tanggal yang baru dipilih baru berlaku pada
interaksi berikutnya, sementara layar menampilkan angka tanggal lama dengan
filter yang sudah menunjuk tanggal baru. Tidak ada error apa pun.

Yang benar: `BeefStockResource::table()` membaca tanggalnya dari
`$table->getLivewire()`, dan `ListBeefStocks::updatedTableFilters()`
membangun ulang tabelnya begitu tanggalnya berganti.

#### Bug laten di view fork yang baru meledak sekarang

`beef-stock/table.blade.php` memanggil `x-filament-tables::header` tanpa
`:actions-position`, padahal komponennya membacanya. Blok itu hanya dirender
kalau tabelnya punya heading atau description -- dan sampai sekarang tabelnya
tidak pernah punya keduanya, jadi bug itu tidur sejak fork-nya dibuat.
Begitu description dipasang, halamannya mati dengan "Undefined variable
$actionsPosition". Sudah ditambal.

Ini persis jenis biaya yang dimaksud catatan tentang fork 1449 baris itu.

#### Yang TIDAK dibawa dari percobaan pertama

Halaman #277 menutup angkanya selama opname daging berjalan. Aturan itu masuk
akal untuk halaman tersendiri, tetapi di tabel utama artinya layar yang
dipakai sepanjang hari ikut gelap selama opname. Stock Overview memang sudah
menampilkan berat stok saat ini selama opname sejak dulu, jadi yang berlaku
tetap seperti semula.

`StockTake::isCounting()` tetap dipertahankan -- ia dipakai penyamaran enam
digit terakhir barcode di daftar stok, dan itu memang perlu satu rumah.

### Stock Take -- #283, 5 September 2026

Modul ini satu-satunya yang boleh menghapus stok tanpa dokumen penjualan apa
pun. Penjagaannya diperiksa lebih keras daripada modul lain, dan yang
ditemukan sepadan dengan itu.

#### Tombol yang menghapus stok tidak dijaga izin apa pun

"Finish Opname" menghapus PERMANEN setiap baris berstatus MISSING dari
`beef_stocks` -- dan `BeefStock` tidak memakai hapus lunak -- lalu
menambahkan yang UNEXPECTED sebagai stok baru. Satu-satunya syarat
menampilkannya: statusnya `IN_PROGRESS`. Siapa pun yang boleh MELIHAT daftar
opname bisa menjalankannya.

Sekarang dijaga `finish_stock_takes`, dibuat lewat migrasi.

#### Pembekuan gudang bisa nyangkut mati

`WarehouseFreezeService::$bypassed = true` dipasang di awal transaksi dan
dikembalikan `false` di BARIS TERAKHIR transaksi itu. Kalau transaksinya gagal
di tengah, nilainya tidak pernah dikembalikan -- dan karena ia properti
STATIS, seluruh sisa permintaan itu berjalan tanpa pembekuan sama sekali,
tepat pada saat opname sedang berlangsung. Sekarang `try`/`finally`.

#### Penomoran barcode: bukan tiga tempat, TUJUH

Bentuk yang sama sudah ditambal dua kali sebelumnya (#230 Retur, #269 Temuan),
dan kali ini ditemukan lagi di Opname. Penjaganya waktu itu hanya menyebut
NAMA BERKAS yang ditambal -- penjaga semacam itu tidak pernah menahan berkas
berikutnya.

Begitu penjaganya diubah memindai seluruh `app/`, ia langsung menemukan
**empat berkas lagi**: `LabelingBoning`, `LabelingGoodsReceiptProduct`,
`InputHasilRepack`, dan `ScanTally`. Jadi tujuh tempat, bukan tiga.

Ketiga bentuk salahnya sama:

- `strlen($barcode) >= 26` sebagai syarat sah. Owner sudah menegaskan tidak
  semua barcode 26 karakter; begitu baris terakhirnya kebetulan barcode lama
  yang lebih pendek, urutannya kembali ke 1 dan melahirkan barcode kembar.
- `substr(-4)` pada baris TERAKHIR MENURUT ID, bukan urutan TERBESAR.
- `orderBy('barcode', 'desc')` yang mengurutkan sebagai TEKS.

Khusus di Opname ada satu lagi yang lebih buruk: penomorannya hanya melihat
`beef_stocks`, padahal barcode temuan ditulis ke `stock_take_items` dan baru
pindah ke stok saat opnamenya diselesaikan. Dua temuan dengan produk, tanggal,
berat, dan pcs yang sama dalam satu opname karena itu mendapat barcode YANG
SAMA PERSIS.

Sekarang satu rumah: `App\Support\BarcodeSequence`.

#### Umur simpan: satu aturan, ENAM salinan yang tidak sama

**Keputusan Owner: "chill 3 bulan, frozen, a, b dan r setahun".**

Sebelum ini aturannya ditulis enam kali, dan salinannya berbeda isi:

    Boning            in_array($gradeId, [1, 3])   grade A -> 3 bulan
    GR Product        in_array($gradeId, [1, 3])   grade A -> 3 bulan
    Tally (relabel)   in_array($gradeId, [1, 3])   grade A -> 3 bulan
    Repack            $gradeId === 1               grade A -> 1 tahun
    Stock Take        $gradeId === 1               grade A -> 1 tahun
    Temuan            $gradeId === 1               grade A -> 1 tahun

Satu karton grade A mendapat tanggal kedaluwarsa berbeda semata karena pintu
mana yang dilewatinya. Tidak ada error; yang berbeda hanya tanggal yang
tercetak di stiker, dan itu baru ketahuan setelah barangnya ada di tangan
pelanggan. Menurut keputusan Owner, tiga salinan yang memasukkan grade 3 yang
keliru.

Sekarang satu rumah: `App\Support\ShelfLife`, dengan penjaga yang menolak
salinan ketujuh.

#### Laporan "lebih dari 60 hari" hanya untuk chill

Owner menegaskan umur simpan hanya jadi soal untuk produk berpendingin.
Kodenya memang sudah begitu, tetapi caranya rapuh: ia mencocokkan NAMA grade
dengan `like '%CHILL%'`. Sekali saja namanya diubah dari layar Master Data,
laporannya kosong tanpa satu pun error -- dan tidak ada yang bisa membedakan
"tidak ada barang tua" dari "penyaringnya sudah tidak cocok". Sekarang ia
memakai daftar grade yang sama dengan aturan umur simpan.

#### Sisanya

- Pemindaian masih jalan setelah opname SELESAI. Yang ditolak hanya status
  `DRAFT` -- status yang tidak pernah ditulis kode mana pun, jadi penjagaannya
  tidak pernah menahan apa pun. Sekarang `StockTake::isCountable()`.
- Penjaga hapus hanya ada di halaman View; halaman Edit dan hapus massal tidak
  menjaga apa pun. Sekarang satu rumah, `StockTake::isDeletable()`. Perlu
  dicatat: menghapus opname yang sedang berjalan juga MENCAIRKAN pembekuan
  gudang, karena baris terhapus lunak tidak lagi terlihat oleh penjaganya.
- Snapshot ribuan baris disisipkan tanpa transaksi. Snapshot separuh tidak
  terlihat sebagai kerusakan -- ia terbaca sebagai opname yang barangnya
  memang cuma segitu, lalu selisihnya dihapus dari stok saat diselesaikan.
- `__('Could not find product code ' . $productCode)` -- kunci terjemahan
  disusun dengan penyambungan teks, sehingga setiap kode produk melahirkan
  kunci sendiri dan tidak satu pun bisa diterjemahkan.
- Statusnya kini punya konstanta. `DRAFT` dan `CANCELED` tidak pernah ditulis
  kode mana pun, tetapi tetap didaftarkan: basis data yang berjalan tidak bisa
  diperiksa dari sini, dan membuang nilai yang ternyata masih ada barisnya
  akan membuat dokumen lama kehilangan warnanya tanpa gejala.

#### Pelajarannya

**Penjaga yang menyebut satu nama berkas hanya menjaga berkas itu.** Dua kali
bug barcode ditambal dengan penjaga semacam itu, dan dua kali ia lolos ke
berkas berikutnya. Penjaga baru harus memindai, bukan menyebut nama -- dan
begitu dipindai, jumlah sebenarnya empat kali lipat dari yang dikira.

### Opname Material -- #285, 5 September 2026

> Keputusan Owner: "harusnya punya konsep sama dengan stock daging"

#### DUA tombol "selesaikan opname", dan hasilnya berbeda

Ini temuan utamanya.

    ManageMaterialStockTakeItems   StockService::adjustStock(selisih)
      (DRAFT/IN_PROGRESS)          menambahkan SELISIH, lewat service yang
                                   mengunci baris dan menulis buku besar

    EditMaterialStockTake          $stock->qty = $item->physical_qty
      (REVIEW)                     MENIMPA dengan angka hitungan, menulis stok
                                   dan buku besar dengan tangan, tanpa
                                   penguncian, melewati service sepenuhnya

Dua jalur untuk satu tindakan, dengan ARTI yang berbeda. Kalau stok bergerak
sejak hitungan dimulai, keduanya menghasilkan angka akhir yang berlainan. Dan
hanya yang kedua yang mencatat `completed_by` dan `completed_at`, jadi separuh
opname di sistem tidak punya nama penyelesainya.

Sekarang satu jalur: `MaterialStockTake::applyToStock()`, lewat `StockService`
supaya penguncian dan pencatatan buku besarnya sama dengan seluruh pergerakan
material lain. Ada penjaga yang menolak berkas mana pun di modul ini menulis
stok sendiri lagi.

#### Tidak ada pembekuan sama sekali

Opname daging membekukan seluruh penulisan stok lewat `WarehouseFreezeService`.
Sisi material tidak punya padanannya.

Itu bukan soal kerapian melainkan aritmetika: `system_qty` diambil sebagai
SNAPSHOT saat dokumennya dibuat, dan `difference_qty` dihitung terhadap angka
itu. Kalau material masuk atau keluar di tengah hitungan, selisih yang
tersimpan mengukur jarak ke angka yang sudah tidak ada lagi -- dan tidak ada
satu pun gejala yang memberitahu.

Keputusan Owner: bekukan juga. Sekarang ada `MaterialStockFreezeService`,
dikaitkan ke event `MaterialStock` persis seperti `BeefStock`, dengan
`bypass()` yang memakai `finally` sejak awal.

#### Tidak boleh ada dua opname berjalan sekaligus

Berlaku untuk KEDUA sisi, daging dan material. Dua dokumen berarti dua snapshot
dan dua penerapan selisih ke stok yang sama -- angka yang sama dipotong dua
kali. Pembekuan tidak menahannya: yang dibekukan penulisan STOK, bukan
pembuatan dokumen opnamenya.

Ditolak saat dibuat, dengan menyebut dokumen mana yang sedang berjalan --
bukan dengan menyembunyikan tombolnya, yang hanya membuat orang bertanya ke
mana perginya.

#### Material dihitung dalam BILANGAN BULAT

> Keputusan Owner: "material itu gak ada qty koma-komaan"

Penguraian lamanya membuang setiap titik sebagai pemisah ribuan, sehingga
mengetik `12.5` diam-diam menjadi `125` -- sepuluh kali lipat, tanpa satu pun
gejala, di isian yang langsung memotong atau menambah stok. Dan di layar
pindai daging titik justru pemisah DESIMAL: dua layar opname di aplikasi yang
sama membaca angka dengan cara yang berlawanan.

Sekarang yang memuat pemisah desimal DITOLAK dengan pesan, bukan ditebak.
Kolom basis datanya tetap `decimal(12,2)` dan tidak disentuh.

#### Sisanya

- Kedua tombol selesai tidak dijaga izin apa pun; sekarang
  `finish_material_stock_takes`, dibuat lewat migrasi.
- Penjaga hapus tidak seragam: aksi tabel hanya memeriksa status, halaman Edit
  punya Delete/ForceDelete/Restore tanpa penjagaan apa pun, dan hapus massal
  juga tidak. Sekarang satu rumah, `MaterialStockTake::isDeletable()`.
- Snapshot dibuat di luar transaksi dan tanpa dipecah per bagian.
- `__('Sesuai')` kunci berbahasa Indonesia; enam kalimat di halaman Edit
  ditulis langsung tanpa `__()`; judul halaman memakai kunci berakhiran " - "
  lalu disambung teks.
- Statusnya kini punya konstanta. Berbeda dari opname daging, material memang
  punya tahap REVIEW -- itu bukan ketidakkonsistenan.

### Perapian setengah jalan lebih berbahaya daripada sebelum dirapikan -- #287, 6 September 2026

Pada #285 kunci `__('Sesuai')` diganti menjadi `__('Matches')` di
`ManageMaterialStockTakeItems`, DAN entrinya dihapus dari `lang/en.json` serta
`lang/id.json`. Satu berkas terlewat: `ItemsRelationManager` masih
memakainya.

Hasilnya lebih buruk daripada sebelum dirapikan. Sebelumnya kuncinya berbahasa
Indonesia tetapi punya terjemahan; sesudahnya ia tidak punya apa-apa, jadi
Laravel menampilkan kuncinya sendiri dan pengguna berbahasa Inggris membaca
"Sesuai".

**Kalau sebuah kunci dibuang dari berkas bahasa, pemakaiannya di kode harus
dicari SEMUA lebih dulu.** Penjaga bahasa tidak menangkapnya karena kata
"sesuai" memang tidak pernah ada di daftar katanya.

#### Penjaganya sudah tiga kali menuduh komentar sendiri

`keysWrittenInCode()` membaca berkas sebagai teks biasa, sehingga contoh kunci
lama yang ditulis DI DALAM KOMENTAR -- justru komentar yang menerangkan apa
yang sedang diperbaiki -- ikut terbaca sebagai pelanggaran.

Jalan keluar yang gampang adalah mengaburkan komentarnya, dan itu membuang
keterangan yang paling berguna. Yang benar: komentar dibuang lebih dulu, lewat
token PHP untuk berkas biasa dan lewat pola untuk Blade (isi `{{ }}` tidak
terbaca sebagai token PHP).

Sudah dibuktikan masih menggigit sesudah diubah, dengan pelanggaran sengaja.

#### 178 kunci Inggris belum terdaftar -- diukur, belum dikerjakan

Dari 1.171 kunci `__()` di kode, **178 tidak ada di `lang/en.json`**. Untuk
pengguna berbahasa Inggris tidak ada yang rusak -- Laravel menampilkan
kuncinya sendiri, dan kuncinya memang Bahasa Inggris. Yang tidak kebagian
justru pengguna berbahasa INDONESIA: teks itu tidak pernah bisa diterjemahkan.

Penjaga hardcode tidak menangkapnya karena ia hanya mencari teks berbahasa
Indonesia. Angkanya dicatat di sini supaya tidak hilang; mengerjakannya satu
pekerjaan tersendiri, bukan titipan.

### Sisir ulang empat modul stok -- #289, 6 September 2026

Owner meminta Stock Aging, Product Tracking, Opname Material, dan Stock
Movements disisir ulang sekaligus. Tiga di antaranya sudah pernah dinyatakan
✅, dan Stock Movements adalah satu-satunya modul yang dulu dinyatakan beres
TANPA satu baris pun diubah. Ternyata di sanalah temuan terbesarnya.

#### Peta jenis pergerakan tidak cocok dengan yang ditulis aplikasi

Bentuk yang sudah tiga kali ditambal di modul lain (Invoice, Sales Order,
Tally), muncul lagi -- di dua sisi sekaligus.

**Daging:** aplikasi menulis **19** jenis, penyaringnya menawarkan **10**, dan
salah satu dari sepuluh itu -- `TALLY_REVERT` -- tidak pernah ditulis satu
baris kode pun. Sembilan jenis tidak bisa disaring sama sekali, termasuk
seluruh penerimaan, mutasi, retur, dan opname.

**Material:** aplikasi menulis **9**, penyaringnya menawarkan **4**, dan
`ISSUE` tidak pernah ditulis. Enam tidak bisa disaring, termasuk seluruh
pemakaian material.

Yang hilang tidak pernah terlihat sebagai error -- penyaringnya hanya
kekurangan pilihan. Yang berlebih lebih halus: pilihan hantu yang selalu
mengembalikan daftar kosong, sehingga terbaca sebagai "memang tidak ada
datanya".

**Dan `VOID_STOCK` diberi warna HIJAU.** Itu penghapusan stok manual -- barang
KELUAR, satu-satunya aksi manual yang menghancurkan baris stok -- ditampilkan
dengan warna yang berarti masuk.

Sekarang satu rumah: `BeefStockMovement::TYPES` dan
`MaterialStockMovement::TYPES`, memetakan jenis ke ARAHNYA. Warnanya lahir
dari arah itu, penyaringnya lahir dari daftar yang sama, dan
`StockMovementTypesTest` memeriksa dua arah: setiap jenis yang ditulis kode
harus terdaftar, dan setiap yang terdaftar harus benar-benar ditulis.

#### `condition` diisi teks, bukan grade

`BeefStockMovement::grade()` menyatakan kolom `condition` menyimpan `grade_id`.
Delapan belas dari sembilan belas penulis memang begitu. Satu tidak:
`FoundItemScanner` menulis `'GOOD'`.

Akibatnya kolom Grade di daftar pergerakan KOSONG untuk setiap barang temuan --
tidak ada grade ber-id "GOOD". Dijaga test yang menolak teks apa pun di kolom
itu.

#### Teks yang bersembunyi di dalam string berinterpolasi

`FoundItemScanner` menyusun dua kalimat Indonesia yang tampil di layar lewat
interpolasi:

    $historyMessage = "Histori Barang ditemukan. Posisi Terakhir di
                       Gudang {$warehouseName} (Proses: {$type}).";

Penjaga hardcode yang ada hanya memeriksa ARGUMEN pemanggilan seperti
`->label('...')`. Teks yang ditugaskan ke variabel lalu dipakai belakangan
tidak pernah dilihatnya, padahal ia sama-sama tampil di layar.

Penjaga baru memakai token `T_ENCAPSED_AND_WHITESPACE`, yang hanya muncul di
dalam kutip ganda berisi variabel dan tidak pernah dihasilkan komentar -- jadi
ia tidak bisa menuduh keterangannya sendiri, kesalahan yang sudah tiga kali
terjadi pada penjaga bahasa yang lain.

Saat dipasang, sisa pelanggarannya **nol** -- dua kalimat itu satu-satunya.
Jadi penjaganya keras sejak awal, tanpa daftar toleransi.

#### Pelajaran yang berulang

Modul yang dinyatakan beres TANPA ada yang diubah patut dicurigai. Bukan karena
kodenya pasti buruk, melainkan karena "tidak menemukan apa-apa" dan "tidak
memeriksa cukup dalam" menghasilkan catatan yang persis sama.

### Temuan Material -- #291, 6 September 2026

Modul ini menambah stok bahan dari isian orang, tanpa dokumen asal apa pun --
padanan `FoundItemScanner` di sisi daging.

#### Tidak ada policy, tidak ada satu pun izin

Laravel mengizinkan apa saja ketika sebuah model TIDAK PUNYA policy. Modul ini
tidak punya policy dan tidak punya satu pun izin, jadi siapa pun yang bisa
membuka rumpun Materials Stock -- termasuk yang hanya diberi
`view_material_stocks` -- bisa menambah stok bahan sebanyak apa pun, lalu
menghapusnya lagi dan menariknya kembali.

Bentuk yang sama sudah ditambal di `FoundItemScanner` pada #269. Sekarang
dijaga `record_material_findings`, dibuat lewat migrasi.

#### Kerusakan yang dibawa perbaikan kemarin

Penyesuaian stok temuan dilakukan di event `created`, SESUDAH barisnya
tersimpan. Sejak stok material ikut dibekukan selama opname (#285),
penyesuaian itu bisa ditolak -- dan barisnya sudah terlanjur ada.

Sudah dibuktikan dengan probe, bukan dibaca dari kode: baris temuan tersimpan
(1), catatan pergerakan kosong (0). Dokumen yang mengaku menambah stok padahal
tidak ada satu pun pergerakan yang tercatat.

Sekarang pembekuannya diperiksa di `creating` dan `deleting` -- sebelum
barisnya ada, dan sebelum barisnya hilang. Ditolak utuh, bukan setengah jalan.

**Pelajarannya: perbaikan yang memasang penolakan baru harus ditelusuri ke
setiap penulis yang lewat jalur itu.** Pembekuan dipasang di satu tempat, dan
yang patah justru modul lain yang tidak ikut disentuh.

#### Nomor dokumen yang dipakai ulang

Penomorannya ditulis sendiri, tidak lewat `DocumentNumber`: membaca dokumen
TERAKHIR MENURUT ID pada tanggal yang sama, lalu memungut empat digit
terakhirnya dengan regex. Tanpa penguncian, jadi dua orang yang menyimpan
bersamaan mendapat nomor yang sama.

Lebih buruk: modelnya tidak memakai hapus lunak. Menghapus satu temuan
MEMBEBASKAN nomornya -- dan penghapusan itu sendiri menulis catatan pergerakan
yang MENYEBUT nomor itu sebagai acuan. Nomor yang sama lalu dipakai temuan
berikutnya, sehingga dua dokumen berbeda dirujuk satu nomor di buku besar.

Sekarang `DocumentNumber::next()` dengan `withTrashed()`, dan modelnya memakai
hapus lunak.

#### Sisanya

- Jumlahnya menerima pecahan (`step(0.01)`), padahal keputusan Owner
  "material itu gak ada qty koma-komaan" sudah diterapkan di isian opname.
  Dua layar yang sama-sama mengubah stok bahan, dua aturan berbeda.
- Temuan tidak boleh disunting: stoknya sudah terlanjur bergerak.

#### Yang dicatat, tidak dikerjakan

Menghapus temuan lama yang materialnya sudah terpakai akan mendorong stok
menjadi NEGATIF -- `StockService::adjustStock()` tidak pernah menjaga batas
bawah. Itu berlaku untuk seluruh pergerakan material, bukan khusus modul ini,
jadi bukan titipan untuk penyisiran ini.

### Keputusan Owner sebelum sesi malam -- 6 September 2026

Owner meninggalkan pekerjaan semalaman dengan empat keputusan berikut. Semua
dijawab SEBELUM pekerjaannya dimulai, tepat supaya tidak ada yang ditebak.

**1. Stok material TIDAK BOLEH minus.** `StockService::adjustStock()` tidak
pernah menjaga batas bawah, sehingga menghapus temuan lama yang materialnya
sudah terpakai mendorong stok ke bawah nol. Keputusan: **tolak**. Stok minus
selalu tanda ada yang salah dicatat, bukan keadaan yang sah.

**2. Seluruh 178 teks Inggris yang belum terdaftar dikerjakan.** Untuk
pengguna berbahasa Inggris tidak ada yang rusak -- kuncinya memang Inggris.
Yang tidak kebagian pengguna INDONESIA: teks itu tidak pernah bisa
diterjemahkan.

**3. Wewenang semalaman: merge dan deploy seperti biasa.** Setiap perbaikan
masuk hosting setelah test hijau, sama seperti sepanjang sesi.

**4. Migrasi DATA diizinkan.** Owner: "boleh, gw percaya". Wewenang itu tidak
menghapus kewajiban berhati-hati: migrasi tetap dibuat idempoten, punya
`down()` yang jujur, dan hanya dijalankan bila memang ada gunanya -- bukan
untuk kerapian semata.

**Daftar pekerjaan yang ditunda dipindahkan ke berkas tersendiri:**
[`.agents/tertunda.md`](tertunda.md). Berkas itu memuat yang menunggu HPP,
menunggu BOM, menunggu QC, menunggu keputusan Owner, yang sudah diputuskan
TIDAK dikerjakan, utang teknis yang terlihat, dan izin yang menunggu
dicentang.

### Halaman persetujuan terbuka lewat alamatnya -- #293, 6 September 2026

Pemindaian seluruh `app/` mencari aksi yang mengubah keadaan tanpa satu pun
pemeriksaan izin menemukan enam belas. Yang paling tajam bukan tombolnya,
melainkan HALAMANNYA.

**Lima halaman tidak punya `canAccess()` sama sekali:** empat halaman
persetujuan permintaan (Review dan Approve Finance, untuk beef maupun
material) dan halaman persetujuan Surat Jalan.

Izinnya ADA. Sudah di-seed, muncul di form Hak Akses, dan diperiksa ketika
memutuskan apakah TAUTANNYA ditampilkan di daftar. Tetapi halamannya sendiri
tidak memeriksa apa pun.

Sudah dibuktikan sebelum diperbaiki, dengan probe:

    punya approve_product_requisitions?   false
    boleh buka halaman Approve Finance?   true
    boleh buka halaman Review?            true

Pengguna dengan hanya `view_product_requisitions` bisa membuka halaman
"Approve & Generate PO" dan menerbitkan Purchase Order.

**Izin yang terlihat menjaga sesuatu padahal tidak menjaga apa pun lebih
berbahaya daripada tidak ada izin sama sekali** -- ia membuat orang yang
mencentangnya percaya pintunya sudah terkunci.

#### Tombol yang berakibat uang atau stok, tanpa izin

- **Kunci/buka kunci GR** (beef dan material). Mengunci MENERBITKAN hutang ke
  pemasok; membukanya MENGHAPUS hutang itu. Syaratnya dulu hanya "dokumennya
  punya barang". Izin baru: `lock_goods_receipt_products`, `lock_gr_materials`.
- **Batalkan persetujuan Surat Jalan.** Menghapus tanda terimanya dan
  mengembalikan barang tolakan ke Tally. Izin baru: `approve_delivery_orders`,
  dipakai juga oleh halaman persetujuannya.
- **Batalkan Purchase Order** (beef dan material). Izin baru:
  `cancel_purchase_products`, `cancel_purchase_materials`.
- **Hapus GR.** Izinnya SUDAH ADA sejak awal -- `delete_goods_receipt_products`
  -- hanya tidak pernah diperiksa di tombolnya.

#### Yang SENGAJA dibiarkan tanpa izin

Dicatat di dalam penjaganya sendiri, sebagai daftar yang harus dibaca sebelum
ditambah: kirim/terima mutasi (keputusan Owner), batal pindai di dalam opname
yang sedang berjalan, dan batal Sales Order dari layar draft tally.

#### Stok material tidak boleh minus

Keputusan Owner malam ini. `StockService::adjustStock()` tidak punya batas
bawah sama sekali, sehingga menghapus temuan yang materialnya sudah terpakai
mendorong saldonya menjadi minus.

Stok minus tidak pernah berarti "gudangnya berhutang barang". Ia selalu
berarti ada yang salah dicatat -- dan begitu tersimpan, yang salah itu ikut
mengalir ke laporan, ke opname, dan ke penilaian persediaan, tanpa satu pun
gejala. Ditolak dengan menyebut sisa yang sebenarnya.

### 161 kunci yang tidak pernah bisa diterjemahkan -- #295, 6 September 2026

Keputusan Owner: kerjakan sekalian.

Dari 1.141 kunci `__()` yang dipakai kode, **161 tidak pernah terdaftar** di
`lang/en.json` maupun `lang/id.json`. Untuk pengguna berbahasa Inggris tidak
ada yang rusak -- Laravel menampilkan kuncinya sendiri, dan kuncinya memang
Bahasa Inggris. Yang tidak kebagian justru pengguna INDONESIA: teks itu tidak
pernah bisa diterjemahkan, dan tidak ada satu pun gejala yang memberitahu.

Seluruh penjaga bahasa yang sudah ada tidak menangkapnya karena semuanya
mencari teks berbahasa INDONESIA. Teks Inggris yang tidak diterjemahkan lolos
seluruhnya -- lubang yang bentuknya berlawanan dengan yang selama ini dijaga.

Sesudah 161 kunci itu didaftarkan, sisanya NOL. Penjaga barunya karena itu
keras sejak awal, tanpa daftar toleransi: setiap kunci yang dipakai kode wajib
terdaftar di kedua berkas bahasa.

**Istilah yang memang dipakai apa adanya di lingkungan kerja ini tidak
dipaksakan diterjemahkan:** PO, GR, DO, Tally, Opname, Repack, Grade, Barcode,
Draft, Kg, Pcs. Menerjemahkan istilah yang sehari-hari diucapkan dalam bentuk
aslinya justru membuat layarnya lebih sulit dibaca, bukan lebih mudah.

#### Komentar sendiri, keempat kalinya

Pemindai yang membaca berkas sebagai teks biasa kembali menuduh komentar yang
MENERANGKAN kunci lama. Kali ini `__('Sesuai')` di dalam komentar #287 muncul
sebagai kunci yang katanya masih dipakai.

Pola ini sudah berulang empat kali. Setiap pemindai kunci di proyek ini
sekarang membuang komentar lebih dulu -- lewat token PHP untuk berkas biasa,
lewat pola untuk Blade.

### Cara kerja yang disepakati Owner

- Perbaiki langsung bila penyebabnya **sudah pasti dari membaca kode**; hemat token, jangan buat probe sekali pakai.
- Tetap **buktikan dengan menjalankan** bila dugaannya menyangkut perilaku runtime yang bisa meleset — dua bug pekan ini hanya ketahuan karena dijalankan, dan salah satunya (`UNIQUE constraint` saat GR dikunci ulang) tidak terlihat sama sekali dari membaca kode. Bedanya: tulis pembuktiannya langsung sebagai test permanen, bukan probe yang dibuang.
- Deploy dikerjakan sendiri lewat SSH (`-tt`, lihat bagian akses server), lalu laporkan hasilnya.


---

## #297 -- Lima nomor dokumen diterbitkan di luar `DocumentNumber::next()`

Penjagaan pola yang dipasang di #29x hanya memeriksa berkas yang memuat
`str_pad`. Dua nomor -- `MR#` dan `BR#` -- memakai `sprintf('%03s')`, jadi
tidak pernah tersentuh sama sekali. Ini bentuk kesalahan yang sudah berulang
di proyek ini: penjaganya menjaga SATU EJAAN dari sebuah pola, bukan polanya.

Lima tempat yang ditemukan:

| Nomor | Cara lamanya |
|---|---|
| `SWM-GRB#` | baca baris TERAKHIR MENURUT ID, terima nomornya kalau panjangnya > 2, tanpa mengunci apa pun |
| `SWM-MPO#` | `count() + 1` atas PO tahun berjalan |
| `SWM-BPO#` | sama |
| `MR#` | `count() + 1`, lalu `sprintf('%03s')` |
| `BR#` | sama |

**Kenapa `count()` salah.** Menghitung baris bukan hal yang sama dengan
mengambil nomor TERTINGGI. Sekali ada satu baris yang benar-benar hilang,
hitungannya turun dan nomor yang sudah terpakai diterbitkan lagi -- ditolak
unique index dengan galat SQL mentah di tengah hari kerja.

**Dan `lockForUpdate()` pada sebuah `count()` tidak mengunci apa pun ketika
hasilnya nol** -- tidak ada baris yang bisa dikunci. Dokumen PERTAMA setiap
tahun karena itu justru yang paling rawan kembar, persis pada saat tidak ada
yang mengawasi.

Format nomornya tidak berubah sedikit pun.

### Penjaga `withTrashed` terlalu sempit

`StockGuardsTest` mencari teks harfiah `static::withTrashed()`. `self::` sama
benarnya, tetapi dibaca sebagai pelanggaran. Penjaganya diperbaiki supaya
menjaga ADANYA `withTrashed`, bukan kata mana yang menyebut kelasnya.

### Berkas uji tertimpa

`tests/Feature/DocumentNumberingTest.php` sempat TERTIMPA seluruhnya waktu
dua penjagaan baru ditulis -- enam uji lama ikut hilang. Dipulihkan dari
`git show HEAD:` sebelum di-commit, dan dua penjagaan baru DITAMBAHKAN ke
bawahnya, bukan menggantikannya. Berkas uji lama diperiksa dulu isinya
sebelum ditulis.

---

## #299 -- Susur modul Financial Loss (Weight Loss)

Modul terakhir yang belum disisir. Empat temuan.

### Saringan sumber menuliskan daftarnya sendiri

Kode menulis DUA sumber kerugian -- `Cattle Weighing` dan `Delivery Order` --
tetapi saringan di layar hanya memuat satu, dengan komentar *"More can be
added here later"* yang tidak pernah ditepati. Susut kirim ada barisnya di
tabel, hanya tidak pernah bisa dipilih.

Bentuk kesalahan yang sama persis dengan tipe pergerakan stok (10 dari 19,
lalu 4 dari 9) dan umur simpan (enam salinan, tiga jawaban berbeda): daftar
yang ditulis tangan selalu ketinggalan dari yang benar-benar ditulis kode,
dan ketinggalannya tidak menimbulkan galat apa pun.

Sumbernya kini satu tetapan di `FinancialLoss`, dengan penjaga pola yang
menolak sumber yang ditulis sebagai teks lepas.

### Susut sapi hilang ketika harganya belum ketemu

`calculateAndSaveFinancialLoss()` menyimpan kerugian hanya bila RUPIAHNYA
lebih dari nol. Harga dicari di tiga tempat; bila ketiganya nol, pengalinya
nol, rupiahnya nol, dan barisnya masuk ke cabang `else` lalu DIHAPUS.
Kilogram yang benar-benar susut lenyap tanpa galat.

Susut kirim di Surat Jalan sudah lama menyimpan beratnya dengan `amount` nol
sambil menunggu HPP. **Keputusan: yang menentukan ada-tidaknya kerugian
adalah BERATNYA, bukan rupiahnya** -- dua tempat yang menghitung hal yang
sama harus menjawab sama. Rupiahnya menyusul begitu HPP ada, tinggal
`quantity x HPP` dari kolom yang sudah terisi.

### Rentang tanggal menyaring diam-diam

Penunjuk saringan disembunyikan selama nilainya masih bawaan (bulan
berjalan), sehingga layarnya terlihat menampilkan seluruh kerugian padahal
sedang menyaring -- dan TOTAL di bawah tabel ikut tersaring. Rentangnya
sekarang selalu terlihat.

### `pay_purchase_materials` tidak pernah dibuat

Hanya hidup di seeder. Saudaranya `pay_purchase_products` sudah dibuatkan
migrasi 5 September; yang material tertinggal -- persis karena daftarnya
disalin sebagian.

Penjaga baru di `UserPermissionFormTest`: setiap izin yang disebut
`hasPermission()` di seluruh `app/` wajib benar-benar ada sesudah
penyemaian. Basis data server diperiksa langsung: 206 izin, lengkap. Yang
kurang cuma basis data lokal.

---

## #301 -- Centang Hak Akses yang tidak berakibat apa-apa

Sisiran menyeluruh: setiap izin yang ADA di form Hak Akses diperiksa apakah
benar-benar dibaca kode.

### Repack terhapus tidak bisa dilihat siapa pun

`Repack` memakai hapus lunak dan `RepackPolicy` punya `restore()`, tetapi
tidak ada satu pun layar yang menampilkan baris terhapusnya. Akibatnya izin
memulihkan tidak pernah bisa dipakai, dan repack yang telanjur terhapus
hilang untuk selamanya dari pandangan. Dipasang pola yang sudah dipakai
tujuh belas Resource lain sejak susur Invoice.

### Penjaga arah sebaliknya

`DeletedRecordVisibilityTest` sudah menjaga izin yang DIPAKAI tetapi tidak
pernah dibuat. Lubang yang bentuknya berlawanan -- izin yang DIBUAT tetapi
tidak pernah dibaca -- tidak dijaga sama sekali, dan lebih sulit disadari:
centangnya ada, bisa diberikan, dan pemberinya percaya sudah memberi hak
yang sebenarnya tidak pernah sampai.

Daftar pengecualiannya BERALASAN, bukan daftar toleransi: empat izin stok
(stok tidak memakai hapus lunak, pergerakan stok tidak boleh dihapus karena
ia jejak audit), dua izin yang layarnya berdiri di atas `CustomerGroup`, dan
satu untuk layar Material Adjustment yang tidak pernah dibuat.

### Komentar sendiri, KELIMA kalinya

`test_no_resource_drops_the_soft_delete_scope_for_everyone` menuduh komentar
yang MENERANGKAN kenapa `withoutGlobalScopes` telanjang tidak boleh dipakai.
`resourceSources()` sekarang membuang komentar lewat token PHP, sama seperti
pemindai lain di proyek ini.

**Aturannya sudah jelas: setiap pemindai baru membuang komentar lebih dulu,
tanpa kecuali.**

### Yang tidak diputuskan sendiri

Dua belas centang tanpa akibat masuk `tertunda.md` bagian D. Membuang baris
izin ikut memutus lekatannya ke pengguna yang telanjur dicentang -- itu
keputusan Owner, bukan keputusan yang pantas diambil sendiri.

### Diperiksa dan ternyata bersih

Status hantu: setiap nilai status yang ditulis kode diperiksa apakah ada yang
membacanya -- saringan, lencana, atau query. Tidak ada yang menggantung.

---

## #303 -- Kegagalan yang ditangkap tanpa jejak, dan mask uang

### `catch` yang memberitahu layar tetapi tidak mencatat apa pun

Laravel mencatat setiap pengecualian yang TIDAK ditangkap. Begitu sebuah
`catch` memasangnya, tanggal, pengguna, dan jejak tumpukannya hilang --
tersisa notifikasi merah yang lenyap begitu layarnya ditutup.

Dua puluh lima `catch` di sembilan belas berkas berada dalam keadaan itu.
Bentuknya selalu sama dan selalu TERLIHAT LENGKAP, dan itulah yang membuatnya
bertahan lama: penggunanya diberi tahu, jadi tidak ada yang terasa salah.

**Keputusan: `report($e)`, bukan `Log::error()` bikinan sendiri.** Ia memberi
jejak tumpukan penuh, dan menghormati daftar jangan-catat Laravel -- sehingga
`ValidationException` seperti penolakan stok minus tidak ikut membanjiri log.

Empat `catch` yang isinya BENAR-BENAR kosong sengaja tidak disentuh.
Semuanya sudah berkomentar dan memang pada tempatnya. Kekosongannya terlihat
langsung oleh siapa pun yang membacanya; yang berbahaya justru yang terlihat
sudah lengkap.

### Mask uang di atas nilai berdesimal

Nilai `decimal(15,2)` sampai ke form sebagai `"1200000.00"`; mask uang
membuang karakter non-digit, jadi dua nol di belakang titik ikut terbaca --
Rp 1,2 juta tampil Rp 120 juta, tanpa galat apa pun. Tujuh tempat sudah
memakai `formatStateUsing`, jadi tidak ada yang perlu diperbaiki. Yang
ditambahkan hanya penjaganya, supaya salinan berikutnya tidak lahir tanpa
pemformat.

### Saringan tanggal yang menyaring diam-diam: kenapa hanya satu layar

`CashBookResource` memakai pola yang sama dengan Financial Loss sebelum #299
-- bawaan bulan berjalan, penunjuk disembunyikan -- dan itu SENGAJA
DIBIARKAN. Ia tidak punya baris total, jadi tidak ada angka yang bisa
disalahbaca sebagai keseluruhan. Yang membuat Financial Loss berbeda adalah
`Sum` di bawah kolomnya.

Diperiksa menyeluruh: hanya satu tabel di seluruh aplikasi yang punya baris
total sekaligus saringan tanggal berbawaan. Jangan "rapikan" CashBook
mengikuti Financial Loss -- bedanya disengaja.

---

## #305 -- Pembekuan gudang lewat `bypass()`, bukan properti statis telanjang

Sisi material sudah memakai `MaterialStockFreezeService::bypass(callable)`
sejak #285; sisi daging masih menyetel `$bypassed` sendiri dan menambalnya
dengan `try/finally` di tempat.

Tambalan di tempat menyelesaikan berkas itu, bukan bentuknya. Pemakai KEDUA
tinggal menulis dua baris berurutan di berkas lain, dan tidak ada yang
mengeluh -- persis bentuk kesalahan yang berulang di proyek ini.

Sekarang keduanya sama, dan pemulihannya ada di DALAM pembantunya: satu kali,
untuk semua.

### Penjaganya juga diganti

Penjaga lama menyebut SATU BERKAS dan mencocokkan satu bentuk `try/finally`
yang persis. Ia membuktikan berkas itu benar hari itu dan tidak menahan apa
pun. Penggantinya memindai seluruh `app/`: tidak ada yang boleh menyetel
`$bypassed` sendiri di luar `app/Services/`. Uji perilakunya juga diganti --
sekarang benar-benar melempar kegagalan dari dalam `bypass()` dan memeriksa
keadaan sesudahnya, bukan mencocokkan teks.

### Diperiksa dan ternyata bersih

- **Tombol yang mengubah data tanpa bertanya**: enam belas kandidat dipindai,
  semuanya ternyata sudah punya modal berisi form (yang sendirinya sudah
  konfirmasi), cuma tautan kembali, atau penanda scan yang bisa diulang.
  `cancel_receive` di penerimaan mutasi hanya membatalkan TANDA scan --
  stoknya baru ditulis saat "Complete Receiving", jadi tidak ada yang rusak.
- **`ReceiveMutation` menulis `BeefStock` langsung**, tidak lewat
  `StockService`. Aman: pembekuan gudang dijaga di event model `BeefStock`,
  bukan di service, jadi jalur mana pun tetap kena.

### Dicatat, tidak dikerjakan

`auth()->id() ?? 1` di tiga belas tempat mengaku-akukan tindakan kepada
pengguna id 1 kalau tidak ada yang login. Hari ini tidak pernah terjadi --
tidak ada perintah konsol atau job yang menulis stok, dan seluruh jalur itu
ada di dalam halaman Filament yang selalu punya pengguna. Masuk `tertunda.md`
bagian F, bukan diperbaiki: mengubah kolomnya jadi nullable menyentuh banyak
layar yang menampilkan nama pembuatnya.

---

## #307 -- PPN pembelian daging selalu nol

Kolom penentunya bernama `is_tax_11`. Sisi pembelian DAGING menanyakan
`has_tax` -- kolom yang tidak pernah ada: tidak ada kolomnya, tidak ada
accessor-nya, tidak ada migrasinya.

Eloquent menjawab `null` untuk kolom yang tidak ada. Tidak ada galat, tidak
ada peringatan; jawabannya cuma SELALU "tidak memungut". Empat tempat
menanyakannya dengan nama yang salah, dan keempatnya salinan dari sisi
material yang menanyakannya dengan benar.

**Yang membuatnya berbahaya:** `Payable::generateForGoodsReceiptProduct()`
menghitung PPN-nya DENGAN BENAR dari kolom yang sungguhan. Jadi PO daging ke
pemasok PKP mengatakan satu angka dan hutangnya mengatakan angka lain --
selisihnya persis sebelas persen, tanpa satu pun gejala.

Basis data lokal dan server diperiksa langsung: belum ada satu pun permintaan
atau PO daging ke pemasok PKP. Perbaikannya karena itu berlaku maju saja,
tanpa migrasi data.

### Tarifnya jadi satu tempat

`0.11` ditulis di sepuluh tempat. Selama tarifnya tidak berubah semuanya
kebetulan sama; begitu berubah, yang terlewat tidak mengeluh -- ia cuma
menghasilkan angka lain. Semuanya kini lewat `Supplier::ppnAtas()` dan
`Supplier::isPkp()`.

Penjaga `has_tax` juga memeriksa bahwa kolomnya memang benar-benar TIDAK ADA,
supaya penjelasannya ditinjau ulang kalau suatu saat kolom itu dibuat.

### Diperiksa dan ternyata bersih

Kolom yang diisi lewat `create()` tetapi tidak ada di `$fillable` -- Laravel
membuangnya diam-diam. Seluruh `app/` dipindai: nihil. Lima yang sempat
tertuduh ternyata kunci array di dalam `__()` yang bersarang, bukan kolom.

---

## #309 -- Properti yang dibaca tetapi tidak pernah ada

Lanjutan #307. Kalau `has_tax` bisa hidup bertahun-tahun tanpa ketahuan,
saudaranya pasti ada. Seluruh `app/` dan `resources/views` dipindai.

Dua lagi ditemukan, dan keduanya di BERKAS YANG DIKIRIM KE LUAR:

- `received_box` / `received_weight` -- kolomnya `box` dan `weight`. Layar
  Detail Surat Jalan BENAR (punya `getStateUsing` sendiri); ekspor Excel
  mengosongkan kedua kolomnya dan PDF-nya mencetak 0,00.
- `item_name` -- bukan kolom sama sekali. Layar dan berkas ekspor Filament
  benar karena masing-masing punya `->state()`; ekspor Excel di halaman
  daftar selalu kosong.

**Bentuk yang sama pada ketiganya: layarnya benar, berkas yang dikirim ke
luar salah.** Tidak ada yang mengeluh karena tidak ada yang memeriksa berkas
ekspor sebaris demi sebaris -- dan orang yang menerimanya bukan orang yang
bisa membandingkannya dengan layar.

Aturan nama barang invoice ditulis ulang di TIGA tempat, dan yang ketiga
menuliskannya dengan cara yang berbeda. Sekarang jadi accessor, dan ketiganya
membaca dari sana.

### Penjaganya sengaja kasar

Ia tidak tahu variabelnya model yang mana, jadi menerima properti apa pun
yang merupakan kolom di tabel -- atau VIEW -- mana pun. Ia melewatkan
salah-tabel, tetapi menangkap yang tidak ada di mana pun, dan justru bentuk
itulah yang selama ini lolos.

`Schema::getViews()` WAJIB ikut: `invoice_reconciliation_view` sebuah view,
dan tanpa itu `row_type` serta `charge_name` ikut tertuduh.

Delapan belas nama dikecualikan dengan alasan tertulis: semuanya alias yang
lahir di dalam query itu sendiri (`withCount`, `withSum`, `selectRaw`, kolom
hasil `join`).

---

## Catatan susur malam 6 September 2026 -- yang diperiksa dan ternyata bersih

Bagian ini sengaja ditulis. Pemeriksaan yang TIDAK menemukan apa-apa sama
pentingnya dengan yang menemukan: tanpa catatan ini, susur berikutnya akan
mengerjakan ulang semuanya.

- **Kolom yang diisi lewat `create()` tetapi tidak ada di `$fillable`** --
  Laravel membuangnya diam-diam. Seluruh `app/` dipindai: nihil. Lima yang
  sempat tertuduh ternyata kunci array di dalam `__()` yang bersarang.
- **Status hantu** -- tiap nilai status yang ditulis kode diperiksa apakah ada
  yang membacanya (saringan, lencana, query). Tidak ada yang menggantung.
  `unsubscribed` yang sempat tertuduh ternyata kunci JSON, bukan status baris.
- **Mask uang tanpa `formatStateUsing`** -- tujuh tempat, semuanya sudah
  benar. Yang ditambahkan cuma penjaganya.
- **Ekspor yang mengabaikan saringan layar** -- dua puluh lima jalur ekspor
  diperiksa, semuanya memakai `getFilteredTableQuery()`.
- **Berat yang dipotong `(int)`** -- `sales_order_items.weight` dan
  `cattle_receiving_items.initial_weight` memang bertipe `int` di basis data.
  Pesanan dan penerimaan sapi dicatat dalam kilogram bulat; desimalnya hidup
  di tally dan surat jalan. Konsisten, bukan cacat.
- **Tombol yang mengubah data tanpa bertanya** -- enam belas kandidat,
  semuanya sudah punya modal berisi form, cuma tautan kembali, atau penanda
  scan yang bisa diulang.

---

## #312 -- Fork view tabel Filament di Stock Overview

Salinan `vendor/filament/tables/resources/views/index.blade.php`, dipakai satu
halaman. Salinan tidak ikut berubah waktu paketnya naik versi, dan tidak ada
apa pun yang menandai ketertinggalannya.

### CSS keluar: 327 -> 220 baris selisih

Seratus lima baris dari selisihnya cuma `<style>`, dan tidak satu pun ada
urusannya dengan versi Filament. Sekarang di berkas sendiri, dimuat lewat
render hook `HEAD_END` -- idiom yang sudah dipakai `missing-color-utilities`.

**Setiap aturannya WAJIB dibatasi pada `.fi-resource-beef-stocks`.** Selama
CSS-nya tinggal di dalam view, ia terbatas dengan sendirinya karena view-nya
cuma dipakai satu halaman. Begitu dimuat di setiap halaman, aturan seperti
`.fi-ta-table td { padding: 0.25rem }` akan mengubah SETIAP tabel di
aplikasi. Ada penjaganya, memeriksa pemilih satu per satu.

### Fork-nya tidak dihapus, dan itu disengaja

Lima penyimpangan yang tersisa memang tidak bisa dinyatakan lewat API
Filament v3 -- terutama baris kategori yang mencetak angka ringkasan DI DALAM
baris grup. Filament tidak punya caranya.

**Keputusan: risikonya diubah dari sepi menjadi berisik, bukan dihapus.**
`ForkedTableViewTest` menyimpan sidik jari SHA-256 berkas aslinya (v3.3.54)
dan gagal begitu berkas itu berubah, dengan langkah yang harus dikerjakan --
termasuk peringatan supaya JANGAN cuma memperbarui angkanya, karena itu
membungkam penjaganya tanpa menyelesaikan apa pun.

Lima penyimpangannya didaftar di kepala salinannya supaya menyamakannya jadi
pekerjaan mekanis, bukan penyelidikan ulang.

### Yang diperiksa di halaman sungguhan, bukan di kode

Membatasi CSS pada sebuah kelas cuma benar selama kelasnya ada -- dan kelas
itu dirakit Filament dari SLUG resource-nya, bukan milik aplikasi ini. Kalau
hilang, seluruh gaya tabel berhenti berlaku sekaligus tanpa galat apa pun.
Dua uji baru memuat halamannya lewat HTTP dan memeriksa kelas itu benar-benar
ada, dan berkas gayanya ikut termuat.

---

## #314 -- Jejak audit tidak lagi mengarang pengguna id 1

Tiga belas tempat menulis `auth()->id() ?? 1`. Angka itu bukan pilihan yang
dipikirkan; ia sekadar angka pertama.

**Keterangan Owner, 6 September 2026, yang mengubah seluruh penilaiannya:**
akun paling awal sengaja diberi id 100 atas permintaannya sendiri, supaya id
1 dan seterusnya bisa dipakai pengguna WARISAN waktu data aplikasi lama
dipindahkan nanti.

Jadi keadaannya berubah dua kali:

- **Sekarang** id 1 tidak ada. Kolom ber-foreign-key menolaknya dengan galat
  SQL; yang tanpa foreign key menyimpan angka nyangkut. Keras, ketahuan.
- **Sesudah data lama masuk** id 1 menjadi ORANG SUNGGUHAN. Tindakan
  tercatat rapi atas nama orang yang tidak mengerjakannya, tanpa satu pun
  gejala.

Kegagalan yang tadinya keras berubah menjadi diam. **Karena itu ini harus
beres SEBELUM pemindahan data, bukan sesudahnya.**

### Membuang fallback saja tidak cukup

Kalau kolomnya `NOT NULL`, yang dulu mengarang sekarang GAGAL menyimpan.
Empat kolom karena itu dibuat boleh kosong lewat migrasi:
`material_findings.created_by`, `purchase_materials.approved_by`,
`beef_stock_movements.created_by`, `material_stock_movements.created_by`.
Lima kolom lain yang ditulis tiga belas tempat itu sudah boleh kosong sejak
awal.

**Keputusan: kosong, bukan menolak menyimpan.** Perintah konsol atau job yang
suatu saat menulis stok harus tetap bisa jalan; yang tidak boleh adalah
menyebut nama orang yang tidak mengerjakannya.

`down()` sengaja tidak mengembalikannya menjadi NOT NULL -- itu akan gagal
begitu ada satu baris yang memang tidak diketahui pembuatnya, dan baris
seperti itulah yang membuat migrasi ini ada.

### Satu fallback yang JUSTRU benar dan tidak disentuh

`MaterialFinding::deleted()` memakai `auth()->id() ?? $finding->created_by`.
Itu bukan mengarang: kalau penghapusnya tidak diketahui, yang dicatat
pembuat dokumennya sendiri -- orang yang memang ada hubungannya dengan baris
itu.

---

## #316 -- `stock:reconcile-material`

Pasangan `stock:reconcile` untuk bahan penolong. Perintah yang lama hanya
memeriksa daging, padahal material punya buku besarnya sendiri -- dan kalau
buku besar itu bolong, tidak ada yang memberitahu: layarnya tetap
menampilkan angka, hanya angkanya tidak lagi bisa dipertanggungjawabkan.

### Bentuk datanya berbeda, dan bedanya menentukan rancangannya

Stok daging dicatat per BARCODE dan barisnya dihapus begitu barangnya keluar.
Stok material dicatat per JENIS: satu baris satu material, satu angka `qty`
yang disunting naik-turun, barisnya tidak pernah dihapus.

Akibatnya: tidak ada dimensi gudang maupun grade, jadi perbandingannya cukup
per material. Dan "barang tanpa jejak masuk" tidak bisa dicari lewat barcode
-- yang setara di sini adalah selisih NEGATIF (stok lebih besar daripada buku
besar), yang berarti stok awal sebelum buku besarnya mulai mencatat.

### Saldo dihitung ulang, bukan dibaca dari kolom `balance`

`balance` adalah saldo yang dicatat pada saat baris itu ditulis. Kalau ada
satu baris yang tidak tercatat, `balance` baris sesudahnya ikut salah tanpa
menunjukkan gejala apa pun. Menjumlah `qty_in` dikurangi `qty_out` sendiri
membuat perintah ini benar-benar MEMERIKSA, bukan mengulang jawaban yang
sudah tersimpan.

### Yang diuji bukan bahwa perintahnya jalan

Perintah pemeriksa yang selalu menjawab "bersih" lebih berbahaya daripada
tidak ada pemeriksa sama sekali -- ia memberi rasa aman tanpa dasar. Ujinya
karena itu menyunting `material_stocks.qty` LANGSUNG, melewati
`StockService`, lalu memeriksa bahwa perintahnya menangkapnya beserta angka
selisihnya.

Ada juga uji bahwa perintahnya tidak memuat satu pun pemanggilan penulisan.
Ia dijalankan di server yang sedang dipakai orang.

---

## #318 -- Qty pembelian daging bulat

**Keputusan Owner, 6 September 2026:** daging dibeli dalam kilogram BULAT,
sama seperti material ("material itu gak ada qty koma-komaan", 5 September).
Yang salah tipe kolomnya, bukan tampilannya.

Kolomnya `decimal(15,2)` dan kotak isiannya menerima koma, tetapi layar
daftar rinci maupun berkas cetaknya sama-sama membulatkan. Jadi 12,50 bisa
tersimpan 12,50 dan terbaca 13 di dua tempat sekaligus, tanpa satu pun cara
melihat angka yang sebenarnya selain membuka basis datanya.

**Yang berkoma DITOLAK, bukan dibulatkan diam-diam.** Kalau koma dibiarkan
lewat lalu basis data yang membulatkan, yang mengetik tidak pernah tahu
angkanya berubah -- bentuk kesalahan yang sama persis, cuma pindah tempat.

Aturannya jadi metode tersendiri (`aturanQtyBulat()`) supaya bisa DIJALANKAN
di uji, bukan ditulis ulang di sana. Aturan yang disalin ke tempat kedua
selalu berakhir berbeda dari yang pertama.

Angka berkomanya diperiksa lebih dulu di basis data lokal MAUPUN server:
empat baris permintaan dan empat baris PO, tidak satu pun berkoma. Tidak ada
angka yang dibulatkan diam-diam oleh migrasinya.

**Berat yang sesungguhnya tetap berkoma di tempat yang benar:**
`goods_receipt_product_items.weight`, saat barangnya diterima dan ditimbang.
Yang bulat PESANANNYA, bukan timbangannya.

### Sisi material belum disentuh

`material_requisition_items.qty` dan `purchase_material_items.qty` masih
`decimal(10,2)` dengan tampilan yang membulatkan -- keadaan yang sama persis.
Datanya juga tidak ada yang berkoma. Menunggu satu kata Owner.

---

## #320 -- Dua belas centang Hak Akses yang tidak berakibat apa-apa

Owner menyerahkan pilihannya: "lu kasih keputusan terbaik lah".

**Keputusan: disembunyikan dari form, barisnya TIDAK dihapus.**

Membiarkannya tampil adalah bahayanya sendiri -- orang yang mencentangnya
percaya sudah memberi hak yang sebenarnya tidak pernah sampai. Menghapus
barisnya memutus lekatannya ke pengguna yang telanjur dicentang, dan lekatan
itu tidak bisa dikembalikan tanpa mencentang ulang satu per satu.
Menyembunyikan mendapat seluruh manfaatnya tanpa satu pun kerugiannya, dan
mengembalikannya nanti cukup dengan mencabut namanya dari daftar.

Daftarnya menyimpan ALASAN bersama namanya. Daftar tanpa alasan akan berubah
menjadi tempat pembuangan bagi izin yang sekadar belum sempat dikerjakan --
persis kebalikan dari gunanya.

`delete_users` ikut disembunyikan. Ia dipertahankan di basis data dengan
alasan tertulis di `UserPolicy`, tetapi policy-nya selalu menjawab tidak
siapa pun yang bertanya -- jadi centangnya sama matinya dengan sebelas yang
lain.

### Satu rumah, dua arah

Daftarnya di `Permission::TIDAK_DITAMPILKAN`, dan
`DeletedRecordVisibilityTest` sekarang MEMBACANYA dari sana alih-alih
menuliskan daftarnya sendiri. Dua daftar yang sama di dua tempat selalu
berakhir berbeda.

Penjaganya dua arah, dan keduanya sudah dibuktikan menggigit:

- **Yang disembunyikan wajib benar-benar tidak dibaca kode.** Menyembunyikan
  izin yang sungguh dipakai jauh lebih buruk daripada centang mati: haknya
  tidak bisa diberikan lagi kepada siapa pun, dan tombolnya hilang untuk
  semua orang kecuali programmer.
- **Yang tidak dibaca kode wajib disembunyikan.** Inilah yang menahan yang
  berikutnya. Kalau gagal, ada dua jawaban yang benar dan keduanya bukan
  "tambahkan saja namanya": pasang izinnya di kode yang seharusnya
  memakainya, ATAU sembunyikan sambil menulis alasannya.

---

## #323 -- Angka stok itu posisi kapan, ikut ke berkas ekspornya

Layar Stock Overview sudah lama menyebut peringatannya waktu saringan tanggal
mundur aktif. **Berkas ekspornya tidak.** Excel dan PDF sama-sama keluar
tanpa satu kata pun tentang tanggal posisinya.

Bentuk kesalahan yang sudah berulang di proyek ini: layarnya benar, berkas
yang dikirim ke luar salah. Dan di sini akibatnya paling langsung -- berkas
posisi tiga hari lalu tidak bisa dibedakan sama sekali dari berkas posisi
hari ini oleh siapa pun yang membukanya besok.

Kalimatnya sekarang satu tempat (`keteranganPosisi()` dan
`keteranganPosisiBerkas()`), dipakai layar dan kedua jalur ekspor. Untuk
berkas ia TIDAK PERNAH kosong: berkas tidak punya konteks layarnya, jadi
"posisi sekarang" pun harus dikatakan.

Penjaganya memeriksa PER JALUR ekspor, bukan menghitung berapa kali
metodenya disebut -- hitungan ikut menghitung definisinya sendiri, dan tetap
lolos kalau satu jalur memakainya dua kali sementara jalur lain tidak sama
sekali.

### Diskusi tanggal dokumen vs waktu input

Owner: "memangnya kalau menggunakan beef stock movement sekarang itu
berpotensi memberikan data yang tidak sebenarnya ya? ... kalau dia menunda
menginputnya sudah bukan masalah di data lagi tapi user nya yang salah,
system is a tool not a leader replacement".

**Itu benar, dan tidak dibantah.** Untuk pemakaian harian bedanya tidak
terasa. Satu kasus yang berbeda: batas bulan -- selisihnya persis sebesar
keterlambatan input, dan di situlah angkanya dibandingkan dengan hitungan
fisik dan dengan akunting.

**Ide Owner untuk soft delete `beef_stocks` dipertimbangkan dan ditolak,
dengan alasannya:** `deleted_at` juga waktu input, jadi ia tidak
menyelesaikan apa pun yang tidak diselesaikan kolom tanggal transaksi --
sementara ongkosnya nyata dan merusak rancangan yang membuat tabel stok
tetap ringan.

**Yang menentukan ruang lingkup kalau nanti dikerjakan:** tabel `tallies`
tidak punya kolom tanggal sendiri, padahal tally pintu masuk utama daging ke
stok. Untuk sumber terbesarnya, tanggal dokumen memang SAMA dengan waktu
input -- bukan kebetulan, melainkan karena dokumennya tidak punya tanggal
lain.

**Keputusan: ditunda sampai seluruh modul settle, sebelum live.** Owner minta
diingatkan. Catatannya ada di `tertunda.md` bagian D dengan huruf besar.

---

## #325 -- Qty material bulat, dan satu pelajaran soal migrasi

Owner, 6 September 2026: "samain material juga, material mah gak ada
koma-komaan harusnya, karena barang pasti seperti plastik karton dan
lain-lain". Barangnya memang dihitung per lembar, per pcs, per roll.

Sebelas kolom `decimal` diubah jadi bilangan bulat, dan tujuh belas tempat
yang menampilkannya dengan dua angka di belakang koma dijadikan nol desimal.
Kotak isian permintaan material menolak koma lewat aturan yang sama bentuknya
dengan sisi daging, dan aturannya metode tersendiri supaya bisa DIJALANKAN di
uji.

`goods_receipt_material_items.qty_received` ternyata SUDAH `int` sejak awal --
tetapi tiga tempat menampilkannya dua desimal. Nol palsu yang mengajak orang
mengetik koma yang tidak akan pernah tersimpan.

### Dua kesalahan yang dibuat dan diperbaiki di jalan

**SATU -- menyeragamkan bentuk kolom.** Percobaan pertama menulis
`default(0)` dan bukan-null untuk kesebelas kolom sekaligus. Itu menghapus
perbedaan yang justru penting: `physical_qty` dan `difference_qty` BOLEH
kosong, dan kosong di sana berarti "belum dihitung" -- bukan "sudah dihitung,
hasilnya nol". Dua keadaan yang sangat berbeda di tengah opname berjalan.
Ketahuan karena 645 test langsung merah.

**Pelajarannya: `->change()` menulis ULANG seluruh definisi kolom, bukan
hanya bagian yang disebut.** Nullability dan default yang tidak ditulis
akan HILANG. Bentuk lamanya harus dibaca dulu satu per satu -- dan karena
basis data lokal sudah terlanjur diubah, yang dibaca adalah skema SERVER yang
belum dimigrasi.

**DUA -- view yang bergantung.** SQLite tidak bisa mengubah tipe kolom di
tempat: ia membangun ulang tabelnya lewat tabel sementara, dan penamaan
kembalinya ditolak selama masih ada VIEW yang menyebut tabel itu
(`material_usage_headers` menyebut `material_usages`). MySQL tidak punya
persoalan ini.

Definisi view-nya TIDAK disalin ke migrasinya. Ia dibaca dari basis data apa
adanya sesaat sebelum dibuang, lalu dipasang kembali persis seperti semula --
salinan kedua akan diam-diam berbeda begitu view-nya diubah.

### Dua uji lama diperbarui, bukan dibungkam

`MaterialRequisitionThousandSeparatorTest` dulu mengharuskan qty berpapan
ketik `decimal`; sekarang justru MELARANGNYA. `StockOverviewTest` dulu
mengharuskan PDF stok material mencetak "12,50"; sekarang mengharuskan "12"
dan melarang "12,00".

### `tertunda.md` -- keluhan Owner yang benar

Owner: "kok masih ada tugas yang udah beres muncul". Berkasnya memang tidak
memuat tugas selesai, tetapi beberapa BARISNYA memuat catatan kemajuan di
tengah-tengah sisa pekerjaan -- sehingga terbaca seperti tugas selesai yang
masih nongkrong.

**Aturan barunya ditulis di kepala berkas: tiap baris hanya memuat SISA
pekerjaannya.** Riwayat kemajuan tinggal di `agents.md`. Daftar tunggu yang
memuat catatan kemajuan berhenti bisa dibaca sekilas, dan itu satu-satunya
gunanya.

---

## #328 -- Dua laporan penjualan

Owner meminta Fast Moving Products dan Sales Report dikerjakan, dan menunjuk
bentuk yang sudah dipakai bertahun-tahun di aplikasi lama:
`reports/sales.php` dan `reports/fast_moving.php`. Keduanya dibaca langsung
dari salinan legacy di dalam repo -- HANYA DIBACA, tidak satu pun perintah
tulis ke sana.

### Sales Report

Aplikasi lama menjumlah satu kolom, `invoice.xamount`. Aplikasi ini TIDAK
menyimpan grand total -- ia menghitungnya lewat `Invoice::billedAmount()`,
dan retur yang sudah disetujui mengurangi.

**Laporannya menjumlah lewat SQL, bukan memanggil `billedAmount()` per
invoice**, karena `returnedAmount()` menembak basis data setiap kali
dipanggil dan satu tahun bisa ribuan invoice. Dua jalan menuju angka yang
sama adalah dua tempat yang bisa berbeda -- dan kalau berbeda, tidak ada
layar yang bisa menunjukkannya: keduanya menampilkan angka yang tampak masuk
akal. **Ada uji yang membandingkan keduanya invoice per invoice**, dan uji
itulah yang menahan keduanya tetap satu jawaban.

Bulan yang belum terjadi ditulis KOSONG, bukan nol. Nol berarti "tidak ada
penjualan"; bulan yang belum datang bukan itu. Persen perubahan juga strip,
bukan angka, kalau tahun lalu nol -- naik dari nol bukan "naik seratus
persen".

**Laba tidak ditampilkan.** Itu butuh HPP, dan HPP menunggu B.O.M. Yang ada
omzet; menuliskannya sebagai laba hanya karena kolomnya kosong akan lebih
buruk daripada tidak menampilkannya.

### Fast Moving Products

**Keputusan Owner: yang mengurutkan FREKUENSI, bukan berat.** "Paling sering
di pesan ... walaupun qty nya ditampilkan tapi itu bukan jadi acuan." Dua
ukuran itu menjawab pertanyaan berbeda: berat menjawab apa yang paling
banyak keluar, frekuensi menjawab apa yang paling sering diminta -- dan yang
kedua yang menentukan apa yang harus selalu ada di gudang. Satu pesanan besar
tahunan tidak membuat sebuah produk perlu selalu tersedia.

Ujinya sengaja dibuat supaya kedua ukuran itu BERTENTANGAN: satu produk
dipesan tiga kali dengan berat kecil, satunya sekali dengan berat besar.

**Sumbernya SALES ORDER, bukan surat jalan** -- permintaan Owner, dan
sekaligus lebih tepat untuk kata "dipesan". Aplikasi lama memakai surat
jalan, jadi angkanya memang TIDAK akan sama persis: satu sales order bisa
dikirim beberapa kali, dan pesanan yang batal sebelum dikirim tidak pernah
muncul di sana sama sekali. Perbedaan ini ditulis di kepala berkasnya supaya
tidak terbaca sebagai selisih yang salah.

Dibandingkan PER KATEGORI, mengikuti aplikasi lama yang memisahkannya per
cut. Alasannya sama: tulang dan prime cut tidak pernah bersaing memperebutkan
tempat yang sama di gudang.

### `MONTH()` dan `YEAR()` dibuang

Percobaan pertama memakai `GROUP BY MONTH(invoice_date)`. Itu MySQL; SQLite
-- yang dipakai SELURUH rangkaian uji -- tidak mengenalnya. Query yang hanya
bisa dijalankan di satu mesin berarti angkanya tidak pernah benar-benar diuji
sebelum sampai ke pengguna. Pengelompokannya sekarang di PHP, tetap satu
query.

### Grup sidebar baru

`REPORTS` harus didaftarkan di DUA tempat: `Permission::moduleGroups()` dan
`AdminPanelProvider::navigationGroups()`. Yang kedua sempat terlewat, dan
`NavigationGroupConsistencyTest` langsung menangkapnya -- penjaga yang lahir
dari kesalahan yang sama pada grup ACCOUNTING.

Izinnya lewat MIGRASI, bukan hanya seeder.

---

## #330 -- Fork Filament: penyimpangan kelima dicabut, dan batas sesungguhnya

Perataan label grup kolom (`justify-center` ditulis mati menggantikan
`match ($columnGroupAlignment)` bawaan) pindah ke CSS. Sepuluh baris salinan
untuk sesuatu yang seluruhnya soal tampilan -- dan tampilan tidak perlu
salinan. **220 -> 209 baris**, tanpa satu pun perubahan yang terlihat.

### Empat yang tersisa, dan berapa harganya masing-masing

Diukur dari selisih terhadap berkas asli, bukan ditaksir:

| Penyimpangan | Baris | Bisa dicabut? |
|---|---|---|
| Baris kategori buatan sendiri + baris ringkasan grup bawaan dimatikan | ~95 | Hanya dengan menukar SATU baris kategori menjadi DUA |
| Kolom tanpa grup jadi sel header ber-`rowspan=2` | ~51 | Hanya dengan menerima judul kolom turun ke baris bawah |
| Header action pindah ke baris toolbar | ~24 | Hanya dengan memindahkan tombol ekspor ke header halaman |

### Kenapa yang ~95 baris itu tembok, bukan kemalasan

Filament merender header grup sebagai SATU sel yang membentang seluruh kolom
(`<td colspan={{ $groupHeaderColspan }}>`). Tidak ada tempat untuk menaruh
angka per kolom di dalamnya, dan tidak ada hook untuk menyisipkannya.

Yang disediakan Filament adalah baris RINGKASAN grup tersendiri -- satu baris
lagi di bawah baris kategori, dengan angka per kolom. Jadi bentuk bawaannya
DUA baris per kategori; fork ini menggabungkannya menjadi satu.

**Menukarnya berarti menggandakan jumlah baris kategori di tabel yang seluruh
rancangannya tentang kerapatan** -- seratus lima baris CSS yang baru
dikeluarkan itu isinya merapatkan baris, memadatkan padding, dan membuang
garis. Menghemat 95 baris salinan dengan menambah satu baris untuk setiap
kategori di setiap layar adalah pertukaran yang salah arah.

**Keputusan: ditawarkan ke Owner, tidak diputuskan sendiri.** Ketiganya
menukar baris salinan dengan perubahan yang DILIHAT pengguna setiap hari, dan
itu bukan keputusan teknis.

---

## #331 -- Fork tinggal 105 baris, dan grafik untuk kedua laporan

### Fork: 327 -> 105 baris

Owner memutuskan ketiga pertukaran setelah masing-masing dijelaskan berikut
harganya:

- **Sel header ber-`rowspan`** (~51 baris) DICABUT. "Kalo memang itu yang
  terbaik tidak apa-apa korbanin estetika dikit." Judul CODE dan PRODUCT NAME
  sekarang duduk di baris bawah, sejajar nama grade.
- **Header action di toolbar** (~24 baris) DICABUT. "Ikut aja." Tombol
  ekspor kembali ke tempat bawaannya di atas tabel.
- **Baris kategori** (~95 baris) TETAP. "Kategori disitu bermanfaat buat user
  ngeliat kategori daging di stock dan itu UI peninggalan orde lama jadi udah
  nyaman aja ngeliatnya."

**Sisa 105 baris itu seluruhnya satu hal**, dan tidak ada lagi yang bisa
dikerjakan tanpa mengubah keputusan Owner. Barisnya dicabut dari daftar
"belum dikerjakan" menjadi "tidak ada yang bisa dikerjakan lagi" -- dua hal
yang berbeda, dan menuliskannya sama akan membuat orang berikutnya mencoba
lagi dari nol.

### Grafik

Owner: "untuk report hanya data ya tidak ada graphic apa karena belum ada
datanya?" Jawabannya: itu pilihan, bukan batasan data -- dan aplikasi lama
memang punya grafiknya. Diperbaiki.

- **Sales**: garis, dua tahun bersanding, mengikuti aplikasi lama. Bulan yang
  belum terjadi dikirim `null`, bukan nol, dan `spanGaps` dimatikan: Chart.js
  MEMUTUS garisnya pada null, sedangkan nol membuatnya terjun ke dasar sampai
  Desember -- terbaca seolah penjualannya berhenti. Sumbu Y dimulai dari nol
  supaya selisih kecil tidak tergambar seperti selisih besar.
- **Fast Moving**: batang MENDATAR. Nama produk di sini panjang-panjang, dan
  pada batang tegak nama sepanjang itu dimiringkan atau dipotong.

Batang proporsional yang sempat ada di dalam tabel dicabut -- ia menjawab
pertanyaan yang sama dengan grafiknya, dan mengatakan hal yang sama dua kali
di satu layar hanya menambah yang harus dibaca.

### `@livewire` di dalam Blade, dan penjaga bahasa yang benar

Percobaan pertama memasang grafiknya dengan `@livewire(...)` di dalam view,
lengkap dengan array asosiatif berkunci Bahasa Indonesia. Penjaga bahasa
langsung menuduhnya sebagai teks layar yang tidak dibungkus `__()`.

**Penjaganya tidak salah.** Yang salah menaruh KODE di berkas yang seharusnya
berisi tampilan. Filament sudah merender widget header sendiri lewat
`getHeaderWidgets()` dan mengirimkan `getWidgetData()` ke dalamnya; jalur itu
yang dipakai sekarang, dan Blade-nya kembali bersih.

### Uji yang tidak cukup

`Livewire::test()` HANYA merender komponen halamannya -- widget di dalamnya
tidak ikut. Kesalahan di dalam grafiknya tidak akan pernah terlihat dari uji
itu: halamannya tetap hijau sementara grafiknya mati di layar. Ditambahkan
uji yang memuat kedua halaman UTUH lewat HTTP.

---

## #334 -- Sapi yang belum ditimbang: kosong, bukan nol

Prasyarat sebelum QC menempel ke Carcass. Ditemukan saat menelusuri jalur
timbang ulang untuk menentukan pemicu notifikasi QC.

**Keputusan Owner, 6 September 2026:** timbang ulang WAJIB -- tanpa itu tidak
ada draft carcass (`carcasses.cattle_weighing_id` memang `NOT NULL`) --
tetapi di lapangan kadang diberi kelonggaran ketika sedang sangat repot.
"Dokumen timbang ulang boleh di-create tapi data timbangnya dikosongkan
semua; jika itu dilakukan tidak ada perhitungan ke financial lost atau weight
lost, dan ini risiko jalan tengah." Dipertegas: berlaku "kalo SEMUA sapi gak
ada actual weight".

### Kelonggaran itu justru menghasilkan kebalikannya

Form mengisi setiap baris dengan `actual_weight = 0`, dan hitungan susut
membaca `0 < berat terima` untuk SETIAP ekor. Dokumen yang "dikosongkan"
karena itu tercatat sebagai **kerugian sebesar seluruh bobot satu batch** --
tanpa galat, tanpa gejala.

Dan #299 memperburuknya: sebelum itu, kalau harga sapinya tidak ketemu
barisnya dihapus; sesudahnya beratnya SELALU dicatat.

Kolomnya juga `NOT NULL`, jadi sistem tidak punya cara membedakan "belum
ditimbang" dari "ditimbang, hasilnya nol". Pola yang sama persis dengan
`physical_qty` di opname material.

### Rancangan yang dipilih, dan yang ditolak

**Ditolak: kolom penanda `weighing_skipped` di dokumennya.** Sempat dibuat
lalu dicabut sebelum di-commit. Penanda tersendiri berarti DUA sumber untuk
satu kebenaran -- penanda dan isi barisnya -- dan dua sumber selalu berakhir
berbeda: salah satunya diperbarui, satunya tidak, dan tidak ada yang tahu
mana yang benar.

**Dipakai: keadaannya DIBACA dari datanya sendiri.** `weighingWasSkipped()`
= ada barisnya DAN seluruhnya kosong.

**Yang menahan kelupaan:** form menolak dokumen yang HANYA SEBAGIAN terisi.
Ini pasangan wajibnya -- keputusan melewatkan penimbangan diambil sekali
untuk satu batch, sementara KELUPAAN terjadi satu ekor. Tanpa aturan
semua-atau-tidak-sama-sekali, keduanya berbaur dan tidak ada cara
membedakannya lagi sesudah dokumennya tersimpan.

**Penjaga lama tidak dilonggarkan:** nol yang benar-benar diketik tetap
tercatat sebagai kerugian penuh seekor sapi. Ada ujinya, dan pembedaan itu
yang membuat seluruh rancangan ini masuk akal.

---

## #336 -- Modul QC, titik pertama: laporan pemotongan

**Keputusan Owner, 6 September 2026:** "qc/qa ini sebagai pendamping harusnya
bukan proses bisnis tersendiri, secara umum akan sama". Titik yang disebutnya:
pemotongan, boning, penyiapan barang, retur, repack, opname daging. Yang
dikerjakan sekarang titik pertamanya saja; sisanya menunggu arahannya.

### Satu tabel polimorfik, bukan enam modul

`qc_reports` menempel ke dokumen mana pun lewat `morphs('reportable')`, dan
daftar dokumen yang boleh didampingi ada di `QcReport::DOKUMEN` -- **daftar
itu SEKALIGUS daftar titik QC-nya**, satu-satunya tempat ia ditulis. Menambah
titik berarti menambah satu baris, bukan satu modul.

Enam tabel berbentuk sama berarti enam salinan aturan yang akan diam-diam
berbeda. Itu pola yang berulang sepanjang pekan ini: umur simpan enam salinan
tiga jawaban, counter barcode tujuh berkas, PPN yang satu sisinya menanyakan
kolom yang tidak pernah ada.

### `occurred_at` terpisah dari `created_at` -- ini intinya

Owner menyebut satu persoalan mendasar: laporan yang terbit saat carcass
dibuat sudah TELAT, yang terbit saat timbang ulang terlalu DINI.

**Persoalan itu bubar begitu waktu KEJADIAN dipisah dari waktu INPUT.** Kapan
formnya muncul cuma menentukan kapan QC diingatkan; yang tercatat tetap kapan
hal itu benar-benar terjadi. Persoalan yang sama dengan "tanggal dokumen vs
waktu input" pada stok -- di sana mahal karena harus menambal 25 titik yang
sudah berjalan, di sini satu kolom sejak hari pertama.

### Catatan umum wajib, temuan tidak

Keputusan Owner: tiga kolom, tetapi tidak semuanya wajib. Metodenya
diserahkan kepada saya, dan yang dipilih:

- **Catatan umum WAJIB**, satu per laporan. Proses yang berjalan baik tetap
  punya laporan.
- **Temuan nol atau lebih baris.** Tidak ada masalah = tidak menambah baris
  sama sekali, bukan menambah baris kosong.
- **Di dalam satu baris: keterangan WAJIB**, jumlah terkena dan tindakan
  opsional. Temuan tanpa keterangan bukan temuan, itu derau yang setahun lagi
  tidak bisa disaring. Dua yang lain memang kadang belum diketahui saat
  menulis.

### Jenis dokumen tidak pernah dipercaya dari URL

Alamat halaman buat menyebut `?dokumen=carcass&id=123`, dan slug itu
diterjemahkan lewat `DOKUMEN`. Kalau nama kelas boleh datang mentah dari URL,
laporan mutu bisa ditempelkan ke model mana pun -- pengguna, pembayaran, apa
saja -- tanpa satu pun gejala. Jenis dan id juga ditetapkan ulang saat
menyimpan, tidak dibaca dari state form yang bisa diganti dari peramban.

### Tugas, bukan notifikasi

Owner meminta notifikasi ke QC. Yang dipakai `PendingTaskWidget`, bukan
notifikasi sekali kirim: **notifikasi hilang begitu dibaca atau terlewat;
baris tugas bertahan sampai laporannya benar-benar ditulis.** Barisnya hanya
muncul untuk yang memegang `create_qc_reports` -- menampilkan tugas kepada
yang tidak bisa mengerjakannya cuma menambah kebisingan.

### QC tidak menahan apa pun

Keputusan Owner: "qc gak nahan apapun". Carcass tetap bisa dibuat tanpa
laporan. Satu-satunya pengecualian yang disebutnya ada di Repack, dan itu
belum dikerjakan -- mekanismenya sudah ada (`Setting::REPACK_MAX_SHRINK_PERCENT`,
`isWithinShrinkLimit()`, `lock()` yang menolak tanpa alasan tertulis, jejak
`yield_override_*`); yang perlu berubah cuma SIAPA yang boleh memberi
alasannya.

---

## #338 -- QC: izin repack, plus boning dan GR beef

### Repack: izin diberikan LEBIH DULU oleh QC

Keputusan Owner, 7 September 2026: yang di dalam batas dikunci langsung; yang
di luar batas, **tombol Lock-nya tetap bisa diklik** lalu memberi peringatan
bahwa perlu izin QC. QC membuka repack terkait, mengklik Izinkan sambil
menuliskan alasannya, baru dokumennya bisa dikunci.

**Yang berubah dari bentuk lama:** alasannya dulu diketik DI DALAM kotak
Lock, sehingga siapa pun yang memegang izinnya bisa menembus batas itu
sendirian -- termasuk orang yang membuat repacknya. Pemeriksaan yang
ditandatangani sendiri oleh yang diperiksa bukan pemeriksaan.

Mekanismenya sendiri sudah ada sejak sebelum ini dan tidak dibongkar:
ambang di `Setting`, `isWithinShrinkLimit()`, jejak `yield_override_*`, izin
`override_repack_yield`. Yang ditambahkan cuma `grantShrinkOverride()`, dan
`lock()` berubah dari MENERIMA alasan menjadi MEMERIKSA izin.

**Tombolnya sengaja tidak dimatikan.** Tombol mati memberi tahu bahwa sesuatu
tidak bisa dikerjakan; peringatan memberi tahu APA yang harus dikerjakan
berikutnya, dan menunggu siapa.

### Izin GUGUR begitu angkanya berubah

Jebakan yang paling mungkin terjadi dan paling sulit terlihat: QC mengizinkan
susut 20%, lalu ada yang menyunting hasilnya menjadi 60%, dan dokumennya
dikunci dengan izin yang sama -- tanpa satu pun gejala.

Izin QC menyertai ANGKA yang dilihat QC saat memberikannya. Setiap perubahan
bahan atau hasil mencabutnya. Ada ujinya, dan sudah dibuktikan menggigit.

### Boning dan GR beef -- diserahkan Owner, dan alasannya

Keduanya dipicu saat DOKUMENNYA DIBUAT.

Untuk GR beef sempat ada pilihan lain: memicunya saat PO terbit. Ditolak
karena PO itu RENCANA -- barangnya bisa datang lusa, bisa dicicil menjadi
beberapa GR dari satu PO, bisa juga tidak jadi datang. Tugas yang lahir di PO
menunjuk sesuatu yang belum ada wujudnya, keburu basi, dan saat barangnya
benar-benar datang tidak ada lagi yang mengingatkan. GR dibuat justru pada
saat barangnya ada di depan mata.

### `MENUNGGU_SEJAK`: daftar tugas bukan arsip

Dokumen yang lahir SEBELUM modul QC ada tidak pernah menunggu apa pun --
tidak ada yang pernah diminta menulis laporannya, dan tidak ada yang bisa
mengingatnya sekarang.

Tanpa batas itu, daftar tugas di Dashboard langsung berisi setiap carcass,
boning, dan GR yang pernah dibuat. **Daftar tugas yang isinya ratusan
pekerjaan yang tidak akan pernah dikerjakan berhenti dibaca orang sama
sekali** -- dan yang hilang bukan cuma baris QC-nya, melainkan seluruh
peringatan lain di halaman yang sama.

Ketiga titiknya memakai SATU jalur hitung. Menambah titik berikutnya berarti
menambah satu baris, bukan menyalin metodenya.

---

## #340 -- Laporan QC lahir sendiri sebagai tugas

Koreksi Owner, 7 September 2026, atas bentuk yang sudah dibuat: "emang
harusnya enggak ada create, kan dia sifatnya seperti draft atau tugas yang
muncul otomatis ketika modul pasangannya dibuat".

**Koreksinya benar, dan membuat rancangannya lebih sederhana.** Bentuk
sebelumnya menuntut QC membuka halaman buat sambil menyebutkan dokumen mana
yang didampingi lewat alamat -- benar secara teknis, salah secara pekerjaan.
Yang menulis laporan tidak sedang MEMILIH dokumen; ia sedang MENGERJAKAN
TUGAS yang sudah menunggu.

Yang ikut hilang karenanya:

- halaman buat, beserta seluruh urusan membaca jenis dokumen dari URL;
- `MENUNGGU_SEJAK`. Batas tanggal itu ada untuk menahan seluruh riwayat
  membanjiri daftar tugas. Sekarang yang membatasi keberadaan TUGASNYA
  sendiri: dokumen lama tidak punya, jadi tidak pernah muncul. Struktur
  mengalahkan tanggal.

`submitted_at` sengaja kolom tersendiri, bukan disimpulkan dari `note` yang
terisi: aturan tentang bagian mana yang wajib bisa berubah kapan saja,
sedangkan "sudah dikerjakan atau belum" adalah kenyataan yang maknanya tidak
boleh ikut berubah.

**`created_by` tidak diisi saat barisnya lahir.** Barisnya dibukakan sistem,
bukan ditulis seseorang. Mengisinya dengan siapa pun yang kebetulan membuat
dokumen pasangannya berarti laporan mutu tercatat atas nama orang yang belum
menulis satu kata pun -- dan yang paling mungkin justru orang yang diperiksa.

### Pengamatnya dipasang dari daftar yang sama

`AppServiceProvider` memasang `QcCompanionObserver` lewat perulangan atas
`QcReport::DOKUMEN`. Kalau pendaftarannya ditulis terpisah, menambah titik QC
berarti mengubah DUA tempat -- dan yang kedua akan terlupa persis pada titik
yang paling jarang disentuh.

### Notifikasi ke perangkat

Permintaan Owner: "ia yang gw maksud notifikasi itu notif ke hp".
`TaskNotifier::notifyPermissionHolders()` sudah ada dan sudah membungkus
kegagalannya sendiri -- push yang bermasalah tidak boleh menggagalkan
penyimpanan dokumen yang memicunya. Daftar tugas di Dashboard TETAP ada:
push memberi tahu ADA pekerjaan, daftar tugas yang menahannya sampai
dikerjakan.

### Tombol "Laporan QC" ditulis sekali

Permintaan Owner: satu tombol di tiap modul pendamping. Dibuat sebagai
`LihatLaporanQc::make()` dan dipanggil dari tiap Resource. Enam salinan
tombol yang sama akan berbeda: satu memakai ikon lain, satu lupa menyembunyi
saat laporannya belum ada, satu memeriksa izin yang berbeda.

Warnanya menggambarkan KEADAAN, dan tujuannya mengikuti: yang sudah diisi
dibuka untuk DIBACA, yang masih menunggu dibuka untuk DIKERJAKAN.

### Cetak per laporan

Izinnya diperiksa DI RUTENYA, bukan diserahkan kepada tombolnya.
Menyembunyikan tombol tidak menutup alamatnya, dan laporan mutu memuat temuan
yang tidak semua orang berhak membacanya.

Hanya laporan yang sudah diisi yang bisa dicetak: mencetak tugas yang belum
dikerjakan menghasilkan kertas berisi tanda strip, dan kertas itu terlihat
seperti pemeriksaan yang HASILNYA kosong -- bukan pemeriksaan yang belum
dilakukan.

---

## #342 -- Empat titik QC terakhir

Tally (penyiapan), Repack, Retur Jual, Opname Daging. Ketujuh titik yang
disebut Owner kini terpasang.

Masing-masing benar-benar cuma SATU baris di `QcReport::DOKUMEN` plus relasi
`qcReports()` di modelnya; pengamat, tugas dashboard, notifikasi ke perangkat,
tombol, dan cetaknya ikut dengan sendirinya. Itu yang dijanjikan rancangan
polimorfiknya, dan sekarang terbukti.

Ditambahkan penjaga per titik: relasi `qcReports` ada, dan pengamatnya
BENAR-BENAR terpasang (`Event::hasListeners`). Kalau relasinya lupa dipasang,
pengamatnya gagal justru saat dokumennya dibuat -- tanpa galat yang
memberitahu, dan yang menanggung akibatnya orang produksi di tengah kerja.

**Catatan untuk repack:** titik ini SEKARANG punya dua hal berbeda yang
mudah tertukar -- laporan QC pendamping (tugas biasa) dan izin susut di luar
batas (#338). Keduanya sengaja terpisah: yang pertama pemeriksaan rutin, yang
kedua kewenangan.

---

## #344 -- Bill of Material

Legacy `barang/managebom.php` sudah punya BOM, tetapi bentuknya mengunci
dirinya sendiri: tujuh slot bahan ditulis di kode satu per satu, nomor
kategorinya dipatok angka (`2`, `3`, `21`, `22`), Drylog dipatok
`idrawmate = 5`, dan Top dibedakan dari Bottom lewat **nama** bahannya
(`LIKE '%TOP%'`). Karton Bottom bahkan tidak punya cabang penonaktifan sama
sekali -- sekali dipilih, ia tidak bisa dilepas.

Bukti bahwa patokan angka itu sudah menyimpang ada di datanya sendiri:
`get_material_id($conn, 21)` mencari KARUNG di kategori 21, sementara baris
BOM produksi yang benar-benar memakai karung menunjuk bahan berkategori
PLASTIK.

### Bentuk barunya

Baris bebas, bahan dipilih dari master Material. Menambah jenis bahan tidak
lagi berarti mengubah kode.

**Tiga keputusan yang ditahan penjaga:**

1. `quantity` boleh KOSONG, dan kosong bukan nol. Keputusan Owner,
   6 September 2026: Drylog dipakai di hampir semua produk tetapi jumlahnya
   berbeda-beda walau produknya sama. Nol berarti "tidak dipakai", dan baris
   yang tidak dipakai memang dihapus -- jadi nol tidak akan pernah berarti
   apa pun di sini.

2. `basis` DISIMPAN, tidak ditulis sebagai teks di sebelah kolom. Data
   produksi legacy memperlihatkan kenapa: plastik cryovac dan karton
   sama-sama `qty 1`, padahal yang satu per potong daging dan yang lain per
   box. Angkanya sama, artinya berbeda.

3. Satu bahan hanya muncul sekali per produk, ditahan kunci unik di basis
   data -- bukan pemeriksaan di halamannya, yang hanya berlaku bagi yang
   lewat halaman itu.

`quantity` bilangan bulat, mengikuti aturan yang sudah berlaku untuk kuantitas
material (#320).

### "Cluster barang" dijawab dengan penyalinan

Owner menyebut kemungkinan mengelompokkan produk supaya satu BOM dipakai
bersama. Yang ingin dihindarinya adalah mengetik ulang daftar yang sama, dan
tombol "Salin dari Produk Lain" menyelesaikan itu tanpa menambah satu konsep
baru pun.

Kelompok yang dipakai BERSAMA justru membuat perubahan pada satu produk
diam-diam mengubah produk lain, dan itu tidak bisa ditarik kembali begitu
daftarnya berbeda sedikit saja -- padahal datanya menunjukkan daftar itu
memang sering berbeda sedikit: BACKRIB memakai karton top, BACKRIB CUT tidak.
Karena itu salinannya PUTUS dari asalnya, dan baris yang sudah ada di tujuan
tidak ditimpa.

### Batas yang disengaja

BOM ini **tidak menggerakkan stok**. Stok material tetap dikurangi manual
dalam satuan kasarnya setelah produksi -- keputusan Owner setelah perdebatan
panjang dengan pemilik usaha, karena menghitung plastik satu per satu di
lapangan tidak mungkin: satu dus bisa 5.000 lembar, dan margin errornya jauh
lebih besar daripada yang diperbaiki. Yang dicatat di sini KOMPOSISI, supaya
cost-nya bisa dihitung saat dibutuhkan.

### Belum dikerjakan

417 baris BOM aktif di aplikasi legacy belum dipindahkan. Pemindahannya
menuntut pemetaan produk dan bahan antara dua master yang berbeda, dan
`basis` tiap barisnya harus ditentukan -- legacy tidak menyimpannya.

---

## #346 -- Dua chart Report ikut nyelonong ke Dashboard

Keputusan Owner, 7 September 2026: "times ordered sama sales trend itu jangan
ditaruh di dashboard karena enggak semua orang boleh lihat itu, cukup taruh
di menu report dulu aja".

### Bug-nya, dan kenapa tidak ada satu pun gejala sebelumnya

`FastMovingChart` ("Times ordered") dan `SalesYearlyChart` ("Sales trend")
memang DIRANCANG untuk halaman Report masing-masing
(`FastMovingProducts`/`SalesReport`), dipasang lewat `getHeaderWidgets()`
persis seperti pola widget lain di project ini. Keduanya juga tidak punya
`canView()` sendiri -- itu sengaja, karena satu-satunya jalur masuk yang
dibayangkan adalah lewat halaman Report yang sudah dijaga
`canAccess()` (`view_sales_report`, `view_fast_moving_products`).

Supaya `getHeaderWidgets()` bisa memakainya, keduanya harus terdaftar di
panel lewat `discoverWidgets()` di `AdminPanelProvider`. Tapi bawaan
Filament, `\Filament\Pages\Dashboard::getWidgets()` mengembalikan
`Filament::getWidgets()` -- **SEMUA** widget yang terdaftar di panel, tanpa
peduli itu dibuat untuk Dashboard atau bukan. Karena `App\Filament\Admin\Pages\Dashboard`
tidak pernah meng-override `getWidgets()`, kedua chart itu ikut tampil ke
SIAPA PUN yang bisa membuka Dashboard -- memotong `canAccess()` yang menjaga
halaman Report-nya, tanpa satu pun galat atau test yang menangkapnya.

`WidgetRegistrationTest` tidak menangkap ini karena ia memeriksa
`Filament::getPanel('admin')->getWidgets()` (widget apa saja yang TERDAFTAR
di panel), bukan `Dashboard::getWidgets()` (widget apa yang benar-benar
DITAMPILKAN di Dashboard). Keduanya terdengar sama tapi menjawab pertanyaan
yang berbeda.

### Perbaikan: Dashboard memilih sendiri widgetnya, eksplisit

`App\Filament\Admin\Pages\Dashboard::getWidgets()` sekarang di-override
dengan daftar eksplisit: `PendingTaskWidget`, `PushSubscriptionCoverageWidget`,
`ScheduledReminderHealthWidget`. Ketiganya memang menjaga dirinya sendiri
lewat `canView()` berbasis izin/role, dan ketiganya memang dirancang untuk
Dashboard sejak awal (#338-#342 untuk yang pertama, catatan lain untuk dua
yang terakhir).

**Sengaja daftar eksplisit (allow-list), bukan "semua widget kecuali dua
ini" (deny-list).** Alasannya: widget baru yang nanti ditambahkan ke folder
`app/Filament/Admin/Widgets` biasanya dibuat untuk kebutuhan SATU halaman
tertentu (report lain, dashboard modul lain) -- persis seperti kasus ini.
Allow-list memaksa keputusan "ini tampil di Dashboard atau tidak" dibuat
sadar sekali per widget baru; deny-list akan mengulang bug yang sama persis
untuk widget berikutnya, karena defaultnya "tampil" kecuali dikecualikan.

Ditambahkan `tests/Feature/DashboardTest.php` yang menjaga dua arah
sekaligus: `FastMovingChart`/`SalesYearlyChart` TIDAK ada di
`Dashboard::getWidgets()`, dan ketiga widget Dashboard tetap ada.

---

## #348 -- Uppercase disisir ke seluruh Master Data, layout Create Customer dibenahi untuk HP, menu "Beef Product"

Owner, 7 September 2026: minta disisir uppercase di form Customer (nama,
group, segment, alamat), lalu diperluas ke seluruh menu Master Data
(Material, Beef Product, Cattle Classes, Supplier, Warehouse) -- "hajar
uppercase aja semua deh, kecuali yang menurut lu harus ada inputan
lowercase". Sekalian ditemukan halaman Create Customer belum nyaman di HP.

### Yang sudah benar sebelum disentuh

Product/ProductCategory, Grade, CattleClass, Warehouse, CustomerGroup
(field `name`), CustomerSegment sudah punya mutator `setNameAttribute` di
model -- sumber kebenaran yang sebenarnya, bukan cuma tampilan. Material dan
MaterialCategory tidak punya mutator, tapi Resource-nya menambal dengan
`dehydrateStateUsing(strtoupper)` -- pola cadangan yang tetap berfungsi,
tidak diubah.

**Poin penting yang mudah terlewat:** `extraInputAttributes(['style' =>
'text-transform:uppercase'])` HANYA VISUAL. CSS itu mengubah tampilan
sementara mengetik, tetapi nilai yang benar-benar terkirim ke server tetap
apa yang diketik pengguna. Tanpa mutator model atau `dehydrateStateUsing`,
field yang "kelihatan" uppercase di layar bisa saja tersimpan huruf kecil di
database. Beberapa field di project ini sebelumnya cuma dapat CSS tanpa
penegasan nilai -- baru terlihat setelah ditelusuri satu per satu.

### Yang ditambal

**Model (mutator baru, mengikuti pola yang sudah baku):**
- `Customer`: `name`, `address`, `pic`. Nama sebelumnya HANYA diuppercase di
  trait `KeepsCustomerInAGroup::ensureCustomerGroup()` saat submit form --
  jalan untuk Create/Edit lewat Filament, tapi tidak untuk jalur lain
  (import, tinker, seeder). Trait itu TIDAK dihapus -- ia tetap perlu
  meng-uppercase SEBELUM `CustomerGroup::firstOrCreate()` dipanggil supaya
  pencocokan nama grup tepat, mutator model cuma jaring pengaman kedua.
- `CustomerGroup`: `head_office_address`, `head_office_pic` (nama sudah ada).
- `Supplier`: `name`, `address`, `pic`, `supplied_goods`, `bank_name`,
  `account_name`. Sebelumnya SupplierResource sama sekali tidak menerapkan
  uppercase di mana pun -- satu-satunya resource yang benar-benar kosong.
- `MaterialUnit`: `name`. Dulu tidak ada mutator maupun CSS sama sekali,
  padahal dropdown-nya dibuat inline dari form Material.

**Sengaja TIDAK disentuh:** `phone`, `account_number`, `top`,
`default_discount`, `top_days` -- semuanya field numerik/kode. `strtoupper()`
pada digit tidak melakukan apa-apa; menambahkan mutator di sana cuma
menambah kode yang tidak pernah berpengaruh.

**Form:** CSS `text-transform:uppercase` ditambahkan di setiap field yang
baru dapat mutator, termasuk salinan field yang muncul dua kali lewat
`createOptionForm` (mis. `head_office_pic`/`head_office_address` muncul di
`CustomerGroupResource` DAN di dalam form Customer saat membuat grup baru
inline -- keduanya harus konsisten, kalau tidak salah satu jalurnya kelihatan
uppercase sementara yang lain tidak).

### Layout Create Customer: satu kolom di HP, grid 12 kolom tetap di desktop

Section "Basic Information" memakai grid 12 kolom TETAP
(`columns(12)`) dengan `columnSpan` pecahan (4, 4, 4, 2, 2, 2, 3, 3) tanpa
breakpoint. Filament v3 TIDAK otomatis menyusun ulang jadi satu kolom di
layar sempit kalau breakpoint tidak diberikan eksplisit -- pecahan 2/12
untuk TOP, misalnya, jadi kolom yang lebih sempit daripada jari sendiri di
HP.

**Perbaikan:** setiap `columnSpan` diubah jadi array breakpoint
`['default' => 12, 'md' => N]` -- satu kolom penuh di bawah `md`, kembali ke
tata letak desktop yang sudah dirancang (lihat komentar tata letak di
`CustomerResource::form()`) begitu layarnya cukup lebar. `CheckboxList`
`required_documents` (8 opsi dokumen) juga diubah dari `columns(4)` tetap
jadi `['default' => 1, 'sm' => 2, 'lg' => 4]` -- 4 kolom sempit untuk label
sepanjang "Sertifikat Halal" tidak muat di HP.

Section-nya sendiri TIDAK perlu diubah jadi responsif -- grid 12 kolom tetap
ada di semua breakpoint, yang berubah cuma berapa banyak dari 12 kolom itu
diambil tiap field pada breakpoint tertentu.

### Menu "Cattle Products" diganti "Beef Product" -- ini pembalikan keputusan lama, sadar dan dikonfirmasi ulang

Sebelum mengubah, ditemukan `NavigationTerminologyTest` menjaga label ini
persis karena alasan yang terdokumentasi: "Beef" dianggap terlalu sempit
(tulang, offal, kulit ikut tercatat sebagai Product, bukan cuma daging).
Alasan itu disampaikan ulang ke Owner sebelum mengubah apa pun (lihat
`AskUserQuestion` di sesi ini) -- **jawabannya tetap ganti ke "Beef
Product"**, dikonfirmasi sadar bahwa cakupan datanya tidak berubah.

Yang diubah: `ProductsCluster::getNavigationLabel()`, kunci
`lang/en.json`/`lang/id.json` (`"Cattle Products"` -> `"Beef Product"`,
nilai Indonesia tetap "Produk Sapi"), dan `NavigationTerminologyTest`
(termasuk docblock kelasnya) supaya menjaga keputusan BARU, bukan menandai
perbaikan ini sebagai pelanggaran. Detail lengkap alasannya ada di bagian
"Istilah menu" dokumen ini.

**Pelajaran untuk sesi berikutnya:** kalau sebuah test menjaga sesuatu
dengan alasan yang jelas dan terdokumentasi, itu tanda BERHENTI dan
tanya -- bukan tanda "test-nya salah, timpa saja". Di sini alasannya
benar dan tetap valid, Owner cuma memilih trade-off yang berbeda setelah
mendengarnya lagi.

---

## #350 -- Empat bug dari penyusuran Owner: grid kolom Customer, TOP, Discount, price list di HP

Owner menyusur Create Customer sendiri di HP dan melapor empat hal
sekaligus, 7 September 2026.

### 1. Full Address gepeng di HP -- bug NYATA, sumbernya salah kaprah breakpoint di #348

Perbaikan responsif #348 salah menerjemahkan breakpoint `default`.
`Section::columns(12)` (angka polos) diterjemahkan Filament sebagai grid
**1 kolom** di breakpoint default (HP) dan **12 kolom** mulai `lg` -- bukan
12 kolom di semua breakpoint. #348 menulis
`columnSpan(['default' => 12, 'md' => N])`, memaksa setiap isian membentang
12 kolom padahal WADAHNYA di HP cuma 1. Grid terpaksa membuat 11 kolom
TERSIRAT tambahan untuk memuaskan permintaan itu, dan karena lebar
`minmax(0, 1fr)`-nya tidak ada yang benar-benar mengisi, sebagian besar
kolom tersirat itu menyusut ke hampir nol -- korban paling kentara adalah
`address` yang memakai `columnSpanFull()` ("1 / -1"), karena rentang
"sampai kolom terakhir" ikut memanjang ke 12 kolom yang sebagian besar
lebarnya nol.

Dibuktikan langsung lewat `getComputedStyle().gridTemplateColumns` di
browser: SEBELUM perbaikan menunjukkan 12 nilai (`47px 0px 0px ...`),
SESUDAH `default` diperbaiki ke `1` menunjukkan satu nilai bersih
(`311px`). Perbaikannya cuma mengganti angka `default => 12` menjadi
`default => 1` di sembilan `columnSpan()` -- nilai `default` mengikuti
jumlah kolom WADAHNYA di breakpoint itu, bukan jumlah kolom di breakpoint
`md`/`lg`. Pelajaran untuk breakpoint array manapun di project ini:
sebelum menulis `columnSpan(['default' => X, ...])`, pastikan `X` sama
dengan jumlah kolom milik CONTAINER-nya sendiri di breakpoint `default`,
bukan disamakan dengan kolom di breakpoint yang lebih besar.

### 2. TOP dibatasi `maxLength(3)` -- pembatas yang tidak berdasar apa pun

Kolom `top` di database `integer` polos (`create_customers_table`), tidak
ada padanan batas 3 digit di mana pun -- bandingkan dengan `top_days` di
Supplier yang sama sekali tidak dibatasi. `maxLength(3)` di form Customer
murni rekaan UI lama. Dicabut; yang tetap menjaga isian masuk akal cuma
`rules(['integer', 'min:0'])`.

### 3. Discount default `0` tidak ter-select saat fokus

Pola yang sudah dipakai di Invoice/SalesOrder untuk field angka berisi
nilai awal: `extraInputAttributes(['onfocus' => 'this.select()'])`.
Diterapkan sama ke `default_discount` supaya user bisa langsung mengetik
tanpa menghapus nol dulu.

### 4. Tombol "Create Price List Now" tidak muncul di HP -- BUKAN bug

Dicek langsung: `PriceListInvitation::offerFor()` cuma menampilkan tombol
bila `auth()->user()->hasPermission('create_price_lists')` -- sengaja,
supaya tidak menawarkan pintu yang terkunci. Akun `coba` di hosting
(role `employee`) memang TIDAK punya izin ini (dicek langsung lewat SSH:
`coba -> create_price_lists: TIDAK`), sementara akun superuser
(programmer) punya. Notifikasinya sendiri tetap tampil untuk akun `coba`
-- yang hilang cuma tombolnya, persis seperti yang dirancang. Kode ini
benar, tidak diubah.

---

## #352 -- Toast notifikasi pindah ke bawah di HP; grid Carcass, Requisition, PO dibenahi; GR Scan/Labeling diberi peringatan HP

Owner menyusur lebih jauh dengan tangkapan layar, 7 September 2026, plus satu
temuan terpisah soal posisi toast.

### Toast notifikasi: bawah di HP, tetap di atas di desktop

Toast sukses/gagal bawaan Filament tampil di ATAS layar dan menutupi
topbar di HP -- pengguna harus menutupnya dulu sebelum pindah menu.

Filament punya API resmi untuk ini
(`Filament\Notifications\Livewire\Notifications::verticalAlignment()`),
tapi itu SATU nilai untuk SEMUA ukuran layar -- tidak ada versi "beda di HP,
beda di desktop" secara bawaan. Container notifikasi (`.fi-no`) sudah
`fixed inset-4` (menempel ke seluruh sisi viewport); yang benar-benar
membedakan "dari atas" (`VerticalAlignment::Start`, default) vs "dari
bawah" (`VerticalAlignment::End`) cuma properti `flex-direction`
(`column-reverse` vs `column`) -- `justify-content` sama-sama `flex-end`
di keduanya. Jadi cukup dibalik SATU properti itu lewat CSS, KHUSUS di
bawah breakpoint `md` (`app/Providers/Filament/AdminPanelProvider.php`,
renderHook `HEAD_START` yang sudah ada, menyusul CSS tab-form responsif):

```css
@media (max-width: 767px) {
    .fi-no { flex-direction: column !important; }
}
```

Diverifikasi langsung: elemen `.fi-no` sintetis di 375px menghasilkan
`column`, di 1280px menghasilkan `column-reverse` -- tidak ada
konfigurasi PHP yang disentuh sama sekali.

### Create Carcass: grid `columns(7)` polos, sama seperti bug CustomerResource #350

Persis pola yang sama dengan bug Full Address di #350: `Repeater::make('items')`
pada Section "Carcass Details" memakai `->columns(7)` -- angka polos, bukan
breakpoint array -- sehingga tetap 7 kolom di HP juga. Field `eartag`,
`carcass_1`, `carcass_2`, `hides`, `tail` (masing-masing default span 1)
jadi cuma dapat ~50px di layar 375px. Filament tetap merender label di
atas tiap input seperti biasa (BUKAN elemen absolute-position seperti
dugaan awal), tapi teksnya wrap/bertabrakan karena kolomnya jauh lebih
sempit daripada teksnya sendiri -- itulah yang terlihat seperti
"bertumpuk" di tangkapan layar Owner.

Section "Carcass Information" (`columns(2)`) dan "Calculation Results"
(`columns(5)`) punya masalah yang sama, satu tingkat lebih ringan (field-nya
Placeholder baca-saja, bukan input).

**Perbaikan:** ketiganya diubah ke `columns(['default' => 1, 'md' => N])`.
Field individual TIDAK perlu `columnSpan` tambahan -- default span 1 sudah
benar di kedua breakpoint (1 dari 1 kolom = penuh di HP, 1 dari N kolom =
sempit seperti semula di desktop). Satu-satunya field yang perlu disentuh
adalah `notes` (span 2 tetap) -- jadi `columnSpan(['default' => 1, 'md' => 2])`.

Diverifikasi lewat `getComputedStyle().gridTemplateColumns` pada replika
sintetis kelas yang sama: 375px -> satu nilai bersih (`375.2px`), 1280px ->
tujuh nilai sama besar (`162.275px` x7) -- desktop terbukti tidak berubah.

### Material/Product Requisition ("Beef Request") dan PurchaseProduct/PurchaseMaterial "View": qty & price berdampingan di HP

Beda akar masalah dari Carcass: di sini `Repeater`-nya SUDAH pakai breakpoint
array dengan benar (`columns(12)` di Repeater, field pakai
`columnSpan(['default' => X, 'md' => Y])`) -- tapi nilai `default`-nya
salah diisi `6` (bukan `12`) untuk field `qty` dan `price`. Karena Repeater
memang benar 12 kolom bahkan di breakpoint default (beda dari kasus
Carcass/Customer), `default => 6` membuat qty dan price masing-masing
mengambil setengah dari 12 kolom itu -- BERDAMPINGAN, bukan gepeng
seperti Carcass. Field lain di Repeater yang sama (`item_total`, `note`,
`subtotal`) sudah benar `default => 12` sejak awal.

Polanya identik di 4 Resource, diduplikasi (bukan trait/komponen bersama):
`MaterialRequisitionResource.php`, `ProductRequisitionResource.php`,
`PurchaseProductResource.php`, `PurchaseMaterialResource.php`. Semua
halaman turunannya (Create/View/Review/Approve/Edit) mewarisi `form()` dari
Resource, tidak ada satu pun yang override -- jadi perbaikan cukup di
4 file itu, bukan di setiap halaman. Diubah: `default => 6` -> `default => 12`
pada `TextInput::make('qty')` dan `TextInput::make('price')` di keempat
file (nilai `md` TIDAK disentuh, supaya tampilan desktop yang sudah benar
tidak ikut berubah).

### Goods Receipt Beef -- Scan &amp; Labeling: peringatan, BUKAN dibuat responsif

Keputusan Owner eksplisit: halaman ini MEMANG harus dioperasikan dari layar
lebar (scan barcode + ringkasan PO berdampingan; form + tabel label
berdampingan dengan kolom kiri sticky) -- jangan dikorbankan demi HP.
Kedua Blade (`scan-goods-receipt-product.blade.php`,
`labeling-goods-receipt-product.blade.php`) memakai grid dua kolom
`display:grid` inline TANPA media query sama sekali, dan sengaja
menyembunyikan sidebar+header panel lewat `<style>` -- konsisten dengan
niatnya sebagai layar kerja operator, bukan kelalaian.

Ditambahkan overlay peringatan di kedua Blade (elemen baru, grid dua kolom
yang sudah ada TIDAK disentuh sama sekali): `x-data="{ show:
window.innerWidth < 768 }"` + `x-show="show"` menampilkan kartu
"halaman ini tidak cocok dibuka di HP" dengan dua tombol -- "BACK" (kembali
ke index, memakai kunci `__('BACK')` yang sudah ada di halaman yang sama)
dan "Continue Anyway" (menutup overlay, `show = false`, lanjut pakai
halaman apa adanya). Dicek: hanya sekali saat halaman dimuat, tidak
memantau resize -- pengguna HP jarang mengubah ukuran jendela di tengah
sesi.

**Kenapa CSS inline, bukan class Tailwind sembarang:** panel admin ini
TIDAK memuat hasil build Tailwind proyek sendiri (`tailwind.config.js`
tidak menyertakan `vendor/filament/**`) -- yang dipakai CSS bawaan
paket Filament, yang cuma berisi class yang benar-benar dipakai
komponen Filament sendiri. Class seperti `rounded-xl`, `shadow-sm`,
`ring-1`, `bg-white`, `p-6` aman dipakai karena SUDAH ada di file yang
sama (dipakai tombol BACK yang sudah ada); untuk posisi overlay
(`fixed`, `inset-0`, backdrop transparan) dipakai inline `style="..."`
mengikuti pola yang sudah baku di kedua Blade ini (lihat blok `<style>`
di bagian atas berkas).

Kunci bahasa baru: `"This page is not suitable for phones"`,
`"It needs a wide screen to work properly. Please continue from a laptop
or computer."`, `"Continue Anyway"` -- didaftarkan di `lang/en.json` DAN
`lang/id.json` (wajib, dijaga `BilingualParityTest`).

Diverifikasi: overlay muncul di 375px (screenshot), tombol "Continue Anyway"
menutupnya (Dashboard kembali terlihat penuh sesudah diklik). Test yang
sudah ada (`GoodsReceiptWarehouseAndPhTest`) hanya membaca source PHP
`ScanGoodsReceiptProduct.php`/`LabelingGoodsReceiptProduct.php` mentah --
tidak tersentuh karena perubahan ini murni di Blade.

---

## #354 -- `columns()` vs `columnSpan()`: dua jebakan bernama sama, mengisi kunci breakpoint yang berbeda

Koreksi dari Hafizh (sesi lain, dulu dipanggil "REFACTORY SWM") atas
pekerjaan Ruby (sesi ini) sendiri di #350 dan #352. Owner menugaskan
perbaikannya balik ke Ruby. Ini BUKAN sekadar tambal -- pemahamannya
mengoreksi apa yang ditulis #350 tentang penyebab bug Carcass.

### Sumber kebenarannya, dibaca langsung dari vendor

`vendor/filament/forms/src/Concerns/HasColumns.php`:
```php
public function columns(array|int|string|null $columns = 2): static
{
    if (!is_array($columns)) {
        $columns = ['lg' => $columns];   // angka polos -> HANYA kunci lg
    }
    ...
}
```
Kunci `default` yang tidak ikut terisi jatuh ke bawaan blade
(`grid/index.blade.php`: `@props(['default' => 1, ...])`). Jadi
`Section::columns(7)` (angka polos) berarti **1 kolom di breakpoint
`default`, 7 kolom mulai `lg`** -- BUKAN 7 kolom di semua breakpoint.
Wadahnya SUDAH satu kolom di HP sejak awal, tanpa disentuh sama sekali.

`vendor/filament/forms/src/Components/Concerns/CanSpanColumns.php`:
```php
protected array $columnSpan = ['default' => 1, 'sm' => null, 'md' => null, 'lg' => null, ...];

public function columnSpan(array|int|string|Closure|null $span): static
{
    if (!is_array($span)) {
        $span = ['default' => $span];   // angka polos -> kunci default, SEMUA breakpoint
    }
    ...
}
```
`columnSpan(4)` (angka polos) berarti **span 4 di SEMUA breakpoint**,
termasuk `default` yang wadahnya cuma 1 kolom -- grid CSS terpaksa membuat
kolom TERSIRAT untuk memuaskan permintaan itu, dan baris yang memuatnya
gepeng/bertabrakan.

**Intinya: `columns()` dan `columnSpan()` menerima angka polos yang sama
persis, tapi mengisi kunci breakpoint yang BERBEDA.** `columns()` mengisi
`lg`; `columnSpan()` mengisi `default`. Menyamakan keduanya dalam kepala
("angka polos = kolom desktop, aman di semua ukuran") adalah jebakannya,
dan jebakan itu sudah menjerat DUA kali berturut-turut di sesi ini sendiri.

### Riwayat: dua ronde yang salah sebelum benar

1. **#350, ronde pertama (Full Address):** `CustomerResource` ditambal
   `columnSpan(['default' => 12, ...])` -- mengira `default` harus disamakan
   dengan kolom WADAHNYA di breakpoint lebar (12). Salah: wadahnya cuma 1
   kolom di `default`. Span 12 di wadah 1 kolom membuat 11 kolom tersirat,
   dan `address` (`columnSpanFull()`, "1/-1") ikut memanjang ke kolom-kolom
   tersirat yang nyaris nol lebarnya itu -- gepeng.
2. **#350, ronde kedua (perbaikan di atas):** dikoreksi jadi
   `columnSpan(['default' => 1, 'md' => N])` -- BENAR untuk kunci `default`,
   tapi SALAH memilih kunci pasangannya: `Section::columns(12)` (angka
   polos) baru berganti kolom di `lg` (1024px), bukan `md` (768px). Antara
   md dan lg (lebar TABLET), field tetap membentang N kolom padahal
   wadahnya masih 1 -- bug yang SAMA, cuma berpindah dari HP ke tablet.
   Tidak terlihat karena verifikasi #350 cuma menguji 375px dan 1280px,
   melompati rentang 768-1023px sama sekali.
3. **#352 (Carcass):** catatan yang ditulis di sana keliru mengira
   `columns(7)` polos-lah biang keroknya, lalu "memperbaikinya" jadi
   `columns(['default' => 1, 'md' => 7])`. Wadahnya memang tidak pernah
   salah -- yang salah `notes` dengan `columnSpan(2)` polos (kunci
   `default`, bukan `lg`). "Perbaikan" itu DICABUT (dikembalikan ke
   `columns(7)` polos); efek sampingnya (tablet jadi N kolom mulai md,
   bukan lg) tidak pernah diminta dan bukan bagian dari laporan Owner.

### Perbaikan #354: satu pola konsisten, disapu ke seluruh `app/Filament/`

`columnSpan(['default' => 1, 'lg' => N])` -- `lg` dipilih karena SEMUA
wadah `columns()` di `app/Filament/` (diperiksa menyeluruh, tidak ada
pengecualian) memakai angka polos, yang berarti kuncinya selalu `lg`.
Perkecualian: `QcReportResource.php` menulis wadahnya sendiri sebagai array
eksplisit `columns(['default' => 1, 'md' => 3])` -- bukan angka polos --
jadi `columnSpan(['default' => 1, 'md' => 2])` di dalamnya SUDAH benar
sejak awal dan TIDAK disentuh. Kuncinya: breakpoint anak harus sama dengan
breakpoint yang BENAR-BENAR dipakai wadahnya, bukan ditebak `md` sebagai
default aman.

**Cakupan perbaikan** (semua bentuk: angka polos, array `'default' => N`,
closure bare):

- `CustomerResource.php` -- 8 titik (`md` -> `lg`, ronde kedua #350 tadi)
- `MaterialRequisitionResource.php`, `ProductRequisitionResource.php`,
  `PurchaseProductResource.php`, `PurchaseMaterialResource.php` -- setiap
  `columnSpan` dengan `default` bukan 1 (bukan cuma qty/price yang disentuh
  #352, tapi SEMUA field di Section Header dan Repeater: due_date,
  supplier_id, note, placeholder header kolom, material/product_id,
  item_total/subtotal, Grid Summary). Juga kelas `hidden md:grid` pada
  header Repeater diubah `hidden lg:grid` supaya header baru muncul pas
  wadah repeaternya benar-benar sudah berkolom banyak.
- `CarcassResource.php` -- `notes` (`columnSpan(2)` -> `['default'=>1,'lg'=>2]`),
  komentar ditulis ulang menyebut sebab yang benar.
- `ActivityLogResource.php`, `DeliveryOrderResource.php` -- closure bare
  (`columnSpan(fn ($record) => ... ? 2 : 1)`) dibungkus jadi
  `columnSpan(['default' => 1, 'lg' => fn (...) => ...])`. Bentuk ini
  lolos dari sapuan sed berbasis angka karena tidak ada digit langsung
  sesudah `columnSpan(`.
- 8 Resource lain yang sebelumnya tidak pernah disentuh siapa pun untuk
  urusan responsif: `BoningResource` (ViewBoning), `DeliveryOrderReceiptResource`,
  `DeliveryOrderResource` (+ halaman ApproveDeliveryOrder), `DeliveryPlanResource`,
  `GoodsReceiptProductResource`, `PriceListResource`, `ReceivableResource`
  (ReceivePayment), `SalesOrderResource` -- 46 titik `columnSpan(N)` angka
  polos, disapu dengan pola yang sama.

**Yang SENGAJA tidak disentuh:** `SupplierResource.php` sudah memakai
`columnSpan(['lg' => 2])` (tanpa kunci `default` sama sekali) -- itu SAH:
kunci yang tidak diisi tetap memakai nilai bawaan `1` dari properti kelas,
bukan ikut nol/null. Pola ini malah contoh yang benar sejak awal.

### Test penjaga: `ResponsiveColumnSpanTest`

Memindai seluruh `app/Filament/`, membuang komentar lewat `token_get_all`
(pola yang sama dengan `BilingualParityTest`), menolak tiga bentuk:
`columnSpan(N)` angka polos (N>1), `columnSpan(['default' => N, ...])`
dengan N>1, dan `columnSpan(fn (...) => ...)` closure bare (tidak
dibungkus array breakpoint). `columnSpanFull()` dan `columnSpan(['lg' =>
N])` (tanpa kunci `default`) tidak dituduh -- keduanya aman.

Dibuktikan menggigit sebelum dipakai: disisipkan `columnSpan(5)` sementara
di `CattleClassResource.php`, dijalankan, MERAH (menyebut baris dan
berkasnya persis), lalu dipulihkan dan hijau lagi.

### Pelajaran untuk sesi berikutnya

Kalau menulis `columnSpan()` responsif, JANGAN menebak breakpoint
pasangannya (`md` terasa seperti pilihan "aman/lazim"). Cek dulu wadahnya
ditulis dengan cara apa: angka polos (`columns(N)`) berarti kuncinya `lg`;
array eksplisit berarti kuncinya PERSIS kunci yang ditulis di array itu.
Dua fungsi yang namanya mirip (`columns`/`columnSpan`) dan menerima
argumen yang sama bentuknya (angka polos) tidak berarti keduanya
menerjemahkannya dengan cara yang sama.

---

## #356 -- Tujuh temuan dari penyusuran HP, termasuk perombakan QC Report

Owner menyusur lagi, 7 September 2026: "itu dulu deh pelan-pelan aja".
Dikerjakan bertahap, item kecil dulu.

### 1. Peringatan "tidak cocok di HP" kurang terlihat sebagai warning

Versi pertama (#352) cuma kartu putih polos. Diperbaiki: ikon segitiga
merah (`<x-heroicon-o-exclamation-triangle>`, pola yang sudah dipakai
`repack-resource/partials/balance.blade.php`), garis atas merah
(`border-top: 6px solid rgb(var(--danger-600))` -- diverifikasi variabel
ini memang di-set Filament secara global, bukan tebakan), judul huruf
besar warna merah, tombol "Continue Anyway" jadi warna `danger` (dulu
`warning`).

**Dijadikan partial bersama** (`resources/views/filament/admin/partials/mobile-not-supported-warning.blade.php`,
butuh `$backUrl`) karena dipakai lebih dari satu halaman (poin 4 dan 6 di
bawah) -- revisi tampilan sekarang pun jadi cukup satu tempat. GR
Scan/Labeling (#352) diganti memakai partial ini juga, bukan salinan
lokal.

### 2. Halaman 403 Forbidden bikin buntu di PWA HP

Sebelum ini project TIDAK punya `resources/views/errors/403.blade.php`
sama sekali -- 100% jatuh ke fallback Laravel (`errors::minimal`), cuma
menampilkan teks "403 FORBIDDEN" tanpa satu pun link. Filament sendiri
tidak menangani ini secara khusus: `CanAuthorizeAccess`/
`CanAuthorizeResourceAccess` di vendor cuma `abort_unless(canAccess(),
403)`, dan Laravel-lah yang merender halaman errornya.

Dua jalur berbeda, dan cuma satu yang benar-benar bikin buntu:
- **Refresh/GET biasa** -- lewat hook Livewire `mount()`, Laravel
  merender HTML PENUH menggantikan seluruh halaman (termasuk sidebar/
  topbar PWA). Ini yang dilaporkan Owner.
- **Interaksi Livewire tanpa refresh** -- lewat hook `hydrate()`,
  request-nya `Accept: application/json`, Laravel membalas JSON, dan
  Livewire menampilkannya lewat modal `<dialog>` bawaan yang masih bisa
  ditutup (ESC/klik luar) -- sidebar di baliknya tetap utuh. Jalur ini
  TIDAK dibuntukan.

**Perbaikan:** `resources/views/errors/403.blade.php` kustom (halaman
mandiri, tidak bergantung Filament/Livewire supaya tetap tampil sekalipun
ada yang rusak) dengan tombol "Back to Dashboard" ke
`\App\Filament\Admin\Pages\Dashboard::getUrl()`. Ini SATU-SATUNYA cara
resmi meng-custom 403 di seluruh app -- `Handler::getHttpExceptionView()`
mencari `errors::403` sebelum jatuh ke bawaan framework, tidak perlu
registrasi apa pun di `bootstrap/app.php`.

**Yang TIDAK diperbaiki, dicatat supaya tidak dianggap kelupaan:** jalur
`hydrate()` (modal JSON Livewire) tetap seperti semula -- itu bukan jalan
buntu, cuma kurang cantik, dan Owner cuma melaporkan yang benar-benar
mengunci.

Diverifikasi end-to-end: user tanpa izin (`view_warehouses` dicabut),
buka `/admin/warehouses`, tab benar-benar berjudul "Access Denied",
tombol "Back to Dashboard" mengarah ke `/admin`.

### 3. Autofocus Create Boning pindah dari tanggal ke note

`boning_date` (sudah terisi default hari ini) kehilangan `->autofocus()`,
`note` yang mendapatkannya -- alasan sama persis dengan pola di
`CustomerResource` (field yang sudah terisi default tidak perlu
diperebutkan fokusnya).

### 4 &amp; 6. Peringatan HP di Boning Label dan Repack Scan/Label Hasil

Pola identik dengan GR Scan/Labeling (#352): halaman kerja layar-lebar
(form + tabel berdampingan, sidebar/header disembunyikan sendiri lewat
`<style>`), sengaja TIDAK dibuat responsif. Ditambahkan
`@include('filament.admin.partials.mobile-not-supported-warning', ['backUrl' => ...])`
ke:
- `labeling-boning.blade.php` (`backUrl` -> `BoningResource::getUrl('index')`)
- `input-bahan-repack.blade.php` ("Repack Scan", `backUrl` -> `RepackResource::getUrl('index')`)
- `input-hasil-repack.blade.php` ("Repack Label Hasil", sama)

Grid dua kolom/tiga kolom masing-masing (termasuk `.repack-grid` dengan
`@media (max-width: 1024px)` miliknya sendiri) SAMA SEKALI tidak
disentuh. Test yang sudah ada (`RepackTest`, `RepackBalanceWarningTest`)
tetap hijau -- yang terakhir secara khusus memeriksa string
`partials.balance` masih ada di kedua Blade, dan partial itu tidak
tersentuh oleh penyisipan partial baru ini.

### 5 &amp; 7. QC Report: companion read-only, index dipangkas satu tombol

Bagian paling besar hari ini, dan dua-duanya saling terkait.

**Bagian 1 -- `LihatLaporanQc` (tombol di modul pendamping: Carcass,
Boning, GR Beef, Tally, Repack, Sales Return, Stock Take).** Sebelumnya
tombol ini tampil begitu baris `qc_reports` ADA -- termasuk draft kosong
yang baru lahir otomatis (`QcCompanionObserver` cuma mengisi
`reportable_type`/`reportable_id`, `submitted_at` selalu `null` saat
lahir) -- dan mengarah ke `edit` kalau belum diisi. Itu pintu pengisian
dari LUAR menu QC, dan Owner memintanya ditutup.

Diubah: `visible()` sekarang mensyaratkan `sudahDiisi()` (bukan cuma "baris
ada"), dan `url()` SELALU ke `QcReportResource::getUrl('view', ...)` --
tidak pernah lagi bercabang ke `edit`. Karena `visible()` sudah menjamin
`sudahDiisi()`, warna/tooltip "masih menunggu" jadi kondisi yang tidak
pernah tercapai -- disederhanakan jadi satu warna (`gray`) saja, bukan
dibiarkan sebagai cabang mati.

**Bagian 2 -- `QcReportResource` (menu QC > QC Report).** Tabelnya
sebelumnya tiga tombol per baris (`ViewAction`, `EditAction`, `print`
custom) dan TIDAK punya `recordUrl()` -- satu-satunya Resource pendamping
QC yang belum pakai pola itu, padahal ketujuh Resource pendampingnya
sendiri semua sudah. Ditambahkan `recordUrl()` ke `view`, dan ketiga
tombol dipangkas jadi SATU (`isi_laporan`), mengikuti pola yang sudah ada
di `PriceListResource::manage_pricelist` (label/ikon/warna berubah
menurut kondisi record): `sudahDiisi() ? 'Edit' : 'Fill Report'`, `url()`
selalu ke `edit` (baris `qc_reports` selalu sudah ada sejak dokumen
pasangannya dibuat, tidak pernah butuh cabang "buat baru" -- `canCreate()`
tetap `false`, tidak disentuh, test `test_there_is_no_create_page_any_more`
tetap hijau).

Tombol Print yang sebelumnya cuma ada di tabel index dipindah ke header
`ViewQcReport` (gated `sudahDiisi()`, sama seperti sebelumnya) --
konsekuensi wajar dari "klik baris = buka View, Print-nya di dalam sana"
sesuai instruksi Owner.

**Kunci bahasa baru:** `"Fill Report"` -> `"Isi Laporan"` (dan
`"Access Denied"`, `"You don't have permission..."`, `"Back to
Dashboard"` untuk item 2) -- didaftarkan di kedua `lang/*.json`.

**Test baru:** `tests/Feature/QcReportCompanionVisibilityTest.php`
(mengunci: tombol tersembunyi saat draft kosong, tampil dan selalu ke
`view` saat sudah diisi, tetap tersembunyi tanpa izin) -- sebelumnya
`LihatLaporanQc` dan struktur tabel `QcReportResource` sama sekali tidak
punya penjaga test.

Diverifikasi end-to-end di browser dengan Carcass + QcReport sungguhan:
tabel index QC Report cuma satu tombol ("Fill Report" lalu "Edit" setelah
disubmit), baris bisa diklik ke View, View menampilkan Print+Edit setelah
disubmit (cuma Edit sebelumnya), dan tombol companion di tabel Carcass
mengarah persis ke `/admin/qc-reports/{id}` (View, bukan `/edit`).

## #358 -- Tujuh temuan lanjutan: label repeater Sales Order, peringatan HP di Tally/Sales Return, autofocus, salah hitung Invoice, filter tanggal diam-diam

Batch kedua dari sesi penyusuran yang sama (#356). Owner mengirim 7 poin
sekaligus dengan 2 tangkapan layar; dikerjakan satu per satu ("pelan-pelan
aja").

### 1. Label repeater Sales Order "aneh" di HP

`SalesOrderResource.php`, blok header `Grid::make(12)` (Product/Weight-Qty/
Price/Discount/Note) di atas repeater "Products Detail" TIDAK PERNAH punya
kelas penyembunyi apa pun -- beda dari resource lain yang setidaknya sudah
(walau salah) pakai `hidden md:grid`. Di layar sempit header ini tetap
tampil sebagai tumpukan label yang lepas dari barisnya, persis keluhan
Owner. Ditambahkan `.extraAttributes(['class' => 'swm-wide-only'])` --
pola yang SAMA dengan yang sudah terbukti benar di InvoiceResource (lihat
riwayat `.swm-wide-only` vs `hidden md:grid` di #354 sekitar baris 1505).

Owner juga minta field `weight` baris baru punya placeholder tapi tetap
"ada nilai bawaan seperti 0" -- setelah dicek, `->required()` pada field
ini justru TIDAK PERNAH menahan apa pun selama nilainya `0` (bukan `null`),
karena `0` dianggap "ada isi". Constructor "Add Products" diubah dari
`'weight' => 0` menjadi `'weight' => null`: placeholder-nya sekarang
kelihatan DAN `->required()` sungguh-sungguh menahan baris berat kosong
tersimpan tanpa disadari -- efek samping yang benar.

Diverifikasi: `SalesOrderTest`, `SalesOrderDiscountAndAlertTest` tetap
hijau; di browser (375px) header lima kolom itu sekarang sembunyi total,
di desktop tetap tampil seperti semula.

### 2. Scan Tally: peringatan HP

`ScanTally.php` (halaman pemindai layar-lebar, sudah menyembunyikan
sidebar lewat `filament.partials.scanner-page-style`) belum punya
peringatan "tidak cocok dibuka di HP" -- satu-satunya di antara
Scan/Labeling GR, Boning Label, Repack Scan/Label Hasil yang belum
ditambahkan di #356. Ditambahkan `@include('filament.admin.partials.
mobile-not-supported-warning', ['backUrl' => TallyResource::getUrl
('index')])` persis sesudah include gaya pemindainya. `TallyPodRelabelTest`
tetap hijau (test itu mengunci beberapa string persis di file ini lewat
`file_get_contents`, tidak ada yang tersentuh).

### 3. Autofocus: sisa sapuan

Diperiksa 28 titik `->autofocus()` di `app/Filament/`. Dua pelanggaran
sungguhan (field yang sudah `default(now())`/DB, jadi autofocus di sana
cuma mengganggu tanpa guna): `InvoiceResource.php` (dari `invoice_date` ke
`note`) dan `MaterialUsageResource/Pages/CreateManualUsage.php` (dari
`adjustment_date` ke `note`). `BoningResource.php` sudah dibenahi di #356.
Sisanya sudah menunjuk field yang benar (belum ada nilai bawaan) --
tidak disentuh.

### 4. Nilai Invoice keliru -- PALING PARAH

`InvoiceTotals::number()` membuang SEMUA titik sebagai pemisah ribuan
uang -- benar untuk `price`, salah total untuk `weight`/`qty` biaya
tambahan yang cuma `->numeric()` polos (tidak dimask). `22.22` kg terbaca
`2222` kg: `Products`/`Total Billed` meleset seratus kali lipat. Dibuat
method baru `InvoiceTotals::quantity()` (sekadar tukar koma jadi titik,
tanpa buang titik ribuan) dan dipakai untuk `weight` serta `qty` biaya
tambahan di `InvoiceResource::updateTotals()`. `number()` tinggal untuk
uang. Test baru: `test_a_fractional_weight_is_not_multiplied_by_a_hundred`,
`test_a_fractional_additional_charge_qty_is_not_multiplied_by_a_hundred`
di `InvoiceTotalsTest.php` -- keduanya memakai skenario laporan Owner
persis (22,22 kg x 215.000).

### 5. Sales Return: "Relabel Mode" dan "Scan Mode" tidak cocok di HP

Dua tab dalam SATU halaman (`InputReturnItems.php`/
`input-return-items.blade.php`): "Scan Mode" (barcode masuk) dan "Relabel
Mode" (form timbang ulang, grid sempit `32% 1fr`). Tidak ada Notification
Filament yang "kurang nendang" secara harfiah -- yang dimaksud Owner
kemungkinan tampilan form Relabel Mode sendiri, sempit di layar kecil.

**Jawaban pertanyaan Owner ("bisa scan dari HP?"): TIDAK BISA.** Field
`barcode` di tab Scan Mode murni `TextInput` yang menunggu ketikan dari
scanner USB/Bluetooth + Enter (`onkeydown` submit) -- tidak ada kamera
(`html5-qrcode`/`zxing`/`getUserMedia`/`<video>`, digrep, nihil).
Karena kedua mode sama-sama tidak cocok untuk HP dan berbagi satu halaman
Livewire, peringatan HP yang sama (`mobile-not-supported-warning`, backUrl
`SalesReturnResource::getUrl('index')`) ditambahkan sekali untuk seluruh
halaman -- bukan per-tab, karena keduanya butuh laptop/komputer. `SalesReturnTest`
tetap hijau (test menguji lewat properti Livewire, bukan blade).

### 6. Financial Loss: filter tanggal terlihat aktif sejak dibuka

`Filter::make('date')` di `FinancialLossResource` punya `->default(now()
->startOfMonth())`/`->default(now())` di kedua `DatePicker`-nya -- form
filter sudah terisi "bulan berjalan" begitu halaman dibuka, dan
`indicateUsing()` SELALU menampilkan chip From/Until apa pun isinya
(sengaja, sejak revisi sebelumnya, supaya user tidak salah baca total
sebagai "semua data" padahal tersaring). Owner tidak mau tampilan
"filter aktif bawaan" ini. Kedua `->default()` dihapus, fallback
`?? now()->startOfMonth()...` di `query()` ikut dihapus (kosong = benar-benar
tanpa batasan, bukan diam-diam dibatasi), dan `indicateUsing()`
dikembalikan jadi kondisional (chip hanya muncul kalau user benar-benar
mengisi). Diverifikasi di browser: badge filter menunjukkan "0" dan kedua
field kosong saat halaman pertama dibuka.

### 7. Delivery Order: urutan kolom, dan Detail List yang datanya hilang

Kolom `delivery_date` dipindah dari posisi ke-4 (di belakang Tally
Number, Customer) ke posisi ke-2, persis sesudah `delivery_order_number`.

**Bug sesungguhnya di balik "detail list belum nampilin data":**
`DeliveryOrderDetailList.php`, filter `delivery_date` -- form-nya TIDAK
punya `->default()` (terlihat netral) dan `indicateUsing()` cuma
menampilkan chip kalau user mengisi (terlihat benar), TAPI `query()`-nya
tetap punya fallback `?? now()->startOfMonth()->toDateString()` --
sehingga kosong pun diam-diam dibatasi ke bulan berjalan TANPA satu pun
indikator yang memberi tahu user. Data bulan lain (mayoritas data
historis) hilang tanpa jejak. Fallback itu dihapus (kosong = tanpa
batasan).

**"Cek juga yang lain" -- pola yang sama ditemukan di 10 halaman
`*DetailList.php` lain sekaligus:** GoodsReceiptMaterial/Product,
PurchaseMaterial/Product/Cattle, Mutation, DeliveryPlan, SalesOrder,
SalesReturn, Invoice. Semua diperbaiki dengan cara yang sama. Dua di
antaranya (`MutationDetailList`, `SalesReturnDetailList`) ternyata lebih
parah: `whereDate(..., $from)` dipanggil TANPA `->when()` -- setelah
fallback dibuang, `whereDate(..., null)` tidak akan pernah cocok dan
SEMUA baris hilang (bukan cuma bulan lain). Ditambahkan penjaga
`->when($from, fn ($q, $date) => ...)` di kedua file itu supaya kosong
sungguh berarti tanpa batasan, bukan "tanpa baris".

`DeliveryOrderTest` (termasuk
`it_can_render_delivery_orders_detail_list_page`), `FinancialLossSourceTest`,
`CattleWeighingTest`, `NavigationGroupConsistencyTest`,
`SalesOrderStatusTest`, `PurchaseCattleNumberingAndExportTest` semua tetap
hijau (127 test, 434 assertion, dijalankan penuh sebelum PR dibuka).

**Temuan yang SENGAJA TIDAK dikerjakan di PR ini -- pola yang sama masih
ada di 30 titik lain, 15 modul:** dibuat penjaga sapuan sekali pakai
(seperti `ResponsiveColumnSpanTest`, lalu dihapus lagi) untuk memindai
seluruh `app/Filament/` mencari `$data['x'] ?? now()`. Hasilnya jauh lebih
besar dari yang diminta hari ini -- filter tanggal di HALAMAN INDEX UTAMA
(bukan cuma Detail List): `TallyResource`, `CashBookResource`,
`GoodsReceiptProductResource`, `BoningResource`, `DeliveryOrderReceiptResource`,
`DeliveryPlanResource`, `PurchaseProductResource`,
`FoundItemScanner` (BeefStocks), `RepackResource`, `CattleReceivingResource`,
`StockTakeResource/Pages/ScanStockTake`, `DeliveryOrderResource` (filter
`created_from`/`created_until` di index-nya sendiri, TERPISAH dari yang
sudah dibenahi di Detail List-nya), `SalesOrderResource`, `InvoiceResource`,
dan `MaterialRequisitionResource`/`ProductRequisitionResource` (halaman
Detail-nya). Ini menyentuh HALAMAN INDEX UTAMA yang dipakai staf setiap
hari di hampir semua modul -- terlalu besar untuk disapu diam-diam dalam
satu sesi "sisir pelan-pelan", dan meniru skala PR #204 (yang direvert
karena sapuan sekaligus tanpa konfirmasi visual per modul). Sengaja
DITUNDA dan dilaporkan ke Owner secara eksplisit supaya diprioritaskan
sendiri -- bukan bug yang "dilupakan", tapi bug yang ditemukan lalu
sengaja diserahkan keputusan cakupannya ke Owner sebelum dikerjakan.

## #359 -- Silent date filter: `CashBookResource` adalah rujukan resminya, dan arah perbaikan #358 salah

Tindak lanjut #358. Sebelum menyapu 30 titik yang ditunda, Hafizh
memeriksa ulang dan menemukan sesuatu yang seharusnya dicek LEBIH DULU di
#358: `project.md:112` -- **"Halaman Detail (Flat List) ... wajib punya
Custom Page `detail-list` ... lengkap dengan silent date filter dan
Export."** Silent date filter itu STANDAR TERDOKUMENTASI, bukan bug.

**`CashBookResource`** (ditulis Project Owner sendiri, 30 Agustus 2026)
adalah SATU-SATUNYA implementasi yang benar-benar mengikuti standar itu
sejak awal, dan sekarang jadi rujukan resmi untuk seluruh modul lain:

```php
->form([
    DatePicker::make('from')->default(now()->startOfMonth()),
    DatePicker::make('until')->default(now()),
])
->query(fn ($q, $data) => $q
    ->when($data['from'] ?? now()->startOfMonth()->format('Y-m-d'), ...)
    ->when($data['until'] ?? now()->format('Y-m-d'), ...))
->indicateUsing(function ($data) {
    // badge CUMA muncul kalau nilainya BEDA dari default
    if (($data['from'] ?? null) && $data['from'] !== $defaultFrom) { ... }
});
```

Bug intinya BUKAN "ada default" atau "tidak ada default" -- soal **form
dan query tidak sepakat**:

```
CashBook (benar) :  form terisi bulan ini  +  query bulan ini   -> sepakat
30 titik (rusak) :  form KOSONG            +  query bulan ini   -> berbohong
#358 (arah salah):  form kosong            +  query tanpa batas -> sepakat,
                                                tapi mengubah perilaku bawaan
                                                dan melanggar project.md:112
```

**Arah perbaikan #358 KELIRU.** Menghapus `->default()` sama sekali
(kosong = tanpa batasan) memang membuat form dan query sepakat lagi, tapi
mengubah balik perilaku bawaan seluruh modul transaksional dari "bulan
berjalan" jadi "sepanjang masa", dan melanggar standar wajib yang sudah
ada. Owner, setelah ditanya soal kemungkinan lain (memakai tanggal
terbaru di data untuk modul bertanggal depan seperti Delivery Plan atau
jatuh tempo Invoice), memutuskan SERAGAM: "dari tanggal 1 bulan ini
sampai hari ini", di semua modul, tanpa pengecualian -- termasuk
`SalesOrderResource` yang sebelumnya punya kekhususan
`SalesOrder::max('delivery_date')` untuk `until` (sudah dinormalkan ke
`now()` juga) dan `FinancialLossResource`.

**Diperbaiki ke pola CashBookResource, 25 berkas sekaligus** (12 dari
#358 dikoreksi ulang + 13 titik baru yang di #358 sengaja ditunda):
`TallyResource`, `GoodsReceiptProductResource` (+ `.../Pages/
GoodsReceiptProductDetailList`), `BoningResource`,
`DeliveryOrderReceiptResource`, `DeliveryOrderResource` (+ `.../Pages/
DeliveryOrderDetailList`), `DeliveryPlanResource` (+ `.../Pages/
DeliveryPlanDetailList`), `PurchaseProductResource` (+ `.../Pages/
PurchaseProductDetailList`), `RepackResource`, `CattleReceivingResource`,
`SalesOrderResource` (+ `.../Pages/SalesOrderDetailList`),
`InvoiceResource` (+ `.../Pages/InvoiceDetailList`),
`MaterialRequisitionResource/Pages/ListMaterialRequisitionDetails`,
`ProductRequisitionResource/Pages/ListProductRequisitionDetails`,
`GoodsReceiptMaterialResource/Pages/GoodsReceiptMaterialDetailList`,
`PurchaseMaterialResource/Pages/PurchaseMaterialDetailList`,
`PurchaseCattleResource/Pages/PurchaseCattleDetailList`,
`MutationResource/Pages/MutationDetailList`,
`SalesReturnResource/Pages/SalesReturnDetailList`,
`FinancialLossResource`.

**Dua titik lebih parah dari sekadar "kehilangan default":**
`MutationResource/Pages/MutationDetailList.php` dan
`SalesReturnResource/Pages/SalesReturnDetailList.php` memanggil
`whereDate(..., $from)` TANPA `->when()` sama sekali -- begitu field-nya
dikosongkan lewat GUI (mudah sekali, tombol "x" bawaan Filament ada di
tiap DatePicker), `whereDate(..., null)` tidak akan pernah cocok dan
SEMUA baris hilang, bukan cuma bulan lain. Ditambahkan penjaga
`->when()` yang benar di keduanya, sekaligus `indicateUsing()` yang
sebelumnya tidak ada sama sekali di kedua berkas itu.

**Satu "salah ketik" yang ternyata BUKAN salah ketik -- ketahuan lewat
suite penuh, bukan lewat baca kode:** `DeliveryPlanResource.php` (Resource
utama, bukan DetailList-nya) punya `until` yang sejak awal `?? null` --
beda dari `from`-nya yang `?? now()->startOfMonth()`. Pertama disangka
inkonsistensi yang perlu diseragamkan (sudah sempat disamakan ke
`?? now()->toDateString()`, sama seperti 24 titik lain), TAPI
`php artisan test` penuh langsung memerah:
`DeliveryPlanTest::it_filters_and_history_delivery_plans_correctly`
gagal -- rencana kirim BESOK hilang dari tab "Active".

Sebabnya: `ListDeliveryPlans::getTabs()` sengaja mendefinisikan tab
"Active" yang harus menampilkan `delivery_date` di MASA DEPAN (rencana
yang belum jatuh tempo). `until` yang `?? null` (tanpa batas atas) BUKAN
bug -- itu SATU-SATUNYA cara batasan tanggal di Filter ini tidak
bentrok dengan tab yang butuh melihat ke depan. Menyamakannya ke
"hari ini" seperti modul lain membuat tab Active kosong dari apa pun yang
belum jatuh tempo, tepat kasus "modul bertanggal depan" yang sempat
ditanyakan ke Owner sebelum keputusan seragam diambil -- tapi belum ada
yang menaruh test di depan mata saat itu. Dikoreksi: `from` tetap ikut
pola CashBookResource (default bulan berjalan), `until` dikembalikan
tanpa batas atas sama sekali (form tanpa `->default()`, query tanpa
fallback `now()`) -- pengecualian yang DISENGAJA dan didokumentasikan
langsung di kode, bukan bug yang lolos. `DeliveryPlanResource/Pages/
DeliveryPlanDetailList.php` (halaman Detail/Flat List-nya, laporan
historis tanpa konsep "Active") tidak kena pengecualian ini, tetap penuh
mengikuti pola CashBookResource.

**Penjaga permanen, bukan sekali pakai:**
`tests/Feature/SilentDateFilterDefaultTest.php` -- memindai SELURUH
`app/Filament/` mencari `Filter::make()` (bukan `SelectFilter`/
`TrashedFilter`) yang blok `query()`-nya punya fallback `?? now(...)`
TANPA `->default()` yang sepadan di form-nya. Dibiarkan hidup permanen di
`tests/Feature/` (bukan dibuang sesudah dipakai seperti sapuan #358),
supaya pola "form kosong, query diam-diam berbeda" ini tidak bisa
tersalin lagi ke modul berikutnya tanpa ketahuan. Dibuktikan menggigit:
`->default()` di `CattleReceivingResource.php` sengaja dihapus sementara,
test memerah tepat menunjuk baris yang dihapus, dipulihkan, test hijau
lagi.

**Yang SENGAJA TIDAK disentuh:** `FoundItemScanner.php` (cluster
BeefStocks) dan `StockTakeResource/Pages/ScanStockTake.php` sempat
tertangkap regex awal di #358 karena sama-sama punya `$data['pack_date']
?? now()` -- setelah dibaca, keduanya BUKAN filter tanggal tabel sama
sekali, melainkan fallback pada field `pack_date` yang `->required()` di
dalam FORM pembuatan barcode temuan (nilainya dijamin selalu ada saat
action berjalan, `?? now()` di situ kode mati/jaga-jaga, bukan bug).
`CashBookResource.php` sendiri tidak disentuh -- dia rujukannya, sudah
benar sejak awal.

---

## 8 September 2026 - Menyeragamkan warna notifikasi dashboard dan memperbaiki string ganda QC

Owner menginstruksikan agar notifikasi statis di dashboard diseragamkan warnanya (kecuali untuk peringatan *stock opname*), dan memperbaiki teks notifikasi QC yang tampil ganda (contoh: "1 carcass is waiting...|1 carcasses are waiting...").

**Yang diubah di `PendingTaskWidget.php`:**
1. **Warna diseragamkan:** Baris untuk *beef receipts* dan *material receipts* yang belum dikunci yang sebelumnya menggunakan *tone* `danger` (merah) diubah menjadi `warning` (kuning) agar seragam dengan peringatan lainnya. (Catatan: Peringatan *stock opname* dipertahankan dengan logikanya sendiri melalui `alerts()`).
2. **Teks jamak/tunggal (Singular/Plural) diperbaiki:** Teks notifikasi QC yang mengandung karakter pipa `|` kini dirender dengan fungsi `trans_choice($message, $count, ['count' => $count])`. Sebelumnya memakai fungsi `__()` yang tidak mendeteksi format *singular/plural*, sehingga menampilkan keseluruhan string mentahnya ke pengguna.

**Tes:** `php artisan test` dengan SQLite memori dijalankan dan hasilnya hijau (100% lulus), mengikuti aturan dilarang menyentuh `main` dan wajib tes lokal sebelum diserahkan ke agen Mentor.

---

## 8 September 2026 - Mengubah Proporsi Grid Detail Item di Halaman Request

Owner meminta agar lebar kolom *Item* (Material / Beef) diperpanjang 1 porsi grid, dan kolom *Notes* dikurangi 1 porsi, agar nama barang yang panjang tidak terlalu terjepit.

**Perubahan pada `MaterialRequisitionResource.php` dan `ProductRequisitionResource.php`:**
1. Lebar grid untuk teks *header* dan *dropdown* *Item* (Product/Material) pada layar lebar (`lg`) dinaikkan 1 grid (contoh dari `? 4 : 3` menjadi `? 5 : 4`).
2. Lebar grid untuk teks *header* dan *input* *Notes* pada layar lebar (`lg`) dikurangi 1 grid (contoh dari `? 4 : 3` menjadi `? 3 : 2`).
3. Konfigurasi bawaan layar HP (`'default' => 1`) dibiarkan **tidak tersentuh**, jadi layout responsif tumpuk (*stacked*) untuk *mobile* dijamin tidak berubah sama sekali, persis sesuai pesanan Owner.

**Tes:** `php artisan test` dijalankan di latar belakang dengan hasil hijau penuh (869 tes lulus tanpa masalah).

---

## 8 September 2026 - Perbaikan Dropdown Category & Uppercase di Create PO Cattle

Owner mengeluhkan dua hal saat membuat PO Cattle:
1. Menambahkan kategori baru (*Cattle Class*) di tab berbeda tidak memunculkan data tersebut di *dropdown* Category (harus *refresh*).
2. Memasukkan nama kategori dari tombol tambah (`+`) di *dropdown* tidak dipaksa menjadi huruf besar (*uppercase*) seperti di menu Master Data.

**Solusi pada `PurchaseCattleResource.php`:**
1. **Dropdown otomatis memuat data baru:** Fungsi `->searchable()` dan `->preload()` ditambahkan pada *select* `cattle_class_id`. Filament mengubah *select* biasa menjadi komponen pencarian asinkron (AJAX), dan `preload()` memastikan data yang sudah ada langsung tampil saat *dropdown* pertama kali diklik tanpa harus mengetik dulu. Opsi yang dibuat dari tab lain kini dapat langsung ditemukan lewat kotak pencarian tanpa *refresh*.
2. **Paksaan Uppercase Visual:** Atribut `->extraInputAttributes(['style' => 'text-transform:uppercase'])` ditambahkan pada *input* nama di dalam `createOptionForm`. (Catatan: di *backend*, model `CattleClass` memang sudah secara otomatis mengubahnya menjadi huruf besar via mutator `setNameAttribute`, namun tambahan ini membuat tampilannya seragam dengan Master Data sehingga pengguna tidak bingung).

**Tes:** `php artisan test` dijalankan ulang dan 100% lulus (869 tes).

---

## 8 September 2026 - Menghilangkan Nilai Bawaan pada Qty Received GR Material

Owner meminta agar nilai **Qty Received** pada halaman pembuatan Goods Receipt Material (saat membuat GR dari sebuah PO) tidak lagi terisi otomatis mengikuti jumlah PO. Tujuannya agar admin penerimaan barang harus menginput angka secara manual, sehingga meminimalisir kesalahan klik "Save" padahal ada barang yang tidak sampai atau jumlahnya kurang.

**Perubahan pada `CreateGoodsReceiptMaterial.php`:**
- Nilai bawaan *state* `qty_received` dalam array `$itemsData` (method `mount`) diubah dari `number_format($remainingQty)` menjadi `null`. 
- Dengan dikosongkannya kolom ini, validasi `->required()` bawaan Filament akan mencegah *form* tersimpan hingga *user* benar-benar mengisi angka (termasuk angka 0 jika barang tidak datang, mengingat fungsi `parseNumber()` di kelas tersebut sudah menangani nilai `0` dan menyaringnya pada saat penyimpanan).

**Tes:** `php artisan test` dijalankan penuh di latar belakang dengan hasil 100% lulus (869 tes).

---

## 8 September 2026 - Perbaikan Translasi "Stock Movements"

Owner meminta agar terjemahan menu "Stock Movements" yang sebelumnya "Mutasi Stok" diubah menjadi "Pergerakan Stock" karena dirasa rancu.

**Perubahan:**
- Memperbarui *file* `lang/id.json` untuk mengganti *value* "Mutasi Stok" dan "Pergerakan Stok" menjadi "Pergerakan Stock".
- Memperbarui *file* *test* `tests/Feature/NavigationLabelTranslationTest.php` baris ke-144 untuk mencocokkan *assertion* *expected value* menjadi "Pergerakan Stock".

**Tes:** `php artisan test --filter NavigationLabelTranslationTest` dijalankan dengan hasil lulus.

---

## 8 September 2026 - Restrukturisasi Modul QC Reports

Owner meminta perubahan struktur input di halaman Edit/Create QC Reports (`/admin/qc-reports/{id}/edit`):
1. **Waktu Kejadian (`occurred_at`)**: Digabung ke bagian *Findings* secara visual dan hanya *required* ketika ada temuan. Jika proses mulus (tidak ada temuan), *form* cukup diisi "General Note" saja tanpa mewajibkan isi jam kejadian.
2. **Kuantitas Terdampak (`affected_count`)**: Mengubah tipe data dari *integer* murni ke teks (*string*) agar *user* bisa memasukkan satuan ukur seperti "5 Pcs", "2 Kg", "1 ekor".

**Perubahan:**
- Membuat file migrasi baru `2026_09_08_155130_simplify_qc_report_findings_structure` untuk:
  - Mengubah kolom `occurred_at` pada tabel `qc_reports` menjadi `nullable()`.
  - Mengubah kolom `affected_count` pada tabel `qc_findings` menjadi `string()`.
- Menghapus aturan validasi `->integer()` dan `->minValue(1)` pada `affected_count` di `QcReportResource.php` serta memperbarui `helperText`.
- Menghapus *cast* `integer` untuk `affected_count` pada model `QcFinding.php`.
- Memindahkan input `occurred_at` di dalam UI `QcReportResource.php` dari bagian "Inspection" ke "Findings" dan memodifikasi *required* state-nya dengan evaluasi kondisi *repeater* `findings`.
- Menambahkan translasi string UI baru ke `lang/id.json` dan `lang/en.json` untuk menjaga kelulusan test `BilingualParityTest`.

**Tes:** `php artisan test` dijalankan penuh di latar belakang dengan hasil 100% lulus (869 tes).

---

## 8 September 2026 - Perbaikan Teks Pembayaran Supplier di Cashbook

Owner menyadari bahwa deskripsi pengeluaran kas dari modul Payables tercatat sebagai "Uang muka ke supplier", padahal seharusnya "Pembayaran ke supplier". "Uang muka" hanya tepat jika transaksinya bersumber dari modul Purchase Order (PO).

**Analisis:** Teks tersebut ternyata disematkan secara *hardcoded* tanpa menggunakan fungsi translasi `__()` pada fungsi `SupplierPayment::booted()` (saat *create*), sehingga bahasa Inggrisnya pun tidak ada.

**Perubahan:**
- Memperbarui model `SupplierPayment.php` untuk secara dinamis memilih *key* translasi berdasarkan `source_type`:
  - Jika sumbernya `Payable::class` -> `Payment to supplier :name (:number)`
  - Selebihnya -> `Advance payment to supplier :name (:number)`
- Menambahkan *key* translasi baru tersebut beserta padanannya ke `lang/id.json` dan `lang/en.json`.
- Menjalankan *script one-off* (`fix_tx.php`) untuk memperbaiki 1 data lama di *database* (`PV#260001`) yang terlanjur tercatat sebagai "Uang muka", mengubah deskripsinya menjadi "Pembayaran ke supplier".
- Mencegat render kolom `description` di `CashBookResource` menggunakan `->formatStateUsing()`. Karena data lamanya sudah terlanjur tersimpan statis di database, sistem kini membaca teks "*Payment to supplier*" atau "*Pembayaran ke supplier*" via RegEx dan menerjemahkannya secara dinamis ke bahasa pengguna saat ini sebelum ditampilkan di UI.

### Penyesuaian UI & UX
**Perubahan:**
- Menggabungkan input *Quantity* dan *Unit* di halaman `MaterialUsageBoning` dan `MaterialUsageRepack` menjadi satu kolom (memanfaatkan fitur `->suffix()` Filament) agar susunan layar lebih rapi, terutama di perangkat *mobile*.
- Menyesuaikan proporsi *grid column span* untuk form *Material Usage* di Boning dan Repack menjadi *responsive* (sistem 12 kolom numpuk penuh di *mobile*, dan sejajar di layar besar).
- Menduplikasi tombol aksi `Lock`, `Approve Shrinkage`, dan `Unlock` ke dalam `getHeaderActions()` di `EditRepack.php`. Tombol ini tetap menaati aturan tersembunyi (*hidden*) bawaan (wajib ada pengisian *material usage* terlebih dahulu), tapi kini jauh lebih mudah diakses oleh pengguna tanpa harus bolak-balik ke halaman daftar (*table list*).

**Tes:** `php artisan test --filter BilingualParityTest` dijalankan dan lulus.

---

## 9 September 2026 - Penambahan TOP pada Customer Group (Ini hari ulang tahun gw by owner)

Owner meminta fitur di mana nilai TOP (Term of Payment) ditarik otomatis dari Customer Group saat pembuatan Customer, namun tetap dapat diubah (*editable*). Jika belum ada grup, nilai TOP tetap wajib diisi karena TOP menempel pada customer, bukan grup.

**Perubahan:**
- Membuat migration dd_top_to_customer_groups_table untuk menambahkan kolom 	op (integer, unsigned, default 0) pada tabel customer_groups.
- Memperbarui model CustomerGroup dengan menambahkan 	op ke $fillable.
- Memperbarui CustomerGroupResource untuk menambahkan input TOP pada skema form (
umeric, rata kanan).
- Memperbarui CustomerResource:
  - Menambahkan input 	op ke dalam createOptionForm pada dropdown customer_group_id.
  - Mengaktifkan live() pada dropdown customer_group_id dan menggunakan afterStateUpdated untuk menarik nilai `top` dari grup yang dipilih dan mengisi form *Customer* secara dinamis menggunakan $set('top', $group->top).
- Menginvestigasi isu kemunculan item "arrowdown" saat menekan *Arrow Down* di keyboard pada dropdown. Tidak ditemukan string tersebut di dalam source code, database, maupun translation. Diduga ini adalah *glitch* pada Alpine.js/Choices.js Filament v3 yang berbenturan dengan browser atau ekstensi tertentu. Sesuai kesepakatan, isu ini ditunda dan didokumentasikan di `tertunda.md`.

### Penyempurnaan Alur Customer & Sorting Master Data
**Perubahan:**
- Memperbaiki tata letak *grid* di form `MaterialUsageBoning` dan `MaterialUsageRepack` agar menumpuk penuh di HP (keputusan 7 Sept) sekaligus sejajar mulai dari layar Tablet (`md`) (keputusan 8 Sept), dan memenuhi syarat lulus `ResponsiveColumnSpanTest`.
- Menambahkan fungsionalitas agar Grup yang otomatis terbuat dari form Customer akan **mewarisi/meng-copy nilai TOP dari Customer tersebut** (`KeepsCustomerInAGroup.php`).
- Mengamankan `PriceListInvitation.php` sehingga notifikasi tawaran *price list* baru **hanya** dikirim ke *user* yang mempunyai hak akses `create_price_lists`.
- Menyeragamkan penyortiran awal (`defaultSort('name')`) secara alfabetikal pada 12 halaman indeks: Customer, Customer Group, Customer Segment, Cattle Class, Material Category, Material, Material Unit, Supplier, User, Warehouse, Product Category, dan Product.
- Khusus untuk `MaterialStockResource`, disortir secara kustom berdasarkan Nama Kategori terlebih dahulu, lalu disusul Nama Material.
- **Keputusan:** Modul `BeefStockResource` dan `GradeResource` sengaja **dibiarkan** tidak memakai *sort* alfabetikal sesuai instruksi Owner.

**Tes:** `php artisan test` dijalankan penuh di latar belakang dan lulus 100%.

### Revisi Sorting Material Stock & Beef Stock
**Perubahan:**
- Sesuai request, MaterialStockResource dibalikin lagi urutannya murni berdasarkan abjad nama material aja, nggak pake urutan kategori lagi.
- Gw nambahin filter **Counted in Stock** (show_in_stock) di MaterialStockResource biar gampang misahin mana barang yang dihitung di opname stock dan mana yang nggak.
- Buat BeefStockResource, urutannya udah gw rombak biar mirip legacy project: pertama diurutin berdasarkan **ID Kategori**, terus baru diurutin berdasarkan **Kode Produk**. Tampilannya bakal persis kayak contoh yang lu kasih (Prime Cut di atas, Secondary Cut di bawah, urut kodenya).

**Tes:** php artisan test lagi jalan di background buat mastiin aman.
- Memperbaiki pengelompokan (*grouping*) di BeefStockResource agar grupnya didefinisikan berdasarkan category_id alih-alih category.name. Hal ini memastikan kategori Prime Cut, Secondary Cut, dan Bones muncul secara berurutan sesuai ID-nya di *database*, bukan berjejer sesuai abjad nama kategori.
- Mengubah *styling border* tabel "Ringkasan PO" pada halaman *Scan Tally* (scan-tally.blade.php). Menambahkan garis pemisah ganda (*double border*) pada bagian bawah *header* dan bagian atas *footer* (baris total) agar lebih tegas sesuai *request* UI.
- **Bug Fix**: Menambahkan kolom so_number pada _eager load_ salesOrders di DeliveryPlanResource. Sebelumnya nomor SO tidak muncul di halaman Edit (_Sales Order Terkait_) karena kolomnya tidak ikut ditarik saat optimasi _query_ pembacaan _database_.
- **Enhancement UI**: Menghapus filter still_relevant ("Active schedules only") pada halaman DeliveryPlanResource. Fungsionalitas filter ini sepenuhnya digantikan oleh fitur Tab ("Active" dan "History") yang lebih rapi dan intuitif tanpa mengotori tampilan _dropdown_ filter.
- **Enhancement UI Mobile**: Memperbaiki tampilan form detail _Sales Order Terkait_ di DeliveryPlanResource. _Header_ tabel kini disembunyikan otomatis di perangkat _mobile_ (swm-wide-only), dan digantikan dengan _placeholder_ pada masing-masing kotak isian agar _user_ tetap tahu fungsi tiap kotak (Nomor SO, Qty, Catatan).
- **Enhancement UX**: Menonaktifkan _native picker_ pada _field_ "Jam Loading" (load_time) dengan `native(false)` sehingga form memunculkan _popover time picker_ bawaan Filament yang lebih interaktif dan ramah _user_ (baik di desktop maupun _mobile_), alih-alih mengandalkan UI bawaan _browser_ yang kadang membingungkan.
- **Enhancement UX**: Mengganti komponen TimePicker pada _field_ "Jam Loading" menjadi Select _dropdown_ dengan interval tiap 30 menit (00:00, 00:30, 01:00, dst). Tujuannya untuk memberikan antarmuka yang lebih praktis, bebas masalah _input_ detik, dan jauh lebih mudah digunakan pada perangkat _mobile_ dibandingkan _native picker_ maupun _popover_ bawaan Filament yang kaku.
- **Enhancement Print Delivery Plan**: Merombak total tampilan halaman Cetak/Preview *Delivery Plan* (khusus pengiriman besok) menjadi format **Pivot Table Excel**. Hierarki *grouping*: Driver -> Armada (Jam Loading) -> Customer. Kolom direduksi menjadi hanya Row Labels, Sum of PO, dan Sum of Qty (Kg) untuk menghilangkan repetisi data saat di-screenshot ke grup WA. Total akumulasi (Subtotal Qty dan PO) otomatis dimunculkan sejajar dengan baris nama Driver dan Armada, sama persis seperti tabel pivot Excel sungguhan. Tanggal dipindahkan ke judul halaman.
- **Bug Fix**: Menambahkan tombol *Action* "Print Plan Besok" di halaman indeks DeliveryPlanResource yang sebelumnya tertinggal. Tombol ini akan membuka halaman cetak/preview di *tab* baru.
- **Enhancement UX Print Plan**: Tombol *Print Plan Besok* diubah menjadi *Print Plan* dan kini menampilkan modal *pop-up DatePicker* sehingga pengguna bisa memilih tanggal pengiriman dengan bebas, tidak lagi dikunci statis untuk hari besok. *Routing* dan tampilan *preview* juga sudah dimodifikasi agar dinamis mengikuti parameter tanggal yang dipilih (?date=...).
- **Bug Fix**: Menambahkan kunci terjemahan "Print Plan" dan "Delivery Date" ke dalam kamus en.json dan id.json untuk memenuhi syarat lulus BilingualParityTest.
- **Mobile Optimization (Print Plan)**: Tampilan cetak/preview Plan Delivery direstrukturisasi CSS-nya secara besar-besaran agar super nyaman saat dibuka dan di-screenshot di layar HP. Padding tabel dikurangi drastis, huruf diperbesar, kolom diubah judulnya agar lebih hemat layar ("Row Labels" -> "Driver / Customer", "Sum of PO" -> "PO"), dan indentasi dirampingkan khusus untuk mobile-first screenshot.
- **UX Fix**: Tombol Action "Print Plan" sekarang menggunakan mekanisme $livewire->js("window.open(...)") untuk membuka tab baru murni tanpa berpindah dari halaman utama, menjamin *state* halaman daftar tidak terganggu.
- **Layout Refinement (Print Plan)**: Mengubah struktur Pivot Table berdasarkan masukan *user*. Hierarki *Driver* dan *Armada* kini digabung dalam satu baris *header* grup (Sopir | Armada | Jam), diikuti oleh rincian pelanggan, lalu ditutup dengan baris "TOTAL" untuk setiap grup. Desain ini secara signifikan memangkas tinggi tabel sehingga lebih hemat ruang dan semakin ideal untuk layar HP (mobile-optimized). Garis pembatas grup menggunakan model ganda (double border).
- **UX Fix (Print Plan)**: Menghilangkan fungsi auto-print saat halaman dibuka karena tujuan utama pengguna adalah melakukan screenshot. Sebagai gantinya, ditambahkan tombol *Action* eksplisit "Cetak / PDF" bersanding dengan tombol "Tutup" di bagian atas halaman.
- **Layout Tweaks**: Memindahkan tombol "Cetak / PDF" dan "Tutup" ke bagian paling bawah halaman (di bawah tabel) agar posisi tabel berada paling atas dan lebih enak saat di-screenshot tanpa gangguan tombol di kepala halaman. Posisi *button* diletakkan rata tengah (centered) supaya lebih mudah dijangkau jempol di layar sentuh.
- **Layout Tweaks (Print Plan)**: Menambahkan kembali kolom "Catatan" ke dalam layout Pivot Table yang sebelumnya dihilangkan. Kolom *Catatan* mengambil ruang 30% dari lebar tabel dengan teks bercetak miring (*italic*) agar terlihat rapi dan tidak mengganggu data PO/QTY.
- **Layout Tweaks (Print Plan)**: Menyadari bahwa penambahan kolom ke-4 (Catatan) membuat tabel terlalu sempit dan memicu teks *wrapping* berantakan di layar HP, maka kolom *Catatan* dilebur kembali ke dalam kolom *Customer*. Catatan kini ditampilkan persis di bawah nama pelanggan dengan format yang lebih kecil dan abu-abu (stacked layout) khusus bagi data yang memang memiliki *notes*. Kolom utama tabel kembali menjadi 3 (Driver/Cust, PO, QTY).

---

## 13 September 2026 -- Peninjauan Hafizh sebelum commit (pekerjaan 8-12 September)

Owner dan sesi lain mengerjakan 67 perubahan tanpa commit selama lima hari,
lalu meminta Hafizh meninjau sebelum naik. Empat hal ditemukan dan diperbaiki
di commit yang sama; sisanya lolos apa adanya.

### Yang diperbaiki

1. **Izin Driver/Vehicle hanya ada di seeder.** Delapan izin cluster Fleet
   lahir di `DatabaseSeeder` saja, tanpa migrasi. Seeder tidak boleh dijalankan
   di server (mengatur ulang kata sandi superuser), jadi di hosting izin itu
   tidak akan pernah ada: policy menolak semua orang dan centangnya tidak bisa
   diberikan. Persis jebakan yang aturannya ditulis 5 September. Ditambah
   `create_the_fleet_permissions`.

2. **`FleetCluster` memakai `__('Master Data')`, cluster lain `__('MASTER
   DATA')`.** Dalam bahasa Indonesia yang satu "Data Master", yang lain "Master
   Data" -- Fleet akan muncul di grup sidebar tersendiri, terpisah dari Products
   dan Customers. Lolos karena `NavigationGroupConsistencyTest` hanya menyisir
   Resource, bukan Cluster. Disamakan, dan penjaganya diperluas ke
   `app/Filament/Clusters/`; dibuktikan menggigit.

3. **Cetakan QC tertinggal.** `affected_count` diubah menjadi teks bebas
   ("5 Pcs", "2 Kg") -- formnya diubah, migrasinya dibuat, tetapi
   `print/qc-report.blade.php` masih memakai `number_format()`, yang meledak
   begitu bertemu huruf. Diselaraskan, dan ditambah test yang mencetak laporan
   dengan jumlah berteks; dibuktikan merah pada cetakan lama.

4. **`fix_dp_test.php` tertinggal di akar repositori** -- skrip sekali pakai
   untuk menambal `DeliveryPlanTest`. Dibuang.

Selain itu tiga kata di catatan ini rusak oleh backslash (`afterStateUpdated`
menjadi `fterStateUpdated`, `native(false)` menjadi `ative(false)`): tanda
bahwa catatan ditulis lewat heredoc yang menelan `\a` dan `\n`. Diperbaiki.

### Yang lolos, dengan satu catatan

Migrasi `modify_delivery_plans_for_master_data` memindahkan data lama dengan
benar sebelum membuang kolom teksnya. Satu kejanggalan yang sengaja dibiarkan:
kolom `armada` (teks bebas, isinya jenis kendaraan seperti "FUSO") disalin ke
`vehicles.police_number` DAN `vehicles.vehicle_type` sekaligus, sementara
`delivery_orders.police_number` (plat sungguhan) masuk dengan
`vehicle_type = 'UNKNOWN'`. Jadi satu truk fisik bisa menjadi dua baris
kendaraan. Tidak ada data hilang, tetapi master `vehicles` perlu dirapikan
tangan setelah migrasi berjalan di hosting.

## 13 September 2026 -- Susut Repack tidak pernah masuk Financial Loss

Laporan Owner: cetakan "LAPORAN PRODUKSI REPACK" sudah lama menampilkan
"Balance (Loss)" (Total Bahan dikurangi Total Hasil), tapi angka itu cuma
hidup di cetakan -- tidak pernah tersimpan ke `financial_losses`. Digrep:
`Repack::lock()` sama sekali tidak menyentuh `FinancialLoss`, dan model
`Repack` bahkan belum punya relasi `financialLoss()`.

Ditiru PERSIS pola yang sudah ada dan terbukti benar untuk susut kirim
(`DeliveryOrder`) dan susut timbang sapi (`CattleWeighing`, #299) --
bukan dibuat ulang dari nol:

- Konstanta baru `FinancialLoss::SUMBER_REPACK = 'Repack'`, didaftarkan di
  `SEMUA_SUMBER` (kunci `"Repack"` sudah ada di kedua `lang/*.json` sejak
  lama sebagai nav label, jadi tidak perlu entri terjemahan baru untuk
  sumbernya sendiri; kunci catatan `"Repack shrinkage on :document"` yang
  baru).
- `Repack::financialLoss(): MorphOne` + `boot()` ditambah `deleted`/
  `restored` (hapus/pulihkan baris kerugian mengikuti hapus/pulihkan
  dokumennya, sama persis `CattleWeighing`).
- Penulisannya diletakkan DI DALAM `Repack::lock()`, bukan di halaman --
  method itu sendiri sudah berkomentar "SATU RUMAH untuk seluruh
  syaratnya" (lihat #328-an area), jadi kedua titik tombol Lock
  (`RepackResource.php` tabel & `EditRepack.php` header) otomatis ikut
  benar tanpa disalin dua kali.
- **`amount` tetap 0.00, disengaja** -- alasan yang sama dengan susut
  kirim: menilai dengan harga jual melebih-lebihkan kerugian (yang hilang
  modal ditambah margin yang tidak jadi didapat, bukan harga jualnya).
  Angka yang benar HPP, dan HPP menunggu B.O.M. `quantity` (kg susut)
  tercatat SEKARANG, `amount` menyusul begitu HPP ada (`quantity x HPP`).
- **Syarat tulis/hapusnya `shrinkWeight() > 0` (berat), BUKAN `amount > 0`
  (rupiah)** -- rupiahnya akan selalu nol sampai HPP ada, jadi kalau
  syaratnya rupiah baris ini tidak akan pernah tertulis sama sekali.
  Ini persis jebakan yang sudah pernah terjadi di CattleWeighing (#299).
- Kunci unik `updateOrCreate`: `['transaction_type' => SUMBER_REPACK,
  'reference_number' => doc_no]` -- buka kunci, betulkan, kunci lagi
  MEMPERBARUI baris yang sama, tidak menumpuk baris baru untuk dokumen
  yang sama. Kalau susutnya hilang sesudah dibetulkan, barisnya dihapus.

Test baru `tests/Feature/RepackFinancialLossTest.php` (5 test) menjaga
kontrak ini -- meniru bentuk `CattleWeighingTest`: susut tercatat saat
lock, tidak tercatat kalau tidak susut atau hasil lebih berat dari bahan
(kasus mustahil secara fisik, perlu izin QC dulu supaya `lock()` sendiri
tidak menolak sebelum sempat menulis apa pun), baris diperbarui bukan
digandakan saat lock-ulang, dan baris lama tercabut saat susutnya sudah
hilang. Test lama (`RepackTest`, `RepackYieldTest`,
`RepackBalanceWarningTest`, `FinancialLossSourceTest`, `CattleWeighingTest`,
`BilingualParityTest`) tetap hijau -- terutama
`test_no_loss_is_written_with_a_hand_typed_source` yang memaksa sumber
baru ini memakai konstanta, bukan string `'Repack'` lepas.

### Susulan hari yang sama -- `unlock()` sekarang menolak kalau hasilnya sudah dipakai downstream

Owner bertanya: "kalo di unlock gimana ada mitigasi?" -- sebelum susulan
ini, `Repack::unlock()` cuma memeriksa `$this->kunci`, tidak menyentuh
`results()` sama sekali. Kalau hasil Repack sudah dikirim/jadi bahan
Repack lain/direlabel sesudah dikunci, membuka kuncinya lagi dan
mengizinkan bahan/hasilnya diubah membuat riwayat produksinya tidak lagi
cocok dengan apa yang sungguh terjadi ke barang itu.

Ternyata **sudah ada pola persis** untuk kasus ini: `SalesReturn::unlock()`
(app/Models/SalesReturn.php) memeriksa SEMUA barangnya lebih dulu (barcode
masih ada di `beef_stocks` dengan `status = 'IN_STOCK'`) sebelum mengizinkan
apa pun ditarik -- "diperiksa semua dulu, baru ditarik, supaya tidak
berhenti di tengah karena satu barang sudah terlanjur pindah". `Repack`
BERBEDA dari `SalesReturn` dalam satu hal: `RepackResult` bukan baris stok
itu sendiri, cuma disambungkan ke `BeefStock` lewat kesamaan `barcode`
(dibuat sepasang saat Input Hasil). Dan setiap modul yang mengeluarkan
barang dari gudang MENGHAPUS baris `BeefStock`-nya, bukan mengubah
`status`-nya -- jadi "sudah dipakai" berarti barisnya sudah tidak ada.

Ditiru pola pemeriksaannya persis (loop `foreach ($this->results as
$result)`, `BeefStock::where('barcode', ...)->lockForUpdate()->first()`,
tolak kalau tidak ada atau `status !== 'IN_STOCK'`, pesan error yang SAMA
persis dengan `SalesReturn` -- kuncinya sudah ada di kedua `lang/*.json`,
tidak perlu terjemahan baru). **Beda dari `SalesReturn::unlock()`**: baris
`BeefStock`-nya TIDAK ditarik/dihapus -- buka kunci Repack cuma berarti
"izinkan koreksi", bukan "batalkan seluruh produksinya". Kartonnya tetap
ada di gudang apa adanya.

Konsekuensi ke data uji: `RepackYieldTest::repack()` dan
`RepackFinancialLossTest::repack()` dulu membuat `RepackResult` TANPA baris
`BeefStock` pasangannya -- guard baru langsung menolak `unlock()` di tiga
test lama yang memakainya. Diperbaiki dengan menambahkan `BeefStock::create()`
sepasang di kedua helper, meniru pasangan yang sungguhan dibuat
`InputHasilRepack::create()`.

Tiga test baru di `RepackYieldTest.php`: `unlock` ditolak kalau baris
stoknya sudah hilang, ditolak kalau statusnya bukan `IN_STOCK`, dan
dokumennya tetap `kunci=true` sesudah penolakan (tidak setengah-terbuka).

Ditemukan sebagai catatan sampingan, TIDAK dikerjakan (di luar cakupan
laporan Owner hari ini): `Boning::unlock()` punya lubang yang SAMA PERSIS
-- tidak ada pemeriksaan apa pun sebelum membuka kunci. Perlu keputusan
Owner terpisah apakah mau disapu sekarang atau ditunda.

**BELUM commit** -- Owner minta ditahan dulu, mau ditinjau di lokal
bersama beberapa perubahan lain yang sedang dikumpulkan sebelum dikabari
ke Hafizh.

## 14 September 2026 -- Penyisiran modul yang belum pernah disentuh, ditugaskan Owner lewat Hafizh

Arahan Owner: gerayangi seluruh project cari masalah dan potensi masalah,
mulai dari modul yang belum ada di tabel "Modul yang SUDAH disisir".
Ruby mencari, Hafizh mengarahkan & memutuskan kategori [A]/[B], Owner
memutuskan yang [B]. Dikecualikan: HPP, BOM, Sales Return (termasuk klaim
retur -- lihat `tertunda.md`), dan semua yang sudah tercatat tertunda.

Lima kelompok modul diteliti paralel: Receivable, cluster Material Stock
(Take/Finding/Movement/Overview), cluster Beef Stock
(Overview/Aging/Movement), Activity Log, User & Warehouse. Temuan lengkap
per modul ada di riwayat pesan sesi (belum disalin ke sini satu-satu --
terlalu panjang; yang dicatat di bawah cuma yang SUDAH dikerjakan).

### Sudah dikerjakan (kategori [A], disetujui Hafizh)

**PR #390 (issue #389) -- Activity Log:**
- Filter tanggal `created_at` punya default bulan-berjalan tapi tidak ada
  `indicateUsing()` -- badge selalu tampil sejak halaman dibuka. Ditambah,
  pola `CashBookResource`.
- Kolom `subject_label` baca `$record->subject` (morphTo) per baris tanpa
  eager load -- N query tambahan per halaman (terbukti 8 vs 4 query untuk
  5 baris vs 1 baris). Ditambah `->with(['subject', 'causer'])`.
- Dua test baru, keduanya dibuktikan menggigit.

**Beef Stock (issue & PR menyusul) -- tiga temuan:**
- `StockTake::isCounting()` docblock basi -- masih menyebut "seluruh angka
  di halaman Posisi Stok per Tanggal" yang penyamarannya sudah DIBATALKAN
  di #279 (5 September: Stock Overview dipakai sepanjang hari, tidak boleh
  ikut gelap saat opname). Docblock diperbaiki supaya sesuai keputusan
  yang sebenarnya berlaku -- cuma barcode 6-digit-terakhir yang disamarkan.
- `BeefStockAgingResource` menampilkan barcode UTUH selama opname
  berjalan, padahal aturan yang sama sudah berlaku di
  `BeefStocksRelationManager` sejak lama -- cuma bocor di laporan aging.
  Ditiru pola masking-nya persis. **Catatan yang TIDAK dikerjakan** (di
  luar cakupan yang disetujui): ekspor Excel & PDF `BeefStockAgingResource`
  masih mencetak barcode utuh tanpa syarat -- kalau kebocoran ini dianggap
  perlu ditutup juga, perlu keputusan terpisah.
- `BeefStockAgingPolicy` dihapus -- kode mati, tidak pernah didaftarkan ke
  `Gate::policy()` (tidak ada model `BeefStockAging`, jadi auto-discovery
  Laravel pun tidak menemukannya). Dibuktikan lewat grep: satu-satunya
  referensi lain cuma komentar penjelas di `BeefStockAgingResource.php`,
  bukan pemanggilan kode.
- Test baru `BeefStockAgingTest.php`, dibuktikan menggigit.

### Ditahan untuk Owner ([B], BELUM dikerjakan)

- **User -- eskalasi izin diri sendiri**: `edit_users` bisa dipakai
  mencentang SEMUA izin sistem lewat form Edit, termasuk akun sendiri,
  tanpa batasan apa pun. Setara superuser tanpa perlu jadi `programmer`.
  Prioritas TERTINGGI, belum ada keputusan.
- **User -- tidak ada ekspor** (mungkin sengaja, data izin sensitif).
- **Receivable -- piutang customer tanpa Customer Group hilang total**
  dari modul Piutang (tidak pernah muncul di daftar, tidak bisa dibayar
  lewat `ReceivePayment`) karena seluruh `ReceivableResource` dibangun di
  atas `CustomerGroup`. Prioritas tinggi -- data finansial nyata yang
  tidak tertagih lewat sistem.
- **Receivable -- `view_receivables` mungkin cuma hidup di seeder**, belum
  dipastikan ada di migrasi. Perlu verifikasi server dulu.
- **MaterialStockTake -- halaman Input Stock bisa diakses tanpa izin
  sama sekali** (tidak ada `MaterialStockTakeItemPolicy`, jatuh ke
  allow-default). Prioritas tinggi -- integritas opname.
- **MaterialStockTake -- route print tanpa pengecekan izin.**
- **Warehouse -- gudang nonaktif masih bisa dipilih** di
  `FoundItemScanner`, `LabelingBoning`, `LabelingGoodsReceiptProduct` --
  disetujui arahnya [A] tapi menyentuh 3 modul di luar cakupan tugas ini,
  jadi menyusul setelah PR Beef Stock & User/Warehouse selesai.

Detail lengkap tiap temuan (file:baris, cara memicu, usulan) ada di
riwayat pesan ke Hafizh -- sesi berikutnya yang perlu mengerjakan salah
satu dari daftar ini sebaiknya minta Hafizh menyalin ulang detailnya,
bukan menebak dari ringkasan di atas.

## 14 September 2026 -- Penyisiran modul belum tersentuh (lanjutan): User & Warehouse

Bagian dari tugas sapu Owner lewat Hafizh (lihat entri sebelumnya soal
Activity Log #389/#390 dan Beef Stock #391/#392, keduanya di branch
terpisah yang belum di-merge saat catatan ini ditulis). Kategori [A] yang
disetujui Hafizh untuk User & Warehouse:

- **`UserResource::shouldRegisterNavigation()` ditambahkan** -- menu "User
  Management" sebelumnya tampil di sidebar SEMUA orang yang login,
  termasuk yang tidak punya `view_users`; baru ditolak (403) begitu
  diklik. Filament tidak mengaitkan `shouldRegisterNavigation()` bawaan
  dengan policy apa pun. Ditiru pola `WarehouseResource`.
- **`User` model sekarang memakai `LogsActivity`** -- master data paling
  sensitif di aplikasi ini (mengendalikan akses & izin) sebelumnya sama
  sekali tidak tercatat. `logExcept(['password', 'remember_token'])`
  WAJIB -- password sudah ter-hash, tapi hash tetap tidak boleh singgah
  di `properties` activity log.
- **Perubahan izin lewat `permissions()->sync()` dicatat manual** di
  `EditUser::afterSave()` -- pivot table tidak tertangkap `LogsActivity`
  otomatis. Dicatat nama izin yang ditambah/dicabut lewat
  `activity()->performedOn($user)->log('permissions synced')`.
- **13 halaman Edit master data** (`Warehouse`, `Grade`, `Supplier`,
  `CattleClass`, `ProductCategory`, `Product`, `MaterialCategory`,
  `Material`, `MaterialUnit`, `Customer`, `CustomerSegment`,
  `CustomerGroup`, `BankAccount`) **dibungkus `MasterDataDeletion::attempt()`**
  -- sebelumnya cuma `WarehouseResource`'s BULK delete di index yang
  dibungkus; tombol Delete di halaman Edit-nya sendiri (di 13 modul ini
  sekaligus) masih polos, jadi menghapus data yang masih dipakai
  menampilkan galat SQL mentah alih-alih notifikasi ramah.
- **Gudang nonaktif dikeluarkan dari 3 dropdown** yang menciptakan stok
  BARU: `FoundItemScanner`, `LabelingBoning`, `LabelingGoodsReceiptProduct`
  -- pola yang sama dengan yang sudah dipakai `Mutation`/`Repack`/
  `SalesReturn`.

### Temuan sampingan yang JUSTRU lebih penting: `MasterDataDeletion` tidak pernah teruji betulan

Saat menulis test untuk salah satu dari 13 fix di atas, ditemukan
`MasterDataDeletion::isStillInUse()` cuma mengenali kode galat MySQL 1451
-- SQLite (dipakai SELURUH suite test proyek ini) memberi kode BERBEDA
(19, `SQLITE_CONSTRAINT`) untuk pelanggaran kunci asing yang SAMA.
Akibatnya: `MasterDataDeletionTest.php` yang sudah ada sejak lama TIDAK
PERNAH membuktikan skenario utamanya ("masih dipakai, tolak dengan
kalimat ramah") -- cuma menguji jalur sukses dan jalur "galat lain".
Diperbaiki dengan mengenali KEDUA kode (1451 dan 19); perilaku produksi
(MySQL) sama sekali tidak berubah. Test baru dibuat memakai tabel
bertautan sungguhan (bukan tiruan) supaya kode error yang diperiksa
benar-benar berasal dari driver, bukan dikarang.

### Jebakan pengujian yang ditemukan, dicatat supaya tidak diulang

Form izin `UserResource` (`CheckboxList` per modul, `dehydrated(false)`,
`afterStateHydrated()` membaca ulang dari database) tidak bisa diuji lewat
`Livewire::test()->fillForm()->call('save')` biasa untuk skenario
"mencabut" izin -- setiap siklus request Livewire memicu hidrasi ulang
yang MENGGABUNG nilai lama dengan nilai baru (union), bukan mengganti.
Skenario "menambah" izin dari kosong tidak kena masalah ini (union dengan
himpunan kosong = nilai baru itu sendiri), jadi itu yang diuji.

**Ditahan untuk Owner (Temuan 1 & 4 dari laporan User awal, TIDAK
disentuh)**: eskalasi izin diri sendiri lewat `edit_users`, dan
ketiadaan ekspor di `UserResource`.

Full suite dijalankan sebelum commit; hasil & nomor PR ada di riwayat
pesan ke Hafizh.

- **supplier_id di product_requisitions dan material_requisitions dibikin MANDATORY (NOT NULL)** -- sebelumnya kolom ini dibiarkan 
ullable() dan 
ullOnDelete(), padahal di level antarmuka (Filament) sudah wajib (
equired()). Hal ini memungkinkan lolosnya dokumen Requisition tanpa *Supplier* jika dibuat melalui *backend script* atau *API*. Diperbaiki lewat migrasi 2026_09_25_111033_make_supplier_mandatory_in_requisitions yang sekaligus mengubah oreign key menjadi 
estrictOnDelete().

- **Menyelaraskan rasio kolom Cattle Details dengan Material Requisition** -- form *Repeater* untuk input PO Cattle (PurchaseCattleResource) diubah agar ukuran *field*-nya sama persis dengan modul Requisition, menggunakan sistem 12 kolom dengan porsi pembagian: Kategori (5), Qty (2), Harga (2), Catatan (3).


## Policy untuk Buku Kas dan Temuan Material, 4 Oktober 2026

`ResourceHasPolicyTest` merah di `main`: `CashBookResource` (model
`BankTransaction`) dan `MaterialFindingResource` (model `MaterialFinding`)
tidak punya Policy. Tanpa Policy, Laravel mengizinkan apa saja pada modelnya
(fail-open), jadi satu-satunya penjaga adalah `canViewAny()` di Resource --
jalur `authorize()` lain lolos begitu saja. Temuan ini muncul saat triase
issue 4 Oktober 2026 (suite penuh dijalankan pertama kali di lingkungan baru).

Yang ditambahkan:

- `BankTransactionPolicy`: baca dijaga `view_cash_book`; tulis/hapus/pulihkan
  SELALU `false`. Alasannya: setiap baris Buku Kas adalah jejak dokumen lain
  (DP supplier, penerimaan piutang, Expense). Mengubahnya dari Resource
  memutus hubungan itu dan membuat buku kas berbeda dari dokumen asalnya.
  Izin `*_bank_accounts` sengaja TIDAK dipakai di sini -- itu milik master
  rekening, bukan pergerakannya.
- `MaterialFindingPolicy`: lihat/buat/hapus dijaga `record_material_findings`
  (izin yang sama dengan `canViewAny()` di Resource); sunting, pulihkan, dan
  hapus permanen `false`. Alasannya: temuan tidak boleh disunting karena
  stoknya sudah terlanjur bergerak, dan memulihkan baris yang sudah dihapus
  akan membuat stok berbeda dari dokumennya (hapus sudah menarik stok kembali).
- Tidak perlu didaftarkan di `AppServiceProvider`: nama `ModelPolicy` di
  folder `app/Policies` ditemukan otomatis oleh Laravel.
- Tidak ada izin baru, tidak ada migrasi, perilaku layar tidak berubah --
  Resource keduanya sudah menolak lewat `canViewAny()`; Policy menutup jalur
  di luar Resource.

Test baru `BankTransactionMaterialFindingPolicyTest` memakai pengguna
`employee` (bukan `programmer`, karena `hasPermission()` selalu `true` untuk
peran itu). Dibuktikan menggigit: `MaterialFindingPolicy` dipindahkan
sementara, 3 test merah (termasuk `ResourceHasPolicyTest`); dipulihkan,
hijau kembali.

Catatan lingkungan: lockfile menuntut PHP 8.4.1, container sesi cloud PHP
8.3.6, jadi `composer install` perlu `--ignore-platform-req=php`; dan
`.env` (di-gitignore) harus dibuat dari `.env.example` + `php artisan
key:generate`, kalau tidak 425 test gagal karena APP_KEY kosong.

## #486 langkah 1 -- barcode 28 digit, segmen berat 6 digit, 4 Oktober 2026

Keputusan Owner 30 September 2026 (lihat `.agents/barcode-berat.md`): semua
barcode BARU 28 digit. Segmen berat 6 digit = berat x 100, jadi dua desimal
tetap terbawa (`22,14` kg -> `002214`) dan batasnya 9.999,99 kg. Sebelumnya 4
digit, maksimum 99,99 kg.

**Kenapa:** label offal, kulit, dan bone sering digabung sampai ratusan-ribuan
kilo (data legacy: offal ~300 kg per ekor, boning terbesar ~16 ton). `str_pad`
tidak memotong, jadi berat 5.747,66 kg diam-diam menjadi barcode 28 karakter
dengan semua posisi sesudah berat bergeser dua karakter: asal label tercatat
`-UNIND`, dan opname menganggap label sendiri sebagai barcode supplier lalu
mencetak barcode baru.

**Yang berubah (satu rumah: `BarcodeSegments` di folder `app/Support`):**

- `weight()` dan `pcs()` menyusun segmen dan MENOLAK nilai yang tidak muat
  (melempar `InvalidArgumentException`; pesannya muncul lewat blok `catch`
  halaman label yang sudah ada). Memotong atau membiarkan meluap sama buruknya.
- `isStandard()` dan `parse()` menggantikan semua pembacaan menurut posisi.
  Syaratnya HANYA panjang 28; barcode sah TIDAK diperiksa "semuanya angka".
  **Koreksi 4 Oktober 2026:** catatan awal di sini menyebut "kode produk memuat
  huruf (`MT0010`)" sebagai alasan. Itu keliru -- contoh itu hanya fixture
  test, bukan data asli. Kode produk yang dibuat form produk selalu angka
  (prefix kategori + 3 digit urutan + `00`, mis. `100100`), jadi barcode
  produksi numerik penuh. Barcode berhuruf (`TEST01` di database lokal Owner)
  berasal dari kode produk yang diisi di luar form oleh agen lain: masalah
  data, bukan bentuk barcode yang sah. Penjaga "wajib angka" (menolak kode
  produk non-numerik saat label dibuat) sengaja BELUM dipasang, menunggu
  keputusan Owner, karena menuntut puluhan fixture test diganti ke kode numerik
  dan data berkode huruf dibetulkan lebih dulu.
- Penulis yang dialihkan: LabelingBoning (Boning), InputHasilRepack (Repack),
  LabelingGoodsReceiptProduct (GR Product), InputReturnItems (Sales Return),
  ScanStockTake (Opname), ScanTally (relabel), FoundItemScanner (Temuan).
- Pembaca yang dialihkan: `BarcodeHelper::getOrigin()`, ScanStockTake (parse,
  default/disabled toggle cetak, penanda barcode legacy), FoundItemScanner.
- Barcode 26 digit lama (4 barcode uji di hosting) dan barcode legacy 19-20
  digit sekarang dianggap barcode ASING -- di opname masuk jalur "barcode lama
  dikonversi + cetak label baru", persis seperti barcode legacy sebelumnya.
  Keputusan Owner: tidak ada dua jenis pengecekan.
- `project.md` bagian 5 diperbarui (28 karakter + larangan menyusun segmen
  di luar `BarcodeSegments`).

**Test:** `BarcodeSegmentsTest` (segmen, pembulatan, penolakan, parse, asal
label, label Boning 5.747,66 kg lewat Livewire sungguhan, dan penjaga yang
menyisir `app/` melarang `str_pad(round(... * 100)` serta `substr(...,14,4)`
di luar rumahnya). Penjaga dibuktikan menggigit: satu pelanggaran disisipkan
ke `BarcodeHelper`, test merah, dipulihkan, hijau. `TallyTest` (relabel)
diperbarui ke 28 digit.

**Belum (masih menunggu, bagian dari #486):** langkah 2, peringatan salah ketik
per produk (`products.max_label_weight`, null = 100 kg, konfirmasi bukan
penolakan); langkah 3, label otomatis dipecah bila berat > 9.999,99 kg. Sampai
langkah 3 selesai, berat di atas 9.999,99 kg DITOLAK dengan pesan jelas --
tidak ada lagi barcode yang diam-diam meluap.


## #486 langkah 2 dan 3 -- peringatan salah ketik dan pecah label, 4 Oktober 2026

Sambungan langkah 1 (barcode 28 digit). Keputusan Owner 30 September 2026
butir 2 dan 3.

**Langkah 2 -- peringatan salah ketik per produk.**

- Kolom baru `products.max_label_weight` (desimal 8,2, boleh kosong) lewat
  migrasi. Kosong berarti batas bawaan 100 kg, BUKAN nol. Data legacy: di luar
  offal, kulit, dan bone, berat >= 100 kg per label selalu salah ketik.
  Batasnya data di master produk (field di form Produk Sapi), bukan daftar id
  di kode, karena id legacy 37/49/50 tidak sama dengan id di sini.
- `LabelWeightLimit` menyimpan batas bawaan dan aturan "melewati batas".
- Trait `ConfirmsAbnormalLabelWeight` (folder Concerns di Filament) memasang
  modal konfirmasi: MENGINGATKAN, bukan menolak. Dipasang di empat halaman
  yang berat labelnya DIKETIK operator: Boning, GR Product, Repack (input
  hasil), dan Sales Return (timbang). Sebelum dikonfirmasi tidak ada stok yang
  lahir; setelah dikonfirmasi metode yang sama dipanggil ulang.
- Nama metode yang dipanggil ulang datang dari halamannya sendiri
  (`labelMethod()`), BUKAN dari argumen aksi, karena argumen datang dari klien
  dan bisa dipakai memanggil metode apa saja.
- Yang dinilai berat PER LABEL setelah dipecah: 16 ton offal menjadi dua label
  8 ton, jadi tidak ditanyakan tiap kali bila batas offal diisi tinggi.
- Operator perlu mengisi `max_label_weight` untuk OFFAL, KULIT, dan BONE di
  master produk (disarankan 9999,99). Migrasi tidak menebak produk mana.
  Sampai diisi, ketiganya akan ditanya konfirmasi pada setiap label besar.
- `pcs` >= 100: tidak muat 2 digit, jadi sudah DITOLAK oleh `BarcodeSegments`
  (langkah 1), bukan sekadar diperingatkan.

**Langkah 3 -- label otomatis dipecah.**

- `BarcodeSegments::split()` membagi berat RATA dalam sen; sisa dibagikan satu
  sen ke label-label pertama. Jumlahnya persis sama dengan yang diketik: 16.000
  kg menjadi 2 x 8.000 kg (bukan 9.999,99 + 6.000,01, supaya tiap label
  sewajarnya). Pcs dibagi dengan cara yang sama dan jumlahnya dijaga.
- Dipasang di LabelingBoning, satu transaksi: kalau satu label gagal, tidak ada
  label separuh jadi. Auto-print dikirim per label. Notifikasi menyebut berapa
  label yang lahir.
- **Keputusan sendiri: pemecahan HANYA di Boning.** Itu satu-satunya tempat
  data legacy menunjukkan kebutuhannya (offal ~300 kg per ekor, boning terbesar
  ~16 ton). GR Product, Repack, Sales Return, Temuan Barang, dan Opname tetap
  MENOLAK berat di atas 9.999,99 kg dengan pesan jelas. Kalau suatu saat ada
  kasus nyata di sana, `split()` sudah siap dipakai.
- **Keputusan sendiri: pcs dibagi ikut berat**, jumlah tetap. Konsekuensinya
  untuk `pcs` 1 yang dipecah dua, label kedua bernilai 0 pcs. Kalau Owner lebih
  suka tiap label membawa 1 pcs, itu mengubah jumlah stok -- tanya dulu.

**Tidak dikerjakan (sengaja):** konfirmasi di dialog input manual Temuan Barang
dan Opname; keduanya memakai dialog aksi, bukan form halaman, dan berat yang
diketik di sana tetap dijaga oleh penolakan `BarcodeSegments`.

**Test:** `LabelWeightWarningAndSplitTest` (batas bawaan dan per produk;
berat wajar disimpan tanpa bertanya; berat tidak wajar bertanya dulu dan tidak
menyimpan apa pun sebelum dikonfirmasi; pemecahan menjaga total sen dan pcs;
16 ton menjadi dua label dengan barcode 28 digit dan asal BONING; kegagalan di
tengah tidak meninggalkan label separuh jadi).

Pembuktian menggigit (#486 langkah 2): pemeriksaan konfirmasi di Boning
dimatikan sementara, test "berat tidak wajar bertanya dulu" merah; dipulihkan,
semua hijau. Suite penuh: 1295 lulus, 1 gagal (`ResourceHasPolicyTest`, sudah
merah di `main` dan diperbaiki PR Policy terpisah).


## #504 -- Blok legal di tujuh label produk, 5 Oktober 2026

Pekerjaan Owner (dikerjakan lokal, di-commit Hafizh atas permintaan Owner).
**Menggantikan PR cloud #496** (#495, logo halal rebah hanya di label Boning)
-- template di #496 tidak dimerge; PR itu ditutup dengan rujukan ke sini.

- Partial `print.partials.legal-block` = logo `halalrebah.png` (lebar 100%
  selnya, tinggi `auto`, rasio terjaga) + empat baris nomor: Halal Gudang,
  NKV RPH, NKV Gudang, Reg Produk. Dipakai ketujuh label: boning, repack,
  GR product, sales return, tally item, stock take, beef stock.
- Nomornya **satu rumah: `config/label.php`** -- sertifikat ada masa
  berlakunya; ganti di sana, jangan diketik ulang di Blade mana pun. Logo
  rebah sendiri memuat nomor halal di dalam gambarnya -- kalau nomor itu
  berubah, gambarnya yang diganti.
- Teks lama `ID00110015321510124` / `RPHR 3201170-027` di label Boning
  dihapus. Catatan dari sesi cloud (#496) yang tetap berlaku: nomor halal di
  logo (`ID00310000134840521`) berbeda dari nomor lama yang dulu tercetak.
- `LabelLegalBlockTest` menjaga ketujuh label memakai partial dan nomornya
  dari config.
- Belum ditangani (temuan sesi cloud #496): nama produk panjang mendorong
  tabel label Boning melebihi area cetak 69 mm sehingga barcode bisa
  terpotong. Perlu uji cetak Owner.

## #509 langkah 2 -- Pemakaian Material Boning/Repack jadi tampilan BOM terkunci, 7 Oktober 2026

Halaman Pemakaian Material - Boning dan - Repack tidak lagi sebuah form yang
menulis `MaterialUsage` (yang MEMOTONG STOK). Keputusan Owner 7 Oktober 2026:
"jangan memotong stock, karena ayah masih beda prinsip sama bos".

- Halaman hanya MENAMPILKAN kebutuhan bahan menurut BOM (`BomUsageCalculator`),
  dihitung ulang dari label terkini tiap kali dibuka. Produk tanpa BOM dan
  baris BOM "jumlah tidak tetap" tampil sebagai peringatan, tidak dihitung.
- **Terkunci di server, bukan cuma di tampilan**: tidak ada field yang bisa
  diubah, tombol Save dihapus, dan `handleRecordUpdate` mengembalikan record
  tanpa menulis. Satu rumah untuk dua halaman: trait
  `App\Filament\Concerns\ShowsBomMaterialUsage` (Boning dan Repack hanya beda
  relasi label: `items` vs `results`).
- Tombol "Isi dari BOM" (#485) dibuang, dan dua kunci bahasanya. Test
  `test_material_usage_quantity_must_be_positive` (BoningInputGuardTest)
  dilepas karena field qty-nya sudah tidak ada; penjaga serupa untuk qty bahan
  terbuang dibuat di langkah 4.
- **Data lama:** `material_usages` dari boning/repack dihitung di lokal DAN
  hosting `coba.` (hanya SELECT): 0 baris, 0 pergerakan stok
  `MATERIAL_USAGE*`. Tidak ada yang perlu dibalik.
- **Syarat Lock dilonggarkan sementara.** Dulu tombol Lock di daftar Boning dan
  Repack tersembunyi sampai `materialUsages()` ada isinya. Halaman ini tidak
  lagi menulis baris itu, jadi syaratnya tidak akan pernah terpenuhi dan
  dokumen tidak bisa dikunci. Syaratnya dicabut. **Syarat pengganti (drylog
  wajib diisi) datang di langkah 3** -- langkah 2 dan 3 sebaiknya
  di-deploy berdekatan; di antaranya dokumen bisa dikunci tanpa drylog.
- Belum ada snapshot saat dikunci (langkah 3), belum ada drylog/bahan
  terbuang (langkah 3-4), belum ada cetak/ekspor/laporan (langkah 5).
- Tanpa migrasi dan tanpa izin baru.

**Test:** `BomUsageTest` ditulis ulang: contoh Tenderloin 3 label (cryovac 15,
linier 3, karton tutup/bawah 3), halaman Boning dan Repack menampilkan BOM +
peringatan, aksi fill_from_bom tidak ada, menyimpan dan permintaan Livewire
langsung tidak melahirkan `MaterialUsage`/`MaterialStockMovement` dan saldo
tetap, dokumen terkunci tidak bisa membuka halaman.

## #509 langkah 1 -- master material: Isi per satuan, 7 Oktober 2026

Langkah pertama dari #509 (pemakaian bahan per boning/repack, tanpa memotong
stok). Hanya master material; halaman boning/repack tidak disentuh di sini.

- **`materials.content_per_unit`** (bilangan bulat >= 1, bawaan 1), label
  "Isi per Satuan". Material dibeli per satuan beli tetapi BOM dan bahan
  terbuang dihitung per satuan pakai (pcs); kolom ini HANYA untuk menilai:
  harga per satuan pakai = harga beli per satuan beli / content_per_unit
  (plastik 1 Box @ Rp 1.000.000 isi 1.000 -> Rp 1.000 per pcs). PO, GR, dan
  stok TIDAK berubah. Keputusan Owner, 7 Oktober 2026. Form menolak 0, negatif,
  desimal, dan kosong. Contoh dari Owner: plastik dibeli per box isi sekitar
  1.000; karton per ikat isi 20; karung per kg dengan isi berbeda-beda --
  karung DIABAIKAN dulu dan tidak akan ikut bahan terbuang.
- **Penanda "material drylog" (`is_drylog`) sempat dibuat lalu DIBUANG** atas
  keputusan Owner ("sangat tidak masuk akal ada di situ"): drylog hanya salah
  satu material. Halaman produksi (langkah 3) memilih material drylog dari
  daftar material, bukan dari penanda di master. Kolomnya dilepas dari migrasi
  yang sama karena PR-nya belum di-merge dan belum di-deploy.
- Material lama otomatis berisi 1, jadi perilaku sekarang tidak berubah sampai
  kolom ini dipakai langkah berikutnya.
- Tidak ada izin baru (memakai izin Material yang ada).

**Test:** `MaterialContentPerUnitTest` (bawaan 1, tersimpan dari form, validasi
0/-5/2,5/kosong ditolak, nilai kembali di form edit, kolom `is_drylog` tidak
ada).

**Susulan #509 langkah 1 -- Min. Stock hanya untuk material yang masuk daftar stok, 7 Oktober 2026 (Ruby).**
Permintaan Owner: field Min. Stock muncul hanya bila "Show in Stock List?"
menyala. Material non-stok (mesin, kulkas, stiker, materai) tidak punya batas
minimum.

- Toggle `show_in_stock` kini `live()`; `min_stock` terlihat dan wajib hanya
  bila toggle menyala.
- Bila toggle mati, `min_stock` disimpan **0** (kolom wajib terisi, dan
  material tanpa stok memang tidak punya minimum). Satu rumah:
  `MaterialResource::normaliseStockData()`, dipanggil dari halaman Create dan
  Edit. Material lama yang toggle-nya sudah mati tetap berisi nilai lamanya
  sampai disimpan ulang.
- Yang membaca `min_stock` hanya halaman stok material (sudah menyaring
  `show_in_stock`), filter "di bawah minimum", dan stock take, jadi tidak ada
  pembaca yang terganggu nilai 0 pada material non-stok.

**Test:** `MaterialContentPerUnitTest` +4 (field tampil/sembunyi, simpan tanpa
min stock bila non-stok, tetap wajib bila stok, mematikan toggle me-nol-kan).
Dibuktikan menggigit: `normaliseStockData` dimatikan sementara, test
me-nol-kan merah; dipulihkan, hijau.


## #507 -- BOM jadi baris-baris di form Edit produk, 7 Oktober 2026

Permintaan Owner (fokus UI/UX BOM): bukan modal satu per satu, melainkan satu
form berbaris yang diisi sekaligus.

**Sebelumnya:** panel RelationManager di bawah halaman Edit produk; tiap bahan
= buka modal, isi empat kolom, simpan. Sel jumlah yang sengaja kosong (Drylog)
tampil KOSONG, padahal kodenya dimaksudkan menampilkan lencana "Not fixed" --
Filament tidak memanggil `formatStateUsing` untuk nilai null, dan test yang ada
tidak menangkapnya.

**Sekarang:**

- Bagian "Bill of Material" di form Edit produk berupa Repeater (bahan, basis,
  jumlah, catatan). Semua baris disimpan SEKALI lewat Save changes produk.
  Hanya muncul di halaman Edit (produk harus ada dulu) dan bagi pemegang
  `view_product_materials`.
- Jumlah kosong diberi placeholder "Not fixed" LANGSUNG di kolomnya (kosong
  bukan nol), satuan bahan menjadi akhiran kolom jumlah, dan strip di atas tiap
  baris berisi ringkasan satu kalimat ("KARTON TOP -- 1 DUS per box", "DRYLOG --
  amount not fixed, per box").
- "Copy from Another Product" sekarang mengisi FORM saja (belum database), jadi
  hasilnya bisa ditinjau dan diubah sebelum Save. Bahan yang sudah ada di form
  tidak ditimpa.
- RelationManager lama dihapus; `ProductResource::getRelations()` kosong.
- `ProductBomSync` (satu rumah) menyimpan seluruh baris dalam satu transaksi
  dan MENEGAKKAN izin di server: tambah = `create_product_materials`, ubah =
  `edit_product_materials`, hapus = `delete_product_materials`. Menyembunyikan
  tombol di layar tidak menutup permintaan yang dikirim langsung. Menyimpan
  produk tanpa mengubah BOM-nya tidak butuh izin BOM apa pun (pemegang hanya
  `view` tetap bisa mengganti nama produk).
- Mengganti BAHAN sebuah baris dikerjakan sebagai hapus lalu buat (tetap
  dihitung "ubah" untuk izin): dua baris yang saling bertukar bahan akan
  bertabrakan dengan index unik (produk, bahan) di tengah jalan. Id baris BOM
  tidak dirujuk siapa pun.
- Tidak ada migrasi dan tidak ada izin baru.

**Dicatat, belum dikerjakan (menunggu Owner):** baris dengan strip header
membuat tiap baris cukup tinggi; bentuk yang lebih padat (satu garis per
bahan) butuh CSS khusus atau komponen tabel-repeater dari paket lain.
Kolom BOM di daftar produk, filter "Tanpa BOM", aksi massal ubah basis,
laporan konflik impor, dan `docs/modules/bom.md` juga belum.

**Test:** `BillOfMaterialFormTest` (14 test; menyimpan banyak baris sekali,
tambah+ubah+hapus sekaligus, bahan kembar ditolak, tukar bahan dua baris, jumlah
nol ditolak, matriks izin di server, bagian tersembunyi tanpa izin lihat,
menyalin tidak menyentuh database). Dibuktikan menggigit: pemeriksaan izin
dimatikan sementara, test izin merah; dipulihkan, hijau. Test lama yang
bergantung pada RelationManager dilepas dari `BillOfMaterialTest`.

**Susulan #507 -- satuan karung, 7 Oktober 2026 (Ruby).** Owner mencoba form
BOM dan minta satuan **karung** selain box dan pcs. `ProductMaterial::BASIS`
(satu rumah) bertambah `'sack' => 'Per Sack'` (terjemahan "Per Karung").
Dihitung SAMA dengan `box`: satu label = satu karung, jadi jumlahnya jumlah
label, bukan jumlah pcs (Bone dikemas karung). Kenapa tidak cukup memakai
`box`: BOM harus menyebut satuan kemasan yang sebenarnya, dan di layar
tertulis "per karung". Kolom `basis` bertipe string(10) tanpa batasan nilai,
jadi tidak ada migrasi. `BomUsageCalculator` tidak berubah perilaku (hanya
`piece` yang memakai pcs). Test: `a_sack_basis_row_counts_one_per_label_like_box`.

**Susulan #507 -- tombol BOM di daftar produk dan label pcs, 7 Oktober 2026 (Ruby).**
Permintaan Owner setelah mencoba form BOM: tombol penambahan material jangan
di dalam tiap produk, tetapi di daftar produk.

- **Tombol BOM per baris di daftar produk** (`BillOfMaterialSection::tableAction()`).
  Membuka baris-baris BOM yang SAMA dengan form Edit produk (satu rumah:
  `BillOfMaterialSection::rows()`), terisi dari BOM yang ada, disimpan SEKALI
  lewat `ProductBomSync`. Ini satu-satunya tombol aksi di tabel produk;
  baris yang diklik tetap membuka halaman Edit. Bagian Bill of Material di form
  Edit tetap ada. Kalau izin ditolak server, tombol menampilkan notifikasi
  (bukan galat diam-diam).
- **Jebakan:** repeater TANPA relasi mengganti kunci baris dengan UUID, jadi
  kunci `record-{id}` hilang dan id baris lama lenyap -- tanpa penanganan,
  mengubah satu jumlah dibaca "hapus + buat" dan butuh izin hapus. Id sekarang
  dibawa di dalam data baris (`id`) dan dibaca `ProductBomSync::normalise()`.
  Id yang bukan milik produk itu diperlakukan sebagai baris baru, jadi tidak
  bisa dipakai menyentuh BOM produk lain (ada test).
- **Field jumlah berakhiran "pcs"** (satuan pakai), bukan nama satuan beli
  material; ringkasan baris ikut ("1 pcs per box"). Sejalan dengan
  `content_per_unit` di #509: BOM dan bahan terbuang dihitung per satuan pakai.
- **Pilihan Per Box / Per Pcs / Per Karung TETAP ada.** Owner sempat meminta
  semuanya "dihajar rata per pcs", lalu menegaskan: hitungan tergantung produk
  dan BOM-lah parameternya (Tenderloin: cryovac per pcs daging, linier dan
  karton per box; Bone: hanya karung). Tanpa pilihan itu cryovac per potong
  tidak bisa dibedakan dari karton per dus. "pcs" di field jumlah adalah
  SATUAN material, bukan dasar perkaliannya.

**Test:** `BillOfMaterialFormTest` bertambah 5 (tombol di daftar mengisi dan
menyimpan semua baris sekali, tersembunyi tanpa izin lihat, tidak bisa
menambah tanpa izin buat, mengubah dari daftar tidak butuh izin hapus,
tidak bisa menyentuh baris produk lain). Dibuktikan menggigit: pembacaan `id`
di `ProductBomSync` dimatikan sementara, test simpan-semua merah; dipulihkan,
hijau.

**Susulan #507 -- Edit produk hanya tampilan BOM, Per Karung dibuang, 7 Oktober 2026 (Ruby).**
Mengoreksi dua baris catatan susulan di atas.

- **Bagian Bill of Material di halaman Edit produk sekarang HANYA TAMPILAN**
  (tabel bahan, dasar, jumlah, catatan). Permintaan Owner: "cukup jadikan view
  aja". BOM diisi lewat tombol BOM di daftar produk. Tidak ada field, jadi
  menyimpan produk tidak menyentuh BOM (ada test). `ProductBomSync` tetap
  satu-satunya penulis dan penegak izin.
- **"Copy from Another Product" pindah ke jendela tombol BOM** sebagai pilihan
  produk sumber di atas baris-baris (Select biasa yang langsung mengisi baris,
  belum database). Bukan aksi komponen: aksi di dalam jendela aksi tabel
  menuntut `key()` dan bersarang dua tingkat.
- **Dasar Per Karung DIBUANG** (Owner setuju): karung Bone cukup diisi
  `Per Box` karena satu label satu karung. Tersisa dua dasar, `Per Box` dan
  `Per Pcs`.
- **Pelajaran dari legacy (belum diputuskan, ditanyakan ke Owner):**
  `legacy/versi prosedural/boning/rawusage_UNUSED.php` dan `save_rawusage.php`
  menunjukkan BOM lama hanya DAFTAR bahan per produk. Dasar hitungnya tetap
  menurut JENIS bahan, bukan per baris: karton top/bottom, linier, karung = per
  box; vacuum/cryovac dan tray = per pcs. `bom_rawmate.qty` diabaikan saat
  menghitung dan hampir selalu 1 (410 dari 417 baris; sisanya 2, 6, 10). Usul:
  dasar hitung dipindah ke master material (sekali isi), baris BOM cukup memilih
  bahan, jumlah bawaan 1.

**Susulan #507 -- tanpa isian jumlah di baris BOM, 7 Oktober 2026 (Ruby).**
Keputusan Owner setelah dijelaskan: "kita udah punya parameternya, material ini
di item ini akan dihitung per pcs atau per box. Simple kan?" Membalik usul
sebelumnya (dasar hitung di master material) -- ditolak karena material juga
berisi mesin, kulkas, stiker, materai yang tidak punya dasar semacam itu.

- **Isian jumlah dihapus dari baris BOM.** Baris = bahan + dasar (Per Box /
  Per Pcs) + catatan. Jumlah selalu 1. Kolom `quantity` tetap ada dan DIBAWA
  apa adanya (field tersembunyi, bawaan 1): baris baru berisi 1; baris lama
  yang jumlahnya 2/6/10 atau kosong tidak diubah diam-diam saat disimpan.
  `ProductBomSync` membaca baris tanpa kunci `quantity` sebagai 1, sedangkan
  `quantity` yang disebut KOSONG tetap kosong.
- Baris lama berjumlah kosong (drylog "tidak tetap", dari impor legacy) masih
  dikenali `BomUsageCalculator` (dilewati dan diperingatkan). Drylog tidak lagi
  lewat BOM: ia dicatat di halaman produksi (langkah 3 dari #509), jadi baris
  BOM drylog bisa dibersihkan Owner.
- Ringkasan baris terbaca "KARTON TOP -- dihitung per box" / "per pcs".
- **Satuan beli vs pakai:** plastik dibeli per box (isi ± 1.000), karton per
  ikat (isi 20), karung per kg (isi berbeda-beda). `content_per_unit` (#510)
  menjawab dua yang pertama. **Karung diabaikan dulu** (Owner): ia tidak akan
  ikut bahan terbuang, jadi tidak perlu angka isi rata-rata.

**Susulan #507 -- ikon tombol BOM membedakan buat dan ubah, 7 Oktober 2026 (Ruby).**
Permintaan Owner: di daftar produk, bedakan produk yang sudah dan belum punya
BOM. Belum punya = ikon tambah abu-abu, tooltip "Buat BOM". Sudah punya = ikon
pensil kuning dengan angka jumlah bahan, tooltip "Ubah BOM". Jumlahnya dari
`withCount('billOfMaterials')` pada query tabel, jadi tidak ada query per baris.

## #509 langkah 3 -- drylog wajib sebelum Lock dan snapshot BOM saat dikunci, 8 Oktober 2026

Keputusan Owner, 8 Oktober 2026: halaman Pemakaian Material Boning/Repack berisi
(1) hitungan BOM otomatis dan terkunci, (2) **drylog WAJIB diisi**, (3) bahan
terbuang yang dinamis (langkah 4). **Boning/Repack tidak bisa dikunci bila
drylog belum diisi; bahan terbuang boleh kosong** ("mungkin ada keajaiban tidak
ada material waste"). Ini menggantikan syarat lama "harus ada baris pemakaian
material", yang sudah dicabut di langkah 2.

- **Kolom di `bonings` dan `repacks`:** `drylog_material_id` (dipilih dari master
  material -- penanda `is_drylog` di master sengaja dibuang, lihat #510) dan
  `drylog_qty` (bilangan bulat >= 0). **NULL = belum diisi, 0 = diisi dan hasilnya
  nol**; hanya NULL yang menahan Lock. Satu rumah untuk dua model:
  `App\Models\Concerns\HasProductionMaterialRecord`.
- **Syarat diperiksa di `lock()` (server)**, bukan cuma tombol: pesannya
  "Isi drylog di halaman Pemakaian Material sebelum mengunci. Nol
  diperbolehkan." Diletakkan SETELAH syarat lain (karkas, hasil, susut) supaya
  pesan syarat lama tidak tertimpa. Tombol Lock tetap tampil; pesan kegagalannya
  yang menjelaskan.
- **Snapshot:** saat dikunci, hitungan BOM dibekukan ke `production_bom_snapshots`
  (satu baris per material); saat di-unlock dilepas. Sebelum dikunci halaman
  selalu menghitung ulang dari label terkini. Mengubah BOM produk sesudah
  dikunci tidak mengubah angka dokumen itu (ada test).
- **Halaman:** bagian BOM tetap tampilan; yang disimpan hanya dua kolom drylog
  (`Arr::only` di `handleRecordUpdate`, jadi permintaan Livewire langsung tidak
  bisa mengubah nomor dokumen, status, atau `kunci`). Dokumen yang keburu
  dikunci tidak bisa disimpan (403).
- **Tidak menyentuh stok** sama sekali.
- **Test lama:** ~35 pemanggilan `lock()` di lima berkas test memakai helper
  `TestCase::lockWithDrylog()` (mengisi drylog 0 bila belum ada), supaya tetap
  fokus pada yang diuji (susut, HPP, kerugian).
- Belum: bahan terbuang dan Financial Loss rupiah (langkah 4), ringkasan di View,
  cetak, ekspor, dan laporan periode (langkah 5). Halaman dokumen terkunci masih
  403; tampilannya (membaca snapshot) menyusul di langkah 5.

**Test:** `BomUsageTest` +8 (drylog wajib, 0 sah dan beda dari kosong, negatif/
pecahan ditolak, Boning tidak bisa dikunci tanpa drylog dan bisa dengan 0,
snapshot beku lalu lepas saat unlock, Lock tidak menyentuh stok, permintaan
langsung hanya mengubah kolom drylog, dokumen terkunci tidak bisa disimpan).
Dibuktikan menggigit: pemeriksaan drylog di `refuseToLockWithoutDrylog`
dimatikan sementara, test Lock merah; dipulihkan, hijau.

## #509 langkah 4 -- bahan terbuang dan kerugiannya dalam rupiah, 8 Oktober 2026

Halaman Pemakaian Material Boning/Repack kini punya tiga bagian: pemakaian BOM
(otomatis, terkunci), drylog (wajib), dan **bahan terbuang** (dinamis, boleh
kosong). Keputusan Owner: bagian "Basis of the calculation" dibuang dari halaman
("nanti akan banyak banget, dan sudah terakomodir di halaman lain").

- **Tabel `production_material_wastes`** (morph ke Boning/Repack): bahan bebas
  dari master material, `qty` bilangan bulat >= 1 (satuan pakai), `reason`
  WAJIB. Banyak baris, bahan yang sama boleh berulang dengan alasan berbeda.
  Pemakaian yang melebihi BOM dicatat di sini, bukan dengan mengubah BOM.
- **Financial Loss:** sumber baru `FinancialLoss::SUMBER_MATERIAL_WASTE`
  ('Material Waste', ikut `SEMUA_SUMBER` sehingga muncul di saringan sumber).
  Satu baris per baris bahan terbuang: `lossable` = boningnya/repacknya,
  `quantity` = qty, `unit` = 'pcs', `note` = "bahan: alasan".
- **Ditulis saat Lock, dihapus saat Unlock** (pola susut repack), bukan saat
  halaman disimpan: dokumen yang belum final tidak menerbitkan kerugian. Ditulis
  ulang dari nol tiap Lock, jadi tidak pernah dobel; baris yang dihapus sebelum
  Lock berikutnya hilang dari kerugian. (#509 menyebut "saat disimpan";
  dipilih saat Lock karena itu pola yang sudah dipakai repack dan retur.)
- **Nilai** = qty x harga per satuan pakai, SNAPSHOT saat Lock
  (`App\Services\MaterialUnitPrice`): rata-rata TERTIMBANG (qty x harga) item GR
  Material yang sah (baris dan GR belum dihapus), dibagi `content_per_unit`;
  belum ada GR -> harga PO material TERAKHIR; tidak ada harga sama sekali ->
  `amount` 0 dan `isNotPricedYet()` menandainya, Lock tidak diblokir. Contoh uji
  dari Owner: plastik 1 Box @ Rp 1.000.000 isi 1.000, terbuang 3 -> Rp 3.000.
  Karung diabaikan dulu (Owner).
- **Perbaikan jebakan:** `Repack::financialLoss()` (morphOne) tidak dibatasi
  jenisnya, jadi `->delete()`-nya akan ikut menghapus baris `Material Waste`.
  Kini dibatasi ke `transaction_type = Repack`.
- `freezeBomUsage`/`releaseBomUsage` diganti `finaliseMaterialRecord`/
  `releaseMaterialRecord` (membekukan BOM dan menulis kerugian; melepas
  keduanya).
- Tidak menyentuh stok. Tidak ada izin baru.

**Test:** `MaterialWasteTest` (17): 1 box @ 1 jt isi 1.000 -> Rp 1.000/pcs dan 3
terbuang = Rp 3.000, rata-rata tertimbang GR, GR terhapus tidak dihitung,
fallback PO terakhir, GR didahulukan dari PO, isi 1, tanpa harga = 0 + ditandai
dan Lock tetap jalan, harga snapshot, beberapa baris, tanpa terbuang tetap bisa
Lock, Unlock membalik dan Lock ulang tidak menggandakan, baris yang dihapus
hilang, stok tidak tersentuh, sumber ada di daftar, halaman menyimpan banyak
baris, alasan/qty divalidasi, kosong sah. Dibuktikan menggigit: pembagian
dengan `content_per_unit` dimatikan sementara, 8 test merah; dipulihkan, hijau.

**Susulan #509 langkah 3 -- drylog tanpa pilihan material, 8 Oktober 2026 (Ruby).**
Mengoreksi catatan langkah 3 dan 4 di atas. Keputusan Owner: "drylog material
itu bukan kategori tapi itu salah satu material, jadi seharusnya bukan dropdown,
tapi tulis secara eksplisit drylog / pad absorber".

- Halaman Pemakaian Material hanya punya SATU isian drylog: jumlahnya, berlabel
  **"Drylog / Pad Absorber"** (berakhiran pcs). Tidak ada pilihan material --
  drylog adalah satu material yang pasti, jadi materialnya tidak perlu dipilih
  dan tidak bisa salah pilih.
- Kolom `drylog_material_id` di `bonings` dan `repacks` DIBUANG lewat migrasi
  tersendiri (`drop_drylog_material_from_bonings_and_repacks`), bukan dengan
  menyunting migrasi sebelumnya, supaya jumlah drylog yang sudah terisi tidak
  ikut hilang. `drylog_qty` tetap: NULL = belum diisi, 0 = diisi dan nol.
  `drylogWasFilled()` kini hanya memeriksa `drylog_qty`.
- Drylog tidak dinilai rupiah (ia pemakaian, bukan bahan terbuang) dan tidak
  memotong stok; laporan langkah 5 menampilkannya sebagai baris bernama tetap.

**Susulan #509 -- dua perapian kecil, 8 Oktober 2026 (Ruby).** Permintaan Owner:
(1) field "Process" di Document Info halaman Pemakaian Material Boning/Repack
**dihapus**: ia tidak pernah terisi pada dokumen yang sudah ada (nilai awalnya
hanya berlaku saat membuat), tidak disimpan, dan jenis prosesnya sudah terbaca
dari judul halaman dan nomor dokumen; (2) tombol "Export Excel" di halaman View
Boning kini berlabel **"Excel"**, sama dengan tombol di daftar lain (kunci bahasa
"Export Excel" yang tak terpakai ikut dibuang).

**Susulan #509 langkah 4 -- satu material satu baris di bahan terbuang, 8 Oktober 2026 (Ruby).**
Keputusan Owner: material yang sama tidak boleh terinput dua kali. Ini MEMBALIK
pilihan awal yang membolehkan material sama berulang dengan alasan berbeda.
Layar menonaktifkan pilihan yang sudah dipakai baris lain
(`disableOptionsWhenSelectedInSiblingRepeaterItems`), dan di server penyimpanan
ditolak dengan pesan jelas (`distinct()`, ditambah penolakan dari opsi yang
dinonaktifkan). Dua alasan untuk satu material ditulis bersama di kolom alasan.
Tidak ada indeks unik di database karena yang ditahan adalah masukan pengguna
lewat halaman; baris yang dibuat langsung lewat model tidak dibatasi. Dibuktikan
menggigit: keduanya dimatikan sementara, test material kembar merah.

## #509 langkah 5a -- ringkasan pemakaian bahan di halaman dokumen, View, cetak, Excel, 8 Oktober 2026

Disetujui Owner ("setuju"): ringkasan yang sama dipakai di semua tempat lewat
`App\Services\ProductionMaterialSummary` (BOM, drylog, bahan terbuang dan
nilainya). **Terkunci = angka beku** (BOM dari snapshot, nilai dari baris);
**belum terkunci = hitungan terkini, ditandai "belum final"**, bahan terbuang
belum bernilai.

- **Halaman Pemakaian Material** kini boleh dibuka untuk dokumen terkunci
  (sebelumnya 403): hanya baca, memakai ringkasan beku, tanpa tombol Save;
  `handleRecordUpdate` tetap menolak (403) bila dokumennya keburu dikunci.
  Tombol di daftar Boning/Repack tidak lagi hilang saat terkunci; tooltip-nya
  "Lihat Pemakaian Material".
- **Halaman View Boning** punya bagian "Material Usage"; **Excel** (CSV) memuat
  blok BOM, drylog, dan bahan terbuang (+ total nilai bila final).
- **Cetak:** `production-material.print` (`/print/production-material/{kind}/{id}`),
  izin `view_bonings` / `view_repacks` menurut jenis; jenis lain 404. Tombol Cetak
  ada di halaman Pemakaian Material dan di View Boning. Repack belum punya
  halaman View, jadi tombol Cetak-nya di halaman Pemakaian Material.
- **Migrasi:** `unit_price` dan `amount` di `production_material_wastes`. Nilai
  tiap baris disimpan di barisnya saat Lock (NULL sebelum final, dikosongkan saat
  Unlock) -- tidak ada kunci yang menghubungkan satu baris `financial_losses` ke
  satu baris bahan terbuang, jadi menebak pasangannya dihindari.
- Tanpa izin baru. Penjaga rute cetak naik ke 35 rute.
- **Belum (5b):** laporan per periode (menu baru, filter bulan berjalan, Excel
  dan PDF).

**Test:** `ProductionMaterialSummaryTest` (10): ringkasan live vs beku, tanpa harga
terhitung "belum ada harga", nilai di baris tersimpan lalu kosong saat Unlock,
halaman terkunci hanya baca, tidak bisa diubah lewat halaman, View, Excel, cetak
(izin dan jenis). Dibuktikan menggigit: ringkasan dokumen terkunci dipaksa
memakai hitungan terkini, test merah; dipulihkan, hijau.

**Susulan #509 langkah 5a -- ringkasan dirapikan, 8 Oktober 2026 (Ruby).** Permintaan
Owner: "tolong buat lebih rapi". Tiga bagian (BOM, drylog, bahan terbuang) kini
berjudul kecil seragam dengan garis pemisah, kolom jumlah sempit dan rata kanan
berakhiran satuan ("20 pcs"), nilai tanpa harga tampil "Rp 0" dengan lencana
"belum ada harga" (bukan "-"), dan total berbaris tebal. **Satuan BOM selalu pcs**
(satuan pakai): sebelumnya kolom Unit memperlihatkan satuan BELI material
("KOLI"), padahal jumlahnya dihitung per satuan pakai dan menyesatkan. Berlaku di
halaman terkunci, halaman belum terkunci, cetakan, dan Excel.

**Susulan #509 langkah 5a -- dua kartu, 8 Oktober 2026 (Ruby).** Permintaan Owner:
"masih belum nyaman dibaca; bikin card baru, material usage sama material waste,
drylog gabung ke material usage". Halaman dokumen terkunci dan View Boning kini
punya DUA kartu: **Material Usage** (tabel BOM + satu baris "Drylog / Pad
Absorber (diisi manual)") dan **Material Waste** (bahan terbuang, nilai, total).
Judul "Wasted Material" menjadi "Material Waste" di semua tempat. Kolom Quantity
dan Reason diberi jarak (sebelumnya menempel).
- **Cadangan nilai dokumen lama:** dokumen yang dikunci SEBELUM `amount` per baris
  disimpan menampilkan "-" padahal sudah terkunci. `ProductionMaterialSummary`
  kini memasangkan baris yang `amount`-nya NULL dengan baris Financial Loss
  lewat catatannya ("bahan: alasan"), jadi tidak perlu Unlock/Lock ulang.
  Dibuktikan menggigit: cadangan dimatikan, test merah.

**Susulan #509 langkah 5a -- drylog dinilai rupiah dari master material, 8 Oktober 2026 (Ruby).**
Keputusan Owner: drylog "ditarik dari data material" dan **dengan harga**, "karena
nanti harganya akan jadi bahan perhitungan financial loss". Isian di halaman
tetap hanya jumlah (tanpa dropdown dan tanpa penanda di form material); materialnya
dikenali dari NAMA di master lewat `App\Services\DrylogMaterial`: spasi, tanda
hubung, dan huruf besar-kecil diabaikan, dan yang diterima DRYLOG, DRYLOCK, DRILOC,
DRILOCK, PAD ABSORBER (data lama menamainya "DRY LOG", RM0005, satuan Box;
produknya bernama dagang Dri-Loc).
- Nilai = jumlah x harga per satuan pakai (rata-rata GR dibagi `content_per_unit`,
  atau PO terakhir), **dibekukan saat Lock** di `drylog_unit_price` dan
  `drylog_amount` pada `bonings`/`repacks`; dikosongkan saat Unlock. Tanpa material
  drylog di master atau tanpa harga: 0, ditandai "belum ada harga", Lock tidak
  diblokir.
- Tampil di kartu Material Usage (nama dari master, nilai di bawah jumlah), cetakan,
  dan Excel. **Belum ada baris Financial Loss untuk drylog** -- Owner menyebutnya
  sebagai bahan perhitungan NANTI; harganya sudah dibekukan supaya siap dipakai.
- **Yang perlu Owner siapkan:** satu material bernama DRY LOG (atau salah satu nama
  di atas) di master, dengan **"Isi per Satuan"** diisi bila dibeli per Box
  (pcs per box), dan satu GR/PO berharga. Tanpa itu nilainya 0.

**Susulan #509 -- pengenalan nama material drylog diperlonggar, 8 Oktober 2026 (Ruby).**
Owner menanyakan nama yang paling tepat dan mengirim gambar produknya: nama umum
**Absorbent Pad (food grade)** / Soaker Pad; **Dri-Loc** adalah merek; "Dry Log" dan
"Dry Lock" ejaan sebutan (data lama: "DRY LOG", RM0005). Owner: "ikut kamu aja".
`DrylogMaterial::find()` kini mengenali material yang namanya **MEMUAT** salah
satu dari DRYLOG, DRYLOCK, DRILOC, DRILOCK, ABSORBENTPAD, ABSORBERPAD, SOAKERPAD,
PADABSORBER, PADABSORBENT (spasi, tanda hubung, huruf besar-kecil diabaikan),
bukan lagi harus persis sama -- jadi "DRY LOG - ABSORBENT PAD 3000" dikenali.
"DRYING RACK" dan "PLASTIK ABSORBENT" tidak ikut. Bila ada lebih dari satu yang
cocok, yang berid terkecil dipakai; material lain yang namanya kebetulan memuat
salah satu potongan itu (mis. "KARTON DRYLOG") akan ikut dikenali -- hindari
nama semacam itu atau nonaktifkan materialnya. Saran nama di master: "DRY LOG -
ABSORBENT PAD", dengan "Isi per Satuan" diisi (mis. 3000 untuk box isi 3.000 pcs).

## #509 langkah 5b -- laporan pemakaian bahan per periode, 8 Oktober 2026

Disetujui Owner ("setuju"): halaman **Laporan Pemakaian Material**
(`Pages\MaterialUsageReport`) untuk atasan.

- **Menu:** grup REPORTS (bersama Sales Report), bukan grup Materials seperti yang
  sempat disebut -- grup Materials berisi data master. **Izin:**
  `view_material_usages` (sudah ada, tidak ada izin baru).
- **Isi:** total kebutuhan BOM per material; drylog (jumlah dan nilai); bahan
  terbuang per material (jumlah dan rupiah) dengan total; rincian per dokumen
  (jenis, nomor yang tertaut ke halaman Pemakaian Material, tanggal, drylog,
  terbuang, nilai). Lencana "belum ada harga" bila ada baris bernilai 0.
- **Hanya Boning/Repack yang TERKUNCI** dihitung, supaya angkanya final dan sama
  dengan Financial Loss. Tanggal dokumen = tanggal boning/repack; batas awal dan
  akhir ikut. **Periode bawaan bulan berjalan** (formulir dan hitungan memakai
  tanggal yang sama); periode terbalik dibaca dengan urutan yang benar.
- **Satu sumber:** `ProductionMaterialReport` menjumlahkan tiap dokumen lewat
  `ProductionMaterialSummary` (yang juga dipakai halaman dokumen dan cetakan),
  jadi angka laporan tidak bisa berbeda dari angka dokumennya.
- **Excel** (satu lembar, blok-blok) dan **PDF** mengikuti periode terpilih.
- **Jebakan yang ketemu:** tanggal dokumen di SQLite tersimpan "2026-10-31
  00:00:00", sehingga `whereBetween` dengan batas "2026-10-31" menghilangkan hari
  terakhir periode. Dipakai `whereDate` di kedua batas (ada test yang menggigit).
- Properti Livewire diberi nama `periodFrom`/`periodUntil` (camelCase) supaya
  tidak ditandai `GhostPropertyTest` sebagai properti hantu.

**Test:** `MaterialUsageReportTest` (10): penjumlahan per material, Repack ikut,
dokumen belum terkunci dan di luar periode tidak ikut, batas awal/akhir ikut,
periode kosong, baris tanpa harga dilaporkan, izin halaman, periode bawaan bulan
berjalan dan perubahan periode mengubah hitungan, periode terbalik, Excel dan PDF
mengikuti periode. Dibuktikan menggigit: `whereDate` dikembalikan ke
`whereBetween`, test hari terakhir merah.

## #512 kelompok 1 -- dropdown Request Material dan Request Beef mencari ke server, 8 Oktober 2026

Keluhan Owner (8 Oktober 2026): item yang dibuat di tab lain tidak muncul di
dropdown form yang sudah terbuka tanpa me-refresh halaman, dan me-refresh berarti
mengisi ulang form dari awal. Akar masalah: `->options(fn () => X::pluck(...))`
dan `->preload()` memuat SELURUH master sekali saat halaman dibuka; `searchable()`
hanya menyaring di browser. Spesifikasi lengkap di issue #512 (ditulis Hafizh).

- **Satu rumah:** `App\Filament\Support\MasterSelect` -- `material()`,
  `product()`, `supplier()`, `customer()` untuk `Select`, dan `filter()` untuk
  `SelectFilter`. Pencarian ke SERVER tiap ketikan: tidak peka huruf besar/kecil,
  cocok ke nama dan (bila ada) kode (Product dan Material punya kode; Supplier dan
  Customer tidak), urut nama, dibatasi 50 hasil, pilihan BARU hanya yang aktif.
  **Label nilai yang sudah tersimpan tetap tampil walau recordnya kini nonaktif**
  (`getOptionLabelUsing` tidak memfilter). `%` dan `_` yang diketik pengguna bukan
  wildcard (`ESCAPE '!'`; backslash berbeda antara MySQL dan SQLite).
- **Repeater:** `disableOptionsWhenSelectedInSiblingRepeaterItems()` tetap dipakai;
  hasil pencarian server ikut ditandai nonaktif (`getSearchResultsForJs`), dan
  `distinct()` menolak item kembar di server.
- **Diterapkan di:** `MaterialRequisitionResource` dan `ProductRequisitionResource`
  (supplier di form, material/produk di baris item, saringan supplier di tabel).
  Supplier di form tetap hanya yang aktif. **Perubahan perilaku kecil:** dropdown
  material/produk di baris item sebelumnya menampilkan SEMUA termasuk yang
  nonaktif; kini pilihan baru hanya yang aktif (nilai lama yang nonaktif tetap
  terbaca).
- **Penjaga:** `MasterDropdownGuardTest` memindai `app/Filament` (komentar dibuang,
  nomor baris dijaga): field `product_id`/`material_id`/`supplier_id`/`customer_id`
  dilarang memakai `->preload()` atau `->options(... pluck())`. **Daftar menunggu**
  (`MENUNGGU`) memuat 21 berkas kelompok berikutnya dengan nama kelompoknya --
  bukan izin; tiap berkas yang selesai dikeluarkan, dan test kedua memastikan
  daftar itu tidak berisi berkas yang sudah bersih.
- **Sisa kelompok:** 2 = PO dan GR; 3 = Sales Order, Price List, Sales Return Plan,
  Sales Return, Invoice, Delivery Order/Plan, Tally; 4 = sisanya (Labeling Boning,
  Input Hasil Repack, Material Finding, bahan terbuang di Pemakaian Material).
  **Belum dikerjakan:** poin 2 issue (tombol "+" `createOptionForm` untuk master
  berisian pendek dan penyeragaman 10 yang sudah ada), karena itu kelompok
  tersendiri; produk dan customer tidak memakai "+" (keputusan Owner).

**Test:** `MasterSelectTest` (11): pencarian tidak peka huruf besar/kecil dan cocok
ke kode, Supplier/Customer tanpa kolom kode, batas 50 dan urutan dan nonaktif
dikecualikan, `%`/`_` bukan wildcard, label nilai nonaktif bertahan, material/
produk/supplier yang lahir SESUDAH form dibuka ditemukan, tidak ada preload saat
halaman dibuka, material yang sama tidak bisa dipilih di dua baris (layar dan
server). Dibuktikan menggigit: satu dropdown dikembalikan ke pola lama, penjaga
merah dengan berkas dan barisnya; dipulihkan, hijau.

**Susulan #512 kelompok 1 -- dropdown terbuka dengan 50 pilihan pertama, 8 Oktober 2026 (Ruby).**
Owner mencoba: dropdown Pemasok dan Material terbuka KOSONG ("Ketik untuk
mencari...") dan baru terisi setelah mengetik. Itu memenuhi bunyi spesifikasi
(tanpa preload) tetapi tidak nyaman dipakai. `MasterSelect::server()` kini juga
memberi `->options()` berisi `LIMIT` (50) pilihan pertama, urut nama dan hanya yang
aktif, supaya dropdown langsung berisi saat dibuka. Mengetik tetap mencari ke
SERVER, jadi item yang lahir sesudah halaman dibuka tetap ketemu. Pilihan di luar
50 pertama tetap bisa dipilih lewat pencarian dan disimpan (ada test). Daftar awal
BUKAN seluruh master; penjaga tetap melarang `->preload()` dan `->options(pluck)`
di luar `MasterSelect`.

## #512 kelompok 2 -- PO, GR, Payable, Pembelian Sapi, 8 Oktober 2026

Owner: "jangan ada yang terlewat ya, ini soalnya yang biasanya bikin user
gerutu". Sebelum mengerjakan kelompok ini, penjaga `MasterDropdownGuardTest`
diperluas karena pemindai awal terlalu sempit.

- **Penjaga diperluas.** Dropdown dikenali dari MODEL yang disentuhnya
  (`Product::`, `Material::`, `Supplier::`, `Customer::`, `CustomerGroup::`,
  `relationship('product'...)`), bukan hanya dari empat nama field, dan nama field
  bertambah (`product_ids`, `customer_group_id`, `parent_id`). Aturan baru:
  `->relationship(...)` TANPA `->searchable()` juga dilarang (memuat seluruh
  tabel sekaligus), dan `->options(Model::pluck(...))` tanpa `fn` ikut tertangkap.
  Audit yang lebih luas menemukan 52 titik, bukan 24; daftar menunggu diperbarui
  sesuai kenyataan (kelompok 3 dan 4 sekarang 21 berkas).
- **Kelompok 2 diselesaikan:** saringan supplier di daftar PO Material, PO Product,
  GR Material, GR Product, Payable, Pembelian Sapi, dan Penerimaan Sapi; supplier di
  form Pembelian Sapi (hanya yang aktif); kolom supplier/material/produk yang
  hanya-tampil di PO dan GR; saringan produk di Labeling GR Product. Saringan
  `MasterSelect::filter()` TIDAK membatasi ke yang aktif, supaya dokumen lama
  milik supplier/produk yang kini nonaktif tetap bisa disaring.
- **Pengecualian yang disengaja:** dropdown produk di form Labeling GR Product
  hanya berisi produk yang ada di PO itu (daftar milik dokumen, bukan seluruh
  master), jadi tidak bertambah dari tab lain; `->preload()`-nya dibuang karena
  tidak berguna bersama `->options()` tetap.

**Test:** `MasterSelectTest` +8: saringan supplier tujuh daftar (supplier baru
sesudah halaman dibuka ditemukan, yang nonaktif tetap bisa dicari) dan supplier
di form Pembelian Sapi (hanya yang aktif).

## #512 kelompok 3 -- penjualan, 8 Oktober 2026

- **Saringan customer** di daftar Sales Order, Sales Return Plan, Sales Return,
  Delivery Order, Delivery Order Receipt, Delivery Plan, Invoice, dan Tally
  (`MasterSelect::filter()`, tidak membatasi ke yang aktif -- dokumen lama milik
  customer nonaktif tetap bisa disaring). **Tally** menyaring lewat Sales
  Order-nya (`whereHas('salesOrder')`), bukan `relationship('salesOrder.customer')`.
- **Form:** customer Sales Order (hanya yang aktif); customer dan produk di Sales
  Return Plan, Sales Return, dan Input Return Items **boleh yang nonaktif**
  (barangnya dijual dulu); produk di baris Sales Order, Price List (dengan
  `distinct()` di server); kolom hanya-tampil di Invoice dan Delivery Order.
- **Modal "Add Products" di Sales Order** (`product_ids`, pilihan ganda): mencari ke
  server dan tidak menawarkan produk yang sudah ada di baris item. `MasterSelect`
  kini mendukung pilihan ganda (`getOptionLabelsUsing`) dan batasan tambahan
  (`scope: fn (Builder, $livewire, Get)`); injeksi `$livewire`/`$get` hanya bila
  ada batasan, karena keduanya butuh komponen yang terpasang di form.
- **Perubahan perilaku kecil:** pilihan baru customer/produk di Sales Order dan
  Price List hanya yang aktif; dulu produk di baris Sales Order menampilkan semua
  termasuk yang nonaktif.
- **Customer Group dikecualikan dari penjaga:** hanya ada di form master
  Customer (bukan form transaksi), isinya segelintir, dan tidak punya kolom aktif
  maupun kode. Issue #512 menyebutnya wajib hanya "bila dipakai di form
  transaksi". Tombol "+"-nya yang sudah ada dibiarkan sampai kelompok "+".

**Test:** `MasterSelectTest` +12: saringan customer delapan daftar (customer baru
sesudah halaman dibuka ditemukan, yang nonaktif tetap bisa dicari), label pilihan
ganda, modal Add Products tidak menawarkan produk yang sudah ada, customer Sales
Order hanya yang aktif sedangkan retur boleh nonaktif, dan saringan Tally benar-
benar menyaring lewat Sales Order.

## #512 kelompok 4 -- sisanya, 8 Oktober 2026

Menutup kelompok dropdown: **daftar menunggu di `MasterDropdownGuardTest` kini
KOSONG** -- tidak ada lagi dropdown ke Product/Material/Supplier/Customer yang
memuat seluruh master sekali saat halaman dibuka. Dropdown baru yang memakai pola
lama langsung ditolak test, lengkap dengan berkas dan barisnya.

- **Produk** di form Labeling Boning dan saringannya, Input Hasil Repack, Scan
  Stock Take dan Found Item (keduanya boleh produk nonaktif: barang yang ada di
  gudang), **Material** di Manual Usage (dengan `distinct()`), Material Finding
  (boleh nonaktif), bahan terbuang di Pemakaian Material, **Produk Induk**
  (`parent_id`: hanya yang bukan varian, aktif), dan di BOM: material di baris
  (label "kode - nama" seperti semula, lewat `withCode`) dan pilihan "Copy from
  Another Product" (hanya produk yang sudah punya BOM, selain yang sedang diisi).
- `MasterSelect` bertambah `withCode` (label "kode - nama" bila modelnya punya
  kode). `materialOptions()`/`materialLabel()` di BOM dibuang karena tak terpakai.
- **Pengecualian yang tetap:** Customer Group (form master Customer saja,
  segelintir, tanpa kolom aktif/kode) dan dropdown produk di Labeling GR Product
  (daftar milik PO). Master kecil (gudang, grade, satuan, kategori, ...) dimuat
  sekaligus seperti semula.
- **Belum dikerjakan dari issue #512:** poin 2, tombol "+" (`createOptionForm`)
  untuk master berisian pendek dan penyeragaman yang sudah ada; produk dan
  customer tidak memakainya (keputusan Owner).

**Test:** `MasterSelectTest` +4: produk induk (hanya induk aktif, produk baru
ketemu tanpa refresh), Manual Usage, label BOM "kode - nama", dan pilihan salin BOM.

## #512 poin 2 -- tombol "+" diseragamkan, 8 Oktober 2026

Sebelas "+" (`createOptionForm`) ditulis sendiri-sendiri: tidak ada yang memeriksa
izin pembuatnya, nama satuan/kelas sapi/segmen hanya TAMPAK huruf besar
(`text-transform` CSS) tetapi tersimpan apa adanya, dan keunikannya tidak peka
huruf besar/kecil. Semuanya kini lewat satu rumah, `App\Filament\Support\QuickCreate`
(`schema($kind)` + `action($kind)`).

- **Hanya master berisian pendek:** satuan material, kategori material, kategori
  produk, supir, kendaraan, kelas sapi, segmen customer, grup customer. **Produk,
  customer, supplier, dan material TIDAK** (keputusan Owner: fieldnya banyak;
  alurnya buka tab baru, lalu cari di dropdown yang mencari ke server).
- **Material sebagai "+" diusulkan di PR, tidak dibangun:** field wajibnya
  (nama, satuan, kategori, isi per satuan, stok minimum bersyarat) berarti "+"
  bertingkat (satuan dan kategori di dalam modal material) dan logika toggle
  stok; terlalu mudah salah. Menunggu keputusan Owner bila memang diinginkan.
- **Izin:** tombol HANYA tampil bagi yang `can('create', Model)` (policy tiap
  master). Aksi yang tersembunyi dianggap nonaktif oleh Filament
  (`isDisabled() || isHidden()`), jadi permintaan Livewire mentah tanpa izin
  juga ditolak (ada test yang memanggil `mountFormComponentAction` dan
  `callMountedFormComponentAction` langsung).
- **Aturan sama dengan form master asli:** bentuk isian (satuan/kategori/kelas/
  segmen: nama; kategori produk: nama + prefix berikutnya; supir: nama + aktif;
  kendaraan: jenis + plat + aktif; grup customer: nama, TOP, PIC, alamat), nama
  disimpan HURUF BESAR (kecuali nama supir dan plat, yang di master aslinya
  tidak diubah), keunikan tidak peka huruf besar/kecil (dicek sendiri karena
  SQLite membedakan, MySQL tidak). Nilai baru langsung terpilih (bawaan Filament).
- **Penjaga:** `QuickCreateGuardTest` -- setiap `createOptionForm()` harus
  `QuickCreate::schema()` dan dipasangkan `->createOptionAction(QuickCreate::action())`;
  dropdown product/customer/supplier/material/parent dilarang punya "+".

**Test:** `QuickCreateTest` (13): tiap jenis punya form dan tombolnya mengikuti izin
`create` master itu, "+" satuan membuat BOX huruf besar dan memilihnya, nama kembar
ditolak apa pun huruf besar/kecilnya, tombol segmen tersembunyi tanpa izin dan
permintaan mentah ditolak, dengan izin berhasil. Dibuktikan menggigit: batas izin
dilepas sementara -- 10 test merah; satu "+" dikembalikan ke bentuk lama -- penjaga
merah dengan berkasnya.

## #509 -- nilai rupiah pemakaian material (BOM + drylog), 9 Oktober 2026

Owner: bahan terbuang WAJIB bernilai (bahan Financial Loss); pemakaian material
tidak wajib, tetapi "kalau ada nilai uangnya sangat bagus" -- jadi semuanya diberi
nilai uang.

- **Pembekuan saat Lock:** `production_bom_snapshots` kini punya `unit_price` dan
  `amount` (migrasi `2026_10_09_100000`), diisi `finaliseMaterialRecord()` dengan
  `MaterialUnitPrice::perUsageUnit()` -- aturan harga yang sama dengan bahan
  terbuang (GR rata-rata tertimbang / PO terakhir, dibagi `content_per_unit`).
  Tanpa harga: disimpan 0 dan dihitung "belum ada harga". Harga yang naik
  kemudian tidak menggeser angka lama.
- **Tidak menerbitkan Financial Loss:** pemakaian bukan kerugian; hanya bahan
  terbuang yang jadi baris Financial Loss.
- **NULL vs 0:** snapshot yang dikunci SEBELUM kolom ini ada tetap NULL dan
  tampil "-" (tidak ditebak ulang). Dokumen belum terkunci: tanpa nilai.
- **Satu rumah:** `ProductionMaterialSummary` memberi `bom[].amount`,
  `usage_total` (BOM + drylog), `usage_unpriced`; halaman dokumen, View, cetak,
  laporan periode, PDF, dan Excel membacanya dari sana. Laporan periode menambah
  `usage_total`, `usage_unpriced`, dan `usage_amount` per dokumen.

## HPP tahap 2, PR 1 -- buku nilai per barcode (#522), 11 Oktober 2026

Spesifikasi Hafizh di komentar #522. PR 1 = tabel + isi saat costing dikunci +
rambatan relabel. Repack, laporan, GR/retur/opname menyusul di PR berikutnya.

- **`barcode_costs`** (satu baris per barcode, di mana pun barcode itu berada):
  `cost_per_kg` NULLABLE -- NULL = belum bernilai, tidak pernah dihitung nol.
  `source_type`, `source_id`, `source_barcode`, `valued_at`, `note`. LogsActivity
  (log name `barcode_costs`).
- **Satu rumah:** `App\Support\BarcodeCosts` (`for`, `valueOf`, `ensure`, `set`,
  `valueBoning`, `relabel`, `propagateFrom`). Model: `App\Models\BarcodeCost`.
  Modul lain tidak menyentuh tabelnya langsung.
- **Lahir:** `BoningItem::created` -> baris NULL (sumber `boning`). `source_id`
  baru terisi `costing_id` saat dinilai (sesuai spesifikasi).
- **Costing dikunci** (`Costing::lock`, satu transaksi): tiap barcode boning lot itu
  = `hpp_per_kg` produknya, MUNDUR termasuk yang sudah berpindah; produk yang tidak
  ada di costing dibiarkan NULL. Dikunci ulang menimpa dan merambat; unlock
  membiarkan nilai sampai dikunci ulang. Idempoten -- menulis nilai sama tidak
  mengubah baris dan tidak menambah log.
- **Relabel** (`ScanTally`): barcode baru menyalin nilai barcode asal dan mengingat
  `source_barcode`; rambatan berantai dibatasi `MAX_DEPTH` (10) dan kebal putaran.
- **Belum di PR ini:** rambatan ke repack (PR 3), GR Beef/retur/opname (PR 2),
  stok awal go-live (menunggu jawaban Owner), laporan (PR 4).

## HPP tahap 2, PR 2 -- sumber nilai lain dan stok awal (#522), 11 Oktober 2026

- **GR Beef** (`LabelingGoodsReceiptProduct`, `ScanGoodsReceiptProduct`): nilai =
  harga PO per kg, `BarcodeCosts::fromGoodsReceipt` (harga <= 0 -> NULL, bukan 0).
- **Retur jual** (`SalesReturn::approve`) dan **temuan** (`StockTakeResource`,
  `FoundItemScanner`): `BarcodeCosts::fromAverage` -- barcode yang SUDAH punya baris
  kembali dengan nilainya sendiri; barcode baru = rata-rata tertimbang (kg) harga
  pokok produk itu di stok (IN_STOCK, hanya yang bernilai); tidak ada -> NULL +
  catatan. Mutasi, Tally revert, dan bahan repack yang dikembalikan tidak menyentuh.
- **Stok awal** (keputusan Owner 11 Oktober): `BarcodeCosts::valueOpeningStock()` --
  tiap barcode IN_STOCK yang BELUM punya baris dinilai `hpp_per_kg` produknya dari
  costing TERKUNCI terakhir (`lastCostingHpp`, urut `locked_at` lalu id); produk
  yang belum pernah di-costing -> NULL, diisi manual. Penanda "stok awal" = belum
  punya baris saat tombol dijalankan; tidak ada kolom khusus. Idempoten.
- **Layar Nilai Barcode** (`BarcodeCostResource`, izin baru `manage_barcode_costs`,
  dicatat `tertunda.md` §G): filter bawaan "belum bernilai", kolom `cost_per_kg`
  bisa diisi (menimpa, merambat ke relabel, tercatat di log), tombol "Nilai stok awal".
- **Penjaga:** `BarcodeCostGuardTest` -- setiap berkas yang memanggil
  `BeefStock::create(` harus memanggil `BarcodeCosts::` atau terdaftar dengan
  alasan; `InputHasilRepack` menunggu PR 3. Dibuktikan menggigit.

## HPP tahap 2, PR 3 -- valuasi repack (#522), 11 Oktober 2026

- **`RepackValuator`** (`lock`, `recalculate`, `release`), dipanggil dari
  `Repack::lock()` / `unlock()`. Biaya bahan = Σ kg x `cost_per_kg` barcode bahan;
  susut (kg bahan - kg hasil, bila > 0) x RATA-RATA harga pokok bahan = `amount`
  baris Financial Loss repack yang sudah ada (#385); sisa biaya dibagi ke hasil
  menurut nilai jual: `cost_per_kg` = net x k, k = sisa / Σ(net x kg hasil), presisi
  penuh sampai perkalian akhir.
- **Contoh Owner lulus tanpa menyesuaikan test:** TL 10 kg @100.000 + CR 10 kg @80.000,
  hasil TL 9 / CR 9 / FQ 1, susut 1 kg -> kerugian 90.000, sisa 1.710.000, TL 104.087,
  CR 81.783, FQ 37.174 (dibulatkan), Σ kg x harga = 1.710.000.
- **Harga acuan DIKUNCI** di `repack_valuation_prices` saat repack dikunci; hitung ulang
  karena bahan berubah nilai memakai harga terkunci itu (hanya biaya bahan yang berubah).
  Repack yang dikunci SEBELUM fitur ini tidak punya harga terkunci: harga dikunci saat
  hitung ulang pertamanya.
- **Satu rumah harga acuan:** `ReferencePrice::forProduct` (grup acuan produk -> price
  list -> trading terms; tanpa grup = harga umum 0%). `CostingCalculator` dipindah
  memakainya -- tanpa perubahan angka (32 test costing tetap hijau).
- **Hasil tanpa harga acuan:** seluruh hasil dibagi menurut berat, `needs_review = true`.
- **Bahan belum bernilai:** `pending`, hasil NULL, kerugian susut tetap Rp 0; dihitung
  otomatis lewat rambatan (`BarcodeCosts::propagateFrom` kini juga menghitung ulang repack
  TERKUNCI yang memakai barcode itu, berantai, dibatasi kedalaman).
- **`valueBoning` dua tahap:** semua barcode lot dinilai dulu, baru dirambatkan -- repack
  tidak sempat `pending` di tengah jalan.
- **Unlock repack:** hasilnya kembali NULL (merambat), valuasi dan kerugian dilepas;
  repack berikutnya yang memakai hasil itu menjadi `pending`.
- **Tampilan:** blok "Valuasi Repack" di halaman Material Usage Repack yang terkunci
  (belum ada halaman View Repack terpisah).
- Penjaga `BarcodeCostGuardTest`: `InputHasilRepack` sudah tidak menunggu (baris lahir lewat
  `RepackResult::created`); daftar menunggu kosong.

## HPP tahap 2, PR 4 -- laporan Nilai Stok dan HPP Penjualan (#522), 11 Oktober 2026

- **Satu rumah angka:** `App\Services\CostReports` (`stockValue`, `salesCost`); halaman
  `StockValueReport` dan `SalesCostReport` hanya menggambar. Izin baru `view_cost_reports`
  (migrasi; `tertunda.md` §G). Excel dan PDF mengikuti filter.
- **Nilai Stok:** `beef_stocks` IN_STOCK per gudang x produk: barcode, kg, nilai (Σ kg x
  `cost_per_kg`), serta barcode dan kg yang BELUM bernilai -- dipisah, tidak pernah dihitung
  nol. Barcode tanpa baris sama sekali ikut dihitung "belum bernilai".
- **HPP Penjualan:** per periode (tanggal surat jalan, batas ikut; bawaan bulan berjalan)
  per surat jalan x produk. HPP = Σ kg barcode di tally surat jalan x harga pokok barcode
  itu (identifikasi khusus), DIBACA SAAT LAPORAN DIBUAT -- tidak ada snapshot di DO/Invoice,
  jadi pengisian mundur langsung tercermin. Penjualan = jumlah `invoice_items.amount` produk
  itu pada invoice surat jalan tersebut (DO -> bukti terima -> invoice).
- **Margin:** hanya bila surat jalan sudah ditagih DAN semua barcode-nya bernilai; selain itu
  NULL ("-"). Ringkasan menghitung berapa baris tanpa margin. Retur belum memengaruhi laporan.
- **Per customer dan per produk:** ringkasan dari baris yang sama (jumlahnya sama dengan total).

## HPP tahap 2 -- stok lama dinilai saat costing dikunci; layar Nilai Barcode dibuang, 12 Oktober 2026

Owner menilai layar "Barcode Costs" tidak perlu. Yang ia mau: costing dikunci -> HPP-nya
dipakai ke produk-produk boning itu; barang lama yang belum punya harga untuk sementara
"dihajar" costing terbaru.

- **`Costing::lock()` -> `BarcodeCosts::valueBoning`:** selain barcode boning lot itu, stok
  (beef_stocks IN_STOCK) produk-produk costing itu yang belum bernilai (tanpa baris, atau
  baris NULL selain hasil repack) diberi `hpp_per_kg` costing itu (`valueUnvaluedStock`,
  sumber `opening`). HANYA stok; yang sudah terjual tidak disentuh (jawaban Owner). Nilai
  yang sudah ada tidak ditimpa costing lain; nilai yang diisi costing ini sendiri ikut
  diperbarui saat dikunci ulang. Merambat ke relabel dan repack seperti biasa.
- **Dibuang:** `BarcodeCostResource` (+ halamannya), `BarcodeCostPolicy`, tombol "Nilai stok
  awal" (`valueOpeningStock`), `lastCostingHpp`, izin `manage_barcode_costs` (migrasi
  `2026_10_12_100000`). Aturan 11 Okt (stok awal = costing terkunci terakhir, sisanya diisi
  manual) digantikan aturan ini.
- **Data migrasi:** stok impor tanpa baris `barcode_costs` dihitung "belum bernilai" di
  laporan, lalu dinilai otomatis begitu costing pertama produknya dikunci.
- Tabel `barcode_costs` dan laporan Nilai Stok / HPP Penjualan tetap ada -- laporan membacanya.

## Valuasi repack: aturan final "ikut-produk", 12 Oktober 2026 (menggantikan bagi-nilai-jual #525)

Keputusan Owner (komentar "ATURAN FINAL" di #522). `RepackValuator` ditulis ulang; skema:
`repack_valuation_prices` kini hanya snapshot nilai stok produk baru/kelebihan
(`stock_cost_per_kg`), `repack_valuations` kehilangan `ratio_k` dan mendapat
`new_product_value` dan `difference_value` (migrasi `2026_10_12_110000`). Aturan lengkap:
`hpp.md` §17 butir 8. `ReferencePrice` tinggal dipakai `CostingCalculator`.

- **Selisih satu sen pada contoh Owner:** TDR 105.697,38 (presisi penuh) vs 105.697,39 di komentar #522. Hafizh: angka di komentar salah 1 sen karena share dibulatkan terlalu dini; yang benar presisi penuh sampai cost per kg akhir (sama seperti `CostingCalculator`, hpp.md §11.3) -> 105.697,38.
- **Satu produk hasil = satu cost per kg** untuk semua barcodenya (nilai produk / `out_i`).
- **Pemeriksaan wajib** (Σ nilai hasil + susut = biaya bahan): dikerjakan di test dan di kode
  (meleset di atas toleransi pembulatan -> `needs_review`).

## Import master dengan ID LEGACY + prosedur DATABASE BARU yang bersih, 13 Oktober 2026

Keputusan Ayah (lewat Hafizh): import master WAJIB mempertahankan id legacy (mis. grup LION tetap id
15 di legacy -- di snapshot 19 Sep LION id 15, HPM id 12). Alasannya: kunci asing legacy, impor customer
dan transaksi berikutnya, dan penelusuran balik ke legacy tetap memakai id yang sama.

**`legacy:import-master`** (ditulis ulang): setiap baris masuk dengan `id` = id legacy (cuts ->
product_categories, grade, supplier, cattle_class, groupcs -> customer_groups, barang -> products,
rawcategory -> material_categories, rawmate -> materials, bom_rawmate -> product_materials). FK antartabel
memakai id legacy apa adanya. Auto-increment lanjut dari max(id) (diuji: supplier legacy sampai 47, baris
baru 48). Mode aman: id yang sudah ada dengan isi BERBEDA -> DITOLAK dan SELURUH `--apply` dibatalkan (exit
1; dry-run juga gagal dan menyebutnya); isi sama -> dilewati (idempoten). Nama hanya untuk melaporkan
duplikat: duplikat beda spasi KEDUANYA diimpor dan dilaporkan sebagai konflik (Ayah memutuskan yang mana
dinonaktifkan); nama/kode/prefix kembar PERSIS tidak bisa dimasukkan dua kali (indeks unik) dan dilaporkan.
Baris yang dilewati (kategori bahan operasional, kode "-", satuan kosong, ...) meninggalkan lubang id.
Customer dan segment belum diimpor (snapshot memuat `segment` dan `customers`; sesi berikutnya, memakai
mekanisme `place()` yang sama).

**Gladi resik lokal (13 Okt, database `swm_gladi` yang kosong, snapshot `SWM-master-2026-09-19.sql`):**
migrate -> import-master dry-run lalu `--apply`: 7 kategori, 6 grade, 43 supplier, 7 kelas sapi, 54 grup
pelanggan, 149 produk, 10 kategori bahan, 91 bahan, 417 baris BOM; jalan kedua semuanya "sama (dilewati)".
Konflik yang dilaporkan: 4 supplier (NPWP tak punya kolom; 1 pasangan beda spasi id 41/46), 9 produk
(kode "-"), 59 bahan (satuan kosong). `access:export` dari DB kerja -> `access:import` ke `swm_gladi`: 1 user,
160 izin yang hanya ada di DB lama, 1 langganan push; jalan kedua "sama".

**Prosedur membuat DATABASE BARU yang bersih** (untuk coba./app. dan gladi DB produksi VPS). Bukan
`migrate:fresh` -- database baru yang KOSONG, migrate biasa. Eksekusi hanya setelah sesi import Ayah dan
dengan persetujuan Ayah.
1. Buat database kosong (panel Hostinger; `utf8mb4_unicode_ci`). Database lama TIDAK disentuh dan
   dipertahankan sebagai arsip.
2. Arahkan `DB_DATABASE` (dan `DB_USERNAME`/`DB_PASSWORD` bila beda) ke database baru -- sementara lewat
   variabel lingkungan, mis. `DB_DATABASE=swm_baru php artisan ...`, supaya `.env` produksi belum berubah.
3. `php artisan migrate --force`. Izin yang lahir lewat migrasi (83) otomatis ada; 160 izin awal berasal
   dari `DatabaseSeeder` (jangan jalankan `db:seed`: ia menyetel ulang password superuser) dan dibawa lewat
   langkah 6.
4. `php artisan legacy:import-master --source="<snapshot>.sql"` (dry-run) -- baca laporannya; bila ada
   "DITOLAK", berhenti (database tidak bersih). Lalu `--apply`.
5. `php artisan legacy:import-prices` (dry-run, tampilkan ke Ayah) lalu `--apply` (PR #534; butuh grup dari
   langkah 4).
6. Pindahkan akses: di database LAMA `php artisan access:export` (menulis `storage/app/access-export.json`,
   berisi hash password dan kunci push -- jangan masuk git, jangan dikirim lewat chat); salin berkas ke mesin
   tujuan bila beda server (scp); di database BARU `php artisan access:import` (dry-run) lalu `--apply`;
   HAPUS berkasnya.
7. Verifikasi: masuk dengan akun nyata, izin sesuai, daftar produk/grup/price list, notifikasi push.
8. Alihkan `.env` coba./app. ke database baru, `php artisan config:cache`. Untuk produksi VPS: langkah sama
   di server baru (VAPID dan APP_KEY sama dengan coba.; lihat issue #533).

## `legacy:import-prices` -- grup LION/HYPERMART/UMUM dan price list dari xlsx, 13 Oktober 2026 (#532)

Perintah baru `App\Console\Commands\ImportLegacyPrices` (dry-run bawaan, `--apply`, `--overwrite`,
`--lion-average=147500`, `--source=`). Berkas sumber `legacy/harga-terbaru-per-grup-2026-10-13.xlsx` berisi
harga dan di-gitignore -- jangan masuk repositori; test memakai berkas karangan kecil. Perintah ini juga
mengisi acuan costing per produk dari pemetaan warna sel Costing Juni (bukan dari sheet). Aturan lengkap:
`hpp.md` §17.1.

## Form hak akses: label ganda dan centang hapus di master data, 13 Oktober 2026

- **Label ganda:** label centang dipendekkan ke kata kerjanya ("View"), sehingga dua izin di satu modul
  bisa sama-sama "View" -- ditemukan di Costings (costing dan laporan), Surat Jalan (surat jalan dan bukti
  terima), dan Reports (laporan penjualan dan produk fast moving). `UserResource::permissionLabels()` kini
  memakai deskripsi LENGKAP untuk izin yang bertabrakan; test `no_module_shows_two_checkboxes_with_the_same_label`
  menjaga semua modul.
- **Master data tidak punya Hapus** (keputusan Ayah: hanya aktif/nonaktif): centang `delete_*` dan
  `view_deleted_*` untuk 13 modul MASTER DATA tidak ditampilkan (`Permission::groupedByModuleGroup()`).
  Form pengguna kini hanya membawa izin yang TAMPIL di state-nya, jadi menyimpan pengguna mencabut hak hapus
  master data yang lama (tidak ada hak tak terlihat yang tersisa).
- **YANG BELUM:** resource master data masih punya aksi Hapus (dibungkus `MasterDataDeletion`, menolak yang
  masih dipakai) dan policy-nya masih membaca `delete_*`; hanya programmer yang kini bisa menghapus. Menghapus
  aksinya sama sekali (policy selalu menolak, seperti `UserPolicy`) adalah keputusan terpisah.

## Menu Costing ke ACCOUNTING, cluster Expenses, grup customer opsional, 13 Oktober 2026

Tiga keputusan Ayah sekaligus:

1. **Costing pindah dari PRODUCTION ke ACCOUNTING** (Ayah: costing itu urusan accounting, bukan boning).
   `CostingResource::getNavigationGroup()` dan tab izin (`Permission::moduleGroups()`: `Costings` dari
   PRODUCTION ke ACCOUNTING) berubah bersama -- `NavigationGroupConsistencyTest` menjaga ketiga daftar
   tetap sepakat.
2. **Expenses dan Expense Categories jadi satu cluster** (`App\Filament\Clusters\ExpensesCluster`, grup
   FINANCE, sub-menu di atas), mengikuti pola FleetCluster: resource tetap di `Admin/Resources` dengan
   `$cluster`. URL-nya kini berprefiks cluster; kode memakai `getUrl()`, jadi tidak ada yang rusak.
3. **Grup customer OPSIONAL lagi, tetapi customer tetap selalu berakhir di sebuah grup.** 15 September:
   customer tanpa grup lenyap dari Piutang, jadi isian dibuat wajib. 13 Oktober: mewajibkan memilih membuat
   user asal memilih, dan grup yang salah memasukkan customer ke price list orang lain (paling berbahaya di
   form itu). Sekarang isian boleh kosong; `KeepsCustomerInAGroup` (Create dan Edit) membuatkan grup bernama
   sama dengan customer (TOP, PIC, alamat dibawa; bila grup bernama sama sudah ada, customer bergabung ke
   situ). Grup yang dipilih tidak pernah diganti.

## Costing: harga dari costing sebelumnya, potongan per produk, overhead masuk HPP, 14 Oktober 2026 (#541)

Keputusan Owner lewat Hafizh. Detail dan angka uji di `.agents/hpp.md` §18. Yang perlu diingat saat menyentuh
costing: (1) `CostingPrices` adalah satu-satunya sumber harga costing -- jangan kembali ke `ReferencePrice`/price
list; (2) harga yang diketik di Draft dibawa `Costing::currentPrices()` ke `CostingCalculator::forBoning(..., $typedPrices)`;
(3) `Costing::recalculate()` memperbarui baris item di tempat (id tetap); (4) mengunci costing memperbarui
`costing_price_defaults` lewat `CostingPrices::rememberFrom()`; (5) offal borong/kulit ditandai kolom
`products.excluded_from_overhead` (bukan nama, bukan kategori) -- tidak dibebani overhead; nama hanya pengisi awal; (6) `#532` (import price list dari harga SO) ditunda.

## Costing: halaman Draft Costing (boning terkunci yang menunggu), 15 Oktober 2026
Keputusan Owner, pola "Draft" modul lain (Draft Carcass). Mengunci boning TIDAK membuat costing sendiri: `Boning::lock()` hanya memanggil `Costing::notifyBoningLocked()` (tidak pernah melempar; memberi tahu pemegang `create_costings`, tautan ke Draft Costing). Daftar Costing punya tombol **Draft Costing** (badge jumlah) ke halaman `DraftCosting`: boning `kunci` tanpa costing, tanpa pagination (baris terlewat = boning tak pernah dicosting); aksi "Create Costing" per baris membuat costing Draft (`Costing::createFromBoning`) lalu membuka edit. `Boning::unlock()` membuang Draft costing dan MENOLAK bila costing-nya Locked (unlock costing dulu; unlock costing sengaja tetap ada "untuk jaga-jaga" sampai ada penanda proses yang menutupnya). Halaman edit costing: hanya Back, Print, Lock; overhead menghitung ulang otomatis (`EditCosting::applyOverhead`); tabel produk/sapi tanpa pagination; posisi scroll dipulihkan oleh `filament/admin/costing-scroll-restore`. Overhead awal 3.000/kg bila belum ada costing.
**Tersimpan:** costing baru MUNCUL di daftar Costings hanya setelah disimpan (`costings.saved_at`, diisi tombol Simpan di halaman edit atau saat dikunci); sebelum itu ia hanya hasil "Create Costing" dan boning-nya tetap di Draft Costing (`Costing::boningsWaiting()`). Status tampil "Saved" (nilai kolom tetap `Draft`) atau "Locked". Costing belum terkunci bisa dihapus (aksi hapus di daftar dan di halaman edit).

## Deploy ke VPS app.wijayameat.co.id (produksi), 17 Oktober 2026
Keputusan Ayah (konfirmasi di chat, 17 Okt): sesi ini ikut men-deploy VPS lewat SSH sebagai user `swmapp` SAJA (alias `ssh swmapp-vps`, kunci khusus). Tidak pernah root; yang butuh root (cron, nginx, SSL, database baru) lewat IT Lead. Alur sesudah Ayah bilang "merge": suite -> merge -> deploy `coba.` -> deploy `app.`:

```
ssh swmapp-vps 'cd ~/htdocs/app.wijayameat.co.id && git --no-pager pull --ff-only && composer install --no-dev --no-interaction && php8.4 artisan livewire:publish --assets && php8.4 artisan migrate --force && php8.4 artisan optimize && php8.4 artisan filament:optimize'
```

Aturan VPS: JANGAN restart layanan apa pun (mariadb/nginx/php-fpm dipakai bersama), `git --no-pager` wajib, jangan git sebagai root, jangan `reset --hard` bila pull menolak (laporkan; `public/vendor/livewire` memang untracked dan di-gitignore). Catatan teknis: nginx CloudPanel menjawab `/livewire/livewire.min.js` dengan 404 (location statis `try_files =404`), sehingga JS Livewire tidak termuat dan form login jatuh ke POST biasa (405); di `coba.` (Apache) tidak muncul. Karena itu `php artisan livewire:publish --assets` dijalankan otomatis dari `composer.json` (`post-autoload-dump`) supaya aset dilayani dari `public/vendor/livewire` dan versinya selalu cocok dengan PHP; `public/vendor/livewire` tidak di-commit.

## Terjemahan grade legacy dan `app:reset-training-data`, 17 Oktober 2026 (#535)
**Grade legacy tidak diimpor sebagai baris** (keputusan Owner, 16 Okt): `App\Support\LegacyGradeMap` adalah SATU RUMAH terjemahan id grade legacy -> (gudang menurut KODE, grade baru): 1 J01 -> JGL+CHILL, 2 J02 -> JGL+FROZEN, 5 J03 -> JGL+A, 3 P01 -> PRM+CHILL, 4 P02 -> PRM+FROZEN, 6 P03 -> PRM+A. Grade baru terkunci (masuk barcode): 1 CHILL, 2 FROZEN, 3 A, 4 B, 5 R. Dipakai import stok awal, dokumen terbuka, dan riwayat lewat `LegacyGradeMap::resolve($idLegacy)`; id di luar tabel menolak. `legacy:import-master` hanya MEMVERIFIKASI (nama legacy sesuai, gudang/grade baru ada); grade legacy di luar tabel -> DITOLAK dan seluruh `--apply` dibatalkan.

**`php artisan app:reset-training-data`**: dry-run bawaan; `--apply` meminta mengetik nama database. Mengosongkan semua tabel transaksi dan master hasil latihan (TRUNCATE, AUTO_INCREMENT mulai dari 1) dan mempertahankan users, permissions, user_permissions, push_subscriptions, grades, warehouses, bank_accounts (saldo awal -> 0; transaksinya hilang), serta tabel infrastruktur. Setiap tabel WAJIB terdaftar di `ResetTrainingData::KEEP` atau `::WIPE`; migrasi yang menambah tabel membuat perintah (dan tesnya) gagal sampai diputuskan. Jebakan: di MySQL `Schema::getTables()` TANPA skema mengembalikan tabel SEMUA database di server; selalu beri `schema:`. Log aktivitas (`activity_log`) ikut dihapus.

**Perbaikan parser dump (`LegacySqlDump`):** pernyataan INSERT tidak lagi terpotong oleh ";" di dalam tanda kutip, dan kutip ber-backslash (`D'GUNUNGAN`) dipahami; sebelumnya baris yang memuatnya hilang diam-diam (6 dari 306 pelanggan di snapshot 16 Okt). Semua tabel snapshot kini terbaca lengkap (jumlah baris = jumlah pernyataan).

## `legacy:import-users` -- 20 pengguna legacy, 17 Oktober 2026
Impor `users` legacy dengan id legacy: id = idusers, username = userid, name = fullname (spasi dirapikan), is_active = status AKTIF, role employee, hak akses KOSONG (admin yang mencentang). **Kata sandi legacy TIDAK dibawa** (keputusan Ayah): `passuser` diabaikan sepenuhnya; semua pengguna diberi `1234` dan `CheckPasswordChange` memaksa menggantinya saat masuk pertama. Dry-run bawaan; id/username bentrok -> DITOLAK dan seluruh `--apply` dibatalkan; idempoten. Berkas sumber asli berisi hash legacy: jangan di-commit dan jangan disalin ke server; pakai salinan lokal dengan kolom passuser dikosongkan, lalu hapus dari server sesudah impor.

## Ajakan pasang PWA (Chrome Android dan Safari iPhone), 17 Oktober 2026
Syarat install Chrome sudah terpenuhi (HTTPS, manifest dengan ikon 192/512 dan maskable, `id`/`scope`, service worker ber-handler fetch) dan dijaga `PwaInstallabilityTest`. Chrome/Android hanya menaruh "Instal aplikasi" di menu titik tiga; agar ada ajakan yang terlihat, `resources/views/pwa/install-banner.blade.php` (hook BODY_END di `AppServiceProvider`) menahan `beforeinstallprompt` dan menampilkan tombol "Pasang"; Safari iPhone tidak punya peristiwa itu, jadi banner hanya menunjukkan "Bagikan -> Tambahkan ke Layar Utama" (hanya Safari asli, bukan Chrome/Firefox iOS). Tidak tampil bila sudah terpasang; ditutup = tidak muncul lagi 7 hari. Tag iOS (`apple-mobile-web-app-*`) ada di head. Catatan server: nginx VPS menyajikan `/sw.js` dengan cache 10 tahun; minta IT Lead memberi `Cache-Control: no-cache` untuk `/sw.js` dan `/manifest.json`.

## Label izin di form pengguna diseragamkan, 17 Oktober 2026
Audit 218 izin di 54 modul: label sebelumnya campur ("View" di satu modul, "View delivery orders" / "View costings" di modul lain; "Lock" dan "Lock/Unlock" di modul yang sama, mis. Repack, karena deskripsi `override_repack_yield` diawali "Lock" dan `lock_costings` bertulisan "Lock/unlock"). Kini `UserResource::permissionLabels()`: (1) `SPECIFIC_LABELS` menurut NAMA izin untuk izin di luar kosakata baku; (1b) SEMUA `lock_*` = "Lock/Unlock" (satu izin menahan Lock dan Unlock); (2) kosakata baku `STANDARD_LABELS` (View deleted, View, Create, Edit, Delete, Review, Approve, Print, Lock/Unlock) dari awal deskripsi tanpa membedakan huruf besar/kecil; (3) deskripsi penuh sebagai cadangan. Hasil: 31 label unik, nol duplikat dalam modul. Izin baru yang tidak baku WAJIB didaftarkan di `SPECIFIC_LABELS`; `UserPermissionFormTest` (memakai seeder agar seluruh 218 izin ikut) gagal bila ada label di luar kosakata, ada dua "Lock/Unlock" dalam satu modul, atau izin `lock_*` berlabel lain.
## Ajakan pasang PWA dicegat di layar penuh, 17 Oktober 2026 (menggantikan banner kecil)
Banner kecil tidak muncul di HP Ayah (Chrome tidak selalu mengirim `beforeinstallprompt`). `resources/views/pwa/install-banner.blade.php` kini berupa lembar layar penuh yang MENCEGAT di halaman login dan dashboard pada perangkat seluler yang belum memasang aplikasi, tanpa bergantung pada peristiwa itu: mode `prompt` (tombol Pasang bila peristiwa datang), `android` (langkah manual titik tiga -> Instal aplikasi / Tambahkan ke layar utama), `ios` (Bagikan -> Tambahkan ke Layar Utama, hanya Safari asli). Tidak di desktop, tidak bila sudah standalone; "Nanti saja" menyembunyikannya 3 hari.

## Pengiriman push terlihat di log, 19 Oktober 2026
Laporan: "request material dibuat tapi tidak ada notifikasi ke Ayah" di VPS. Diperiksa: konfigurasi VAPID/APP_URL benar, `QUEUE_CONNECTION=sync`, pembuat (Taufiq) mengirim ke pemegang `review_material_requisitions` (Ayah dan Ayu), keduanya punya langganan, dan tes kirim ke akun Ayah dijawab 201 oleh layanan push untuk kedua langganannya -- jadi sisi server sehat. Yang ternyata TIDAK terlihat: paket webpush menghapus langganan kedaluwarsa (404/410) tanpa jejak dan hanya men-dispatch `NotificationFailed` yang tidak punya pendengar. Kini `App\Listeners\LogPushDelivery` (ditemukan otomatis oleh Laravel; JANGAN didaftarkan manual, tercatat dobel) mencatat tiap kegagalan di log (langganan, pengguna, host, status, alasan; tanpa kunci/isi). `TaskAlert` memakai `urgency: high` agar Android yang layarnya mati tidak menunda tugas yang menunggu persetujuan. Satu perangkat = satu langganan = satu pemilik: bila HP yang sama dipakai login sebagai pengguna lain, paket memindahkan langganannya ke pengguna terakhir (hapus lalu buat ulang), jadi uji beberapa akun di satu HP membuat akun sebelumnya berhenti menerima notifikasi. Dashboard menampilkan cakupan langganan (7/15 saat diperiksa).

**Penyempurnaan (19 Oktober 2026, setelah dicoba di HP Ayah):** ikon pembayaran jadi SATU koin besar dengan "Rp" besar (versi tumpukan koin terlalu kecil untuk dibaca di ukuran notifikasi). Judul notifikasi Indonesia diringkas dan kata kuncinya dipindah ke depan, karena tampilan ringkas HyperOS memotong judul sekitar 8-12 huruf dan kata awal "Request" tidak memberi tahu apa-apa: "Material baru", "Setujui material", "Material disetujui/ditolak/dikembalikan/diajukan ulang", "Beef baru", "Setujui beef", "Beef disetujui/ditolak/dikembalikan/diajukan ulang", "Sales Order baru", "GR belum dikunci", "QC perlu laporan", "Costing siap" (hanya terjemahan di `lang/id.json`; judul Inggris tetap). Pedoman untuk judul baru: objek dulu, singkat, kurang dari sekitar 16 huruf.

## Akun programmer (superuser) tertutup di dalam aplikasi, 19 Oktober 2026
Keputusan Owner: keuangan baru boleh masuk sistem bila akun ini tertutup, bahkan bagi IT. Sebelumnya hanya daftar pengguna yang menyembunyikannya; Riwayat Aktivitas masih bisa dibaca pemegang `view_activity_logs` (di produksi: 21 aktivitas oleh saepullrock dan 2 tentang akunnya terbaca Rafi dan Santi). Kini `App\Models\Scopes\HideProgrammerAccounts` (global scope pada `User`) membuat akun role programmer tidak terbaca oleh siapa pun KECUALI pemiliknya sendiri, di semua tempat pengguna dibaca lewat aplikasi (daftar, pilihan formulir, filter, relasi pembuat/pengunci/penyetuju, cetakan: nama tampil kosong atau "-"). `ActivityLogResource::getEloquentQuery()` menyaring riwayat yang DILAKUKAN akun itu dan yang DILAKUKAN TERHADAP akunnya (`HideProgrammerAccounts::hiddenIds()`). Aturan TIDAK berlaku tanpa pengguna yang sedang masuk (login, artisan, antrean; memakai `Auth::hasUser()` agar tidak rekursi). Yang harus tetap melihat programmer memakai `User::withoutGlobalScope(HideProgrammerAccounts::class)`: `TaskNotifier::permissionHolders()` (programmer tetap penerima notifikasi). Kode baru yang menampilkan nama pengguna wajib null-safe (`?->name`, `?? '-'`) karena relasi pembuat bisa kosong. Batas: ini penutup lapisan aplikasi; akses langsung ke server/basis data (SSH, root, phpMyAdmin) tetap bisa membaca tabelnya -- jaminan di tingkat itu butuh kebijakan akses server. Dokumen yang dibuat programmer tetap ada sebagai data bisnis; hanya nama pembuatnya tidak terbaca orang lain.

## Pengecualian migrate:fresh dan db:seed di coba., 19 Oktober 2026
Larangan menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, dan `db:seed` TETAP BERLAKU untuk `app.wijayameat.co.id` (VPS produksi) dan untuk lokal. Pengecualian HANYA untuk `coba.wijayameat.co.id` (basis data coba), atas perintah Ayah langsung di sesi ini: coba. dikosongkan untuk latihan import (gladi resik VPS 31 Okt - 1 Nov), tanpa cadangan. Sudah dijalankan: `migrate:fresh --force` lalu `db:seed --force`. Hasil: hanya akun superuser (programmer, sandi bawaan seeder, diganti saat masuk pertama), 243 izin, gudang JONGGOL dan PERUM, 5 grade, 1 akun kas; pelanggan, produk, supplier, boning, costing = 0. Sebelumnya berisi data uji (2 pengguna, 1 pelanggan, 14 produk, 3 boning, 3 costing). Latihan import per tabel dicatat di `.agents/import-legacy.md`.

## Peringatan nama "mirip" di semua formulir master data, 19 Oktober 2026
Keputusan Ayah: nama master data yang persis sama sudah ditolak (aturan unik formulir + indeks database), tetapi nama yang hanya beda spasi, tanda baca, atau huruf besar/kecil ("CV. X" vs "CV.X", "ABUBA - CIPETE" vs "ABUBA -CIPETE") lolos dan menjadi data kembar. Kini kolom nama menampilkan PERINGATAN (kuning, tidak memblokir) saat selesai diisi: "Mirip dengan data yang sudah ada: ...". `App\Support\LooseName` memegang aturannya (huruf dan angka saja, huruf besar); makro `TextInput::warnIfSimilar(Model::class)` (didaftarkan di `AppServiceProvider`) dipasang di 13 formulir master data (Customer, CustomerGroup, CustomerSegment, Supplier, Product, ProductCategory, Material, MaterialCategory, MaterialUnit, CattleClass, Grade, Warehouse, ExpenseCategory) dan di formulir tambah cepat (`QuickCreate`: unit/kategori material, kategori produk, kelas sapi, segmen, grup, driver). Rekaman yang sedang diedit tidak dihitung. Master data BARU yang punya kolom nama wajib memasangnya; `SimilarNameWarningTest` memeriksa daftarnya.

## Tes paralel (paratest), 19 Oktober 2026
Suite penuh berurutan butuh sekitar 15 menit (1650+ tes di satu jalur). `brianium/paratest` dipasang sebagai paket PENGEMBANGAN (tidak ikut `composer install --no-dev` di VPS). Jalankan: `php artisan test --parallel` -> sekitar 1 menit 46 detik dengan hasil yang sama (1655 tes lulus). Tes memakai SQLite di memori, jadi tiap proses punya basis data sendiri. Berurutan (`php artisan test`) tetap boleh untuk satu berkas tes.
## Kode gudang JGL dan PRM, 19 Oktober 2026
Keputusan Ayah: kode gudang diperpendek: JONGGOL -> **JGL**, PERUM -> **PRM** (nama gudang tetap). Migrasi `2026_10_19_200000_rename_warehouse_codes_to_jgl_and_prm` mengganti kode di basis data yang sudah ada (aman diulang; tidak mengambil kode yang sudah dipakai gudang lain; ada `down()`). Kode TIDAK dipakai di nomor dokumen maupun barcode (hanya nama dan id), jadi hanya dua tempat yang bergantung padanya dan keduanya sudah disesuaikan: `LegacyGradeMap` (menerjemahkan grade legacy ke gudang menurut KODE) dan `DatabaseSeeder` (kini mencocokkan gudang menurut NAMA yang unik, supaya menjalankan seeder pada basis data berkode lama atau baru tidak membuat gudang kembar). Gudang baru: beri kode singkat tiga huruf.

## Antrean: pemilih material di Request Material (diminta Ayah, 19 Oktober 2026; dikerjakan NANTI, bukan sekarang)

Saat membuat Request Material, daftar material terlalu panjang. Permintaan: pilihan material dikelompokkan per kategori (dropdown
menampilkan kategori dulu, klik kategori mengeluarkan materialnya), ATAU, bila lebih baik, dua langkah (pilih kategori lalu
material) dengan pemilih material seperti saat membuat Sales Order. Pilih yang paling nyaman dipakai; tunjukkan ke Ayah sebelum jadi.
## `legacy:import-master` -- customers dengan id legacy, 16 Oktober 2026 (#535 A.1)
`customers` legacy -> `customers`, id = idcustomer (bagian dari `legacy:import-master`, sesudah grup). Aturan (Hafizh): name = nama_customer (huruf besar); address = alamat1+2+3 digabung (spasi dirapikan, kosong -> "-"); phone = telepon ("" dan "-" -> kosong); customer_group_id = idgroup legacy (tanpa grup yang sah -> tanpa grup, dilaporkan); `top` 1..60 dipakai, selain itu 0 (kolom `top` tidak boleh kosong, jadi bukan NULL); default_discount 2 untuk grup bernama LION (dikenali dari NAMA grup), 0 lainnya; satu segmen "UMUM" untuk semua (tabel `segment` legacy = rekening bank penagihan, tidak diimpor); required_documents dari bendera invoice/nkv/halal/sv/joss/phd/ujilab (-> Invoice, NKV, Sertifikat Halal, SV, JOSS, PHD, Uji Lab); sales_referensi, email, catatan, pajak dibuang; invoice_exchange = tukarfaktur YES; is_active true. Nama pelanggan UNIK di swmrf: nama kembar persis dengan id lain dilewati dan dilaporkan (snapshot 16 Okt: 11 baris). Perbaikan penting di `LegacySqlDump`: pernyataan INSERT tidak lagi terpotong oleh ";" di dalam kutip dan kutip ber-backslash (D\'GUNUNGAN) dipahami; sebelumnya 6 dari 306 pelanggan hilang diam-diam. Semua tabel snapshot 16 Okt kini terbaca lengkap (jumlah baris = jumlah pernyataan).

## BOM: menghapus baris cukup izin Edit (Ayah, 20 Oktober 2026)

Menghapus BARIS bahan di daftar BOM adalah bagian dari mengedit, bukan menghapus data master. Karena centang "Delete" untuk master data
disembunyikan (keputusan 13 Oktober), ikon hapus baris dulu tidak muncul untuk petugas QC dan baris kosong tidak bisa dibuang sehingga
Save tertahan. Sekarang: izin Edit (atau Delete) cukup untuk menghapus baris yang sudah tersimpan (`BillOfMaterialSection`, `ProductBomSync::authorise`);
baris yang baru ditambahkan dan belum disimpan selalu bisa dibuang. Kolom tampilan: Material 6, Basis 2, Catatan 4.

## Spek customer per produk di Sales Order, 21 Oktober 2026 (#579)
Konsep disepakati Ayah 20 Oktober 2026. Rincian fitur di `docs/modules/sales_orders.md` bagian 4. Keputusan yang diambil implementor dan perlu diingat:
- **Salinan, bukan rujukan.** `sales_order_items.spec` (json, nullable) menyimpan salinan spek saat baris dibuat. Form SO memegangnya sebagai TEKS JSON di field `Hidden` (`CustomerProductSpec::encode()/decode()`), bukan array: input hidden tidak aman menampung array. Halaman Edit menghapus lalu membuat ulang semua baris saat menyimpan, jadi salinan WAJIB ikut dibawa dari form -- itu sebabnya `spec` ada di `mutateFormDataBeforeFill` dan di `afterSave`.
- **Tanpa izin baru.** Memakai izin SO yang sudah ada (tulis = `create_sales_orders` atau `edit_sales_orders`; lihat = `view_sales_orders` atau `view_tallies`). Karena itu tidak ada entri baru di `tertunda.md` §G dan tidak ada migrasi izin. Penjaga tulis ada di `CustomerProductSpec::saveFixed()`, bukan hanya di tombol.
- **Mengganti customer/produk di baris SO menimpa spek baris itu** dengan spek tetap pasangan barunya (atau kosong), sejajar perilaku harga dan diskon. Membuka SO lama TIDAK mengisi spek-nya.
- **Kolom `condition`** disimpan sebagai kunci (`chill`, `frozen`, `chill_aging`, `frozen_aging`), labelnya di `CustomerProductSpec::CONDITIONS`. `condition` kata cadangan MySQL; Laravel memberi tanda kutip, jangan menulisnya mentah di SQL.
- **Tidak dikerjakan** (keputusan Ayah): nama di label (LION/HPM) dan isi otomatis dari catatan SO legacy.
- Baris item yang diimpor/dibuat tanpa spek tetap sah (kolom nullable), jadi impor dokumen SO terbuka tidak terganggu.

## Antrian dari uji coba Ayah di coba. (22 Oktober 2026) — dikumpulkan dulu, dikerjakan bersama-sama

**Sudah dikerjakan dan di-merge ke main (deploy ke coba. menunggu SSH Hostinger pulih, timeout 22 Okt malam):** diskon customer 5% tidak lagi ditolak (maxLength(3) + integer dibaca angka <= 3); nama supir, jenis dan plat armada paksa huruf besar; form Material: "Show in Stock List?" di atas "Min. Stock", Min. Stock tanpa type=number dan terpilih semua saat difokus.

**Belum dikerjakan:**
1. **Request material, tahap review Purchasing:** harga wajib diisi Purchasing dan TIDAK BOLEH 0. Bila ada baris berharga 0, jangan izinkan aksi "approve / kirim ke Finance" (status "Pending Finance"). Request beef sudah benar (jadikan acuan perilakunya). Tes: baris 0 ditolak, semua terisi lolos; jaga di model/aksi, bukan hanya tombol.
2. **Nilai uang PO material tampak ngaco** (contoh di layar Item Details: SARUNG TANGAN KARET qty 8,00 harga Rp 80 subtotal Rp 640; HAIR NET qty 1,00 harga Rp 43 subtotal Rp 43). Perlu dicari penyebabnya: kode aplikasi baru (cara hitung subtotal/satuan beli vs satuan pakai, "Content per Unit") atau data hasil impor legacy (harga legacy mungkin per pcs sedangkan qty/satuan di aplikasi baru per kemasan, atau pembulatan). Cek: PO yang dibuat dari nol di aplikasi baru vs PO hasil impor (`ImportLegacyPos`, `ImportLegacyRequests`), kolom price/subtotal di `purchase_material_items`, dan `materials.content_per_unit`.
Catatan: Ayah meminta dicatat dulu dan dikumpulkan; tidak ada perubahan kode untuk nomor 1 dan 2 sampai Ayah memberi aba-aba.

**Tambahan antrean (Ayah, 22 Okt 2026 malam):**
3. **Halaman Beef Stock, bagian atas dibuat lebih ringkas** (screenshot: judul + tombol "Show Empty Stock", baris tab Beef Stock/Stock Movements/Aging > 60 Days/Found Item, tombol Export Data, bagian Filters terbuka dengan "Stock position on", lalu kotak Search: terlalu banyak tempat terpakai sebelum tabel). Arah: filter jadi ikon/dropdown di bilah tabel (default tertutup), "Stock position on", Export, dan "Show Empty Stock" satu baris dengan Search; tab dirapatkan. Jangan menghilangkan fungsi.
4. **Boning: Create atau Draft?** Saat ini form Create Boning sudah memilih BANYAK karkas lewat repeater ("Add Another Carcass", hanya karkas yang belum dipakai boning lain). Usul pola Draft seperti Draft Tally/Draft Costing: daftar karkas yang menunggu boning dengan kotak centang, pilih beberapa lalu satu klik "Create Boning". PERHATIAN untuk keduanya: boning hasil impor legacy tidak punya hubungan ke karkas (`boning_carcasses` kosong), jadi 320 karkas hasil impor akan tampil sebagai "belum di-boning". Perlu aturan sebelum pola Draft dipakai (mis. tandai karkas impor sebagai sudah di-boning). Menunggu keputusan Ayah.

**KEPUTUSAN AYAH (22 Okt 2026 malam) soal karkas hasil impor dan boning:** boning legacy tidak punya hubungan ke karkas, jadi SEMUA karkas hasil impor (320 di coba.) DIHILANGKAN dari daftar karkas yang menunggu boning (Draft Boning, dan pilihan karkas di form Create Boning). Pengecualian hanya untuk kejadian luar biasa (misalnya sapi dipotong 31 Okt/1 Nov sehingga boning-nya baru dikerjakan 2 Nov; Ayah menilai kemungkinannya kecil). Karkas yang baru diinput di aplikasi baru sesudah go-live tetap muncul seperti biasa.
Rancangan yang diusulkan (belum dikerjakan, menunggu aba-aba): kolom `carcasses.legacy_boned` (boolean, bawaan false), diisi true oleh `legacy:import-carcasses` untuk semua karkas yang diimpor; query pilihan karkas dan Draft Boning mengabaikan yang true; aksi "Buka untuk boning" (izin sendiri, wajib alasan, tercatat di riwayat aktivitas) per karkas untuk membalik kasus luar biasa. Migrasi mengisi true untuk karkas yang sudah ada di `legacy_import_map` (entitas carcass).

**Dikerjakan 22 Okt 2026 malam (Ayah: "perbaiki" dan "jadikan draft"):** karkas hasil impor dikeluarkan dari daftar boning lewat `carcasses.legacy_boned` + aksi "Buka untuk boning"; boning kini dibuat dari **Draft Boning** (`/admin/bonings/draft`, pilih beberapa karkas lalu "Create Boning", karkas dikunci dan diperiksa ulang di transaksi). Deploy ke coba. menunggu SSH Hostinger pulih. Antrean yang masih terbuka: nomor 1 (harga review Purchasing tidak boleh 0), 2 (nilai PO material), 3 (Beef Stock ringkas).

**Dikerjakan 23 Okt 2026 (Ayah: "yang ini kerjakan aja"):** (1) harga review Purchasing request material tidak boleh 0 (guard di aksi approve, sama dengan beef); (2) nilai PO material janggal ternyata DATA LEGACY (harga per pcs x qty per box, harga dalam ribuan), bukan kode; 44 baris dicatat di CSV analisis, tanpa perbaikan otomatis, menunggu keputusan Ayah; di jalan ditemukan kesalahan sumber stok material (stockraw, bukan GR - pengeluaran) dan sudah dibenahi; (3) Beef Stock bagian atas diringkas (filter di corong). Permintaan baru Ayah: pelatihan di VPS memakai UI/UX terbaru, jadi VPS perlu dinaikkan ke main terbaru (dengan backup dulu) sebelum pelatihan.

## Temuan uji coba Ayah (23 Oktober 2026, malam) — dicatat, dikerjakan dari yang paling mudah
1. **Create Repack nonaktif sampai QC mengisi Batas Susut** (tombol di daftar mati + tooltip; halaman buat juga menolak alamat langsung). SELESAI (kelompok A).
2. **Dropdown item BOM dan Material Waste hanya bahan penolong**: tambah variabel di master material (bahan penolong atau bukan) lalu saring pilihan; tanpa penyaringan terlalu banyak data. BELUM. Catatan keputusan: nilai awal kolom baru harus diisi (tanpa isian, dropdown kosong); usul isi awal = material yang tampil di daftar stok, lalu QC mengoreksi di master.
3. **Tally paling atas di menu Gudang.** SELESAI (kelompok A: Tally 1, Retur Penjualan 2, Penggunaan Material 3).
4. **Daftar Invoice: kolom bertuliskan "Total Hutang"** padahal invoice adalah piutang; kini "Total Piutang". SELESAI (kelompok A).
5. **Terima Pembayaran piutang memberlakukan grup**: untuk grup KARYAWAN (orang berbeda-beda) dan WARGA +62, tombol Terima Pembayaran membayar SEMUA anggota grup, tidak bisa per customer. Harus bisa satuan. Mendesak karena mempengaruhi grup Warga +62. BELUM (butuh penelusuran ReceivableResource/ReceivePayment).
6. **Draft Costing memuat semua boning**: tutup semua boning hasil impor kecuali boning tanggal 1 November (bila ada). Pola sama dengan karkas: penanda pada boning impor + aksi buka dengan izin dan alasan. BELUM.

**Temuan 5 (Terima Pembayaran per grup) — SELESAI 23 Okt 2026:** `customer_groups.pays_per_customer` (diisi true untuk KARYAWAN dan WARGA +62 oleh migrasi; bisa diubah di master grup lewat tombol "Setiap customer membayar sendiri-sendiri"). Di grup seperti itu halaman Terima Pembayaran meminta customer lebih dulu, hanya menampilkan invoice customer itu, tidak memakai deposit bersama grup, dan menolak uang yang melebihi tagihan customer itu (kelebihan tidak punya tempat). Grup biasa (mis. LION) tidak berubah: seluruh invoice grup tampil dan pilihan customer opsional. Aturan "uang satu orang tidak melunasi orang lain" dijaga juga di save() (alokasi di luar customer terpilih ditolak).

**23 Okt 2026, temuan nomor 6 selesai:** boning hasil impor dikeluarkan dari Draft Costing lewat `bonings.legacy_imported` + aksi "Buka untuk costing" (lihat `.agents/import-legacy.md`). Antrean berikut: nomor 5 tahap 2 (centang invoice di halaman Terima Pembayaran, bayar sebagian untuk semua grup) dan nomor 2 (flag bahan penolong).

**23 Okt 2026, temuan nomor 5 tahap 2:** halaman Terima Pembayaran punya daftar centang `selected_invoices` (semua tercentang di awal; bisa dikurangi untuk semua grup, bukan hanya grup per customer). Yang tidak dicentang tidak dapat alokasi, tidak disentuh, dan potongan tidak boleh menunjuknya. Tes di `ReceivablePerCustomerTest`.

**23 Okt 2026 (malam), pilihan invoice dipindah ke halaman Lihat Piutang (permintaan Ayah):** tabel invoice grup terurut terlama di atas (lunas di bawah, tidak bisa dicentang), total terpilih tampil langsung (Alpine, view `receivable-resource/selected-total`), aksi massal "Terima Pembayaran" membawa invoice yang dicentang ke halaman bayar lewat `?invoices=`; di sana customer dan invoice tidak dipilih lagi (`presetSelection`). Grup per customer menolak centang lebih dari satu customer. Halaman bayar yang dibuka langsung tetap memakai daftar centang sendiri.

**24 Okt 2026, temuan penyisiran Ayah (dicatat):**
1. Pemakaian Material manual: dropdown hanya material `show_in_stock` (`MasterSelect::stockedMaterial`). DIKERJAKAN.
2. Sales Return Plan: dropdown surat jalan menampilkan tanggal kirim (terbaru dulu), pilihan produk hanya yang ada di surat jalan terpilih, setelah dibuat kembali ke daftar. DIKERJAKAN. Terbuka untuk diskusi: kenapa ada berat klaim dan qty klaim, dan apakah ini menabrak aturan yang sudah dibuat.
3. Terima Retur: belum sesuai, dibahas nanti (Ayah).
4. Laporan HPP Penjualan: Ayah bingung tujuannya; dijelaskan di chat.

**24 Okt 2026 (lanjutan):** plan retur hanya menampilkan surat jalan yang DIKIRIM dalam 3 bulan terakhir saat membuat plan baru (`SalesReturnPlan::MAX_DELIVERY_AGE_MONTHS`; label memakai tanggal kirim, bukan tanggal terkirim/tanda terima). Laporan HPP Penjualan: satu baris per surat jalan/faktur, klik untuk rincian barang (Excel/PDF tetap rinci per barang).

**24 Okt 2026, plan retur:** Claimed Qty (Pcs) dihapus dari form (kolom DB tetap); berat klaim memakai pemisah ribuan otomatis dan koma desimal (`SalesReturnPlanResource::parseWeight`), dengan info 'terkirim' di bawah kolom: dari surat jalan terpilih, atau dari yang diterima customer dalam 3 bulan terakhir bila tanpa surat jalan; tanpa surat jalan pilihan produk dibatasi ke produk yang diterima customer itu 3 bulan terakhir.

**24 Okt 2026, plan retur (lanjutan):** batas keras plan TANPA surat jalan: klaim <= total yang diterima customer dalam 3 bulan sebelum tanggal plan (`SalesReturnPlanItem::assertWithinCustomerWindow`, dipanggil dari halaman buat/ubah plan, bukan dari model, karena puluhan tes lain membuat plan tanpa surat jalan). Kolom baru 'Terkirim (Kg)' (hanya-baca) di samping produk menampilkan berat terkirim.

**24 Okt 2026, plan retur (keputusan Ayah):** berat 'Diterima (Kg)' memakai bukti terima (DO receipt; surat jalan tanpa receipt memakai berat surat jalan) dan HANYA informasi: tidak ada batas keras sama sekali (kesepakatan di luar sistem atau retur lewat 3 bulan tetap boleh). Bila klaim melebihi yang diterima, muncul teks info di bawah kolom berat klaim. Dropdown surat jalan tetap dibatasi 3 bulan; pilihan produk tanpa surat jalan tetap dibatasi ke yang diterima customer 3 bulan terakhir (belum dipertanyakan ulang).

**24 Okt 2026, alur plan retur diubah (keputusan Ayah):** plan dibuat sales = Draft (tetap bisa diedit). Gudang menarik plan DRAFT lewat Pull Plan di Penerimaan Retur; menarik = plan mulai diproses (nilai tersimpan tetap `Submitted`, tampil 'On Process'/'Diproses', header terkunci, berat klaim masih bisa dinegosiasikan). Retur yang dihapus sebelum selesai mengembalikan plan ke Draft. Retur di-lock (approve) oleh yang berwenang -> plan Received; unlock -> kembali On Process. Tombol Submit Plan sales dihapus (tidak ada langkah submit).

**24 Okt 2026, relabel retur:** field 'Original Delivery Order' di Relabel Mode disembunyikan bila retur sudah punya surat jalan (dari plan); nilainya tetap terisi otomatis dan tersimpan (`dehydratedWhenHidden`). Retur tanpa surat jalan tetap menanyakannya. Alasan fungsi: karton relabel tidak menunjuk kiriman asal, jadi tanpa DO nilai kreditnya nol.
**INGATKAN AYAH: bahas 'detail tally' (Ayah minta diingatkan setelah relabel retur beres, 24 Okt 2026; sementara dikesampingkan).**

**24 Okt 2026, detail tally (permintaan Ayah):** halaman `/admin/tallies/{id}/items` (`TallyResource\Pages\TallyItems`) berisi seluruh barcode yang discan (barcode, item, gudang, grade, berat, pcs, POD, asal, jam scan; cari, urut, total berat, ekspor Excel dan PDF), dibuka dari tombol daftar di halaman lihat tally. Izin: view_tallies. Kolom 'Code' legacy (J01 dst) diganti Gudang + Grade.

## Keputusan Ayah 30 Oktober 2026: invoice riwayat saat go-live
Impor invoice legacy memakai `--payment=settled`: semua invoice riwayat dianggap lunas (piutang awal Rp 0). Accounting yang membuka kembali invoice yang sebenarnya belum lunas. Gladi bersih di coba (30 Okt): 28 langkah impor 545 detik, `legacy:reconcile` 29/29 cocok. Runbook: `docs/hari-h.md`.

## Penutupan data lama di VPS, 2 November 2026
Atas perintah Ayah (pesan dashboard yang menggantung dari legacy). Dikerjakan langsung di basis data VPS (tanpa event model), cadangan `~/backups/pra-tutup-data-lama-20261102-1508.sql.gz`:
- Boning 419, 420, 421 (OPEN, Mei 2026): `kunci=true`, `status=LOCKED` (cadangan `pra-kunci-boning-20261102-1232`).
- PO material 8 buah jadi `canceled`. Kondisi awal untuk dibuka kembali bila Ayah minta: partial = 232, 326, 331, 348; pending = 336, 341, 345, 346.
- Tally 1592, 1770, 1828, 1832, 1833, 2331, 3423, 3909, 5011 (terkunci, surat jalannya terhapus): `locked` -> `do`.
- Surat jalan 3972, 4480, 4483, 4484, 4872, 4897, 5046, 5667, 5993 (Ready, 2025): `Ready` -> `Invoiced` (konvensi legacy; tidak punya bukti terima).
- Dua permintaan material Pending Finance (REQ-26/0139 tanggal 4 Sep, REQ-26/0171 tanggal 26 Okt) sengaja DIBIARKAN; Ayah memutuskan besok setelah melihat tanggalnya.
- Penyetuju PO hasil impor legacy (359 PO material + 192 PO daging) tadinya TAUFIK H (opsi `--approver`); sesuai kesepakatan "data tanpa user di legacy = user Legacy", diganti ke user Legacy (id 102) pada 2 Nov 2026 (cadangan `pra-penyetuju-legacy-20261102-*`).
- Dashboard: hitungan Draft Invoice kini hanya penerimaan Approved (sama dengan halamannya); link permintaan material/daging membuka daftar berfilter status tanpa batas tanggal.

## Keputusan Ayah 3 November 2026: dihapus berarti hilang, tanpa pemulihan
Dokumen yang dihapus (soft delete) TIDAK bisa dipulihkan siapa pun lewat aplikasi. Mau dokumen yang sama lagi, user membuat dokumen baru dan nomornya melompat (26001, 26002 dihapus -> berikutnya 26003). Berlaku untuk SEMUA modul.
- Tidak ada `RestoreAction`/`RestoreBulkAction` di layar mana pun; semua Policy menolak `restore()` dan `restoreAny()`. Penjaganya `DeleteWithoutRestoreRuleTest` (juga memastikan setiap `DocumentNumber::next()` memakai `withTrashed()`).
- Tally: `tallies.sales_order_id` tidak lagi unique mutlak. Kunci uniknya pindah ke kolom turunan `active_sales_order_id` (NULL bila tally terhapus), sehingga SO yang tally-nya dihapus dibuatkan tally BARU bernomor baru; `DraftTally` tidak lagi memulihkan tally lama.
- Rencana pengiriman: SO yang dihapus atau dipindah tanggal/customer meninggalkan rencana kosong -> rencana itu dihapus; bila SO satu-satunya isi rencana dan tanggal tujuan belum punya rencana, rencananya ikut pindah (driver/armada tetap).
- Sisa pemulihan di kode BUKAN fitur pengguna dan dibiarkan: utang GR (`Payable`) dipulihkan saat GR dibuka-kunci lalu dikunci lagi (turunan GR yang sama), kerugian finansial (`financialLoss`) dan item karkas ikut dokumen induknya, dan `SalesOrder` memulihkan rencana pengiriman terhapus yang punya (customer, tanggal) sama karena kuncinya unik. Hook `restored` di model hanya terpanggil lewat jalur kode, tidak ada layar yang memanggilnya.

### Opname material: keputusan Owner, 6 November 2026

- Isi opname hanya material yang di master datanya `show_in_stock` = true (sudah begitu di `CreateMaterialStockTake::afterCreate`). Material baru yang dibuat sesudah opname dibuat tidak ikut.
- Peninjau (REVIEW + izin `finish_material_stock_takes`, atau programmer) boleh melihat stok sistem DAN selisih; penghitung tetap buta sampai COMPLETED.
- Barang yang belum diisi saat Submit for Review dianggap 0 dan diberi catatan "Tidak diisi, dianggap 0" (`MaterialStockTake::submitForReview`), supaya selisihnya terbaca. Peninjau memakai Tolak / Hitung Ulang untuk barang yang mencurigakan sebelum Complete.
- Laporan analisa (`/stock-take/{id}/analysis`, `/material-stock-take/{id}/analysis`) disusun sistem dari data dan hanya dibaca; opname material hanya setelah COMPLETED. Material tanpa harga pokok: laporan dalam jumlah, bukan rupiah.

## `app:reset-training-data` dihapus, 18 November 2026 (audit pra-rilis CMD-01)
Keputusan Ayah: perintah pengosong data pelatihan DIHAPUS beserta tesnya. Aplikasi sudah go-live (dipakai sejak 2 November) dan perintah itu men-TRUNCATE seratus tabel dengan satu-satunya pengaman mengetik nama database; coba dan VPS sama-sama `APP_ENV=production` sehingga lingkungan tidak bisa dipakai membedakannya. Bila suatu saat perlu data uji bersih, buat database baru atau pulihkan dari cadangan, jangan menghidupkan perintah ini lagi. Terjemahan grade legacy (`LegacyGradeMap`) di bagian sebelumnya tidak terpengaruh.

## Keputusan Ayah 18 November 2026 (audit pra-rilis)

- **FK-01:** kunci asing anak dari Pemasok, Material, Produk (varian, permintaan), dan Grup Pelanggan jadi RESTRICT (#888). Resep BOM, pengaturan biaya, dan spesifikasi pelanggan per produk tetap CASCADE.
- **DO-04:** surat jalan dihapus (bukan dibatalkan) = tally terkunci, SO kembali `ready` (#889). Alur "batalkan DO" (SO dan tally ikut batal, barang kembali ke stok) belum ada; fitur terpisah.
- **L-04 / DO-02:** penerimaan melebihi PO, dan berat diterima melebihi berat kirim, BOLEH tetapi diberi peringatan (#890, #891).
- **KAS-01:** uang keluar yang membuat saldo kas/rekening minus hanya diperingatkan (#892).
- **CU-01:** pelanggan pindah grup membawa piutang BELUM LUNAS-nya; yang lunas tetap di grup lama; deposit tidak ikut (#893).
- **PAY-01:** grup bayar-per-pelanggan tidak memakai sisa deposit lama grup (#894). Dicek di VPS: tidak ada sisa deposit.
- **CR-02:** PO Sapi yang sudah punya penerimaan terkunci penuh di server (#895).
- **SO-03:** tombol Hide Price di cetak SO hanya menyembunyikan tampilan, dibiarkan (untuk berbagi SO ke grup perusahaan).
- **A-03:** sandi sementara (akun baru dan reset) = 8 digit angka acak, tampil sekali ke admin, wajib diganti. Akun lama yang masih 1234 diacak lewat migrasi tanpa ditampilkan (#887, #896). Reset sandi tiga akun aktif di VPS sudah beres (info Ayah).
- **K-05:** DP pelanggan dicatat sebagai pembayaran (`payments.sales_order_id`) yang masuk buku kas, dibatasi di invoice, bisa dibatalkan lewat tombol Batalkan DP; DP lama dibiarkan sebagai riwayat; yang boleh mengisi = pemegang izin buat SO (#897).
- **P-01:** ditambah batas login per username tanpa alamat (#898). `trustProxies` TIDAK diubah: IT Lead memastikan tidak ada CDN/proxy eksternal; di VPS nginx menyetel `REMOTE_ADDR` ke IP klien dan kepercayaan buta ke `X-Real-IP` sudah dimatikan di sisi server. Jangan mempercayai `X-Forwarded-For`/`X-Real-IP` di aplikasi.
- **D-01 / D-02:** dependency composer diperbarui lalu diuji penuh (#900); `npm audit fix` tanpa paksa (#901). Sisa advisory npm hanya dev.
- **HPP-01:** ukur dulu; hitung ulang repack memakai satu kueri harga bahan (#902). Hitung ulang berkali-kali per barcode belum diubah.
- **PF-01:** poller sesi diperlambat dari 10 ke 60 detik (#903).
- **INV-01:** invoice yang sudah ada pembayaran aktif terkunci untuk diedit; koreksi dengan membatalkan pembayarannya dulu (#904).
- **FD-01:** hapus PERMANEN dokumen transaksi hanya untuk programmer (#905).
- **REP-01:** laporan HPP Penjualan mengurangi retur jual yang sudah disetujui (penjualan dan HPP) dan menampilkan kg retur (#906).
- **LG-01:** `php artisan stock:write-opening --date=YYYY-MM-DD [--apply]` menulis baris pembuka `OPENING_BALANCE` untuk setiap barcode yang isi stoknya lebih besar daripada hasil buku besarnya (#907, #910). Dijalankan di VPS dengan tanggal 2026-11-02 (peluncuran stok daging): 1.078 baris, `stock:reconcile` bersih. Stok material belum.
- **R-06:** buka kunci penerimaan hanya ditolak bila hutangnya dibayar LANGSUNG (`Payable::hasDirectPayment`); potongan uang muka dikembalikan ke PO (#908).
- **INFO-01:** sebutan akun superuser dan rincian hosting dirapikan di dokumentasi (#909); seeder tetap memakai username yang sama karena dipakai kode. Riwayat git lama tetap memuatnya.
- **WF-01:** workflow deploy GitHub Actions dihapus (deploy manual lewat SSH).
- **CMD-01:** `app:reset-training-data` sudah dihapus sebelumnya. Perintah impor go-live (`legacy:import-*`, `ImportAccessData`, `ImportMasterSnapshot`, `ImportCostingPrices`, `AssignLegacyCreator`, `LinkLegacyDeliveryPlans`) kini MENOLAK `--apply` bila `APP_ENV=production` (trait `RefusesApplyInProduction`); dry-run tetap boleh. Perintah yang memang aman diulang (`Seed*`, `Reconcile*`, `stock:write-opening`, dll.) tidak dikunci.
- **Batalkan DO:** surat jalan Ready dibatalkan lewat tombol di halaman Edit; SO dan tally `cancelled`, barang kembali ke stok (#914). Yang Approved di-Unapprove dulu.
- **CFG-01:** `SESSION_SECURE_COOKIE=true` sudah dipasang di `.env` coba. DP lama di produksi: dua SO pelanggan id 11 (SO#260037, SO#260038) dibiarkan sebagai riwayat. PL-01 dan ST-02 diperiksa di VPS: tidak ada masalah.
- **Potongan invoice (Ayah, 10 Desember 2026):** `invoices.deduction` + `deduction_reason` (wajib bila ada potongan, paling besar sebesar tagihan). Mengurangi tagihan, piutang, dan omzet Sales Report; bukan DP karena DP adalah uang masuk. Di laporan HPP Penjualan potongan dibagi ke produk sebanding nilai barangnya.
- **OWNER-01 (4 Desember 2026):** Owner (`users.is_owner`, kini `saepullrock` dan `rafi`) boleh mengubah hak akses akunnya sendiri; akun lain tetap tidak. Kolom tidak ada di `$fillable` (hanya ditandai lewat migrasi).

## Dropdown master disimpan di browser (Ayah, 10 Desember 2026)

Keluhan: dropdown product saat membuat request lemot. Database cepat (2 ms); yang lambat adalah bertanya ke server tiap dibuka dan tiap ketikan. `MasterSelect` kini memakai view sendiri (`filament.forms.components.master-select`, salinan select Filament) dan `window.swmMasterSelect`: daftar diambil sekali per halaman, disaring di browser, disegarkan di latar saat dibuka. Janji issue #512 tetap (master baru ketemu tanpa refresh): tidak ada yang cocok, atau yang diketik angka (kode), tetap bertanya ke server. Dropdown yang batasannya bergantung isi form menyebut field penentunya di `dependsOn`, dan daftarnya disimpan per nilai field itu; `scope` tanpa `dependsOn` tetap ke server.

## Penyiapan barang di Tally (Ayah, 12 Desember 2026)
Tombol **Penyiapan** di daftar Tally membuka `/admin/tallies/preparation`: per tanggal kirim (otomatis besok) menampilkan Pesan (SO), Sudah di-tally, dan Sisa, dikelompokkan per barang atau per customer, dengan export Excel. SO Cancelled dan tally Cancelled tidak dihitung; barang yang di-tally di luar pesanan ikut tampil dengan Pesan 0, Sisa tidak pernah minus. Izin: `view_tallies`. Logika di `App\Support\PenyiapanBarang`. Ayah memilih tiga angka, bukan cuma total pesan.
Baris SO dengan berat 0 artinya pesanan "seadanya" (tulang, lemak, dll.). Customer kontrak (YADI, ASEP OFFAL, BOIM OFFAL) mengambil barang tertentu dari tiap produksi, jumlahnya tidak bisa ditebak, jadi SO-nya diisi 0. Itu disengaja, dan di Penyiapan memang tampil Pesan 0 / Sisa 0. Jangan dianggap salah input (Ayah, 12 Desember 2026).

## Tambah karkas ke boning (Ayah, 16 Desember 2026)
Pemotongan yang karkasnya dipecah (mis. 30 + 20 ekor) tetap SATU boning: boning dibuat dengan karkas pertama, dilabel dan di-tally dulu, lalu karkas berikutnya ditambahkan lewat tombol **Tambah Karkas** (daftar Boning dan halaman lihat). Hanya selama belum dikunci, butuh `edit_bonings`, hanya karkas yang masih menunggu di Draft Boning, dan tercatat di riwayat aktivitas (`Boning::addCarcasses`). Costing dilakukan sesudah dikunci, jadi biayanya dari semua karkas.

## Repack: karton hasil yang dipakai lagi di repack yang sama (16 Desember 2026)
RP#26027 gagal dikunci (waktu habis, 60 detik) karena 7 karton hasilnya dipakai lagi sebagai bahan di dokumen itu sendiri, sehingga perambatan harga berputar. Sekarang karton seperti itu dikeluarkan dari bahan dan hasil saat menghitung (`RepackValuator::internalBarcodes`), dan `BarcodeCosts::propagateFrom` tidak pernah kembali ke repack yang membuat barcode itu atau yang sudah ada di rantai perambatan.

## Cetak ulang label hanya di Tally dan Stock Opname (Ayah, 17 Desember 2026)
Di Labeling Boning, hasil Repack, dan Labeling GR Beef tidak boleh ada cetak ulang: klik nama barang dulu mencetak label lagi (BN26095, barcode tertempel dua kali), tautannya dihapus. Label salah atau rusak di layar itu: hapus lalu input lagi. Jangan tambahkan tombol atau tautan cetak di sana. Cetak ulang dan Relabel ada di Tally; Stock Opname mencetak label lewat input manual.

## Hitung ulang repack turunan lewat antrean (19 Desember 2026)
Dulu tiap barcode hasil yang berubah langsung menghitung ulang seluruh repack yang memakainya, jadi satu repack dihitung ulang sebanyak barcode bahannya dan berlipat di tiap tingkat (hitung ulang RP#26011 tidak selesai dalam semenit). Kini `BarcodeCosts::denganAntrean()` mencatat repack turunan dan menghitungnya sekali per putaran (maksimal `MAX_DEPTH` putaran). Pemanggil baru yang menilai banyak barcode sekaligus sebaiknya membungkus kerjanya dengan `denganAntrean()`.

## Peringatan boning ganda di Draft Boning (19 Desember 2026)
Bila masih ada boning terbuka dari supplier yang sama pada tanggal yang sama, "Buat Boning" menampilkan peringatan dan mewajibkan centang sebelum membuat boning baru (tidak memblokir). Arahannya memakai "Tambah Karkas". Latar: dua kali user membuat boning terpisah (16 dan 19 Desember).

## Urutan pilihan ganda master select (23 Desember 2026)
Pilihan ganda (mis. Add Products di Sales Order) kini mengikuti urutan klik. Dulu Choices.js menyusun ulang yang terpilih menurut abjad tiap daftar dibangun ulang (dropdown dibuka/mengetik), sehingga baris yang dibuat ikut abjad. `swmMasterSelect.urut` (master-select-script) menaruh yang terpilih di depan menurut urutan state; dipakai oleh `master-select.blade.php` untuk field `multiple`.
