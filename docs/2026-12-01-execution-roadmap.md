# Roadmap Eksekusi Bertahap — Warbun v2

Tanggal: 1 Desember 2026  
Baseline commit: `479d242` (`main`)  
Prasyarat umum setiap tiket:
- Baca [AGENTS.md](../AGENTS.md) sebelum mulai; patuhi invarian uang integer (`Money::cents()`), lock ordering, otorisasi server, dan migrasi additive.
- Jangan jalankan `migrate:fresh` atau `db:seed` terhadap database pengguna/produksi.
- Setelah selesai tiap tiket, jalankan command verifikasi yang tertera dan catat hasilnya.

---

## Ringkasan Fase

| Fase | Fokus Utama | Tiket |
| --- | --- | --- |
| **Phase 0** | Branch cleanup, perbaikan bug langsung & kesiapan runtime VPS/Docker | `P0-01` s/d `P0-05` |
| **Phase 1** | Hardening inti, CI otomatis, tes konkurensi MySQL & optimasi POS/Rak | `P1-01` s/d `P1-04` |
| **Phase 2** | Payment gateway nyata (Midtrans/Xendit-ready) & kebijakan ongkir dinamis | `P2-01` s/d `P2-04` |
| **Phase 3** | Fitur pertumbuhan UMKM (WhatsApp, Thermal ESC/POS, PO Supplier, PWA, ADR Multi-Outlet) | `P3-01` s/d `P3-05` |

---

## Phase 0 — Branch Cleanup & Production/VPS Readiness

### `P0-01` — Pembersihan Kebersihan Git & Branch `feat/warbun-final-ui`
- **Priority**: P0
- **Effort**: S (15 menit)
- **Files / Branches involved**:
  - `.gitignore`
  - `.DS_Store` (modified lokal)
  - Branch `feat/warbun-final-ui` dan `main`
- **Concrete implementation steps**:
  1. Verifikasi sekali lagi bahwa seluruh commit di `feat/warbun-final-ui` sudah ada di `main` (`git log feat/warbun-final-ui ^main` harus kosong).
  2. Kembalikan `.DS_Store` lokal (`git checkout -- .DS_Store` atau `git rm --cached .DS_Store` jika terlanjur ter-track) dan pastikan `.DS_Store` tercantum di `.gitignore`.
  3. Hapus branch lokal `feat/warbun-final-ui` yang sudah *merged* (`git branch -d feat/warbun-final-ui`) agar seluruh pekerjaan selanjutnya bertitik tolak dari `main`.
- **Exact verification commands**:
  ```sh
  git log --oneline feat/warbun-final-ui ^main
  git status -s
  git diff --check
  ```

---

### `P0-02` — Perbaikan Bug `Sale::class` pada Laporan Inventaris & Fallback Nama Produk Monitor
- **Priority**: P0
- **Effort**: S (30 menit)
- **Files / Views / Tests involved**:
  - `app/Http/Controllers/ReportController.php` (baris 1–17 dan baris 43)
  - `resources/views/orders/monitor.blade.php` (baris 27)
  - `tests/Feature/OperationsTest.php`
