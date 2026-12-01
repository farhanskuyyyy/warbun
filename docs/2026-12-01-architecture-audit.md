# Audit Arsitektur & Operasional Warbun

Tanggal audit: 1 Desember 2026  
Repositori: `/Users/farhanarfianto/Projects/kreasifarhan/standard/projects/warbun`  
Commit terverifikasi: `479d242` (`main`)

---

## 1. Ringkasan Eksekutif

Warbun adalah aplikasi manajemen toko ritel kecil/warung berbasis **Laravel 13 (`^13.17`)**, **PHP `^8.3`**, **Blade + Alpine.js + Tailwind CSS + Vite**, **Spatie Laravel Permission (`^8.3`)**, dan **MySQL** sebagai database utama. Implementasi antarmuka final (fase P00–P11 dari `design/figcraft/soft-neobrutalism/final.figcraft`) telah selesai pada 2 November 2026 (`2efb680`), tergabung penuh ke branch `main`, dan dilanjutkan dengan penambahan konfigurasi runtime container PHP-FPM untuk VPS (`479d242`).

Secara fundamental, fondasi transaksional Warbun sudah **kuat dan disiplin**: pemisahan controller vs service, penggunaan integer minor-unit (`App\Support\Money`), penguncian baris (`lockForUpdate()`) dengan urutan deterministik, idempotency `request_key`, pemisahan status `Order` vs `Payment`, serta pencatatan `AuditLog` dalam transaksi yang sama.

Namun, audit kode dan operasional menemukan **sejumlah celah konkret** yang perlu diselesaikan sebelum operasional produksi penuh di VPS:
1. **Bug laporan inventaris (`ReportController::inventory`)**: `Sale::class` dipakai tanpa `use App\Models\Sale;`, sehingga pengurangan retur penjualan POS pada `net_quantity` tidak pernah cocok.
2. **Gateway pembayaran belum live**: kontrak `App\Payments\PaymentGateway` baru mendukung verifikasi webhook (`signed-webhook`), belum memiliki pembuatan sesi/QR dinamis atau sinkronisasi provider nyata (Midtrans/Xendit), dan UI checkout (`cart.blade.php`) tidak menampilkan radio accordion untuk metode `online`.
3. **Kesiapan runtime VPS/Docker (`deploy/`)**: symlink `public/storage` di repo lokal mengarah ke path absolut mesin pengembang lama, batas upload PHP default (`2M`) beririsan ketat dengan validasi upload (`max:2048` KB), serta belum ada orkestrasi queue worker (`QUEUE_CONNECTION=database`), scheduler untuk order kedaluwarsa, maupun CI pipeline.
4. **Cakupan uji konkurensi MySQL**: pengujian PHPUnit default (`117 tests / 962 assertions PASS`) berjalan di SQLite `:memory:` yang tidak menguji `SELECT ... FOR UPDATE` dan deadlock MySQL secara nyata; skrip MySQL terpisah (`scripts/qa-concurrency.php`) hanya menguji satu skenario stok terakhir POS.

---

## 2. Peta Arsitektur Saat Ini

### 2.1 Stack & Dependensi Terverifikasi
Berdasarkan `composer.json` dan `package.json`:
- **Backend**: PHP `^8.3`, `laravel/framework: ^13.17`, `spatie/laravel-permission: ^8.3`, `barryvdh/laravel-dompdf: ^3.1`, `intervention/image: ^4.3`.
- **Frontend**: Server-rendered Blade (`resources/views/`), `alpinejs: ^3.4.2`, `tailwindcss: ^3.1.0` + `@tailwindcss/vite: ^4.0.0`, `vite: ^8.0.0`.
- **Perangkat & Peta**: `@zxing/browser: 0.1.5` & `@zxing/library: 0.21.3` (pemindai barcode kamera), `leaflet: 1.9.4` (peta alamat & titik pengiriman via OSM tile di `config/maps.php`).
- **Kualitas & Testing**: `phpunit/phpunit: ^12.5.12`, `laravel/pint: ^1.27`, skrip QA browser Playwright (`scripts/qa-*.cjs`), dan skrip QA database (`scripts/qa-concurrency.php`, `scripts/qa-migration.php`).

### 2.2 Lapisan Aplikasi

