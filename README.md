# Warbun

Warbun is a store management application for Indonesian small retailers: a customer storefront plus a staff CMS/POS. Customers browse and order products for pickup or delivery; cashiers handle sales and shifts; managers and owners manage stock, payments, credit, refunds, reports and staff access.

This repository contains an existing Laravel application, a final Figcraft design, and a phased implementation handoff. **The design and its prototype states are not evidence that the new UI or backend behavior has been implemented.**

## Start here for a new agent or developer

| Need | Read |
| --- | --- |
| Agent instructions and safety rules | [AGENTS.md](AGENTS.md); [agent.md](agent.md) points to the same instructions |
| Product requirements and transaction rules | [PRD.md](PRD.md), [ARCHITECTURE.md](ARCHITECTURE.md) |
| Implement the final design across all pages | [Implementation plan, P00–P11](docs/implementation/README.md) |
| Resume work across agents/sessions | [Current phase status and handoff](docs/implementation/STATUS.md) |
| Check every route, child screen and view | [Page coverage](docs/implementation/02-PAGE-COVERAGE.md) |
| Open the canonical design | [final.figcraft](design/figcraft/soft-neobrutalism/final.figcraft), [frame map](docs/implementation/01-DESIGN-MAP.md), [selected previews](design/figcraft/PREVIEWS.md) |
| Verify and fix the completed implementation | [QA and repair plan](docs/implementation/07-QA-AND-RELEASE.md) |

The final-design implementation and software QA phases P00–P11 were completed on 2 November 2026. See [the final QA report](docs/implementation/qa/FINAL-QA.md) for tested behavior, evidence, configuration and the remaining external provider/hardware checks. STATUS is the source for future work; older completed checklists are not a substitute for current verification.

The implementation covers customer landing/auth/catalog/cart/checkout/orders and all CMS pages, including POS, monitoring and an interactive shelf-layout editor. Dedicated native frames guide major screens; other CRUD pages reuse final components with their existing functionality. Commit per verified phase or feature, then complete functional, visual and responsive QA and fix bugs directly. Full instructions are portable Markdown files and do not require this conversation or a specific coding agent.

## Stack and repository map

Laravel/PHP with Blade server rendering, Alpine.js interactions, Tailwind styling and Vite assets; MySQL is the primary database. Permissions use Spatie. Use manifest and lockfile versions; keep the existing stack rather than rebuilding as a SPA.

| Path | Purpose |
| --- | --- |
| `routes/web.php`, `routes/auth.php` | Storefront, CMS, authentication and action endpoints |
| `app/Http/Controllers/`, `app/Services/` | HTTP boundaries and transactional business workflows |
| `app/Models/`, `database/migrations/`, `database/seeders/` | Data model, schema changes and development fixtures |
| `app/Payments/` | Payment adapter contracts |
| `resources/views/` | Blade pages, shared layouts and components |
| `resources/js/`, `resources/css/` | Cart/POS/address/scanning behavior and styles |
| `tests/`, `scripts/qa-*` | Automated regression and browser/concurrency checks |
| `design/figcraft/` | Native design, handoff notes and curated previews |
| `docs/implementation/` | Phase tasks, coverage, execution status and final QA |

Main entry routes are `/`, `/shop`, `/cart`, `/my-orders` and `/my-addresses` for customers; `/dashboard`, `/pos`, `/products`, `/shelves` and `/orders/monitor` for staff. Access depends on authentication, ownership and permissions. Use `php artisan route:list` for the complete current list.

The remaining sections document local setup and existing workflows in Indonesian. Read the payment and QA limitations before testing transactions. The final design's fee/radius examples and grid gestures require implementation and verification; they must not be treated as live provider capabilities or persisted application behavior.

Aplikasi operasional warung: katalog pelanggan, POS, pesanan online, stok, piutang, pembayaran, shift kasir, retur, laporan, dan audit. Laravel + Blade + Tailwind + Spatie Permission; database utama MySQL.

## Dokumen project

- [ADDRESS_BOOK.md](ADDRESS_BOOK.md): beberapa alamat pelanggan, pilihan checkout/POS dan [QA](ADDRESS_BOOK_QA.md).

- [DELIVERY_MAPS.md](DELIVERY_MAPS.md): titik alamat cart/kasir, konfigurasi provider dan [QA](DELIVERY_MAPS_QA.md).