- **Concrete implementation steps**:
  1. Tambahkan `use App\Models\Sale;` pada blok import `app/Http/Controllers/ReportController.php` sehingga `Sale::class` di `inventory()` (baris 43) merujuk ke `'App\Models\Sale'`, bukan `'App\Http\Controllers\Sale'`.
  2. Perbarui `resources/views/orders/monitor.blade.php` baris 27 dari `$item->product?->name ?? __('Unavailable product')` menjadi `($item->product_name ?? $item->product?->name ?? __('Unavailable product'))` agar snapshot nama item order tetap tampil konsisten.
  3. Tambahkan assertion pada `tests/Feature/OperationsTest.php` (atau metode uji baru `test_inventory_report_deducts_pos_returns_from_net_quantity`) yang melakukan penjualan POS 2 unit, melakukan retur 1 unit via `RefundService`, lalu memanggil `GET /reports/inventory` dan memverifikasi `net_quantity === 1`.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=OperationsTest
  php artisan test --filter=OrderMonitoringTest
  vendor/bin/pint --test app/Http/Controllers/ReportController.php tests/Feature/OperationsTest.php
  git diff --check
  ```

---

### `P0-03` — Perbaikan Tampilan Opsi `online` di Accordion Checkout (`cart.blade.php`)
- **Priority**: P0
- **Effort**: S (45 menit)
- **Files / Views / JS / Tests involved**:
  - `resources/views/customer/cart.blade.php` (baris 14–16)
  - `resources/js/checkout.js` (baris 83, 99)
  - `config/payments.php`
  - `tests/Feature/ShoppingFlowTest.php`
- **Concrete implementation steps**:
  1. Pada `resources/views/customer/cart.blade.php` baris 16, tambahkan cabang kondisional `@if(config('payments.gateway') !== 'manual')` untuk merender grup accordion `<details>` metode `online` (beserta radio `name="payment_choice"` `value="online"` dan `data-channel="online"`).
  2. Pastikan di `config/payments.php`, kunci `'online' => ['online' => 'Online Payment / QRIS']` (atau daftar kanal online terkonfigurasi) terdefinisi sehingga `CheckoutPolicy::calculate()` baris 34 menerima `payment_channel` saat `payment_method === 'online'`.
  3. Tambahkan test di `tests/Feature/ShoppingFlowTest.php` yang memverifikasi halaman `/cart` menampilkan input pilihan `online` ketika `config(['payments.gateway' => 'signed-webhook'])` dan tidak menampilkannya saat `manual`.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=ShoppingFlowTest
  php artisan test --filter=CheckoutPolicyTest
  npm run build
  vendor/bin/pint --test config/payments.php tests/Feature/ShoppingFlowTest.php
  git diff --check
  ```

---

### `P0-04` — Command & Scheduler Otomatis untuk Order Pending yang Kedaluwarsa
- **Priority**: P0
- **Effort**: M (2 jam)
- **Files / Routes / Services / Tests involved**:
  - `app/Console/Commands/ExpireUnpaidOrders.php` (baru)
  - `routes/console.php`
  - `app/Services/OrderService.php`
  - `tests/Feature/OperationsTest.php`