| Lapisan | Lokasi Utama | Tanggung Jawab |
| --- | --- | --- |
| Routing & CSRF | `routes/web.php`, `routes/auth.php`, `bootstrap/app.php` | Storefront publik/auth, rute backoffice (`BackofficePermission`), webhook `/payments/webhook` (dikecualikan dari CSRF, `throttle:60,1`). |
| Middleware | `app/Http/Middleware/BackofficePermission.php`, `SetLocale.php` | Otorisasi granular berbasis nama route + status `user->is_active`; persistensi bahasa `id`/`en`. |
| Controllers | `app/Http/Controllers/*` | Validasi input, resolusi scope, delegasi ke service, pengembalian Blade/JSON/redirect. |
| Domain Services | `app/Services/*` | Logika transaksional atomik (`DB::transaction(..., 3)`): `SaleService`, `OrderService`, `PaymentService`, `RefundService`, `DebtService`, `StockService`, `ShiftService`, `OpnameService`, `ReportingService`, `AddressBookService`, `CheckoutPolicy`. |
| Support & Gateway | `app/Support/Money.php`, `DeliveryPoint.php`, `app/Payments/*` | Aritmetika uang integer (`cents`, `decimal`, `proportion`, `multiply`), validasi koordinat `decimal(10,7)`, kontrak `PaymentGateway` & `SignedWebhookGateway`. |
| Models & Schema | `app/Models/*`, `database/migrations/*` | Eloquent dengan kolom uang `decimal(15,2)`, `SoftDeletes` pada entitas utama, JSON `checkout_snapshot` & `shelf_layouts.geometry`. |
| Views & Assets | `resources/views/*`, `resources/js/*`, `public/icons/*`, `public/images/payment/*` | Shell Customer & CMS, POS workbench, monitor order, editor grid rak 16×12, struk cetak 58/80mm, SVG lokal Font Awesome & logo kanal pembayaran. |
| Deployment | `deploy/Dockerfile`, `deploy/docker-compose.yml` | Container `php:8.3-fpm` dengan `network_mode: host`, listen FastCGI `127.0.0.1:8092`, mount `/var/www/warbun`. |

---

## 3. Audit Kode & Operasional

### 3.1 Kebersihan Branch & Git State
Hasil inspeksi Git read-only:
- `git log feat/warbun-final-ui ^main` menghasilkan **kosong** — seluruh pekerjaan P00–P11 di `feat/warbun-final-ui` (`2efb680`) sudah masuk ke `main`.
- `git log main ^feat/warbun-final-ui` hanya berisi 1 commit: `479d242` (`feat(docker): runtime php-fpm container untuk VPS (nginx di host, fastcgi ke 127.0.0.1:8092)`).
- **Temuan**:
  - Branch lokal `feat/warbun-final-ui` saat ini menjadi *stale branch* (pointer tertinggal di parent `main`).
  - Working tree memiliki modifikasi lokal pada `.DS_Store` (di Mac) yang berisiko ikut terbawa jika seseorang menjalankan `git add .`.
- **Rekomendasi**: Arsipkan/hapus branch lokal `feat/warbun-final-ui` yang sudah ter-merge ke `main`, pastikan `.DS_Store` dibersihkan dari tracking/index, dan gunakan `main` sebagai baseline branch rilis berikutnya.

### 3.2 Batas Payment Gateway (`app/Payments/`, `OrderService`, `PaymentWebhookController`)
- **Kondisi saat ini**:
  - `AppServiceProvider::register()` mengikat `PaymentGateway::class` secara statis ke `SignedWebhookGateway::class`.
  - Interface `App\Payments\PaymentGateway` hanya memiliki satu metode: `verifiedPayload(Request $request): array`.
  - `OrderService::checkout()` (baris 37) dan `PaymentWebhookController::__invoke()` (baris 19) mengecek string keras `config('payments.gateway') === 'signed-webhook'`.
  - `SignedWebhookGateway` memverifikasi header `X-Payment-Timestamp` (toleransi 300 detik), `X-Payment-Signature` (HMAC-SHA256 atas `timestamp.raw_body` dengan `PAYMENT_WEBHOOK_SECRET` min 32 karakter), serta skema payload JSON (`payment_number`, `amount`, `status`, `reference`).
  - `OrderService::checkout()` membuat `Payment` berstatus `pending` dengan `expires_at = now()->addDay()`, tetapi **`routes/console.php` tidak memiliki scheduler/command** untuk membatalkan pesanan yang melewati `expires_at` dan melepaskan stok yang sudah ter-reservasi.
  - Di `resources/views/customer/cart.blade.php` (baris 14–16), `<select hidden id="payment-method">` menyertakan opsi `online` jika `config('payments.gateway') === 'signed-webhook'`, tetapi blok `<fieldset class="payment-accordions">` hanya me-render 4 grup (`cash`, `transfer`, `ewallet`, `qr`). Akibatnya, opsi `online` tidak dapat dipilih lewat UI accordion standar.