- [MCP_SETUP.md](MCP_SETUP.md): konfigurasi Context7, GitHub, Playwright dan Laravel Boost beserta QA.

- [ORDER_MONITORING.md](ORDER_MONITORING.md): alur monitoring, pengantaran dan utang kasir; [QA](ORDER_MONITOR_QA.md).

- [PRD.md](PRD.md): brief asli dari warbun.md.
- [ARCHITECTURE.md](ARCHITECTURE.md): arsitektur, ERD, alur transaksi, permissions, dan keputusan implementasi.
- [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md): pedoman tampilan yang mengikuti project existing.
- [tasklist.md](tasklist.md): pekerjaan development dan statusnya.
- [QA_REPORT.md](QA_REPORT.md): hasil pengujian dan batas verifikasi.
- [SHOPPING_QA_REPORT.md](SHOPPING_QA_REPORT.md): QA auth, mobile shopping, checkout dan detail pesanan terbaru.
- [SEED_DATA.md](SEED_DATA.md): riset katalog, asumsi data demo dan cakupan seeder.

## Development lokal

Untuk clone baru, siapkan PHP 8.3 atau lebih baru dengan ekstensi `pdo_sqlite`, Composer, serta Node 22.12 atau lebih baru.

```sh
composer setup
php artisan serve
```

Setup membuat `.env`, app key, dan database SQLite bila belum ada. Perintah yang sama menjalankan migrasi, menyiapkan akun serta transaksi contoh, mengisi denah sembilan rak, menautkan penyimpanan publik, dan membangun aset frontend.

Masuk dengan `owner@warbun.local` dan password `password`. Akun demo lain mencakup `admin@warbun.local`, `manager@warbun.local`, `kasir@warbun.local`, dan `customer@warbun.local`. Akun `demo.cashier@warbun.local` punya shift contoh yang sudah terbuka. [Cakupan data demo](SEED_DATA.md)

Untuk MySQL, buat database development kosong dan isi koneksinya di `.env` sebelum menjalankan `composer setup`. Pengulangan setup mempertahankan app key, transaksi, dan foto unggahan yang sudah tersimpan. Setup demo menolak database yang sudah berisi pengguna atau produk tanpa penanda dataset demo.

Setup memasang foto contoh dari [daftar sumber per SKU](database/seeders/data/product-images.json). Dua foto disertakan di repositori karena sumbernya tidak stabil. Jika sumber lain sedang tidak tersedia, jalankan `php artisan db:seed --class=DemoProductImageSeeder` untuk mengulang foto yang masih kosong. Untuk setup tanpa foto, jalankan `php artisan warbun:setup --skip-photos` setelah dependensi dan `.env` tersedia, lalu `npm ci` dan `npm run build`.

Untuk database toko yang sudah ada, jalankan migrasi pada salinan database terlebih dahulu. Data pelanggan atau shift yang duplikat perlu direkonsiliasi sebelum migrasi. Gunakan akun demo hanya pada database development.

## Cara memakai alur utama

Alur scan kasir dan cetak struk 58/80 mm: [BARCODE_WORKFLOW.md](BARCODE_WORKFLOW.md). Scanner yang didukung mengirim barcode sebagai keyboard dengan suffix Enter.

Pilih **Mode Mudah** atau **Mode Lengkap** dari bagian atas ruang kerja. Mode Mudah membuka daftar pekerjaan harian sesuai izin akun. Mode Lengkap menampilkan dasbor dan menu operasional lengkap. Kasir mulai dari Mode Mudah, dan browser mengingat pilihan untuk tiap akun.