- **Concrete implementation steps**:
  1. Buat Artisan command `orders:expire-unpaid` di `app/Console/Commands/ExpireUnpaidOrders.php`.
  2. Query `Order` dengan `status = 'pending'`, `payment_status = 'pending'`, yang memiliki `Payment` pending dengan `expires_at <= now()` dan **tidak** memiliki payment berstatus `paid`/`refunded`.
  3. Untuk setiap order target, jalankan transaksi `DB::transaction(..., 3)` dengan `Order::lockForUpdate()`, batalkan order menggunakan logika pelepasan stok `StockService::change(..., +$item->quantity, 'Order expired', 'order_expire', $order->id)`, ubah status payment pending menjadi `'cancelled'`, ubah status order menjadi `'cancelled'`, dan catat `AuditLog::log('order.expired', ...)`. Jangan panggil `auth()->user()` karena berjalan di CLI (`Auth::id()` boleh `null`, pastikan `StockService` & `AuditLog` aman saat `auth()->id() === null`).
  4. Daftarkan jadwal `$schedule->command('orders:expire-unpaid')->everyFifteenMinutes();` di `routes/console.php`.
  5. Tulis test di `tests/Feature/OperationsTest.php` untuk memverifikasi order belum kedaluwarsa tetap `pending`, order yang lewat `expires_at` berubah `cancelled`, stok kembali utuh, dan order yang sudah `paid` tidak pernah tersentuh.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=OperationsTest
  vendor/bin/pint --test app/Console/Commands/ExpireUnpaidOrders.php routes/console.php tests/Feature/OperationsTest.php
  git diff --check
  ```

---

### `P0-05` — Hardening Runtime Docker VPS, Konfigurasi Nginx & Checklist Deploy
- **Priority**: P0
- **Effort**: M (2 jam)
- **Files involved**:
  - `deploy/Dockerfile`
  - `deploy/docker-compose.yml`
  - `deploy/php/uploads.ini` (baru) atau instruksi di `deploy/Dockerfile`
  - `deploy/nginx.warbun.conf.example` (baru)
  - `deploy/VPS-DEPLOY.md` (baru)
- **Concrete implementation steps**:
  1. Di `deploy/Dockerfile`, tambahkan `zz-php.ini` untuk menaikkan `upload_max_filesize = 8M`, `post_max_size = 10M`, `memory_limit = 256M`, dan `opcache.validate_timestamps = 0` (dengan opsi override untuk dev bila perlu) serta aktifkan `pm.max_children` yang aman di `zz-listen.conf` dan `ping.path = /fpm-ping`.
  2. Tambahkan `healthcheck` di `deploy/docker-compose.yml` (uji TCP/FastCGI port `127.0.0.1:8092`) serta siapkan service opsional `worker` (`php artisan queue:work --tries=3 --timeout=60`) dengan `restart: unless-stopped`.
  3. Buat `deploy/nginx.warbun.conf.example` berisi blok `server` Nginx host (`root /var/www/warbun/public`, `client_max_body_size 10M`, `fastcgi_pass 127.0.0.1:8092`, header `X-Forwarded-Proto`).
  4. Buat `deploy/VPS-DEPLOY.md` mendokumentasikan langkah deploy aman: backup MySQL pre-deploy, `rm -f public/storage && php artisan storage:link` (untuk mengganti symlink Mac lama), `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan optimize`, `chown -R www-data:www-data storage bootstrap/cache`, dan cron `* * * * * php /var/www/warbun/artisan schedule:run`.
  5. Uji build image Docker lokal (`docker compose -f deploy/docker-compose.yml config`) tanpa menjalankan container ke DB produksi.
- **Exact verification commands**:
  ```sh
  docker compose -f deploy/docker-compose.yml config
  git diff --check
  ```

---

## Phase 1 — Core Hardening & Automated MySQL Concurrency Tests

### `P1-01` — Pipeline CI GitHub Actions (PHPUnit, Pint & Vite Build)
- **Priority**: P1
- **Effort**: S (1,5 jam)
- **Files involved**:
  - `.github/workflows/ci.yml` (baru)
- **Concrete implementation steps**:
  1. Buat workflow CI yang berjalan pada `push` ke `main` dan `pull_request`.
  2. Siapkan matrix/step: PHP 8.3 (ekstensi `pdo_sqlite`, `pdo_mysql`, `mbstring`, `bcmath`, `gd`), Node 22 (`npm ci && npm run build`), `composer install --no-interaction --prefer-dist`, `vendor/bin/pint --test`, dan `php artisan test`.
  3. Tambahkan service MySQL 8.x/9.x di job terpisah untuk menjalankan subset test kritis (`OperationsTest`, `CheckoutPolicyTest`, `ShelfLayoutTest`, `OrderMonitoringTest`) serta `scripts/qa-concurrency.php` terhadap database sementara `warbun_qa_ci`.
- **Exact verification commands**:
  ```sh
  php artisan test
  vendor/bin/pint --test
  npm run build
  ```

---

### `P1-02` — Perluasan Uji Konkurensi MySQL (Order, Shelf Layout, Payment vs Cancel)
- **Priority**: P1
- **Effort**: M (3 jam)
- **Files involved**:
  - `scripts/qa-concurrency.php`
  - `scripts/qa-concurrency-extended.php` (baru, tetap wajib guard `warbun_qa_*` MySQL)
- **Concrete implementation steps**:
  1. Pertahankan guard `DB_CONNECTION === 'mysql'` dan `str_starts_with(DB_DATABASE, 'warbun_qa_')` pada skrip baru.
  2. Tambahkan skenario worker PHP paralel nyata untuk:
     - **Online checkout stok terakhir**: 2 customer paralel memanggil `OrderService::checkout()` untuk 1 unit stok terakhir -> tepat 1 berhasil, 1 ditolak `ValidationException`, stok akhir `0`.
     - **Payment confirm vs Order cancel**: 1 worker memanggil `PaymentService::confirm()` sementara 1 worker memanggil `OrderService::transition($order, 'cancelled')` secara bersamaan -> tidak pernah menghasilkan order berstatus `cancelled` dengan payment `paid` atau stok terlepas ganda.
     - **Shelf layout optimistic lock**: 2 worker memanggil `ShelfLayoutController::update()` dengan `revision = 0` bersamaan -> 1 sukses (`revision = 1`), 1 ditolak `409 Conflict`.
  3. Pastikan skrip menghasilkan ringkasan JSON deterministik dan exit code non-zero jika invarian gagal.
- **Exact verification commands**:
  ```sh
  php -l scripts/qa-concurrency-extended.php
  vendor/bin/pint --test scripts/qa-concurrency-extended.php
  # Jika MySQL QA tersedia (database kosong warbun_qa_test):
  # DB_CONNECTION=mysql DB_DATABASE=warbun_qa_test php scripts/qa-concurrency-extended.php
  ```

---

### `P1-03` — Pembersihan Rak Yatim di `shelf_layouts` & Penanganan Error `409` Spesifik
- **Priority**: P2
- **Effort**: S (1 jam)
- **Files / Views / JS / Tests involved**:
  - `app/Http/Controllers/ShelfController.php` (metode `destroy`, baris 58–70)
  - `resources/js/shelf-grid.js` (baris 21)
  - `tests/Feature/ShelfLayoutTest.php`
- **Concrete implementation steps**:
  1. Di `ShelfController::destroy()`, di dalam `DB::transaction`, setelah memastikan rak tidak punya produk dan sebelum/sesudah `$locked->delete()`, lock baris `shelf_layouts` (`id = 1`). Jika ada, filter array `geometry` untuk membuang objek dengan `id === $locked->id`, naikkan `revision`, dan update `shelf_layouts`.
  2. Di `resources/js/shelf-grid.js` baris 21 (`save.onclick`), parse JSON error response ketika `!response.ok` dan tampilkan `err.message || cfg.messages.error` di `status.textContent` sehingga pesan `409 Conflict` dari server tampil jelas ke user.
  3. Tambahkan test di `tests/Feature/ShelfLayoutTest.php` yang membuat rak, menyimpannya ke layout, menghapus rak kosong tersebut, lalu memastikan JSON `shelf_layouts.geometry` tidak lagi memuat ID rak yang terhapus.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=ShelfLayoutTest
  php artisan test --filter=ShelfTest
  npm run build
  vendor/bin/pint --test app/Http/Controllers/ShelfController.php tests/Feature/ShelfLayoutTest.php
  ```