- **Implikasi untuk integrasi Midtrans / Xendit**:
  - Tidak ada metode kontrak untuk membuat sesi/charge pembayaran (`createCharge` / `createSnapToken` / `createQrCode`), menyimpan metadata transaksi provider (mis. `qr_string`, `checkout_url`, `provider_transaction_id`), maupun memicu API refund eksternal.
  - Refund (`RefundService`, `PaymentController::refund()`) hanya mencatat pembukuan internal toko (`refunds`, `refund_payments`), tidak melakukan panggilan transfer/refund ke gateway.

### 3.3 Kebijakan Radius Ongkir, Fee Pembayaran, dan Konsistensi POS vs Online
- **Hardcoded tier di `CheckoutPolicy`**:
  - `CheckoutPolicy::shippingForDistance(float $meters)` menetapkan batas keras: `< 5000` m gratis, `5000 .. < 20000` m tarif `Rp10.000`, `>= 20000` m gagal validasi. Angka `5000`, `20000`, dan `10000` belum diambil dari `store_settings`, sehingga perubahan zona atau tarif per km tetap memerlukan edit kode PHP.
- **Perbedaan perlakuan fee & promo antara Online Order dan POS**:
  - Online checkout (`OrderService::checkout()`) memakai penuh `CheckoutPolicy::calculate($subtotal, $data)` dan menyimpan `service_fee`, `discount`, serta JSON `checkout_snapshot` di tabel `orders`, plus `product_name` di `order_items`.
  - POS (`SaleService::process()`, baris 73) hanya memanggil `CheckoutPolicy::calculate(0, array_merge($data, ['delivery_type' => 'delivery', 'payment_method' => 'cash']))['shipping']`. Artinya transaksi POS **tidak menghitung** `qris_fee_bps`, `ewallet_fee`, ataupun `payment_promo_*`, dan tabel `sales` tidak memiliki kolom `service_fee` maupun `checkout_snapshot`.
  - `sale_items` belum menyimpan `product_name` seperti `order_items`. Di `resources/views/pos/receipt.blade.php` baris 29 tertulis `{{ $item->product->name }}` (aman selama `Product` hanya soft-delete karena relasi `SaleItem::product()` memakai `withTrashed()`, tetapi rawan `null` bila suatu saat produk dihapus permanen).
  - `resources/views/orders/monitor.blade.php` baris 27 memakai `$item->product?->name ?? __('Unavailable product')` dan belum memprioritaskan `$item->product_name` yang sudah ada di `order_items`.

### 3.4 Persistensi Tata Letak Rak (`ShelfController`, `ShelfLayoutController`, `shelf-grid.js`)
- **Yang sudah baik**:
  - Tabel `shelf_layouts` (satu baris store-wide `id = 1`) memakai `revision` integer dan `lockForUpdate()` di dalam `DB::transaction(..., 3)`.
  - Validasi backend di `ShelfLayoutController::update()` memeriksa batas grid `16×12`, larangan tumpang tindih sel, keunikan ID rak, serta keberadaan seluruh `id` rak di tabel `shelves` (dengan `Shelf::orderBy('id')->lockForUpdate()`).
  - Penolakan `409 Conflict` berjalan ketika `revision` usang.
- **Temuan teknis**:
  1. Saat rak kosong dihapus via `ShelfController::destroy()`, row `Shelf` terhapus tetapi JSON `shelf_layouts.geometry` tidak dibersihkan dari entry ID rak tersebut. Meskipun `resources/js/shelf-grid.js` memfilter `cfg.racks.filter(r => shelves.has(r.id))` saat inisialisasi, data JSON DB masih menyimpan referensi rak mati sampai admin membuka editor dan menekan simpan ulang.
  2. Di `resources/js/shelf-grid.js` baris 21, blok `catch` pada `save.onclick` langsung menampilkan `cfg.messages.error` generik untuk semua respons gagal (`!response.ok`), sehingga pesan `409` yang informatif dari server ("This layout changed. Reload before saving...") tertimpa pesan error umum.

### 3.5 Bug & Bottleneck pada Laporan, POS, dan Pembayaran
1. **Bug terverifikasi di `app/Http/Controllers/ReportController.php` baris 43**:
   - Di `inventory()`, query `$returns` menulis `->where('refunds.refundable_type', Sale::class)`.
   - Namun di header `ReportController.php` (baris 1–17), **`use App\Models\Sale;` tidak ada**. Di PHP, `Sale::class` di dalam namespace `App\Http\Controllers` dievaluasi menjadi `'App\Http\Controllers\Sale'`, padahal data di tabel `refunds` menyimpan `'App\Models\Sale'`. Akibatnya, `net_quantity` pada laporan inventaris **tidak pernah dikurangi** jumlah barang yang diretur dari POS. (Selain itu, retur dari `Order::class` juga belum diperhitungkan di perhitungan `bestSelling`/`slowMoving` jika memang diperlukan).