1. Kasir membuka shift di POS, mencari nama/SKU/barcode, mengisi keranjang dan pembayaran, lalu mendapat struk.
2. Pembelian utang harus memakai pelanggan yang terhubung ke akun terdaftar, aktif, eligible, dan mempunyai limit kredit.
3. Untuk mencatat cicilan atau pelunasan, pilih **Catat cicilan** di Mode Mudah. Cari pelanggan dengan nama atau nomor HP, isi uang yang diterima, pilih metode, lalu simpan. Pembayaran per penjualan tersedia di menu Pembayaran. Pembayaran pelanggan dialokasikan ke utang terbuka menurut jatuh tempo dan ID.
4. Pelanggan masuk ke Shop, checkout pickup/delivery, lalu melihat status pesanan miliknya. Checkout mengurangi stok sebagai reservasi.
5. Staf memproses pending → confirmed → preparing → ready → completed. Selesai memerlukan pelunasan. Pembatalan hanya untuk pesanan tanpa penerimaan uang; transaksi berbayar menggunakan retur.
6. Retur memilih sumber transaksi, ID produk, jumlah, dan alasan. Sistem membatasi jumlah yang belum diretur, membalik utang terlebih dahulu, lalu mengalokasikan pengembalian uang ke receipt asal. Refund tunai memerlukan shift aktif.
7. Stock Opname menyimpan expected stock ketika dibuat. Approve menolak hitungan jika stok sudah berubah.
8. Di POS, buka **Tutup shift**, masukkan tunai yang dihitung, lalu pilih **Cek ringkasan kas**. Periksa kas awal, penerimaan dan retur tunai, lalu tambahkan catatan selisih bila diperlukan. Ringkasan harus dicek ulang jika total atau hitungan kas berubah. Kasir dapat melihat shift sendiri di riwayat. Staf dengan izin laporan staf dapat melihat shift seluruh kasir.

Settings menyediakan nama toko, termin utang, ongkir, kontak toko opsional dan instruksi pembayaran. Keranjang memeriksa harga/stok terkini sebelum checkout, menampilkan ongkir sesuai metode penerimaan, dan menyimpan pilihan pelanggan ketika perlu login atau daftar. Profil pelanggan menyimpan identitas, telepon, alamat, dan riwayat pembelian. ID/EN tersedia melalui pemilih bahasa; default bahasa Indonesia dan timezone Asia/Jakarta.

## Definisi laporan

Sales mencakup POS finalized dan order yang sudah diterima toko (confirmed/preparing/ready/completed), termasuk transaksi yang kemudian direfund. Gross memakai subtotal, net memakai total dikurangi retur pada periode retur; ongkir termasuk total order. Penjualan mengikuti tanggal pembuatan transaksi. Kas yang diterima diperiksa melalui Payments dan Shifts, sehingga pesanan yang belum lunas tidak dianggap sebagai penerimaan uang.

Payments mengelompokkan penerimaan dan pengembalian dana menurut metode. Debt menyajikan saldo, pembayaran, overdue, dan aging dari remaining principal. Staff memisahkan nilai penjualan, penerimaan, utang baru, refund, dan variance shift. Inventory menampilkan stok dan unit POS terjual setelah retur.

## Payment gateway

Default `PAYMENT_GATEWAY=manual`: cashier memverifikasi cash/transfer/e-wallet/QR. Gateway online memakai interface `App\Payments\PaymentGateway`. Adapter `signed-webhook` menyediakan kontrak pengujian yang terverifikasi, bukan integrasi Midtrans/Xendit yang sudah aktif.

Jika memakai adapter tersebut, atur `PAYMENT_WEBHOOK_SECRET` minimal 32 karakter lewat konfigurasi lingkungan. POST `/payments/webhook` menerima JSON `payment_number`, `amount`, `status` (paid/failed/cancelled), dan `reference`; header `X-Payment-Timestamp` berisi Unix timestamp, header `X-Payment-Signature` adalah HMAC-SHA256 atas `timestamp.raw_body`. Toleransi waktu 300 detik. Amount harus sama dengan payment intent; replay identik tidak menulis transaksi ulang. Callback berbeda untuk payment yang finalized ditolak.

Provider live memerlukan adapter sesuai dokumentasi provider, pembuatan payment session, serta refund eksternal. Refund di aplikasi saat ini mencatat pengembalian yang dilakukan toko; aplikasi belum mengirim uang lewat API bank/gateway. Email eksternal mengikuti MAIL_* project dan belum diuji dengan provider sungguhan. Database notifications menyimpan event operasional untuk integrasi kanal lanjutan.

## Notifikasi pesanan Telegram

Warbun mengirim ringkasan pesanan online baru ke satu chat atau topik. Pesan memuat nomor, jenis pengambilan, total, status pesanan, dan status pembayaran. Staf yang diizinkan dapat menekan **Konfirmasi**, **Mulai siapkan**, lalu **Tandai siap**. Setiap aksi mengikuti izin, urutan status, dan audit yang sama dengan CMS. Untuk mencatat pembayaran, menyelesaikan, membatalkan, atau meretur pesanan, buka CMS.