---

### `P1-04` — Lazy Search Customer di POS & Snapshot `product_name` pada `sale_items`
- **Priority**: P1
- **Effort**: M (3 jam)
- **Files / Migrations / Services / Views / Tests involved**:
  - `database/migrations/2026_12_01_000001_add_product_name_to_sale_items.php` (baru, additive)
  - `app/Models/SaleItem.php`
  - `app/Services/SaleService.php` (baris 67)
  - `resources/views/pos/receipt.blade.php` (baris 29)
  - `app/Http/Controllers/PosController.php` (tambah `customersSearch(Request $request)` atau paginasi ringan)
  - `app/Http/Middleware/BackofficePermission.php`
  - `routes/web.php`
  - `resources/views/pos/index.blade.php` & `resources/js/pos.js`
  - `tests/Feature/BarcodePosTest.php` / `tests/Feature/OrderMonitoringTest.php`
- **Concrete implementation steps**:
  1. Buat migrasi additive menambah kolom nullable `string('product_name')->nullable()` ke `sale_items` (dengan proteksi `down()` jika sudah ada data, mengikuti pola `2026_11_01_000001_add_checkout_snapshots.php`).
  2. Isi `product_name` di `SaleService::process()` baris 67 dan tambahkan `'product_name'` ke `$fillable` di `SaleItem.php`. Perbarui `resources/views/pos/receipt.blade.php` baris 29 memakai `{{ $item->product_name ?? $item->product?->name ?? __('Unavailable product') }}`.
  3. Tambahkan route `GET /pos/customers/search` (`name('pos.customers.search')`, mapping `BackofficePermission` ke `'pos.access'`) yang mencari max 30 customer aktif berdasarkan nama/telepon dan mengembalikan field minimal + status kelayakan kredit (`eligible`, `available`).
  4. Di `PosController::index()`, batasi preload customer awal atau kosongkan list preload besar dan arahkan input pencarian customer di `pos.js` untuk memanggil `/pos/customers/search` (tetap pertahankan tombol "New customer" & pilih customer baru secara otomatis).
  5. Tulis test verifikasi snapshot `sale_items.product_name` dan otorisasi `/pos/customers/search`.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=BarcodePosTest
  php artisan test --filter=OrderMonitoringTest
  php artisan test --filter=OperationsTest
  npm run build
  vendor/bin/pint --test app/Http/Controllers/PosController.php app/Services/SaleService.php app/Models/SaleItem.php
  ```

---

## Phase 2 — Payment Gateway Nyata & Kebijakan Ongkir/Rak Lanjutan

### `P2-01` — Refaktor Kontrak `PaymentGateway` & Driver Factory
- **Priority**: P1
- **Effort**: M (3 jam)
- **Files / Config / Services / Tests involved**:
  - `app/Payments/PaymentGateway.php`
  - `app/Payments/SignedWebhookGateway.php`
  - `app/Payments/PaymentGatewayManager.php` (baru)
  - `app/Providers/AppServiceProvider.php`
  - `app/Http/Controllers/PaymentWebhookController.php`
  - `app/Services/OrderService.php`
  - `config/payments.php`
  - `database/migrations/2026_12_01_000002_add_gateway_metadata_to_payments.php` (baru, additive: `gateway_driver`, `gateway_payload` JSON nullable)
- **Concrete implementation steps**:
  1. Perluas interface `PaymentGateway` dengan metode:
     - `createCharge(Order $order, Payment $payment, array $options = []): array` (mengembalikan `reference`, `qr_string`/`redirect_url`, `expires_at`, `raw`).
     - `verifiedPayload(Request $request): array` (mengembalikan `payment_number`, `amount`, `status`, `reference`).
     - `fetchStatus(Payment $payment): ?array`.
  2. Buat `PaymentGatewayManager` yang me-resolve driver berdasarkan `config('payments.gateway')` (`manual`, `signed-webhook`, `midtrans`, `xendit`), menggantikan binding statis di `AppServiceProvider`.
  3. Ubah `OrderService::checkout()` (baris 37) dan `PaymentWebhookController::__invoke()` (baris 19) agar menerima semua driver non-`manual` yang terdaftar di `PaymentGatewayManager`.
  4. Pada `OrderService::checkout()`, setelah `Payment::create(...)` untuk metode `online`, panggil `createCharge()` — atau pisahkan panggilan API eksternal melalui `DB::afterCommit` / job idempoten dengan rollback/mark-failed yang aman bila request gateway gagal sehingga transaksi DB tidak memegang row lock selama panggilan HTTP eksternal! *(Penting: jangan menahan `DB::transaction` / `lockForUpdate` sambil menunggu HTTP timeout ke API eksternal).*
  5. Pastikan semua test `SignedWebhookGateway` di `OperationsTest` tetap lulus tanpa perubahan kontrak HMAC.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=OperationsTest
  php artisan test --filter=CheckoutPolicyTest
  vendor/bin/pint --test app/Payments/ app/Providers/AppServiceProvider.php app/Services/OrderService.php
  ```

