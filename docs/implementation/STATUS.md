# Status implementasi lintas agent

[Mulai di indeks](README.md). Tanggal baseline rencana: 1 November 2026.

**P00–P11 implementasi dan QA software selesai pada 2 November 2026.** Lihat [laporan akhir](qa/FINAL-QA.md) untuk bukti, konfigurasi, dan batas pemeriksaan hardware/provider. Tidak ada push/deploy. DB development lokal sudah dibackup dan menerima migrasi additive; verifikasi data dijelaskan di laporan akhir.

| Phase | Status | Commit implementasi | Bukti QA / blocker |
| --- | --- | --- | --- |
| P00 Baseline | DONE | Commit `chore(ui): record verified implementation baseline` | [Baseline evidence](qa/P00-BASELINE.md) |
| P01 Foundations | DONE | 512afb2,675c085 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P02 Shell/landing/auth | DONE | 500d7c5,288e3ff | [Verified scope and evidence](qa/FINAL-QA.md) |
| P03 Catalog/picker/cart | DONE | 500d7c5,369c0fa | [Verified scope and evidence](qa/FINAL-QA.md) |
| P04 Delivery/payment/checkout | DONE | 1bda1e3,d84db15,e1ea2b5 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P05 Orders/receipts/reorder | DONE | 500d7c5,686ebc6 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P06 CMS shell/dashboard | DONE | d220622 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P07 CRUD/stock/settings | DONE | d220622,d84db15 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P08 POS/shift/history | DONE | 88e8e4b,d220622,675c085 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P09 Monitor/finance/reports/audit | DONE | d220622,675c085 | [Verified scope and evidence](qa/FINAL-QA.md) |
| P10 Shelf grid | DONE | 88e8e4b,512afb2 + keyboard fix | [Verified scope and evidence](qa/FINAL-QA.md) |
| P11 Full QA and fixes | DONE | cb49418 | [Verified scope and evidence](qa/FINAL-QA.md) |

Status yang valid: TODO, IN PROGRESS, BLOCKED, DONE. DONE membutuhkan bukti DoD, bukan hanya kode atau screenshot tersedia.

## Resume record