1. Tambahkan bot khusus Warbun ke grup dan izinkan pengiriman pesan di topik tujuan. Siapkan ID numerik chat, ID topik bila ada, serta ID pengguna Telegram staf. Jika perlu mencari ID, kirim perintah `/start@nama_bot` di topik dan periksa `message.chat.id`, `message.message_thread_id`, dan `message.from.id` lewat `getUpdates` sebelum poller atau webhook aktif. [Telegram Bot API](https://core.telegram.org/bots/api#getupdates).
2. Isi `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`, dan bila memakai topik, `TELEGRAM_THREAD_ID` di `.env` server. Warbun juga membaca `TELEGRAM_TOKEN` saat `TELEGRAM_BOT_TOKEN` kosong. Untuk mengizinkan tombol, isi `TELEGRAM_STAFF` dengan pasangan `id_telegram:id_user_warbun` dipisah koma. ID akun Warbun ada di URL halaman edit staf. Setiap akun perlu aktif dan punya izin melihat serta mengubah pesanan. Tombol **Konfirmasi** memerlukan izin konfirmasi.
3. Jalankan `php artisan queue:work` dengan `QUEUE_CONNECTION=database` untuk mengirim notifikasi di luar checkout. Gunakan `php artisan queue:failed` untuk memeriksa pengiriman yang gagal. Cek topik dulu sebelum mengulang pengiriman yang hasilnya belum diketahui.
4. Untuk localhost, biarkan `TELEGRAM_CALLBACK_MODE=poll` dan jalankan `php artisan warbun:telegram-poll` di terminal lain. Poller memakai cache Laravel untuk menyimpan posisi update. Gunakan satu poller per bot. `--once` memproses paling banyak satu update dan keluar. Jika bot sudah punya webhook, hapus webhook lama lewat konfigurasi bot sebelum beralih ke polling. [Telegram Bot API](https://core.telegram.org/bots/api#getupdates).
5. Untuk webhook, atur `TELEGRAM_CALLBACK_MODE=webhook`, `APP_URL` ke alamat HTTPS publik, dan `TELEGRAM_WEBHOOK_SECRET` ke nilai acak 32–256 karakter yang memakai huruf, angka, garis bawah, atau tanda hubung. Jalankan `php artisan warbun:telegram-webhook` untuk mendaftarkannya. Tombol **Buka pesanan** tersedia saat `APP_URL` memakai HTTPS. [Telegram Bot API](https://core.telegram.org/bots/api#setwebhook).

Mulai ulang proses worker dan poller setelah mengubah konfigurasi. Jika konfigurasi dicache, perbarui dengan `php artisan config:cache`. Integrasi mati selama token dan chat kosong.

### Pencatatan Utang dan Kasir POS di Telegram

Jalankan `php artisan migrate` untuk menyiapkan penyimpanan draft. Buat topik **Pencatatan Utang** dan **Kasir POS**. Isi `TELEGRAM_DEBT_THREAD_ID` serta `TELEGRAM_POS_THREAD_ID` jika kedua topik berada di grup yang sama dengan Pesanan Masuk. Untuk grup staf terpisah, isi `TELEGRAM_DEBT_CHAT_ID` atau `TELEGRAM_POS_CHAT_ID` beserta ID topik jika ada. Gunakan grup privat staf karena ringkasan konfirmasi menampilkan nama pelanggan dan nominal.

| Topik | Contoh perintah | Hasil |
| --- | --- | --- |
| Pencatatan Utang atau Kasir POS | `/pelanggan Sari` | Cari #ID pelanggan berdasarkan nama atau nomor HP. |
| Kasir POS | `/produk Indomie` | Cari SKU berdasarkan nama, SKU, atau barcode. Bot menampilkan harga dan stok. |
| Pencatatan Utang | `/utang #41 25000 Catatan pembelian` | Catat utang manual dengan termin toko. Gunakan POS untuk penjualan yang perlu mengurangi stok. |
| Pencatatan Utang | `/bayarutang #41 10000 transfer` | Catat cicilan. Ganti `10000` dengan `lunas` untuk melunasi saldo saat draft dibuat. |
| Kasir POS | `/pos tunai 20000 IND-001:2,TEH-001:1` | Catat penjualan langsung. Pakai `pas` untuk nominal tepat sesuai total. |
| Kasir POS | `/pos utang 0 IND-001:2 #41` | Catat penjualan utang untuk pelanggan #41. Ganti `0` dengan uang muka jika ada. |

Tulis nominal rupiah tanpa titik atau koma. Perintah transaksi menyiapkan ringkasan untuk diperiksa. **Simpan transaksi** berlaku selama 10 menit dan hanya bisa ditekan staf yang membuat draft. Warbun memeriksa ulang izin, stok, harga, limit kredit, saldo, dan shift sesuai jenis transaksi. Pembayaran tunai utang juga memerlukan shift aktif. Bot mengirim notifikasi utang baru dan pembayaran utang dari semua kanal ke topik Pencatatan Utang.

Jika bot ada di beberapa grup, gunakan format `/pos@nama_bot` atau `/utang@nama_bot` untuk menyebut bot di grup. Jika menggunakan webhook yang sudah terpasang sebelum dukungan perintah, jalankan ulang `php artisan warbun:telegram-webhook` agar menerima pesan selain klik tombol. Polling memakai konfigurasi yang sama setelah prosesnya dimulai ulang.

## QA

Ikon navigasi: Font Awesome Free 6.7.2 Solid, disimpan lokal sebagai SVG. Sumber: [Font Awesome](https://github.com/FortAwesome/Font-Awesome/tree/6.x/svgs/solid). Ikon berlisensi [CC BY 4.0](https://fontawesome.com/license/free); atribusi dan lisensi lengkap di `public/icons/LICENSE-fontawesome.txt`. Path asli dibungkus dalam symbol untuk dipakai ulang. QA: [ICON_QA_REPORT.md](ICON_QA_REPORT.md).

```sh
php vendor/bin/phpunit --no-progress
npm run build
```

phpunit.xml memakai SQLite in-memory, cache/session array, dan mail array. Untuk MySQL, override DB_CONNECTION/DB_DATABASE/DB_USERNAME/DB_PASSWORD menggunakan database QA kosong yang khusus dibuat; RefreshDatabase menghapus schema database target. Pengujian konkurensi `scripts/qa-concurrency.php` menolak database yang tidak bernama `warbun_qa_*`.

Browser runner: `scripts/qa-browser.cjs` menggunakan Playwright + Chrome dan hanya menerima host localhost/127.0.0.1. Set PLAYWRIGHT_MODULE jika Playwright dipasang di lokasi lain. Data browser disiapkan oleh `scripts/qa-browser-setup.php`, yang mewajibkan APP_ENV=testing dan file SQLite dalam direktori sementara `warbun-qa-*`.

Contoh lingkungan browser QA, gunakan variabel yang sama pada setup dan server:

```sh
QA_DIR="$(mktemp -d /tmp/warbun-qa-XXXXXX)"
touch "$QA_DIR/database.sqlite"
export APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE="$QA_DIR/database.sqlite" DB_URL=""
export APP_URL=http://127.0.0.1:8765 SESSION_DRIVER=file SESSION_COOKIE=warbun_qa_session CACHE_STORE=array MAIL_MAILER=array QUEUE_CONNECTION=sync
php scripts/qa-browser-setup.php
php artisan serve --host=127.0.0.1 --port=8765 --no-reload
```

Di terminal lain, dari root project: `node scripts/qa-browser.cjs`. Tutup server sementara setelah pengujian. Hasil browser dan screenshot berada di `docs/qa/`.

## Final design branch: local upgrade

The final UI adds checkout snapshots and a versioned shelf-layout table. Back up your development database, then run `php artisan migrate` and `npm run build`; restart PHP and refresh the browser. Do not run `migrate:fresh` on existing store data. The configured local development database was backed up and upgraded on 2 November 2026; see the final QA report for verification and the private backup location.

Delivery radius and customer payment fees are configured in Store settings. Radius mode is opt-in and requires the store/address pins; defaults preserve fixed shipping and zero new fees/promotions. Channel options remain manual/store-confirmed unless an actual gateway adapter is configured. Read the [final QA and rollout notes](docs/implementation/qa/FINAL-QA.md) before enabling policies.