---

### `P2-02` — Implementasi Adapter Midtrans (QRIS / Snap) & Tampilan Bayar Pelanggan
- **Priority**: P1
- **Effort**: L (1–2 hari)
- **Files / Config / Views / Tests involved**:
  - `app/Payments/MidtransGateway.php` (baru)
  - `config/payments.php` (tambah `midtrans.server_key`, `client_key`, `is_production`, `base_url`)
  - `.env.example` (tambah placeholder `MIDTRANS_*` kosong, tanpa secret)
  - `resources/views/customer/order-success.blade.php`
  - `resources/views/customer/history.blade.php`
  - `tests/Feature/MidtransGatewayTest.php` (baru, menggunakan `Http::fake()`)
- **Concrete implementation steps**:
  1. Implementasikan `MidtransGateway` menggunakan `Illuminate\Support\Facades\Http` (Core API QRIS `/v2/charge` dengan `payment_type: "qris"` atau Snap API `/snap/v1/transactions` sesuai kanal).
  2. Implementasikan `verifiedPayload()` dengan verifikasi signature resmi Midtrans `hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey)` menggunakan `hash_equals()`, serta pemetaan `transaction_status` (`settlement`/`capture` -> `paid`, `expire`/`cancel`/`deny` -> `failed`/`cancelled`).
  3. Di `resources/views/customer/order-success.blade.php`, tampilkan instruksi QRIS dinamis (`qr_url` / `qr_string` atau link Snap `redirect_url`) dan countdown `expires_at` saat `$order->payment_status === 'pending'` dan metode `online`, tanpa pernah mengizinkan frontend menandai status `paid`.
  4. Tulis suite uji lengkap dengan `Http::fake()` di `tests/Feature/MidtransGatewayTest.php` mencakup: charge sukses, webhook valid, signature palsu (`401`), nominal mismatch (`422`), replay identik (`200`), dan penolakan ubah status setelah finalized (`409`).
