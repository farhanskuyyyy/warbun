# Riset Pasar UMKM Indonesia & PRD v2 — Warbun

Tanggal: 1 Desember 2026  
Referensi produk eksisting: [PRD.md](../PRD.md), [ARCHITECTURE.md](../ARCHITECTURE.md), [FINAL-QA.md](implementation/qa/FINAL-QA.md)

---

## 1. Riset Kompetitor POS & Toko Online UMKM Indonesia

Pasar aplikasi kasir (*Point of Sale*) dan digitalisasi warung/UMKM di Indonesia didominasi oleh model SaaS berlangganan per outlet/tahun dengan integrasi QRIS, toko online, dan pencatatan keuangan/kasbon. Ringkasan komparasi berdasarkan informasi publik resmi penyedia per penelusuran web 1 Desember 2026:

| Platform & URL Resmi | Model Harga (Publik) | Kekuatan Utama | Celah / Keterbatasan untuk Warung |
| --- | --- | --- | --- |
| **Majoo** ([majoo.id](https://majoo.id)) | Langganan per outlet: Lite (gratis terbatas / ±Rp50rb/bln), Starter ±Rp249rb/bln, Advance ±Rp499rb/bln, Prime ±Rp999rb/bln. | Sangat lengkap: kasir, stok multi-satuan/HPP, absensi & payroll karyawan, akuntansi penuh, webstore & integrasi marketplace, QRIS/EDC. | Biaya berlangganan per outlet tinggi bagi warung mikro; kompleksitas fitur ERP/HR sering berlebihan untuk toko kelontong harian. |
| **Moka POS** ([mokapos.com](https://www.mokapos.com)) | Mulai ±Rp299rb/outlet/bln (paket lebih tinggi Rp499rb–799rb+/bln). | Ekosistem GoTo yang stabil, kuat di F&B/kafe (manajemen meja, *split bill*, CRM/loyalitas, GoPay/QRIS), analitik multi-outlet. | Fokus F&B dan ritel menengah-atas; biaya tetap bulanan cukup berat; tidak dirancang khusus untuk manajemen kasbon/utang tetangga yang ketat. |
| **Kasir Pintar** ([kasirpintar.co.id](https://kasirpintar.co.id)) | Free (batas item/user, watermark struk); Pro ±Rp55,5rb/bln (atau ±Rp666rb/thn); plugin lanjutan berbayar terpisah. | Populer di warung Android, mode offline + sinkronisasi cloud, scan barcode kamera HP, stok hingga 10.000+ item (Pro), PPOB. | Fitur lanjutan terpecah dalam banyak plugin berbayar; tampilan & alur toko online tidak terintegrasi erat dengan penataan rak fisik. |
| **Qasir** ([qasir.id](https://www.qasir.id)) | Versi gratis dasar; Qasir Pro ±Rp699rb/thn; Pro Plus ±Rp1.199rb/thn. | Sangat ringan untuk warung/kedai di HP/tablet, cetak struk Bluetooth, mode offline andal, scan kamera, QRIS, catat kasbon. | Manajemen piutang/kasbon tidak memakai alokasi FIFO & limit kredit seketat ledger akuntansi; kontrol backoffice web kurang fleksibel untuk kustomisasi toko. |
| **Olsera** ([olsera.com](https://www.olsera.com)) | Tahunan per outlet: Basic ±Rp1,288jt/thn, Premium ±Rp1,988jt/thn, Pro ±Rp2,688jt/thn. | Multi-platform (Android/iOS/Windows), omnichannel (toko fisik + webstore + marketplace), mode offline, absensi wajah, transfer stok cabang. | Biaya tahunan cukup tinggi untuk warung tunggal; penguncian ekosistem berbayar untuk modul tambahan. |
| **BukuWarung** ([bukuwarung.com](https://bukuwarung.com)) | Pembukuan gratis; opsi BukuWarung Plus (±Rp90rb dengan benefit) + monetisasi PPOB/kulakan/agen. | Sangat kuat di adopsi warung tradisional: buku utang-piutang (kasbon) + pengingat tagihan WhatsApp, mode kasir sederhana, kulakan grosir, QRIS & transfer bank berlisensi BI. | Bukan sistem ritel menyeluruh (tidak ada manajemen shift kasir, stok opname ketat, retur parsial berbasis struk, atau tata letak rak toko). |

*Catatan riset*: Data harga dan fitur di atas bersumber dari halaman publik masing-masing penyedia (`majoo.id`, `mokapos.com`, `kasirpintar.co.id`, `qasir.id`, `olsera.com`, `bukuwarung.com`, serta dokumentasi resmi `docs.midtrans.com` dan `developers.xendit.co`). Tarif komersial aktual dapat berubah sesuai promo atau negosiasi kontrak saat aktivasi.

### Benchmark Biaya Payment Gateway QRIS Indonesia
Berdasarkan dokumentasi dan panduan biaya publik **Midtrans** ([docs.midtrans.com](https://docs.midtrans.com)) dan **Xendit** ([developers.xendit.co](https://developers.xendit.co)):
- **MDR QRIS Standar Bank Indonesia (reguler)**: **0,7%** per transaksi berhasil.
- **Midtrans**: QRIS **0,7%** (inklusif PPN), tanpa biaya tetap per transaksi QRIS, verifikasi webhook menggunakan SHA-512 (`order_id + status_code + gross_amount + ServerKey`) pada Snap/Legacy Core API atau *asymmetric SHA256withRSA* pada standar BI-SNAP.
- **Xendit**: QRIS **0,7%** + biaya pemrosesan tetap (*processing fee*) **Rp4.000** per transaksi (sangat memengaruhi margin transaksi kecil warung jika tidak diperhitungkan), verifikasi webhook melalui header `x-callback-token`.

---

## 2. Diferensiasi & Posisi Warbun

Dibandingkan kompetitor SaaS di atas, Warbun memiliki posisi unik untuk **warung modern, minimarket independen, dan toko kelontong naik kelas**:

1. **Kepemilikan Penuh & Tanpa Biaya Langganan SaaS Per-Outlet**: Warbun bersifat *self-hosted* (PHP/Laravel + MySQL), sehingga toko tidak membayar biaya berulang per kasir/per bulan dan memiliki kontrol penuh atas data pelanggan serta riwayat transaksi.
2. **Identitas UX Khas (*Soft Neobrutalism*) yang Cepat & Aksesibel**: Berbeda dari tampilan kasir generik yang padat dan kaku, Warbun memiliki sistem desain konsisten (`burgundy/teal`, tipografi Georgia + system UI, mode terang/gelap, dwi-bahasa ID/EN, navigasi ramah layar 320px–1440px).
3. **Operasional Hybrid Terpadu dalam Satu Transaksi**:
   - **Storefront Pelanggan + Buku Alamat + Pin Peta**: pelanggan memesan online (pickup/delivery), menghitung ongkir berbasis radius, dan melacak riwayat pesanan serta pesan-ulang (*reorder*).
   - **POS Kasir Lengkap**: dukungan scanner keyboard maupun kamera HP (`@zxing`), cetak struk 58/80mm, shift kasir dengan perhitungan kas aktual & selisih (*variance*), serta pengiriman langsung dari kasir (*POS delivery*).
   - **Tata Letak Rak Visual (16×12 Grid)**: fitur yang jarang dimiliki POS UMKM — membantu kasir/picker menemukan lokasi rak produk saat menyiapkan pesanan online.
   - **Buku Kasbon/Piutang Berstandar Akuntansi**: bukan sekadar catatan utang lepas seperti buku tulis digital, melainkan terhubung ke akun pelanggan terverifikasi, limit kredit, alokasi pembayaran FIFO per jatuh tempo, retur parsial yang membalik utang terlebih dahulu, serta laporan *aging* piutang.

---

## 3. Gap Produk Saat Ini & Rencana PRD v2

Meskipun inti operasional sudah berjalan baik, agar Warbun mampu bersaing langsung di lapangan dengan Majoo/Qasir/Kasir Pintar/BukuWarung, berikut 6 area pengembangan utama pada **PRD v2**:

1. **Adapter Payment Gateway Live (QRIS Dinamis & E-Wallet)**: Mengubah kontrak `signed-webhook` menjadi integrasi nyata (prioritas utama: **Midtrans** karena bebas biaya tetap Rp4.000 pada QRIS nominal kecil khas warung, dengan arsitektur adapter yang tetap memungkinkan **Xendit**).
2. **Kebijakan Ongkir & Radius Konfigurabel**: Mengeluarkan angka `<5km / 5–20km / >=20km` dan `Rp10.000` dari kode keras `CheckoutPolicy` ke pengaturan toko (`store_settings`), termasuk dukungan tarif bertingkat dan batas jarak maksimum.
3. **Notifikasi & Struk WhatsApp + Dukungan Thermal ESC/POS**: Kebiasaan UMKM Indonesia sangat bergantung pada WhatsApp untuk konfirmasi pesanan, kirim struk digital, dan tagihan kasbon, serta printer thermal Bluetooth di kasir.
4. **Peringatan Stok Menipis Proaktif & Purchase Order (PO) Supplier**: Mengaktifkan tabel `suppliers` yang sudah ada agar menjadi alur kulakan/penerimaan barang resmi (PO -> Goods Receipt -> `StockService`), bukan hanya input manual.
5. **Ketahanan Offline/PWA & Kecepatan Pencarian POS**: Menambah kapabilitas PWA (*installable*, caching katalog, antrean draft transaksi saat internet terputus sementara di kasir) serta optimasi dropdown customer POS yang saat ini memuat seluruh database pelanggan.
6. **Evaluasi Kesiapan Multi-Outlet**: Menilai batas arsitektur single-store (`shelf_layouts id=1`, `store_settings`, `current_stock` di `products`) dan menyiapkan strategi migrasi bila warung membuka cabang kedua.

---

## 4. Goals & Non-Goals PRD v2

### Goals
- Mengaktifkan pembayaran QRIS dinamis otomatis (tanpa verifikasi manual kasir) untuk pesanan online dengan rekonsiliasi webhook yang aman dan idempoten.
- Memberikan kendali penuh kepada pemilik toko atas zona radius pengiriman dan tarif ongkir tanpa mengubah kode aplikasi.
- Mempercepat komunikasi toko–pelanggan lewat template pesan WhatsApp siap kirim (struk, status pesanan, pengingat jatuh tempo kasbon) serta kemudahan cetak thermal.
- Menutup siklus hidup inventaris dari hulu ke hilir melalui alur kulakan/PO ke supplier dan alert stok menipis.
- Memastikan seluruh pembaruan berjalan stabil di deployment VPS Docker (`deploy/`) tanpa regresi integritas data.

### Non-Goals (Di luar ruang lingkup PRD v2)
- Tidak membangun ulang aplikasi menjadi SPA (React/Vue) atau aplikasi native Android/iOS terpisah; stack tetap Laravel + Blade + Alpine.js + Tailwind.
- Tidak menerapkan akuntansi jurnal ganda penuh (*double-entry general ledger*, neraca, pajak PPN/PPh kompleks) pada fase ini.
- Tidak mengintegrasikan sinkronisasi marketplace eksternal (Shopee/Tokopedia/TikTok Shop) atau layanan PPOB (pulsa/token listrik).
- Tidak langsung melakukan migrasi skema multi-outlet penuh sebelum ada kebutuhan bisnis tervalidasi (hanya menyusun *Architecture Decision Record* / kesiapan desain).

---

## 5. Functional Requirements & Acceptance Criteria

### FR-01: Live Payment Gateway Adapter (Midtrans QRIS / Snap & Xendit-ready)
- **Deskripsi**: Mengganti ketergantungan tunggal pada `SignedWebhookGateway` dengan *Gateway Driver Factory* yang mendukung `manual`, `signed-webhook` (untuk QA/kontrak), `midtrans`, dan siap diperluas ke `xendit`.
- **Acceptance Criteria**:
  1. `App\Payments\PaymentGateway` mendefinisikan metode terstandar untuk pembuatan sesi/QR pembayaran (`createCharge(Order $order, Payment $payment, array $options): array`), verifikasi webhook (`verifiedPayload(Request $request): array`), dan pengecekan status (`fetchStatus(Payment $payment): ?array`).
  2. Ketika `PAYMENT_GATEWAY=midtrans` (sandbox/production), opsi pembayaran online/QRIS tampil aktif di accordion `resources/views/customer/cart.blade.php` dan halaman `order-success.blade.php` menampilkan QR code dinamis / tombol bayar beserta waktu kedaluwarsa (`expires_at`).
  3. Webhook dari gateway memverifikasi signature kriptografis (`SHA-512` untuk Midtrans), memvalidasi kecocokan `Money::cents($amount)` dan `payment_number`/`order_number`, mengabaikan replay identik secara aman (HTTP 200), dan menolak perubahan status setelah payment finalized (HTTP 409).
  4. Order pending yang melewati `expires_at` otomatis dibatalkan oleh command terjadwal (`orders:expire-unpaid`), status payment menjadi `expired`/`cancelled`, dan stok yang direservasi dikembalikan melalui `StockService`.

### FR-02: Kebijakan Radius & Ongkir Dinamis Konfigurabel
- **Deskripsi**: Memindahkan aturan radius pengiriman dan tarif ongkir dari konstanta di `CheckoutPolicy::shippingForDistance()` ke `store_settings` dan halaman `Settings`.
- **Acceptance Criteria**:
  1. Halaman Settings (`management/settings.blade.php`) menyediakan konfigurasi: `radius_free_km` (default `5`), `radius_max_km` (default `20`), `radius_tier_fee` atau daftar tier JSON (`[{"max_km":5,"fee":"0"},{"max_km":20,"fee":"10000"}]`), serta `radius_fallback_mode` (tolak jika tanpa pin koordinat).
  2. `CheckoutPolicy::calculate()` dan `fingerprint()` menyertakan konfigurasi tier dalam `policy_version` hash, sehingga perubahan tarif di Settings langsung menggagalkan quote lama dengan pesan validasi yang jelas.
  3. Default setelah migrasi/upgrade mempertahankan perilaku saat ini (`<5km` gratis, `5–<20km` `Rp10.000`, `>=20km` ditolak) agar tidak merusak toko existing.

### FR-03: Struk Digital WhatsApp, Pengingat Kasbon & Thermal Printing
- **Deskripsi**: Memudahkan kasir/admin mengirim ringkasan transaksi, link pelacakan pesanan, dan pengingat utang lewat WhatsApp (`wa.me` deep-link sebagai fase awal tanpa biaya API, dengan arsitektur siap webhook WA Gateway pihak ketiga), serta peningkatan pengalaman cetak thermal 58/80mm.
- **Acceptance Criteria**:
  1. Halaman `pos/receipt.blade.php`, `orders/show.blade.php`, dan `debt/index.blade.php` memiliki tombol **"Kirim WhatsApp"** yang menyusun pesan terformat rapi (nama toko, nomor referensi, daftar item, total, sisa kasbon & tanggal jatuh tempo) menuju nomor telepon pelanggan terformat `+62`/`62`.
  2. Nomor telepon kosong atau tidak valid menonaktifkan tombol/memberi pesan jelas tanpa error JS.
  3. Struk 58/80mm mendukung konfigurasi header/footer toko (`store_contact`, alamat singkat toko) dari `store_settings` dan menjaga kompatibilitas browser print + Web Bluetooth ESC/POS opsional (jika perangkat mendukung, dengan fallback ke `window.print()`).

### FR-04: Peringatan Stok Menipis & Purchase Order (PO) Supplier
- **Deskripsi**: Menghubungkan `Supplier` dan `minimum_stock` pada `Product` ke modul pengadaan barang terstruktur sehingga penambahan stok dari kulakan terekam rapi beserta HPP (`cost_price`) dan nomor faktur supplier.
- **Acceptance Criteria**:
  1. Tersedia menu/halaman **Purchase Orders** (`/purchases`) dengan alur status `draft -> ordered -> received -> cancelled` yang dilindungi permission baru (`purchases.view`, `purchases.create`, `purchases.receive`).
  2. Saat PO berstatus `received`, sistem otomatis menjalankan `StockService::change()` dalam `DB::transaction` dengan `source_type = 'purchase'`, `unit_cost` aktual, memperbarui opsi `cost_price` bila dikonfigurasi, dan mencatat `AuditLog`.
  3. Dashboard dan halaman Inventory menampilkan daftar produk dengan `current_stock <= minimum_stock` yang bisa langsung difilter atau dijadikan draf PO ke supplier terkait dalam satu klik.

### FR-05: Ketahanan PWA/Offline Dasar & Optimasi UX Kasir POS
- **Deskripsi**: Mengoptimalkan POS untuk toko dengan banyak pelanggan/produk serta menyediakan fondasi PWA agar aplikasi dapat dipasang (*Add to Home Screen*) dan tahan terhadap putus koneksi singkat.
- **Acceptance Criteria**:
  1. `PosController::index()` tidak lagi men-dump seluruh baris `Customer` ke HTML JSON; pemilihan pelanggan menggunakan endpoint pencarian ringan (`GET /pos/customers/search?q=...`) atau lazy-load dengan tetap mempertahankan kompatibilitas alur tambah pelanggan baru & cek limit kredit.
  2. Tersedia `manifest.webmanifest` dan Service Worker dasar untuk aset statis Vite + shell offline fallback yang informatif (tanpa pernah memalsukan transaksi berhasil di sisi klien saat offline).
  3. `sale_items` menyimpan kolom `product_name` snapshot saat checkout POS (selaras dengan `order_items.product_name`), dan `orders/monitor.blade.php` memprioritaskan `$item->product_name ?? $item->product?->name`.

### FR-06: Evaluasi Kesiapan Multi-Outlet (Fase Arsitektur)
- **Deskripsi**: Kajian teknis untuk memastikan jika bisnis berkembang menjadi 2+ cabang, aplikasi memiliki jalur migrasi yang bersih.
- **Acceptance Criteria**:
  1. Tersedia dokumen *Architecture Decision Record* (ADR) yang memetakan tabel mana yang harus memiliki `outlet_id` (`cashier_shifts`, `sales`, `orders`, `inventory_transactions`, `shelf_layouts`, `shelves`, stok per outlet `outlet_product_stocks`), versus tabel global (`users`, `products`, `categories`, `customers`, `debt_accounts`).
  2. Belum ada perubahan skema breaking pada database produksi tunggal sebelum fitur multi-outlet disetujui sebagai proyek terpisah.

---

## 6. Business & Data Invariants yang Wajib Dipertahankan

Seluruh pengembangan PRD v2 **dilarang melanggar** invarian berikut (sesuai `AGENTS.md` dan `ARCHITECTURE.md`):

1. **Zero Float Arithmetic untuk Uang**: Semua kalkulasi harga, diskon, ongkir, fee gateway, kembalian, piutang, dan retur wajib memakai `App\Support\Money` (integer minor-unit) dan disimpan sebagai `decimal(15,2)`.
2. **Server-Authoritative Pricing, Stock, Fees & Authorization**: Harga, stok, diskon, ongkir, fee layanan, dan kelayakan kredit selalu dihitung ulang dan divalidasi di dalam `DB::transaction` pada server. Frontend quote/total hanya pratinjau.
3. **Lock Ordering & Idempotency**: Pertahankan urutan penguncian (`User -> Customer -> Source/Shift -> Product sorted by ID`) dan kolom unik `request_key` pada transaksi POS, Order, Payment, dan Refund.
4. **Order State != Payment State**: Status pemenuhan pesanan (`pending -> confirmed -> preparing -> ready -> completed`) terpisah dari `payment_status` (`pending | partial | paid | failed | refunded`). Halaman sukses di browser tidak pernah boleh menandai pembayaran lunas; hanya aksi staf terotorisasi atau webhook terverifikasi kriptografis yang berhak mengonfirmasi pembayaran.
5. **Immutable Ledger & Snapshot Historis**: `inventory_transactions`, `debt_transactions`, `audit_logs`, `checkout_snapshot`, serta `product_name` pada item transaksi bersifat historis. Perubahan harga, penghapusan alamat, atau pengarsipan produk tidak boleh mengubah angka atau nama pada struk lama.
6. **Additive Schema & Safe Rollback**: Setiap migrasi baru harus bersifat *additive* dan diuji pada salinan database sebelum diterapkan ke MySQL operasional. Jangan pernah menggunakan `migrate:fresh` pada data toko yang berjalan.