2. **Skalabilitas data di `PosController::index()` & `PaymentController::createManual()`**:
   - `PosController::index()` (baris 40) memuat seluruh `Customer::with('user', 'debtAccount')->where('is_active', true)->orderBy('name')->get()` ke halaman dan menyuntikkannya ke `#pos-config` JSON. Untuk ribuan pelanggan aktif, payload HTML POS akan membengkak.
   - `PaymentController::createManual()` (baris 68–69) memuat semua `Sale` kredit dan semua `Customer` berutang tanpa paginasi atau autocomplete.
3. **Agregasi `SUM()` di `PaymentController::index()` dan `DebtController::index()`**:
   - `PaymentController::index()` (baris 37–38) memakai `Payment::where('status', 'paid')->sum('amount')` lalu memformatnya dengan `Money::format()`. Jika driver PDO/SQL mengembalikan tipe float atau format ilmiah pada nominal sangat besar, hal itu berisiko menyentuh validasi regex `Money::cents()`.

### 3.6 Cakupan Uji Konkurensi & Kualitas Kode
Hasil verifikasi langsung pada 1 Desember 2026:
- `php artisan test` (SQLite `:memory:` via `phpunit.xml`): **117 tests, 962 assertions PASS** (`14.066s`).
- `vendor/bin/pint --test`: **PASS**.
- **Celah pengujian**:
  - `phpunit.xml` memakai `sqlite :memory:`, yang mengabaikan/tidak mensimulasikan `SELECT ... FOR UPDATE` row-level locking maupun deadlock retry MySQL.
  - `scripts/qa-concurrency.php` menguji 2 proses PHP paralel pada MySQL `warbun_qa_*` untuk 1 skenario (*race condition* stok terakhir di `SaleService`), namun tidak berjalan di CI otomatis dan belum mencakup skenario race kritis lain:
    - Dua checkout online paralel untuk stok terakhir (`OrderService::checkout`).
    - Balapan antara `PaymentService::confirm()` (atau webhook) vs `OrderService::transition(..., 'cancelled')` pada order yang sama.
    - Balapan dua admin menyimpan layout rak (`ShelfLayoutController::update`).
    - Balapan dua manager meng-approve opname (`OpnameService::approve`).
  - Belum terdapat direktori `.github/workflows/` untuk menjalankan `phpunit`, `pint --test`, dan `npm run build` otomatis pada setiap pull request.

### 3.7 Invarian Keamanan & Otorisasi
- **Kekuatan**:
  - `BackofficePermission` memeriksa `is_active` user di setiap request backoffice dan memetakan seluruh route ke permission Spatie.
  - `ManagementController::role()` & `authorizeRole()` mencegah eskalasi hak akses: user dengan `permissions.assign` tidak dapat mengubah role `super-admin`/`owner` ataupun memberikan permission yang tidak ia miliki sendiri.
  - `OrderService`, `SaleService`, `PaymentService`, `RefundService`, dan `AddressBookService` memverifikasi kepemilikan resource di sisi server dan menolak input harga/stok dari klien (kecuali override berizin di POS).
  - `CustomerFrontController::quote()` memakai token terenkripsi (`Crypt::encryptString`) dengan TTL 10 menit dan fingerprint SHA-256 atas item, biaya, tipe pengiriman, dan `address_id`.
- **Catatan audit**:
  - Kebijakan panjang password belum seragam: `ManagementController::storeUser()` mensyaratkan min 12 karakter, sedangkan `PosController::createCustomer()` min 8 karakter.
  - Pengingat operasional: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (saat HTTPS), serta `TRUSTED_PROXIES` perlu dipastikan pada konfigurasi `.env` produksi di VPS.