- **Exact verification commands**:
  ```sh
  php artisan test --filter=MidtransGatewayTest
  php artisan test --filter=OperationsTest
  npm run build
  vendor/bin/pint --test app/Payments/MidtransGateway.php tests/Feature/MidtransGatewayTest.php
  ```

---

### `P2-03` — Adapter Xendit QRIS (Opsional / Parity Gateway)
- **Priority**: P2
- **Effort**: M (4 jam)
- **Files / Config / Tests involved**:
  - `app/Payments/XenditGateway.php` (baru)
  - `app/Payments/PaymentGatewayManager.php`
  - `config/payments.php` & `.env.example`
  - `tests/Feature/XenditGatewayTest.php` (baru, `Http::fake()`)
- **Concrete implementation steps**:
  1. Implementasikan `XenditGateway` untuk endpoint QRIS dinamis (`POST /qr_codes` dengan `type: "DYNAMIC"`, `currency: "IDR"`, `reference_id` = `payment_number`, `amount` bulat IDR sesuai aturan Xendit).
  2. Verifikasi webhook melalui header `x-callback-token` dengan `hash_equals()` terhadap `config('payments.xendit.callback_token')`.
  3. Tulis test unit/feature dengan `Http::fake()` untuk payload valid, callback token invalid (`401`), nominal tidak cocok, dan replay idempoten.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=XenditGatewayTest
  vendor/bin/pint --test app/Payments/XenditGateway.php tests/Feature/XenditGatewayTest.php
  ```

---

### `P2-04` — Kebijakan Radius & Tier Ongkir Konfigurabel di `store_settings`
- **Priority**: P1
- **Effort**: M (3 jam)
- **Files / Services / Controllers / Views / Tests involved**:
  - `app/Services/CheckoutPolicy.php` (baris 47–60)
  - `app/Http/Controllers/ManagementController.php` (baris 97–113)
  - `resources/views/management/settings.blade.php`
  - `tests/Feature/CheckoutPolicyTest.php`
- **Concrete implementation steps**:
  1. Tambahkan key pengaturan baru di `store_settings` (dibaca dengan fallback default eksisting agar kompatibel mundur):
     - `radius_free_km` (default `'5'`)
     - `radius_max_km` (default `'20'`)
     - `radius_shipping_cost` (default `'10000'`)
  2. Perbarui `CheckoutPolicy::shippingForDistance()` agar membaca parameter di atas (validasi `radius_free_km <= radius_max_km`), lalu masukkan ketiga nilai tersebut ke array `$policy` pada `CheckoutPolicy::calculate()` baris 47 agar `policy_version` ikut berubah otomatis saat tarif diubah.
  3. Perbarui `ManagementController::saveSettings()` (validasi numeric `radius_free_km` & `radius_max_km`, `gte:radius_free_km`, `radius_shipping_cost` decimal 0,2) dan tampilkan inputnya di `resources/views/management/settings.blade.php`.
  4. Tambahkan test di `tests/Feature/CheckoutPolicyTest.php` yang menguji perubahan tarif/batas km via `store_settings` dan memastikan quote lama ditolak ketika admin mengubah tarif radius.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=CheckoutPolicyTest
  php artisan test --filter=DeliveryPointTest
  vendor/bin/pint --test app/Services/CheckoutPolicy.php app/Http/Controllers/ManagementController.php tests/Feature/CheckoutPolicyTest.php
  ```

---

## Phase 3 — Fitur Pertumbuhan UMKM

### `P3-01` — Fitur Bagikan Struk & Pengingat Kasbon via WhatsApp
- **Priority**: P1
- **Effort**: M (3 jam)
- **Files / Views / Helpers / Tests involved**:
  - `app/Support/WhatsAppMessage.php` (baru: normalisasi nomor HP Indonesia `08xx -> 628xx` + generator teks terstruktur & `wa.me` URL)
  - `resources/views/pos/receipt.blade.php`
  - `resources/views/orders/show.blade.php`
  - `resources/views/debt/index.blade.php`
  - `tests/Feature/WhatsAppLinkTest.php` (baru)