- Branch awal `main` pada `ee772ba`, tujuh commit di depan `origin/main` saat sesi dimulai.
- Penyempurnaan dark mode tabel CMS dan toolbar Riwayat Penjualan (`ac8c009`) melanjutkan pembaruan dasbor dan tabel (`39661b5`). Kedua perubahan tersedia di commit lokal.
- Perubahan pengguna pada `.DS_Store` berada di luar commit.
- PHPUnit lulus 158 tes dan 1.434 assertion. Chrome lulus untuk 24 halaman CMS dan 28 DataTable, termasuk filter tanggal bersama pencarian di Riwayat Penjualan. [Hasil QA](../../QA_REPORT.md#dark-mode-riwayat-penjualan--31-desember-2026).
- Server development `127.0.0.1:8008` memakai PHP 8.3 Homebrew. Halaman utama dan aset hasil build dapat dibuka untuk review. Jalur Telegram live sebelumnya sudah memproses antrean sampai nol, dengan klik tombol di grup masih menunggu verifikasi staf. [Panduan aktivasi Telegram](../../README.md#pencatatan-utang-dan-kasir-pos-di-telegram).


## Keputusan dan pertanyaan yang berpengaruh

| ID | Keputusan/status | Tindakan |
| --- | --- | --- |
| D01 | QRIS0.7%/wallet2000 adalah fixture desain, belum kontrak provider | Implement configurable, jangan aktifkan sebagai tarif live tanpa policy nyata |
| D02 | Radius `<5`, `5–<20`, `>=20km` ditetapkan; koordinat toko nyata belum diverifikasi | Config + validation; unknown pin tidak gratis |
| D03 | Fee basis/caps/promo/rounding produksi belum diverifikasi | Pertahankan semantics eksplisit, QA fixture, catat sebelum live |
| D04 | Gateway existing manual/signed-webhook bukan live adapter | Uji boundary existing; jangan klaim charge/refund eksternal |
| D05 | CRUD tanpa frame khusus | Adaptasi shell final + source content, tandai di coverage |

## Bug log

| ID | Severity | Route/steps | Status | Fix commit | Retest/evidence |
| --- | --- | --- | --- | --- | --- |
| B001 | P3 | Pint gagal pada AuditController +12 migrations legacy | FIXED | Commit baseline | Pint PASS; PHPUnit113/929 PASS; hanya whitespace/import order |

## Handoff berikutnya

Tambahkan catatan bertanggal setiap akhir sesi: task selesai, file tersentuh, hasil test, bug tersisa dan langkah berikut. Jangan hapus catatan penting sebelumnya; ringkas jika terlalu panjang.

### 1 Januari 2027 · Hero, ulasan pelanggan, dan kontak toko

Commit teruji `eced125`. Hero dan footer baru ada pada Blade beranda, layout customer, dan CSS. `PublicStoreContact` membaca data publik dari CMS dengan contoh berlabel pada localhost jika kosong. `OrderReviewController` mengatur ulasan pemilik pesanan selesai dan persetujuan staf. Model, migrasi, halaman pengaturan, dan rincian pesanan mencakup jalur dari kirim sampai tampil. PHPUnit 174/1.618, schema MySQL disposable, Chrome dan WebKit lulus. Migrasi aditif terpasang pada port 8008. Review dapat membuka `/`, `/settings`, dan `/settings/reviews`. HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#hero-ulasan-pelanggan-dan-kontak-toko--1-januari-2027).

### 1 Januari 2027 · Penerimaan stok multi produk

Commit teruji `40360db`. `StockReceiptController`, `StockReceipt` dan `StockService` menyimpan penerimaan dan setiap mutasi dalam satu transaksi. Blade Persediaan dan `stock-receipt.js` menyediakan pencarian, draft sesi tab, rincian, serta tautan riwayat. PHPUnit 171/1.563, MySQL disposable dengan permintaan simultan, Chrome dan WebKit lulus. Migrasi aditif terpasang pada development lokal. Review berikutnya bisa membuka `/inventory` dan memilih **Terima barang** pada port 8008. Scanner dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#penerimaan-stok-multi-produk--1-januari-2027).

### 1 Januari 2027 · Produk populer di POS dan beranda

Commit teruji `039d333`. Query `PopularProducts` dipakai oleh `PosController` untuk enam pintasan kasir dan `CustomerFrontController` untuk empat produk online. Blade POS, skrip pergantian mode, dan `pos.js` mengatur visibilitas, pemilihan, dan pembaruan stok pintasan. Blade beranda, partial kartu, CSS, terjemahan, dan `store-overlays.js` menambah bagian populer, cara menerima pesanan, bantuan, serta pemulihan fokus. PHPUnit 167/1.513, query MySQL disposable, Chrome dan WebKit lulus. Review bisa dilakukan di `/` dan `/pos` Mode Mudah pada port 8008. Uji HP fisik dan penggunaan kasir tetap terbuka. [Hasil QA](../../QA_REPORT.md#produk-populer-di-pos-dan-beranda--1-januari-2027).

### 1 Januari 2027 · Pemulihan pembayaran POS

Commit teruji `e15099a`. `PosController`, `SaleService`, Blade POS dan `pos-sale-recovery.js` menyediakan cek transaksi milik kasir serta kirim ulang dengan kunci, shift dan nominal yang sama. Chromium dan WebKit memverifikasi respons putus setelah penjualan tercatat dan sebelum permintaan mencapai server, masing-masing dengan refresh tab dan cek stok pada basis data demo terpisah. PHPUnit 164/1.495, regresi barcode, satu shift, dan build lulus. Aset terbaru tersedia di port lokal 8008. Uji perangkat fisik tetap terbuka. [Hasil QA](../../QA_REPORT.md#pemulihan-pembayaran-pos--1-januari-2027).

### 1 Januari 2027 · Simulasi shift mobile lintas browser

Commit `dcd5cdd` menambahkan petunjuk serah terima di Monitor Pesanan dan skenario `qa-shift-walkthrough.cjs`. Chrome dengan profil Pixel 7 serta WebKit dengan profil iPhone 13 lulus untuk satu shift, transaksi tunai, pesanan QR demo, dan cicilan. Kas akhir Rp 14.000 dengan selisih Rp 0. PHPUnit 162/1.472 dan regresi navigasi CMS lulus. Chrome menghasilkan PDF 58 dan 80 mm. Pengujian perangkat fisik memerlukan HP dan printer toko. Mac ini belum memiliki tujuan printer terdaftar. [Hasil QA](../../QA_REPORT.md#simulasi-shift-mobile-lintas-browser--1-januari-2027).

### 31 Desember 2026 · Implementasi prioritas desain

Empat prioritas selesai dan diverifikasi. Kasir (`84830e0`) memakai panel tunai Mode Mudah melalui `pos.js` dan Blade pembayaran. Monitor (`471f6ea`) memakai endpoint ID aktif dan `monitor-arrivals.js` dengan pemulihan filter, fokus, dan rincian. Dasbor (`e2a49c8`) memprioritaskan Perlu dicek dan beranda (`526b3fe`) mempercepat akses kategori serta produk di HP. PHPUnit 162/1.472, Playwright, build, dan Pint lulus. Review terdekat dapat memakai `/pos`, `/orders/monitor`, `/dashboard`, dan `/` pada port 8008. Uji pengguna nyata masih terbuka. [Hasil QA](../../QA_REPORT.md#implementasi-prioritas-desain--31-desember-2026).

### 31 Desember 2026 · Audit prioritas desain

Basis terverifikasi `c5b565b` sudah ada di `origin/main`. Audit Playwright Chrome dengan SQLite disposable mencakup beranda dan katalog, dasbor, Monitor, serta checkout POS tunai. Usulan pertama adalah satu panel tunai untuk pelanggan umum di Mode Mudah. Berikutnya indikator pesanan masuk, ringkasan hero beranda HP, dan posisi blok Perlu dicek. Pengamatan peserta lanjut usia belum dilakukan. [Temuan dan referensi](../../QA_REPORT.md#audit-prioritas-desain--31-desember-2026).

### 31 Desember 2026 · Layout halaman akun

Commit teruji `dfec0e0`. `auth-layout.blade.php`, enam view auth, komponen feedback dan sandi, serta `app.css` memakai layout dua kolom di desktop dan form satu kolom di HP. Pesan validasi inline dikaitkan ke input dan pesan lain tetap muncul di area feedback. PHPUnit 161/1.462, 21 skenario Playwright, build, dan Pint lulus. Review dapat dibuka di `/login`, `/register`, dan `/forgot-password` pada port 8008. Safari, HP fisik, dan email provider aktif masih di luar cakupan verifikasi. [Hasil QA](../../QA_REPORT.md#layout-halaman-akun--31-desember-2026).

### 31 Desember 2026 · Audit loading storefront dan CMS

Audit Playwright dengan respons tertahan menemukan daftar produk POS kosong sementara, katalog menyimpan kartu lama dengan teks loading, dan Monitor memakai banner sambil menampilkan antrean lama. Acuan komponen dibaca di FigCraft `5614` dan `24045`. [Hasil observasi](../../QA_REPORT.md#audit-loading-storefront-dan-cms--31-desember-2026).

### 31 Desember 2026 · Skeleton, dialog, dan feedback storefront serta CMS

Commit teruji `d013a4d`. Skeleton etalase, checkout, POS, Monitor, dan tabel ditangani `resources/js/loading-skeleton.js` bersama modul tiap halaman. Blade dan CSS memuat pola dialog, bottom sheet, tampilan kosong, dan tombol coba lagi. Toast dan konfirmasi terpusat di `feedback-toast.js`, `action-confirmation.js`, dan komponen Blade terkait. PHPUnit 161/1.462, Vite, Pint, serta regresi Playwright lulus. Safari dan HP fisik masih menjadi tindak lanjut. Halaman katalog, POS, dan Monitor tersedia untuk review di port lokal 8008. [Hasil QA](../../QA_REPORT.md#skeleton-dialog-dan-feedback-storefront-serta-cms--31-desember-2026).

### 31 Desember 2026 · Uji satu shift kasir dengan Playwright

Satu sesi Mode Mudah di emulasi Pixel 7 lulus dari buka shift, jual tunai, buka struk, catat cicilan, proses pesanan, sampai tutup shift dengan selisih Rp 0. Commit `2336579` memperbaiki tombol Keranjang mengambang yang menutupi konfirmasi tutup shift di HP. Langkah berikutnya adalah indikator pesanan masuk karena pesanan dari tab pelanggan muncul pada Monitor setelah Muat ulang antrean. [Hasil QA](../../QA_REPORT.md#uji-satu-shift-kasir-dengan-playwright--31-desember-2026).

### 31 Desember 2026 · Border tombol aksi tabel CMS

Commit `39da5ee` memakai gaya outline berwarna untuk tombol aksi tabel di `app.css`, termasuk Struk dan Stok Masuk. Gaya berlaku juga pada baris DataTables yang dimuat ulang. PHPUnit, build, dan Chrome lulus. Safari dan perangkat fisik masih menjadi tindak lanjut. [Hasil QA](../../QA_REPORT.md#border-tombol-aksi-tabel-cms--31-desember-2026).

### 31 Desember 2026 · Filter Monitor Pesanan langsung

Commit `169d61a` menampilkan delapan status sebagai tombol berlabel dengan border berwarna untuk status aktif. Memilih status mengirim filter langsung. Pencarian berjalan setelah jeda 350 ms dan mempertahankan ketikan terbaru saat respons sebelumnya masih dimuat. Build, PHPUnit, dan Chrome lulus. Verifikasi Safari dan HP fisik masih menjadi tindak lanjut. [Hasil QA](../../QA_REPORT.md#filter-monitor-pesanan-langsung--31-desember-2026).

### 31 Desember 2026 · Pilihan status Monitor Pesanan

Commit `515d4f0` menampilkan kedelapan filter status Monitor sebagai pilihan radio berlabel di `orders/monitor.blade.php` dengan susunan responsif di `app.css`. Pilihan dapat digabungkan dengan pencarian dan dikirim lewat tombol Terapkan tanpa reload. Pemeriksaan Chrome, backend, dan build lulus. Safari dan HP fisik masih menjadi tindak lanjut. [Hasil QA](../../QA_REPORT.md#pilihan-status-monitor-pesanan--31-desember-2026).

### 31 Desember 2026 · Antrean Monitor Pesanan dan toast CMS

Commit `44baf06` mengganti panel detail Monitor dengan antrean dan aksi langsung per pesanan. Daftar barang, lokasi rak, catatan, alamat, peta, dan tautan pesanan atau struk tersedia lewat rincian yang dibuka dalam baris. Filter status memakai satu kontrol dengan hitungan antrean aktif. Form pembayaran dapat dibuka langsung dari pesanan siap yang menunggu pembayaran sesuai izin. Layout CMS menampilkan toast dari pesan sukses Laravel. Verifikasi PHP dan Chrome lulus. Uji pada Safari, HP fisik, dan sesi penggunaan langsung oleh staf tersedia sebagai tindak lanjut. [Hasil QA](../../QA_REPORT.md#antrean-monitor-pesanan-dan-toast-cms--31-desember-2026).

### 31 Desember 2026 · Aksi CMS tanpa reload halaman

Commit `de24da3` menambahkan navigasi dan pengiriman form CMS melalui `workspace-navigation.js`, menginisialisasi ulang kontrol di `workspace-page.js`, dan menambahkan respons redirect CMS di middleware Laravel. Monitor mempertahankan detail pesanan saat status berubah. Filter, CRUD, restok, opname, pembayaran, retur, dan pengaturan mengikuti alur yang sama. Jika hasil simpan belum bisa dipastikan, pengguna bisa memuat data terbaru sebelum melanjutkan. Izin dan validasi transaksi diperiksa server. PHPUnit dan regresi Chrome lulus. Langkah verifikasi berikutnya adalah mengulang aksi monitor dan pembayaran di Safari serta HP fisik. [Hasil QA](../../QA_REPORT.md#aksi-cms-tanpa-reload-halaman--31-desember-2026).

### 31 Desember 2026 · Dark mode Riwayat Penjualan

Commit `ac8c009` memperbarui Blade Riwayat Penjualan, toolbar DataTables, gaya tabel CMS bersama, dan regresi browser. Border terang lama diganti dengan pemisah mengikuti tema. Filter tanggal satu toolbar dengan pencarian dan keduanya dapat dipakai bersamaan. Tampilan gelap ditinjau pada desktop dan lebar 320 px. [Hasil QA](../../QA_REPORT.md#dark-mode-riwayat-penjualan--31-desember-2026).

### 30 Desember 2026 · Pemilih mode, dasbor, dan tabel CMS

Commit `dcc77c3` mengganti pemilih mode di layout, CSS, dan JS dengan menu yang mempertahankan keadaan halaman. Commit `39661b5` memperbarui `DashboardController`, Blade dasbor dan pesanan, gaya tabel CMS bersama, posisi kontrol DataTable, dan regresi desktop/mobile. Mode Lengkap menampilkan tren dari laporan penjualan dan tautan ke daftar yang memerlukan tindakan. Safari dan perangkat fisik belum diuji. [Hasil QA](../../QA_REPORT.md#pemilih-mode-dasbor-dan-tabel-cms--30-desember-2026).

### 30 Desember 2026 · Mode Mudah dan pencatatan cicilan

Commit `70f48d2` menambahkan pengubah tampilan, navigasi singkat dan pekerjaan harian di Blade/CSS/JS ruang kerja. `WorkspaceTasks` memilih tujuan berdasarkan izin. `DebtController` menambahkan pencarian nama/nomor HP, form bayar per pelanggan dan ringkasan dari ledger. `PaymentService` tetap memproses pembayaran, memeriksa saldo dan mencatat audit. Uji langsung dengan pengguna lanjut usia masih menunggu. [Hasil QA](../../QA_REPORT.md#mode-mudah-dan-pencatatan-cicilan--30-desember-2026).

### 30 Desember 2026 · Ringkasan kas saat tutup shift

Commit `a6d5d9c` menambahkan cek ringkasan kas sebelum konfirmasi di POS serta catatan pada riwayat shift. Rincian dan validasi disatukan di `ShiftService`; endpoint preview dan close ada di `PosController`. Blade, JS POS, CSS, terjemahan, dan tes CMS/HTTP diperbarui. Langkah berikutnya adalah mencoba alur di shift aktif saat kasir siap menutup shift. Safari dan perangkat fisik belum diuji. [Hasil QA](../../QA_REPORT.md#ringkasan-kas-saat-tutup-shift--30-desember-2026).

### 30 Desember 2026 · Aksi restok dan pemulihan poller Telegram

Commit `7a5805e` menambahkan filter persediaan, jalan pintas Dasbor, kolom pemasok, dan aksi Stok Masuk pada baris produk. Perubahan mencakup `InventoryController`, Blade Dasbor dan Persediaan, CSS, terjemahan, serta tes fitur dan browser CMS. Commit `e36e826` menambahkan percobaan ulang sementara pada `TelegramBot` dan perintah poller, dengan regresi di `TelegramOrderAlertsTest`. Verifikasi grup masih menunggu percobaan staf di topik yang dikonfigurasi. [Hasil QA](../../QA_REPORT.md#aksi-restok-dan-pemulihan-poller-telegram--30-desember-2026).

### 30 Desember 2026 · Pairing Admin dan polling Telegram lokal

Pesan pairing dari chat pribadi bot diterima dan satu pengirim diverifikasi. Akun itu dipasangkan ke Admin Warbun ID 1 di konfigurasi development lokal. Worker database dan poller Laravel berjalan saat diperiksa. [Hasil pemeriksaan](../../QA_REPORT.md#pairing-admin-dan-polling-telegram-lokal--30-desember-2026).

### 30 Desember 2026 · Persiapan tombol Telegram

Pemetaan `TELEGRAM_STAFF` belum tersedia, sehingga tombol aksi belum dimasukkan ke pesan dan poller belum bisa berjalan. Hanya migrasi penyimpanan draft yang dijalankan pada database MySQL development lokal. Telegram mengonfirmasi bot dan tujuan forum saat pemeriksaan sebelumnya. [Hasil pemeriksaan](../../QA_REPORT.md#persiapan-tombol-telegram--30-desember-2026).

### 30 Desember 2026 · Verifikasi konfigurasi Telegram

Commit `426e6bf` mendukung `TELEGRAM_TOKEN` sebagai alias ketika nama token utama kosong. Dua variabel token dikosongkan dalam PHPUnit agar pengujian terisolasi dari bot live. Tanda Chat ID di konfigurasi lokal dikoreksi dan Telegram mengonfirmasi grup forum serta keanggotaan bot. Aksi staf menunggu pemetaan akun dan tabel draft. [Hasil QA](../../QA_REPORT.md#verifikasi-konfigurasi-telegram--30-desember-2026).

### 30 Desember 2026 · Pencatatan Utang dan Kasir POS di Telegram

Commit teruji `c371a55`. Topik Pencatatan Utang menerima notif ledger dan mendukung utang manual serta cicilan/pelunasan. Topik Kasir POS mendukung penjualan langsung, termasuk metode utang. Perintah membuat draft 10 menit untuk dikonfirmasi oleh pembuat. Service transaksi Warbun memeriksa izin, harga, stok, pembayaran, saldo, dan shift. Perubahan mencakup konfigurasi topik, perintah dan klik Telegram, model/migrasi draft, alert ledger, README, dan tes. [Hasil QA](../../QA_REPORT.md#pencatatan-utang-dan-kasir-pos-di-telegram--30-desember-2026).

### 30 Desember 2026 · Telegram untuk pesanan online

Commit teruji `f1dccdd`. Checkout menjadwalkan ringkasan ke chat/topik setelah commit. Poller localhost dan webhook HTTPS memakai aksi pesanan yang sama, dengan pemetaan pengguna, izin staf, validasi urutan status, serta audit. Perubahan mencakup konfigurasi Telegram, job, service, endpoint webhook, perintah Artisan, README, dan tes fitur. [Hasil QA](../../QA_REPORT.md#telegram-untuk-pesanan-online--30-desember-2026).

### 29 Desember 2026 · Aktifkan utang pelanggan existing

Commit teruji `56e8c68`. `CustomerController` dan form pelanggan memungkinkan staf dengan izin tambah dan ubah pelanggan membuat akun login untuk profil existing dan mengaktifkan utang saat menyimpan. Riwayat memakai ID pelanggan yang sama, dan status kredit `blocked` atau `suspended` dipertahankan. Validator, Blade, terjemahan, dan regresi PHPUnit/Chrome mencakup alur sebelum dan setelah akun ditautkan. [Hasil QA](../../QA_REPORT.md#akun-login-dan-utang-pelanggan-existing--29-desember-2026).

### 28 Desember 2026 · Checkout POS bertahap dan pengelolaan staf

POS membuka Metode pembayaran → Pelanggan → Jenis pesanan → Konfirmasi. Utang memerlukan pelanggan yang memenuhi syarat di langkah pertama. Pilihan pelanggan dapat dicari dengan nama atau nomor HP. Pengiriman dapat dilanjutkan setelah alamat dan ongkir tersedia. Struk membuka tab baru dan POS kembali ke keranjang kosong setelah simpan berhasil. Perubahan ada di Blade POS, `pos.js`, `app.js`, CSS, terjemahan, serta tes Chrome. Menu Pengguna memakai DataTables, form staf tersendiri dan editor izin peran di Blade, controller pengguna/peran, route web, dan tes. [Hasil QA checkout POS](../../QA_REPORT.md#checkout-pos-bertahap--28-desember-2026), [hasil QA staf](../../QA_REPORT.md#pengguna-dan-akses-staf--28-desember-2026).

### 28 Desember 2026 · Posisi pencarian dan dialog pembayaran POS

Commit teruji `2af05f3` dan `84e6d3f`. `app.css` mengembalikan tata letak pencarian ke kanan atas. Blade POS serta `pos.js` membuka dialog dengan fokus di nominal, menampilkan kembalian atau sisa piutang, dan menaruh pengaturan transaksi di disclosure. Browser Chrome, PHPUnit, build dan Pint lulus. Keyboard virtual HP dan printer fisik belum diperiksa. [Hasil QA](../../QA_REPORT.md#posisi-pencarian-dan-dialog-pembayaran-pos--28-desember-2026).

### 28 Desember 2026 · Pencarian bawaan DataTables

Commit teruji `7be984a`. Partial daftar master serta Blade Pelanggan/Piutang memakai kolom bawaan DataTables di dalam panel. `cms-tables.js` mempertahankan kata kunci ketika filter diterapkan dan membaca tautan pencarian lama. Regresi Chrome, PHPUnit, build dan Pint lulus. [Hasil QA](../../QA_REPORT.md#pencarian-bawaan-datatables--28-desember-2026).

### 28 Desember 2026 · Data master dan pelanggan & piutang

Commit teruji `d0a9c85`. Lima daftar dan form data master berbagi partial Blade. Pelanggan memakai form tambah/edit, daftar, dan rincian dengan komponen yang sama. Piutang memakai ledger, ringkasan, filter jatuh tempo, dan form pembayaran yang mengikuti shift aktif. Aksi tampil sesuai izin route. CSS dan DataTables ditinjau di 390, 834, dan 1440 px. Build, Pint, PHPUnit, dan regresi Chrome lulus. Safari dan HP fisik belum diperiksa. [Hasil QA](../../QA_REPORT.md#data-master-dan-pelanggan--piutang--28-desember-2026).

### 28 Desember 2026 · Alur kasir dan stok opname

Commit teruji `a15b7cb`. POS mendapat pencarian di atas katalog, tambah langsung, ringkasan keranjang mobile dan pemulihan estimasi ongkir. Opname menampilkan pencarian dan filter, selisih langsung, pengiriman parsial dan riwayat persetujuan. Implementasi memakai Blade POS/opname, `pos.js`, `opname.js`, `app.css`, dan normalisasi input di `OperationsController`. Regresi PHP dan Chrome lulus pada SQLite terpisah. Safari dan perangkat fisik belum diperiksa. [Hasil QA](../../QA_REPORT.md#alur-kasir-dan-stok-opname--28-desember-2026).

### 28 Desember 2026 · Label jenis pesanan POS

Commit teruji `61a2e3e`. `resources/css/app.css` memakai token tema untuk kontras label aktif serta menyejajarkan radio dengan teks di dialog mobile. Regresi di `scripts/qa-final-revamp.cjs` menguji tema terang dan gelap, klik label, keyboard, dan kolom pengiriman. Build, Pint, PHPUnit dan Chrome lulus. Safari dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#label-jenis-pesanan-pos--28-desember-2026).

### 27 Desember 2026 · Perbaikan pagination dan rencana opsi produk

Perbaikan teruji `ccde5e8`. Render awal `/shop` menampilkan tautan pagination, dan Back/Forward cepat tetap memuat detail produk. File utama mencakup `CustomerFrontController.php`, Blade katalog, `store-overlays.js` dan regresi PHP/Playwright. [Bukti QA](../../QA_REPORT.md#pagination-katalog-dan-riwayat-panel-produk--27-desember-2026).

Pekerjaan opsi produk dilanjutkan pada entri di bawah. Safari dan HP fisik belum diuji untuk perbaikan pagination.

### 28 Desember 2026 · Setup demo di checkout baru

Commit teruji `e302786`. Composer, konfigurasi contoh, perintah Artisan, dan seeder menyiapkan database demo serta penyimpanan publik. Foto mengikuti manifest SKU dan dua fixture lokal. Denah sembilan rak tersedia langsung setelah seed. Setup bersih, setup ulang, mode tanpa foto, guard database existing, MySQL disposable, Chrome, dan PHPUnit 130/1.131 lulus. Windows dan Linux belum diuji. [Hasil QA](../../QA_REPORT.md#setup-demo-di-checkout-baru--28-desember-2026).

### 28 Desember 2026 · Grup menu sidebar CMS

Commit teruji `a2f221d`. Blade navigasi dan CSS CMS menampilkan enam disclosure untuk 27 tujuan serta dua tautan langsung untuk Dasbor dan POS. Grup mengikuti tujuan aktif dan hanya muncul bila pengguna berizin melihat setidaknya satu tujuan di dalamnya. PHPUnit 129/1.120, build, Pint, Chrome desktop dan emulasi mobile, serta regresi interaksi storefront dan POS lulus. Safari dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#grup-menu-sidebar-cms--28-desember-2026).

### 28 Desember 2026 · DataTables CMS

Commit teruji `25d8d0d`. Komponen Blade CMS dan modul DataTables dipakai oleh 28 tabel. Helper `CmsTable` memvalidasi pencarian dan pengurutan dari tabel server lalu merender fragmen dengan izin route yang sama. Form stok opname mempertahankan semua input saat diurutkan. PHPUnit 128/1.110, build, Pint, regresi Chrome, serta pemeriksaan baca saja di MySQL development lulus. Safari dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#datatables-untuk-seluruh-tabel-cms--28-desember-2026).

### 28 Desember 2026 · Warna hover baris tabel CMS

Commit teruji `797f759`. CSS bersama memakai token tema untuk hover baris tabel. Tabel Audit memakai aturan bersama dan skrip Playwright mencakup Riwayat Penjualan serta Audit di dua tema. Chrome 1440 dan 390 px, kontras teks, pembukaan struk dengan keyboard, build, Pint, dan PHPUnit 126/1.096 lulus. [Hasil QA](../../QA_REPORT.md#warna-hover-baris-tabel-cms--28-desember-2026).

### 28 Desember 2026 · Foto produk di port development 8080

Commit teruji `6163d67`. Disk publik Laravel menghasilkan path `/storage` untuk local dan testing. Seluruh 53 URL terverifikasi pada port 8080. Chrome memuat foto di landing, keranjang, POS, dan edit CMS. PHPUnit 126/1.096 dan Pint lulus. [Hasil QA](../../QA_REPORT.md#foto-produk-di-port-development-8080--28-desember-2026).

### 28 Desember 2026 · Foto produk di landing, keranjang, dan POS

Commit teruji `d29a5ca`. Komponen thumbnail Blade dan JavaScript dipakai landing, keranjang storefront, dan POS. Model produk menyediakan URL disk publik. Controller storefront, quote, serta katalog dan barcode POS menyediakan foto terkini sesuai cakupan masing-masing. PHPUnit 126/1.096, build, Pint, Playwright desktop dan emulasi HP 360 px, serta regresi checkout dan pembayaran POS lulus. Safari, HP dan scanner fisik belum diuji. [Hasil QA](../../QA_REPORT.md#foto-produk-di-landing-keranjang-dan-pos--28-desember-2026).

### 28 Desember 2026 · Foto produk dan watermark katalog

Commit teruji `ba27545`. Partial kartu dan CSS katalog menampilkan watermark pada foto produk. Blade detail serta edit produk menampilkan preview CMS. `public/storage` tertaut ke disk publik checkout aktif dan 53 foto sudah disimpan di database development lokal. Manifest sumber per SKU ada di `storage/app/private/product-image-sources.json` dan disimpan di luar Git. Semua URL foto, Chrome desktop dan emulasi mobile 360 px, PHPUnit 124/1.077, build, dan Pint lulus. Safari dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#foto-produk-dan-watermark-katalog--28-desember-2026).

### 28 Desember 2026 · Tema pagination katalog

Commit teruji `a7a1262`. Template pagination katalog dipakai oleh respons Blade dan filter AJAX, dengan warna dari tema Warbun dan label ID/EN. PHPUnit 123/1.070, build, Pint, serta regresi Chrome lulus. Uji pada server development mencakup lebar 360 dan 1440 px, tema berlawanan dengan preferensi sistem, kontrol keyboard, dan navigasi tanpa JavaScript. Safari dan HP fisik belum diuji. [Hasil QA](../../QA_REPORT.md#tema-pagination-katalog--28-desember-2026).

### 28 Desember 2026 · Cetak struk di tab baru

Commit teruji `c0aa0df`. `pos.js`, `receipt.js`, dan Blade POS menangani tab terpisah untuk cetak otomatis dan cetak dari preview. Jika browser memblokir tab, POS menampilkan tautan struk untuk transaksi yang sudah berhasil. PHPUnit 123/1.065, build, Pint, serta Playwright dengan fixture SQLite disposable lulus. Cetak manual juga diuji melalui riwayat POS di server LAN. Printer fisik belum diuji. [Hasil QA](../../QA_REPORT.md#cetak-struk-di-tab-baru--28-desember-2026).

### 28 Desember 2026 · Validasi pembayaran POS

Commit teruji `41f69e9`. Perubahan di `SaleService`, JavaScript POS, Blade dialog pembayaran, CSS, dan terjemahan ID. Server membedakan kekurangan pembayaran, syarat pelanggan kredit, uang muka penuh, dan total nol. POS menampilkan total serta kekurangan nominal sebelum kasir mengirim transaksi. PHPUnit 123/1.065, build, Pint, Chrome desktop dan mobile 390 px lulus. Dialog terbaru diperiksa di server LAN. Transaksi uji dijalankan di SQLite disposable. [Hasil QA](../../QA_REPORT.md#validasi-pembayaran-pos--28-desember-2026).

### 27 Desember 2026 · Opsi produk dan varian stok

Commit teruji `4bdc023`. Perubahan melewati editor Blade produk, layanan validasi dan penilaian harga, dialog, keranjang, checkout, snapshot baris order, monitor, retur, serta laporan. Migrasi MySQL aditif diterapkan pada database development setelah backup. PHPUnit 122/1.049, build, Pint, Chrome light/dark dengan alur lengkap, serta uji migrasi dan stok terakhir pada schema MySQL disposable lulus. Safari dan perangkat fisik belum diuji. Lihat [tasklist fitur](08-PRODUCT-OPTIONS.md) dan [hasil QA](../../QA_REPORT.md#opsi-produk-dari-cms-sampai-laporan--27-desember-2026).

### 27 Desember 2026 · POS HTTP LAN dan Etalase kosong

Commit teruji `d436752`. `pos.js` memakai pembuat ID permintaan yang bekerja di HTTP LAN. Tampilan Etalase tanpa rak membuka penataan produk secara otomatis. Data development berisi 52 produk yang dapat dijual dan belum memiliki rak atau lokasi produk. Tes browser POS dan regresi Etalase lulus. Periksa penempatan berdasarkan denah fisik toko. [Hasil QA](../../QA_REPORT.md#pos-melalui-http-lan-dan-etalase-kosong--27-desember-2026).

### 27 Desember 2026 · Panel pemesanan produk

Commit implementasi teruji `ba62cfb`. Katalog memiliki deretan kategori, layout daftar default di HP, dan panel produk dinamis dengan jumlah, subtotal, serta konfirmasi kembali ke katalog. Tautan `/shop?product=ID#add-menu` dan riwayat browser dapat membuka ulang panel. Perubahan berada pada controller storefront, Blade katalog dan dialog, `catalog.js`, `store-overlays.js`, `cart.js`, CSS, lokalisasi, dan regresi browser. [Hasil verifikasi](../../QA_REPORT.md#katalog-dengan-panel-pemesanan-produk--27-desember-2026). Review dapat membuka katalog dari HP di jaringan LAN. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Mode gelap di menu akun

Commit implementasi teruji `3976c18`. Storefront dan autentikasi menampilkan toggle Mode gelap bersama pilihan bahasa di menu ikon akun. Komponen `account-menu.blade.php`, `theme-toggle.blade.php`, CSS, dan regresi Playwright mencakup posisi baru serta status tema. [Hasil pemeriksaan](../../QA_REPORT.md#toggle-mode-gelap-di-menu-akun--27-desember-2026). Review berikutnya dapat membuka menu akun di HP pada server LAN. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Ilustrasi warung dan navbar bersama

Commit implementasi teruji `2d09e68`. Landing memakai ilustrasi yang sama dengan autentikasi dan gerak masuk CSS yang mengikuti reduced motion. Navbar storefront dan autentikasi berasal dari `components/store-header.blade.php`. Login, daftar, profil dan keluar tersedia sesuai sesi lewat ikon akun. Perubahan lain ada di Blade landing, layout customer dan auth, komponen ilustrasi dan akun, CSS serta tes regresi browser. [Hasil verifikasi](../../QA_REPORT.md#ilustrasi-warung-dan-navbar-bersama--27-desember-2026). Landing dan login dapat ditinjau di server LAN pada HP fisik. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Navbar atas di HP

Commit implementasi teruji `4620850`. Navbar atas toko menampilkan Masuk bagi pengunjung atau ikon akun bagi pelanggan yang sudah login pada lebar hingga 767 px. Perubahan di `resources/views/components/account-menu.blade.php`, `resources/css/app.css`, dan regresi `scripts/qa-final-revamp.cjs`. [Hasil verifikasi](../../QA_REPORT.md#navbar-atas-storefront-di-hp--27-desember-2026). Landing dapat ditinjau lewat server LAN dari HP. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Katalog interaktif

Commit implementasi teruji `44f957f`. Katalog menampilkan pencarian debounce 350 ms, kategori dan pagination tanpa reload, state kesalahan dan aksi coba lagi. Kartu menampilkan stepper untuk barang yang sudah masuk keranjang. Perubahan ada di `CustomerFrontController`, Blade `customer/shop` dan partial kartu, `catalog.js`, `cart.js`, CSS, terjemahan ID, serta regresi browser di `scripts/qa-final-revamp.cjs`. [Hasil verifikasi](../../QA_REPORT.md#katalog-interaktif-dan-kontrol-jumlah--27-desember-2026). Review dapat membuka `/shop` di server LAN. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Feedback keranjang storefront

Commit implementasi teruji `7e3f48d`. Perbaikan di `resources/js/cart.js`, `store-overlays.js`, `checkout.js`, CSS, Blade storefront dan terjemahan ID. Toast, badge, jumlah per produk, penanganan batas stok, dialog HP, serta dukungan HTTP lokal diuji dengan Chrome dan fixture SQLite. [Hasil dan cakupan](../../QA_REPORT.md#feedback-dan-sinkronisasi-keranjang--27-desember-2026). Server LAN tetap aktif untuk review HP fisik. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Ikon dan animasi landing

Commit implementasi teruji `b8dc2a6`. Landing memakai ikon Warbun dengan palet netral dan aksen burgundy atau rose sesuai tema. Animasi masuk diputar sekali dan mengikuti preferensi reduced motion. Perubahan ada di `resources/views/landing.blade.php`, `resources/css/app.css`, dan `scripts/qa-final-revamp.cjs`. Dua WebP hero lama tersedia di riwayat Git. [Hasil verifikasi](../../QA_REPORT.md#ikon-dan-animasi-landing--27-desember-2026). Review berikutnya dapat membuka landing di server LAN yang masih aktif. Safari dan HP fisik belum diuji.

### 27 Desember 2026 · Etalase landing

Commit implementasi teruji `5bb0f15`. Pencarian produk, pintasan kategori, foto hero dan etalase interaktif ditambahkan pada `resources/views/landing.blade.php` dan `resources/css/app.css`. Dua aset WebP berada di `public/images/`. Kasus regresi pencarian, kategori, pemilih jumlah dan fokus keyboard ada di `scripts/qa-final-revamp.cjs`. [Hasil verifikasi dan asal visual](../../QA_REPORT.md#etalase-landing-warbun--27-desember-2026). Review dapat dilanjutkan di landing server LAN yang aktif dari perangkat fisik. Safari dan HP fisik belum diuji.

### 27 Desember 2026 — penyegaran storefront dan login

Commit implementasi teruji `404f3a4` pada `main`. Perubahan meliputi palet storefront/auth, navbar dan landing, layout auth, ilustrasi bersama, pemilih bahasa dan pemeriksaan Playwright. File terkait berada di `resources/css/app.css`, `resources/js/app.js`, Blade landing/customer/auth, `lang/id.json` dan `scripts/qa-final-revamp.cjs`. [Temuan dan verifikasi](../../QA_REPORT.md#revisi-storefront-dan-login--27-desember-2026). Review berikutnya dapat membuka `/`, `/shop` dan `/login` dari HP yang tersambung ke jaringan lokal Mac. Safari dan HP fisik belum diverifikasi.

### 26 Desember 2026 — audit UI storefront dan admin

Audit pada `main`, basis `528af9d`. Perbaikan katalog, landing, shell customer/CMS, filter dan aksi produk admin, serta regresi Playwright ada di Blade, `resources/css/app.css`, `resources/js/app.js`, `lang/id.json`, dan `scripts/qa-final-revamp.cjs`. Build, Pint, PHPUnit 117/962 dan tes interaksi browser lulus pada SQLite terisolasi. [Cakupan, temuan dan hasil audit](../../QA_REPORT.md#audit-ui-storefront-dan-admin--26-desember-2026). Langkah berikut yang aman untuk review adalah membuka `/shop` dan `/products` di server development dengan hasil build terbaru. Browser fisik dan route di luar matriks terarah belum diuji ulang. Perubahan pengguna pada `.DS_Store` tetap di luar pekerjaan audit.

### 1 November 2026 — P00

Branch implementasi dibuat;141 routes/103 views sesuai inventory. Fixture browser SQLite sementara, bukan DB pengguna. Dua screenshot terkurasi disimpan di `qa/p00/`. `.DS_Store` tidak disentuh. Lanjut P01; UI final belum diimplementasikan.

### P01 — first foundation slice

Added canonical light color/font/spacing/radius variables and replaced generic primary/secondary Blade button styling with Warbun controls (44px target, teal focus, disabled state). Build PASS; auth/profile9 tests29 assertions PASS. Browser profile reviewed at390px; full theme/overlay/responsive suite remains pending. Next: consolidate remaining shared controls, implement theme and overlay foundation.

### P01 — theme foundation

Added pre-paint system/stored theme selection and persistent toggle in customer/CMS/auth shells; shared dark surfaces and control styles. Build PASS; backend113/929 PASS. Browser checked system-dark/manual-light persistence and390/834/1440px auth overflow; reviewed dark auth/store screenshots and fixed auth banner contrast, catalog filter surface and mobile wordmark wrapping. Full all-page dark audit and overlay foundation remain pending; P01 remains IN PROGRESS.

### P01 — native modal and state surfaces

Replaced legacy custom focus trap with native dialog using existing Alpine open/close events. Initial browser check FAILED to open destructive-confirmation; follow-up fix and retest required. Profile5 tests21 assertions PASS; build PASS. Added reduced-motion handling and dark status surfaces. All-page component/theme audit still pending.

### Modal regression correction

Native-modal browser opening check failed. Restored the previously working Alpine component rather than retaining an unverified migration. Commit10cee0c must not be treated as verified modal completion. Build and profile tests passed but did not establish pointer interaction. Native/shared overlay implementation remains TODO; investigate trusted click versus programmatic dispatch before marking P01 complete. P02–P11 remain TODO.

### 2 November 2026 — P01–P11 completion

Implemented final storefront, overlays, history/receipts, financial quotes/policies, CMS shared adaptations, POS/monitor and persistent shelf editor. Corrected defects identified by visual and functional tests. Native design unchanged. Evidence is curated under `qa/final/`; bulk screenshots remain local. See FINAL-QA.md for the actual tested scope and manual operational limits. Earlier entries above describe intermediate states and are superseded by this completion entry.