### 3.8 Kesiapan Runtime VPS & Docker (`deploy/`)
Berdasarkan inspeksi `deploy/Dockerfile` dan `deploy/docker-compose.yml` (commit `479d242`):
- **Arsitektur deployment**: Nginx berjalan di host VPS dan meneruskan FastCGI ke container `warbun-php` (`php:8.3-fpm`) di `127.0.0.1:8092` menggunakan `network_mode: host` agar aplikasi dapat mengakses MySQL host di `127.0.0.1` serta path kode `/var/www/warbun` yang identik dengan root Nginx.
- **Temuan gap produksi VPS**:
  1. **Symlink `public/storage` rusak di target baru**: di repo lokal, `public/storage` terdeteksi sebagai symlink absolut lama (`/Users/farhanarfianto/Projects/kreasifarhan/hermes-config-export/projects/warbun/storage/app/public`). Saat deploy di `/var/www/warbun`, `php artisan storage:link` wajib dijalankan ulang atau symlink lama dihapus terlebih dahulu.
  2. **Batas upload PHP default**: `Dockerfile` belum mengatur `upload_max_filesize` dan `post_max_size`. Default image `php:8.3-fpm` adalah `2M`, tepat di batas validasi Laravel `image_upload` (`max:2048` KB), sehingga gambar mendekati 2MB dapat ditolak PHP sebelum diproses controller.
  3. **Queue & Scheduler belum terpasang**: `.env.example` memakai `QUEUE_CONNECTION=database`, namun `deploy/docker-compose.yml` belum menyediakan service/command `queue:work` maupun cron `schedule:run`.
  4. **Optimasi PHP-FPM & Healthcheck**: belum ada konfigurasi `pm.max_children` yang terukur, `opcache.validate_timestamps` (untuk produksi), maupun `HEALTHCHECK` Docker / FastCGI ping, serta belum ada file contoh `deploy/nginx.conf.example` & skrip deploy aman (backup DB sebelum `migrate --force`, build asset `npm run build`, `php artisan optimize`).

---

## 4. Daftar Technical Debt & Hardening Terprioritas

| ID | Prioritas | Kategori | Masalah Teridentifikasi | Dampak |
| --- | --- | --- | --- | --- |
| TD-01 | **P0** | Bug / Laporan | `ReportController::inventory()` memakai `Sale::class` tanpa `use App\Models\Sale;` (baris 43). | Jumlah retur POS tidak mengurangi `net_quantity` di laporan inventaris. |
| TD-02 | **P0** | Ops / VPS | `deploy/` belum mengatur `upload_max_filesize`, contoh config Nginx/HTTPS/TrustedProxies, worker queue, `storage:link` VPS, dan skrip/SOP deploy aman. | Upload gambar ~2MB gagal, gambar produk 404, atau job database menumpuk saat live. |
| TD-03 | **P0** | Git / Hygiene | Branch `feat/warbun-final-ui` stale dan ada `.DS_Store` modified di working tree. | Risiko salah branch atau commit file sistem Mac ke repo. |
| TD-04 | **P0** | Data / Stok | Order pending dengan `expires_at` (`now()->addDay()`) tidak punya job/command otomatis untuk kedaluwarsa & rilis stok. | Stok produk online bisa terkunci permanen oleh pesanan yang tidak dibayar. |
| TD-05 | **P1** | Payment UI | `cart.blade.php` tidak merender radio accordion untuk metode `online` meski `PAYMENT_GATEWAY=signed-webhook` aktif. | Pelanggan tidak bisa memilih metode `online` lewat UI accordion standar. |
| TD-06 | **P1** | Testing / CI | Konkurensi MySQL (`scripts/qa-concurrency.php`) hanya menguji 1 skenario POS dan belum ada GitHub Actions CI. | Regresi lock/race pada Order, ShelfLayout, atau Payment tidak terdeteksi otomatis di PR. |
| TD-07 | **P1** | Gateway | `PaymentGateway` interface baru berisi `verifiedPayload()`, belum siap untuk adapter Midtrans/Xendit (`charge`, `status`, `refund`). | Menghambat aktivasi QRIS/E-wallet otomatis. |
| TD-08 | **P1** | Delivery & POS | Tier jarak ongkir di `CheckoutPolicy::shippingForDistance()` masih hardcoded; POS delivery belum mendukung fee/promo atau `checkout_snapshot`. | Perubahan zona/tarif ongkir butuh ubah kode; struktur struk/laporan fee POS & online belum seragam. |
| TD-09 | **P2** | Rak & UX | `ShelfController::destroy()` meninggalkan ID rak yatim di `shelf_layouts.geometry`; `shelf-grid.js` menimpa pesan `409 Conflict` dengan error generik. | Kebingungan staff saat bentrok edit layout bersamaan; JSON layout menyimpan sampah ID lama. |
| TD-10 | **P2** | Performa & Audit | `PosController::index()` memuat seluruh customer ke HTML JSON; `sale_items` belum menyimpan `product_name`; `orders/monitor.blade.php` belum fallback ke `order_items.product_name`. | Degradasi performa POS saat database pelanggan besar; ketahanan snapshot nama produk POS kurang seragam dengan online order. |