- **Concrete implementation steps**:
  1. Buat helper `WhatsAppMessage` yang memformat nomor lokal (`0812...` -> `62812...`, `+62812...` -> `62812...`, menolak nomor non-digit/terlalu pendek), serta merakit pesan struk POS/Order dan pengingat jatuh tempo kasbon (tanpa menyertakan data sensitif selain info transaksi pelanggan tersebut).
  2. Tambahkan tombol aksi sekunder (`no-print`) di `pos/receipt.blade.php`, `orders/show.blade.php`, dan baris piutang pada `debt/index.blade.php` yang membuka `https://wa.me/{phone}?text={encoded}` di tab baru (`rel="noopener noreferrer"`).
  3. Tulis test unit/feature untuk normalisasi nomor HP, escaping teks, dan tampilan tombol sesuai keberadaan nomor HP pelanggan.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=WhatsAppLinkTest
  vendor/bin/pint --test app/Support/WhatsAppMessage.php tests/Feature/WhatsAppLinkTest.php
  ```

---

### `P3-02` — Peningkatan Cetak Thermal (ESC/POS Web Bluetooth Opsional + Detail Toko pada Struk)
- **Priority**: P2
- **Effort**: M (4 jam)
- **Files / Views / JS / Tests involved**:
  - `resources/views/pos/receipt.blade.php`
  - `resources/js/receipt.js`
  - `resources/views/management/settings.blade.php` (`store_contact` sudah ada; tambah `receipt_footer` opsional)
- **Concrete implementation steps**:
  1. Tambahkan opsi `receipt_footer` di `ManagementController::saveSettings()` dan `settings.blade.php`, lalu tampilkan `store_contact` dan `receipt_footer` di `pos/receipt.blade.php`.
  2. Di `resources/js/receipt.js`, tambahkan tombol opsional "Cetak Thermal Bluetooth" (hanya muncul bila `navigator.bluetooth` tersedia di browser Chromium/HTTPS) yang mengirim byte ESC/POS standar (init, align, teks 32/48 kolom sesuai 58/80mm, cut), sementara tombol utama `window.print()` tetap menjadi jalur default yang teruji.
  3. Pastikan `npm run build` dan seluruh tes `BarcodePosTest` tetap lulus tanpa ketergantungan wajib ke API Bluetooth.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=BarcodePosTest
  npm run build
  ```

---

### `P3-03` — Peringatan Stok Menipis & Modul Purchase Order (PO) Supplier
- **Priority**: P1
- **Effort**: L (2 hari)
- **Files / Migrations / Models / Services / Controllers / Views / Tests involved**:
  - `database/migrations/2026_12_01_000003_create_purchase_orders_tables.php` (baru: `purchase_orders`, `purchase_order_items`)
  - `app/Models/PurchaseOrder.php`, `app/Models/PurchaseOrderItem.php` (baru)
  - `app/Services/PurchaseOrderService.php` (baru: transaksi atomik + `StockService::change(..., 'purchase', $po->id)` + `AuditLog`)
  - `app/Http/Controllers/PurchaseOrderController.php` (baru)
  - `database/seeders/RolesAndPermissionsSeeder.php` (tambah permission `purchases.view`, `purchases.create`, `purchases.receive`)
  - `app/Http/Middleware/BackofficePermission.php` & `routes/web.php`
  - `resources/views/purchases/*` (baru, ikuti komponen shell CMS & `components/workspace-navigation.blade.php`)
  - `resources/views/inventory/index.blade.php` (tautan cepat buat PO untuk item low stock)
  - `tests/Feature/PurchaseOrderTest.php` (baru)
- **Concrete implementation steps**:
  1. Rancang migrasi additive `purchase_orders` (`po_number` unik UUID, `supplier_id`, `user_id`, `status` [`draft`, `ordered`, `received`, `cancelled`], `total_cost` `decimal(15,2)`, `received_at`, `notes`) dan `purchase_order_items` (`product_id`, `quantity`, `unit_cost`, `subtotal`).
  2. Implementasikan `PurchaseOrderService::receive()` dengan `DB::transaction(..., 3)` dan `lockForUpdate()` pada PO dan `Product` (urut ID) sehingga penerimaan barang hanya bisa dilakukan **sekali** pada PO berstatus `ordered`/`draft`, memanggil `StockService::change()` dengan `source_type = 'purchase'`, dan mencatat `AuditLog`.
  3. Tambahkan tautan menu di sidebar CMS (`workspace-navigation.blade.php`) sesuai `@can('purchases.view')`, serta tombol "Restock via PO" di daftar stok menipis pada `inventory/index.blade.php`.
  4. Tulis test otorisasi, idempotency/double-receive rejection, kalkulasi `Money::cents()`, dan konsistensi ledger stok di `tests/Feature/PurchaseOrderTest.php`.
- **Exact verification commands**:
  ```sh
  php artisan test --filter=PurchaseOrderTest
  php artisan test --filter=PageSmokeTest
  npm run build
  vendor/bin/pint --test app/Services/PurchaseOrderService.php app/Http/Controllers/PurchaseOrderController.php tests/Feature/PurchaseOrderTest.php
  ```

---

### `P3-04` — Fondasi PWA & Ketahanan Koneksi Kasir
- **Priority**: P2
- **Effort**: M (4 jam)
- **Files / Public / JS / Views involved**:
  - `public/manifest.webmanifest` (baru)
  - `public/sw.js` (baru: cache shell & aset build Vite, network-first untuk HTML/API)
  - `resources/views/layouts/app.blade.php` & `resources/views/layouts/customer.blade.php` (link manifest + registrasi SW)
  - `resources/js/pos.js` (indikator status online/offline `navigator.onLine` + simpan keranjang POS lokal di `sessionStorage` saat error jaringan agar kasir tidak kehilangan item yang sudah di-scan)
- **Concrete implementation steps**:
  1. Tambahkan `manifest.webmanifest` dan Service Worker ringan yang hanya men-cache aset statis/font/icon (jangan pernah men-cache endpoint mutasi POST atau mengembalikan respon sukses palsu untuk checkout).
  2. Di `resources/js/pos.js`, tampilkan banner status koneksi saat `offline` dan simpan state keranjang sementara (`warbun_pos_draft`) beserta `requestKey` yang sama sehingga ketika koneksi kembali pulih, kasir dapat langsung klik ulang "Complete sale" tanpa me-scan ulang seluruh barang dan tanpa risiko transaksi ganda.
  3. Verifikasi build Vite dan pastikan script QA browser tidak mengalami error konsol dari registrasi SW.
- **Exact verification commands**:
  ```sh
  npm run build
  php artisan test --filter=PageSmokeTest
  git diff --check
  ```

---

### `P3-05` — ADR Evaluasi Kesiapan Multi-Outlet
- **Priority**: P2
- **Effort**: S (2 jam, dokumentasi arsitektur saja)
- **Files involved**:
  - `docs/adr/0001-multi-outlet-readiness.md` (baru)
- **Concrete implementation steps**:
  1. Petakan seluruh entitas yang terikat pada satu toko fisik saat ini (`cashier_shifts`, `sales`, `orders`, `inventory_transactions`, `shelves`, `shelf_layouts`, `store_settings` koordinat toko, dan kolom `products.current_stock`).
  2. Definisikan desain target bila fase multi-outlet disetujui di masa depan: tabel `outlets`, pivot `outlet_product_stocks` (menggantikan atau mensinkronkan `products.current_stock`), scoping `outlet_id` di `StockService`/`OrderService`/`SaleService`/`ShelfLayoutController`, serta strategi migrasi zero-downtime dengan `outlet_id = 1` default untuk toko eksisting.
- **Exact verification commands**:
  ```sh
  git diff --check
  ```

---

## Verifikasi Akhir Setiap Milestone

Sebelum menutup setiap phase di atas, jalankan gerbang verifikasi lengkap berikut pada lingkungan testing terisolasi:

```sh
php artisan test
vendor/bin/pint --test
npm run build
git diff --check
```

Dan jika ada perubahan pada alur frontend/checkout/POS/rak, jalankan juga browser QA runner pada database SQLite sementara sesuai instruksi di [README.md](../README.md) (`scripts/qa-browser-setup.php` + `node scripts/qa-final-revamp.cjs`).
