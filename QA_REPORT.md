# Warbun — QA development

## Audit UI storefront dan admin · 26 Desember 2026

| Temuan | Perbaikan |
| --- | --- |
| Di katalog 390 px, judul dan kontrol mendorong tombol belanja ke bawah layar. | Ringkas judul, satukan jumlah hasil dengan pemilih Grid/List, dan sembunyikan pemilih saat hasil kosong. Kartu produk pertama beserta aksinya terlihat pada 390 × 844. |
| CTA beranda saling menempel. Navigasi tetap dan dock berpotensi menutupi tautan footer. | Beri jarak antar-CTA dan sisakan ruang di bawah halaman sesuai keberadaan navigasi dan dock. |
| Drawer CMS menutup saat resize melewati 1024 px, sementara sidebar desktop baru muncul pada 1200 px. | Samakan breakpoint, gulir area navigasi ke item aktif, dan pertahankan tombol tutup saat daftar digulir. Escape mengembalikan fokus ke pemicu, atau ke sidebar saat desktop mengambil alih. |
| Filter admin produk mengandalkan placeholder, aksi edit/arsip redup pada tema gelap, dan status bercampur bahasa. | Tambah label, jumlah hasil, reset filter, dan indikator dropdown. Perbaiki kontras aksi, terjemahkan status dan CTA, serta sesuaikan visibilitas tindakan dengan izin server yang sudah ada. |

- **PASS** — Chrome pada SQLite terisolasi. 80 kombinasi halaman/ukuran/tema untuk katalog, dasbor, produk, POS, monitor, pengaturan, rak dan laporan penjualan. Lebar 320, 390, 834, 1100, dan 1440 px, masing-masing terang/gelap. Tidak ditemukan overflow dokumen atau error JavaScript yang tidak tertangani pada kombinasi tersebut. Screenshot sebelum/sesudah diperiksa pada layar yang diubah.
- **PASS** — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` pada server QA. Filter dan reset admin, Escape dan perpindahan fokus drawer, modal profil, picker/dock/keranjang, penyimpanan rak, checkout dan struk, kegagalan estimasi dan retry, POS serta monitor.
- **PASS** — `npm run build`, `php vendor/bin/phpunit --no-progress` pada SQLite in-memory (117 tes, 962 assertion), `vendor/bin/pint --test`, serta `git diff --check`.
- **NOT RUN** — pemeriksaan ulang setiap route turunan, Safari/Firefox, perangkat fisik, dan audit screen reader. Referensi desain memakai preview Figcraft yang tersimpan di repo. Audit browser memakai data demo.

## Final design implementation P00–P11 · 2 November 2026

Implemented storefront/CMS design adaptations, cart/product/receipt overlays, authoritative fee/radius quotes and immutable snapshots, POS/monitor changes and a persistent shelf grid editor. Software QA completed:117 SQLite tests/962 assertions;41 MySQL financial/policy/layout tests/189 assertions at checkpoint;324 owner page/theme/viewport checks;36 customer and48 guest route checks; real pointer/keyboard browser interactions; MySQL last-item race and legacy migration fixture. Bugs found were corrected and retested. [Full results, screenshots, rollout instructions and external verification limits](docs/implementation/qa/FINAL-QA.md). Local development database backed up and additively upgraded;12 protected table hashes unchanged. No push/deploy.


## Final UI implementation baseline P00 · 1 November 2026

Verified on branch `feat/warbun-final-ui`:113 backend tests/929 assertions pass, production build passes,21 browser route/viewport combinations pass without document overflow or JavaScript page errors. Mobile drawer focus/Escape and customer authorization smoke pass. Fixed pre-existing formatting in AuditController and12 migrations; Pint and backend retest pass. User database untouched; browser fixtures used disposable SQLite. [Evidence, screenshots, gap inventory and limits](docs/implementation/qa/P00-BASELINE.md). P01 is next; this is not final UI completion.

## Figcraft shelf grid view/editor · 1 November 2026

Updated six existing Shelf entry frames in the same native file and added page 20 with separate view/edit, example move/resize, matching saved states, rack detail and unsaved confirmation. Preserved the prior numbered-product list for placement. Reviewed 54 main state renders, 24 dialogs and handoff; fixed footer spacing, initial save state, outlines, independent gesture geometry and product-assignment navigation. Text bounds checked across those 79 trees without accidental overflow; 216 example rack rectangles fit the grid without overlaps. Native drag uses predetermined frame transitions; free-form manipulation, editable inputs, persistence, collision detection and runtime keyboard/touch/accessibility remain unimplemented/untested. No Laravel/DB changes. [Frames, previews and implementation contract](design/figcraft/soft-neobrutalism/shelf-grid/README.md).

## Figcraft CMS status colors · 1 November 2026

Applied reusable semantic status badges to 50 CMS frames across Monitor, order dialogs, Dashboard, POS, Products and product details. Source-aligned light colors and corresponding dark variants distinguish order stage, payment, active product/shift, stock and unassigned location; text labels remain. Added 36 native components for 18 states and two reference boards. Reviewed all affected render sheets, fixed reference/waiting-label wrapping, and checked 16 badge color pairs (light 6.15–7.39:1; dark 8.19–10.37:1). Design-only; no Laravel/DB changes or runtime accessibility/compliance claim. [Mappings, evidence and limitations](design/figcraft/soft-neobrutalism/cms-operations/STATUS_COLORS.md).

## Figcraft CMS operational screens · 1 November 2026

Updated the same native document: web-matching navbar with moon/sun and icon account menu across the eight prior shells; Dashboard, POS, numbered product placement and oldest-first order monitor across desktop/tablet/mobile and light/dark (24 main screens). Added 64 operational dialog designs and structural comparisons/handoff. Used product-design-sop, antislop core/UI, Figcraft MCP and local Playwright inspection. Dashboard/Monitor were inspected in the running app; POS/Shelves were checked against source because their runtime pages lacked the expected main content.

Reviewed all main/dialog renders. Corrected independent POS scrolling, active shelf visibility, unit wrapping, excess modal height, delivery field padding/dark surfaces, and a mobile payment-warning title overlap. Text-parent bounds checked across 24 main and 64 dialog trees without accidental overflow at that pass; scroll clipping is intentional. Native links are design connections, not verified presenter playback. Form/filter/qty/scan/payment/shift/status mutations and runtime accessibility remain unimplemented and untested. No Laravel/DB changes or transactions. [Frame IDs, previews, source evidence and handoff limits](design/figcraft/soft-neobrutalism/cms-operations/README.md).

6 October address book: **113 tests / 929 assertions**, 10 address-book and 8 map browser scenario groups PASS. Multiple destinations, add/edit/delete/default, cart/POS selection and immutable snapshots verified, including delayed/failed network responses and six viewport sizes. GPS and tiles are mocked; MySQL operational migration and physical Safari/GPS untested. [Evidence](ADDRESS_BOOK_QA.md).

6 October delivery maps: **103 tests / 849 assertions**, nine browser groups and six viewport sizes PASS. Cart/cashier pins persist through login/checkout and appear in monitoring. Build/scoped checks pass. GPS/tiles are simulated; physical iPhone/Safari and this migration on MySQL remain untested. [Evidence](DELIVERY_MAPS_QA.md).

6 October focus/portrait update: 18 camera browser scenarios PASS. Selected-device reset ends previous tracks, tolerates unavailable/rejected focus controls and preserves mirror/input. Portrait video retains intrinsic ratio; close/reset/retry/return stay visible at narrow and short landscape viewports. Build, Blade compilation, scoped Pint and syntax checks PASS. iPhone hardware/Safari not tested. Preview 8080 restarted with a new isolated demo DB after old temporary files disappeared. Evidence: [CAMERA_BARCODE_QA.md](CAMERA_BARCODE_QA.md).

Latest CRUD action icons: [CRUD_ACTION_QA.md](CRUD_ACTION_QA.md). 15 browser scenarios PASS across ten indexes, two detail pages and shelf deletion, with rendered Font Awesome glyphs, translated accessible labels/tooltips, keyboard navigation, preserved confirmations and five viewport widths. Build, Blade compilation, scoped Pint, SVG validity and diff check PASS; backend tests not repeated for presentation-only changes.

Latest scan recovery update: 15 synthetic-camera scenarios PASS, including blue off-center barcode and ongoing-scan guidance after six seconds. Conditional focus request uses mocked camera capabilities. Build, JS syntax, scoped Pint and responsive checks PASS. The user's still screenshot remains undecodable with both production configurations; live device resolution/focus is not verified. Evidence: [CAMERA_BARCODE_QA.md](CAMERA_BARCODE_QA.md).

Latest mirror preview update: 13 camera browser scenarios PASS with keyboard toggle, persisted preference, camera switching and real Code 128/EAN-13 decoding while mirrored. Five-width layouts, build, JS syntax, scoped Pint and diff check PASS. Backend/checkout results below remain the previous baseline; no backend logic changed. Evidence: [CAMERA_BARCODE_QA.md](CAMERA_BARCODE_QA.md).

Latest camera/hardware scan: [CAMERA_BARCODE_QA.md](CAMERA_BARCODE_QA.md), [usage/preview](CAMERA_BARCODE.md). Full 97 tests / 799 assertions, 12 synthetic-camera browser scenarios, build and pinned dependency install PASS. Real Code 128/EAN-13 video decoding, product validation, one-scan POS, permission/stream teardown and five-width layouts verified. Physical device testing remains outside this evidence.

Latest shelf minimap, product detail/add dialog, placement management and sample seeder: [SHELF_QA.md](SHELF_QA.md), [workflow](SHELF_WORKFLOW.md). Full 97 tests / 799 assertions, build, scoped Pint, feature/category/barcode browser checks and five-width layout PASS on isolated SQLite. Existing MySQL migration/seeder not applied: local MySQL fails to start.

Latest MCP development setup: [MCP_SETUP.md](MCP_SETUP.md). Context7/GitHub/Boost read calls, Playwright tool discovery, project scoping, Composer validation and full 90 tests / 741 assertions pass. Five development dependencies added without changing existing versions.

Status-color update: [STATUS_COLOR_QA.md](STATUS_COLOR_QA.md). Shared semantic badges, monitoring accents, 16 targeted tests / 222 assertions, production build, AA contrast and five-width browser checks pass.

Order monitoring, cashier delivery and debt verification: [ORDER_MONITOR_QA.md](ORDER_MONITOR_QA.md). 90 tests / 741 assertions, production build, seven browser scenarios, responsive checks and additive local MySQL migration rehearsal pass. Pint changes pass; unrelated existing formatting findings are recorded in the report.

Earlier cashier category filter: [POS_CATEGORY_QA.md](POS_CATEGORY_QA.md). 80 tests / 634 assertions, build and category/browser checks pass; category buttons remain a single horizontal scrolling row.

Latest barcode POS and receipt flow: [BARCODE_QA_REPORT.md](BARCODE_QA_REPORT.md). 78 tests / 616 assertions, production build, 13 operational browser scenarios and 7 barcode/printing scenarios pass on isolated QA data. Physical scanner/printer testing was not performed.

Latest navigation-icon change: [ICON_QA_REPORT.md](ICON_QA_REPORT.md), local SVG rendering, responsive layout, destinations, locale and logout verified.

Latest mobile catalog display change: [CATALOG_VIEW_QA.md](CATALOG_VIEW_QA.md), grid/list behavior checked on the existing server at ten viewport widths.

Tanggal: 1 Oktober 2026. Hasil: **PASS untuk implementasi development yang diuji**. Pengujian memakai database sementara; `.env` dan database operasional existing tidak diubah. Tidak ada deployment.

Pembaruan auth, seeder dan shopping: [SHOPPING_QA_REPORT.md](SHOPPING_QA_REPORT.md). Verifikasi terbaru: 72 tes / 562 assertions pada SQLite, build, 13 skenario operasional, 10 skenario UI dan 9 skenario shopping. Bukti MySQL di bawah adalah baseline sebelumnya, bukan pengujian ulang perubahan terbaru.

Pembaruan UI (1 Oktober 2026): lihat [UI_QA_REPORT.md](UI_QA_REPORT.md) untuk screenshot desktop/mobile, bukti kontras, penerapan kedua skill desain, dan delivery gate anti-slop. Regression test 64/312 serta 13 skenario browser operasional telah lulus lagi setelah perubahan UI.

## Hasil verifikasi

| Pemeriksaan | Hasil | Bukti |
| --- | --- | --- |
| PHPUnit, SQLite in-memory | 64 tes lulus, 312 assertions | [phpunit-sqlite.json](docs/qa/phpunit-sqlite.json) |
| PHPUnit, MySQL 9.4 dengan strict SQL mode | 64 tes lulus, 312 assertions | [phpunit-mysql.json](docs/qa/phpunit-mysql.json) |
| Penjualan bersamaan, dua kasir / dua proses PHP | Satu berhasil, satu ditolak; stok 0; satu sale, payment, dan movement | [concurrency-results.json](docs/qa/concurrency-results.json) |
| Migrasi lengkap, rollback/up migrasi tambahan, seed | Lulus pada database MySQL khusus QA | [migration-results.json](docs/qa/migration-results.json) |
| Backfill utang legacy dan pelunasan setelah migrasi | Debit/credit asli tetap, principal tersisa sesuai, pelunasan lanjut konsisten | [legacy-migration-results.json](docs/qa/legacy-migration-results.json) |
| Chrome / Playwright | 13 kelompok skenario lulus, tanpa JavaScript runtime error | [browser-results.json](docs/qa/browser-results.json) |
| Render halaman ID dan EN | 46 halaman pada tiap locale lulus, ditambah pemeriksaan katalog | PageSmokeTest dalam PHPUnit |
| Vite production build | Lulus | `npm run build`, Vite 8.3.1 |
| Blade compile | Lulus | `php artisan view:cache` dengan environment QA |
| PHP syntax | Lulus | [syntax-results.json](docs/qa/syntax-results.json) |
| Laravel Pint pada PHP yang berubah | Lulus | [style-results.json](docs/qa/style-results.json) |
| Git whitespace check | Lulus | `git diff --check` |

Baseline repository: 25 tes, 6 lulus, 17 gagal, 2 error. Perbaikan memulihkan auth dan melengkapi aturan operasional; tes baseline yang relevan tetap dijalankan bersama regresi baru.

## Perilaku yang diperiksa

- POS memakai harga server, menggabungkan baris produk yang sama, menolak oversell dan override tidak berizin, serta menjaga sale/item/payment/stock/debt/audit dalam transaksi yang sama.
- Retry dengan request key tidak menggandakan transaksi atau mengurangi stok lagi. Kasir lain yang berlomba memperebutkan stok terakhir diuji dengan proses PHP nyata pada MySQL.
- Utang memerlukan pelanggan terdaftar dan eligible. Limit kredit, pembayaran parsial/penuh, FIFO, due today, overdue, overpayment, write-off, dan saldo sale/customer/account diperiksa.
- Order memisahkan lifecycle dan payment status, membatasi akses customer ke pesanannya sendiri, mereservasi stok sekali, mengembalikan stok saat pembatalan yang sah, dan menolak penyelesaian sebelum lunas.
- Pembayaran order parsial dibatasi saldo tersisa. Webhook memeriksa signature, timestamp, amount, status, dan replay; callback gagal tidak mengurangi stok kembali.
- Retur membatasi kuantitas, mempertahankan pembulatan diskon, menangani sisa barang setelah retur parsial, mengalokasikan receipt cash/noncash dan pembayaran utang FIFO, serta merekonsiliasi kas shift.
- Opname hanya memindahkan stok sekali dan menolak expected stock yang stale.
- Customer tidak bisa mengakses backoffice. Kasir tidak bisa mengubah settings, staf, refund, atau stok sensitif. Pengelola staf yang diberi izin terbatas tidak dapat memberikan role dengan permissions yang tidak dimilikinya. Shift history kasir hanya miliknya.
- Akun dengan aktivitas operasional dinonaktifkan ketika dihapus, sehingga riwayat tetap ada. Produk yang diarsipkan tetap muncul pada struk dan dapat diretur melalui ledger stok.
- Profil memperbarui identitas pelanggan tanpa membolehkan perubahan credit limit lewat mass assignment. Login telepon dan penolakan akun nonaktif diperiksa.
- Laporan menghitung gross, discount, refund, net, penerimaan per metode, aging piutang, stok, dan aktivitas staf. Uang menggunakan integer minor units; tampilan mempertahankan pecahan dan mengikuti locale.

## QA browser

Chrome headless dengan viewport desktop 1440×900 dan mobile 375×812. Pengujian meliputi login, pilihan bahasa, navigasi operasional, settings persist, pembuatan staf, submit/approve opname, keyboard/Escape dialog inventory, pencarian POS, keranjang, pembayaran, struk, refund, penutupan shift, checkout customer, dan penolakan akses customer ke data staf/keuangan. Halaman yang diperiksa tidak mempunyai overflow horizontal pada viewport tersebut; tabel lebar memiliki scroll di dalam container.

Screenshot akhir:

- [Struk desktop](docs/qa/screenshots/receipt-desktop.png)
- [POS mobile](docs/qa/screenshots/pos-mobile.png)
- [Order customer mobile](docs/qa/screenshots/customer-order-mobile.png)

## Batas verifikasi

- Provider payment live belum dipilih/dikonfigurasi. Adapter signed-webhook adalah kontrak integrasi yang sudah diuji; pembuatan sesi checkout dan transfer/refund lewat API provider belum dijalankan. Pencatatan refund toko tidak mengirim dana otomatis.
- Pengiriman email sungguhan belum diuji. Pengujian auth/reset memakai mail array; event notifications operasional tersimpan lewat kanal database.
- Pengujian konkurensi membuktikan skenario stok terakhir dengan dua kasir. Load test besar, gangguan jaringan berkepanjangan, dan seluruh kombinasi race operasional belum diklaim teruji.
- Migrasi diuji pada fixture fresh dan contoh ledger legacy. Isi database existing/VPS tidak diaudit atau dimigrasikan langsung. Data identitas/shift duplikat dan bukti pembayaran lama yang tidak lengkap perlu direkonsiliasi pada salinan database sebelum penggunaan operasional.
- Pajak, multi-outlet, promosi bertingkat, dan campuran banyak metode tender dalam satu POS belum diaktifkan. POS mendukung satu metode pembayaran per transaksi serta deposit tunai + sisa utang; pembayaran order dapat dicatat bertahap dengan metode berbeda.

Panduan menjalankan project dan mengulangi QA ada di [README.md](README.md). Daftar implementasi ada di [tasklist.md](tasklist.md).

## Figcraft SOP pilot · 30 October 2026

Applied the product-design SOP to customer checkout/payment/confirmation in the same native design file. Corrected implicit payment selection, category open-state behavior, channel destinations and confirmation metadata; added scoped Auto Layout/paint styles and reviewed renders. [Findings, evidence and limitations](design/figcraft/soft-neobrutalism/SOP_PILOT_QA.md). This is design-only work; no application/database changes or runtime accessibility claims.

## Figcraft typography · 31 October 2026

Aligned customer design typography with the local web: Georgia headings and system UI body, controls and prices. Adjusted hero spacing, emphasized action labels, updated foundation examples and repeated text styles, and saved the same native design file. Reviewed 44 main screen renders and 12 representative overlays across mobile/desktop and light/dark. [Typography decisions, evidence and limits](design/figcraft/soft-neobrutalism/TYPOGRAPHY_QA.md). No Laravel runtime changes.

## Figcraft orders and receipts · 31 October 2026

Reworked customer order history into product cards with per-order receipt actions and completed-order reorder review. Added tablet designs and receipt variants for percentage/fixed payment promotions, with separate product discounts, customer service fee, shipping and final total. Reviewed 30 light/dark mobile/tablet/desktop frame renders; corrected currency alignment, total row sizing and tablet navigation. Final text bounds check found no parent overflow and demo receipt totals reconcile. [Frame IDs, calculations, evidence and implementation limits](design/figcraft/soft-neobrutalism/orders/README.md). Design/prototype changes only; live cart/payment logic and runtime accessibility remain untested.

## Figcraft payment fees and delivery radius · 1 November 2026

Added QRIS 0.7% and e-wallet Rp2.000 example fee information per payment type/channel, synchronized fee totals and new receipt previews, and free/paid/outside/unknown/pickup delivery designs. Radius rules: <5 km free, 5–<20 km Rp10.000, ≥20 km unavailable; pickup free. Mobile/tablet/desktop and light/dark layouts included. Inspected 252 frames and checked all 192 payment-frame destinations and text bounds; no missing target roots or accidental payment text overflow after fixing tablet symbols. Mobile scroll clipping is intentional. Generated 96 PNG examples and refreshed main PDF/payment exports; reviewed distinct fee/radius layouts and corrected dark wordmark contrast. [Rules, examples, scope and runtime limitations](design/figcraft/soft-neobrutalism/fees-radius/README.md). Design/prototype only: actual coordinate lookup, backend fee/shipping computation, provider configuration and runtime accessibility were not implemented or tested.

## Figcraft CMS workspace · 1 November 2026

Revamped the CMS layout in the same native file, with desktop expanded/compact sidebar, tablet drawer/table scroll, mobile product cards, and light/dark variants. Included all 23 source navigation entries plus five report subpages and the Debt Dashboard (29 destinations), with profile in the account menu. Representative product forms, validation, detail/archive/filter/account overlays and reusable control states accompany the shell; other page contents are out of scope. Rendered/exported 45 targets, reviewed the eight main layouts and overlay/component patterns, and corrected icon alignment, pagination wrapping, select/upload affordances, input contrast and semantic feedback. Final text-bounds and native destination checks found no accidental overflow or invalid targets. [Menu inventory, frame IDs, preview files and prototype limitations](design/figcraft/soft-neobrutalism/cms/README.md). Local port 8000 was unavailable, so navigation coverage was checked against source rather than authenticated runtime. No Laravel/database implementation changes; actual forms, CRUD/search/filter and accessibility runtime QA remain pending.

## Revisi storefront dan login · 27 Desember 2026

Navbar storefront mengelompokkan Toko dan Pesanan saya dengan penanda halaman aktif. Landing menggunakan gutter konsisten, judul dua bagian dan grid kategori. Auth memakai panel berilustrasi di desktop dan tablet, dengan form langsung terlihat di HP. Pemilih bahasa menampilkan ID atau EN dan menerapkan pilihan lewat POST dengan CSRF. Aksen rose untuk aksi utama dan mint untuk navigasi memperjelas hierarki di atas permukaan gelap bernuansa plum. Palet katalog mengurangi kontras berlebihan pada pengganti gambar produk.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build` | PASS, 241 modul |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion pada SQLite in-memory |
| `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff --check` | PASS |
| Contrast sampel | PASS, teks utama dark 16,22:1, teks sekunder dark 9,30:1, tombol utama dark 7,84:1, batas input dark 3,74:1, tombol utama light 9,05:1 |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS, 40 render guest dalam dua tema pada 320, 390, 834 dan 1440 px. Keyboard dan fokus menu, pergantian ID/EN, tema setelah reload, visibilitas kata sandi, kredensial salah, keranjang, checkout dan POS lulus. Tidak ada error JavaScript tak tertangani. |
| Server review di LAN | PASS, halaman depan dan login memberi HTTP 200 saat diakses dari Mac |
| Browser HP fisik atau Safari | NOT RUN |

Overflow awal di 320 px diperbaiki dengan kontrol keranjang dan wordmark yang lebih ringkas. Sampel screenshot ditinjau dalam dua tema pada desktop, tablet dan mobile. Tes footer menunggu history overlay selesai dipulihkan sebelum memeriksa jarak dari cart dock. Pengujian transaksi browser hanya menggunakan fixture SQLite di direktori sementara. Audit diterapkan pada Blade, CSS dan JS dengan ilustrasi Warbun yang sudah ada. Dokumen desain native tidak diedit.

## Etalase landing Warbun · 27 Desember 2026

Hero baru menonjolkan pencarian, lalu memberi akses ke kategori aktif dan pesanan. Kartu etalase menampilkan kategori, nama, harga, foto produk saat tersedia, serta status stok habis. Tautan produk memakai dialog pemilih jumlah yang sama dengan katalog dan tetap membuka detail dengan JavaScript dimatikan. Pencarian dan kategori memakai parameter katalog yang sudah berlaku. Harga, stok dan daftar produk berasal dari database.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff --check` | PASS |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion pada SQLite in-memory |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada fixture SQLite. Foto dimuat, pencarian Indomie dan filter kategori membuka hasil yang benar, Enter membuka pemilih produk, dua item masuk ke keranjang, dan Escape mengembalikan fokus. Skenario regresi toko dan CMS juga lulus. |
| Uji ulang layout landing setelah penyesuaian grid | PASS, 56 render Chrome pada 14 lebar antara 320 dan 1440 px dalam dua tema serta ID dan EN. Tautan detail produk berfungsi saat JavaScript dimatikan. Screenshot desktop, tablet dan mobile ditinjau. |
| Landing dan aset hero melalui alamat LAN | PASS, HTTP 200 dari Mac |
| Browser Safari dan HP fisik | NOT RUN |

Visual hero dibuat dengan ImageGen bawaan sebagai ilustrasi suasana, lalu disimpan sebagai WebP 1200 px dan 640 px pada commit `5bb0f15`. Aset tersebut diganti ikon pada revisi berikutnya.

> Generate one landscape 4:3 editorial website photograph for Warbun, an Indonesian neighborhood grocery shop. A lively, warm, believable small Indonesian warung seen at counter height: hanging strips of colorful generic snack sachets on the upper left, neatly packed staples and colorful tins along mint teal painted shelves, wicker tray of limes and chilies and a small bag of rice on the warm wood counter in the foreground. Late-afternoon light from the right, restrained rich burgundy accents and muted mustard, teal woodwork, natural film grain and texture. Tight, layered composition with the most important shop details in the central 75% so the picture can crop to landscape 16:10 on mobile. Photorealistic editorial photography, eye-level, inviting, everyday, no people. No text, typography, signs, readable brands, logos, price tags or UI. This is atmosphere, not a catalog product image.

## Ikon dan animasi landing · 27 Desember 2026

Foto hero dan foto pada kartu etalase digantikan ikon Warbun. Panel dan kartu memakai permukaan netral dengan aksen burgundy pada tema terang dan rose pada tema gelap. Empat ikon hero masuk bergantian dengan animasi CSS satu kali. Pengaturan reduced motion langsung menampilkan posisi akhir. Pencarian, filter kategori, pemilih jumlah dan tautan keranjang tetap tersedia. Perubahan ditinjau dengan product-design SOP dan panduan Antislop UI/responsive.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff HEAD --check` | PASS |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion di SQLite in-memory |
| Uji ulang layout landing di Chrome | PASS, 56 render pada lebar 320–1440 px, light/dark dan ID/EN. Tautan detail tetap berfungsi dengan JavaScript dimatikan. |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS setelah build selesai. Animasi satu kali dan reduced motion terverifikasi. Pencarian, kategori, fokus keyboard, picker dan tambah dua item juga lulus. |
| Server review LAN | PASS, landing HTTP 200 dari Mac |
| Browser Safari dan HP fisik | NOT RUN |

## Feedback dan sinkronisasi keranjang · 27 Desember 2026

Pada HTTP jaringan lokal, keranjang sebelumnya tersimpan sebelum pemanggilan `crypto.randomUUID()` yang tidak tersedia di konteks tersebut. Proses berhenti sebelum event pembaruan, sehingga badge dan toast tertinggal. Mutasi keranjang sekarang menyimpan item, mereset kunci checkout, lalu memberi tahu tampilan. Checkout membuat kunci lewat `getRandomValues()` saat diperlukan dan menggunakannya ulang sampai isi keranjang atau pilihan checkout berubah.

Penambahan dari katalog dan detail menampilkan toast berisi nama dan jumlah produk. Pemilih jumlah menampilkan konfirmasi di dialog, termasuk batas stok. Badge header, ringkasan bawah dan jumlah per produk diperbarui pada perubahan lokal serta antar-tab. Detail tetap terbuka setelah penambahan. Dialog mendukung label tombol jumlah, fokus yang tetap terarah saat item diubah atau dihapus, dan lebar penuh pada layar kecil. Harga, stok dan total transaksi tetap diperiksa server saat checkout.

| Pemeriksaan | Hasil |
| --- | --- |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion di SQLite in-memory |
| `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff --check` | PASS |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS. Toast sukses dan batas stok, detail tetap terbuka, pilih jumlah dan hapus via keyboard, badge dan label jumlah lintas tab, serta pemesanan pada fixture lulus. Chromium menguji jalur checkout tanpa `randomUUID`. |
| Chromium HTTP melalui host QA lokal | PASS. Konteks HTTP non-secure terverifikasi, toast dan badge langsung berubah, kunci checkout bertahan lalu berubah setelah edit isi keranjang. Screenshot pada 320 px dikaji ulang setelah memperbaiki lebar dan susunan kontrol dialog. |
| Server review di LAN | PASS, `/shop` HTTP 200 dari Mac |
| Browser HP fisik atau Safari | NOT RUN |

## Katalog interaktif dan kontrol jumlah · 27 Desember 2026

Katalog menampilkan hasil awal dari Blade. Setelah itu browser mengambil data produk JSON dari rute `/shop` yang sama dan membangun ulang kartu melalui template Blade bersama. Search memakai debounce 350 ms dan membatalkan permintaan lama. Kategori, pagination, hapus filter, dan Back memakai URL yang dapat dibuka langsung tanpa reload saat berinteraksi. Data dan penyaringan tetap berasal dari server. Jika permintaan gagal, katalog menampilkan pesan dan aksi coba lagi.

Kartu dengan barang di keranjang menampilkan tombol minus, input jumlah, dan tombol plus. Mengubah jumlah ke nol menampilkan tombol tambah kembali. Kuantitas tersinkron dengan badge dan ringkasan keranjang. Kontrol dibawa keluar dari area yang tertutup toast atau dock saat pengguna menambah barang di layar sempit.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build`, `vendor/bin/pint --test`, `node --check resources/js/catalog.js`, `git diff --check` | PASS |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion di SQLite in-memory |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS. Ketik cepat menghasilkan satu permintaan, kategori dan pagination bekerja tanpa mengganti dokumen, Back memulihkan filter, dan kegagalan jaringan bisa dicoba lagi. Kontrol jumlah, hapus pada nol, batas stok, badge antar-tab, picker dan checkout lulus. |
| Uji Chrome HTTP setelah penyesuaian posisi kontrol | PASS. Stepper grid/list pada 320 px dan desktop dark diperiksa. Kontrol terlihat di atas toast, hasil lama diabaikan saat query berubah, dan Enter tetap mengirim form saat JavaScript dimatikan. |
| Safari dan HP fisik | NOT RUN |

## Navbar atas storefront di HP · 27 Desember 2026

Di bawah 768 px, pengunjung melihat tombol Masuk tanpa ikon akun di navbar atas. Pelanggan yang sudah login melihat ikon akun, dengan keranjang dan pengaturan tema tetap dapat digunakan. Jarak antara kontrol atas menjadi 8 px. Menu akun pengunjung di desktop dan navigasi bawah HP tetap memakai perilaku sebelumnya.

Validasi browser menggunakan fixture SQLite terisolasi. Pemeriksaan mobile mencakup lebar 320 dan 390 px, visibilitas kontrol sesuai sesi, target 44 px, serta menu akun pelanggan melalui keyboard.

- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs`. Kedua status sesi sesuai, tanpa overflow horizontal. Menu desktop tetap bisa dipakai dengan keyboard dan menu akun pelanggan di HP terbuka dalam viewport. Screenshot 320 px untuk kedua status ditinjau.
- PASS — `npm run build`, `php vendor/bin/phpunit --no-progress` (117 tes, 962 assertion), `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, dan `git diff --check`. Landing server LAN merespons HTTP 200 dari Mac.
- NOT RUN — Safari dan HP fisik.

## Ilustrasi warung dan navbar bersama · 27 Desember 2026

Landing memakai SVG warung yang sama dengan halaman autentikasi. Gerak masuk ilustrasi dan kanopi diputar sekali melalui CSS dan mengikuti preferensi reduced motion. Storefront dan halaman autentikasi memakai satu header Blade dengan keranjang, tema dan menu akun. Pengunjung menemukan Masuk dan Daftar di menu akun. Pelanggan yang login menemukan Profil, Pesanan saya, Alamat dan Keluar. Menu juga menyediakan pilihan bahasa dan akses Toko pada HP. Tombol submit pada formulir login tetap tersedia.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff --check` | PASS |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion pada SQLite in-memory |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS. Animasi dan reduced motion, badge keranjang yang terbawa ke login, keyboard menu akun dan bahasa, pilihan ID/EN, serta alur katalog dan checkout lolos. |
| Review header landing dan login | PASS di Chrome pada lebar 320, 390, 834 dan 1440 px dalam light/dark. Posisi kontrol header sama pada kedua halaman, menu berada dalam viewport, dan confirm-password sebagai pelanggan menampilkan Profil dan Keluar. Screenshot HP dan desktop ditinjau. |
| Review server LAN | PASS, landing dan login masing-masing HTTP 200 dari Mac |
| Safari dan HP fisik | NOT RUN |

## Toggle mode gelap di menu akun · 27 Desember 2026

Navbar storefront dan autentikasi menempatkan toggle Mode gelap satu grup dengan pengaturan bahasa dalam menu akun. Toggle menampilkan status aktif, menu tetap terbuka saat tema diganti, dan preferensi tersimpan lintas halaman melalui mekanisme tema yang ada. CMS masih memakai kontrol tema di navbar operasional.

- PASS — `npm run build`, `php vendor/bin/phpunit --no-progress` (117 tes, 962 assertion), `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, dan `git diff --check`.
- PASS — Chrome pada 320 dan 1440 px. Screenshot light/dark ditinjau. Toggle dan pemilih bahasa terlihat dalam dropdown, dropdown tetap terbuka setelah klik, dan tema terbawa dari landing ke login.
- NOT RUN — Safari dan HP fisik.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs`. Toggle bisa digunakan melalui keyboard sebelum login dan melalui menu pelanggan setelah login. Perubahan tema tersimpan setelah reload.

## Katalog dengan panel pemesanan produk · 27 Desember 2026

Pola navigasi kategori dan panel pemilihan produk diperiksa melalui referensi ESB di browser. Katalog Warbun memakai daftar sebagai tampilan awal di HP jika belum ada preferensi tersimpan, opsi grid, dan deretan kategori yang tetap dapat dijangkau saat digeser. Judul, foto atau placeholder, harga, stok, dan deskripsi panel berasal dari data produk Warbun. Pilihan jumlah memperbarui subtotal memakai nilai minor dari server. Konfirmasi menutup panel, menampilkan toast, dan memperbarui keranjang serta kontrol pada kartu.

Panel dapat dibuka melalui `?product=ID#add-menu`. Filter katalog bertahan ketika panel dibuka, ditutup, dimuat ulang, atau dibuka lagi melalui Back dan Forward. Permintaan pencarian yang sedang menunggu diproses setelah panel selesai ditutup. Ruang lingkupnya adalah pemesanan barang Warbun dengan checkout ambil di toko atau kirim. Katalog saat ini memakai SKU stok yang sudah ada.

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `git diff --check` | PASS |
| `php vendor/bin/phpunit --no-progress` | PASS, 117 tes dan 962 assertion pada SQLite in-memory |
| Review Chrome dengan server QA | PASS, 320, 390, 834 dan 1440 px dalam dua tema. Panel dan aksi tambah terlihat, retry berfungsi setelah permintaan produk gagal, dan pencarian tertunda diterapkan setelah dialog ditutup. Screenshot katalog dan panel HP serta desktop ditinjau. |
| Safari dan HP fisik | NOT RUN |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS setelah penyesuaian akhir. Link langsung dan reload membuka item yang benar, Back menutup dan Forward membuka lagi, panel memberi subtotal langsung, checkout berhasil pada fixture, dan tidak ada error JavaScript yang tidak tertangani. |

## Pagination katalog dan riwayat panel produk · 27 Desember 2026

Render awal `/shop` sekarang membuat tautan pagination langsung di Blade. Sebelumnya, Laravel merender objek view pagination menjadi string sebelum Blade menerima nilainya, sehingga HTML tampil sebagai teks. Respons filter AJAX tetap mengirim markup tautan yang dirender Laravel.

Tes browser awal juga menemukan panel bisa berhenti di “Memuat produk” pada urutan Back lalu Forward yang cepat. Event penutupan lama kini diabaikan bila panel sudah terbuka lagi, sehingga permintaan detail baru tetap berjalan.

- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 118 tes dan 970 assertion, termasuk regresi markup pagination awal dan JSON.
- PASS — `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, `node --check resources/js/store-overlays.js`, dan `git diff --check`.
- PASS — Chrome 360 × 800, dark mode dengan keranjang aktif. Previous/Next tampil sebagai kontrol navigasi. Halaman kedua bekerja saat JavaScript dimatikan dan berganti tanpa reload pada mode interaktif.
- PASS — Playwright `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` setelah perbaikan, ditambah 12 siklus Back/Forward cepat yang membuka item yang benar. Screenshot pagination 360 px ditinjau.
- NOT RUN — Safari dan HP fisik.

## POS melalui HTTP LAN dan Etalase kosong · 27 Desember 2026

Commit `d436752`. Pada HTTP LAN, browser tidak menyediakan `crypto.randomUUID()`, sehingga inisialisasi POS berhenti sebelum mengambil produk. POS sekarang memakai pembuat ID permintaan yang juga dipakai checkout storefront. Etalase tanpa rak membuka formulir rak pertama dan daftar produk tanpa lokasi saat halaman dimuat.

| Pemeriksaan | Hasil |
| --- | --- |
| Database development, pemeriksaan baca saja | PASS. Ada 53 produk, 52 aktif dengan stok, dan 0 rak. Action katalog POS mengembalikan 52 produk. |
| `node scripts/qa-final-revamp.cjs` dengan `QA_INTERACTIONS_ONLY=1` | PASS pada Chrome dan SQLite disposable. Playwright menonaktifkan `crypto.randomUUID()` di POS. Katalog, dialog produk, transaksi kasir, kembalian, dan struk fixture lulus. Reload layout rak dan daftar isi rak juga lulus. |
| `php vendor/bin/phpunit --no-progress` | PASS, termasuk formulir rak pertama, produk yang langsung terlihat, dan katalog POS tanpa rak. |
| Login POS aktual dari HP fisik | NOT RUN. Server LAN aktif. Rak dan lokasi fisik perlu diisi berdasarkan penataan toko. |

## Opsi produk dari CMS sampai laporan · 27 Desember 2026

Commit `4bdc023`. CMS menyimpan grup opsi dengan ID stabil. Varian memilih SKU yang menentukan harga dasar dan stok. Checkout menilai pilihan, kuantitas, stok total per SKU, dan revisi opsi di server. Pesanan menyimpan pilihan dan catatan saat transaksi. Retur memilih baris pesanan, dan laporan mengambil nama dan tambahan harga dari snapshot.

| Pemeriksaan | Hasil |
| --- | --- |
| `php vendor/bin/phpunit --no-progress` | PASS, 122 tes dan 1.049 assertion pada SQLite in-memory. Kasus opsi mencakup izin, harga server, kurangi stok per SKU, harga berubah, opsi dinonaktifkan, replay checkout, pembatalan, retur per baris, dan periode laporan retur. |
| `node scripts/qa-product-options.cjs` | PASS pada Chrome dengan fixture SQLite disposable. Buat opsi dari CMS, panel HP 360 × 800 light/dark, pemilihan keyboard, edit keranjang, login dan checkout, pesanan ulang dengan opsi lama, monitoring, retur, dan laporan. Screenshot kedua tema ditinjau. |
| `node scripts/qa-final-revamp.cjs` dengan `QA_INTERACTIONS_ONLY=1` | PASS untuk regresi storefront, akun, pagination, Back/Forward, keranjang, checkout, pemulihan error quote, POS, tata letak rak, dan monitor mobile. |
| `php scripts/qa-product-options-mysql.php setup/worker/verify` | PASS pada schema MySQL disposable. Rollback dan pemasangan ulang mempertahankan transaksi lama. Dua checkout berebut SKU varian terakhir menghasilkan satu pesanan, satu permintaan pembayaran, satu pergerakan stok, dan stok akhir nol. Replay mengembalikan pesanan yang sama. |
| `npm run build`, `vendor/bin/pint --test`, `node --check` untuk skrip browser, `git diff --check` | PASS. |
| Database development LAN | PASS. Backup dibuat sebelum migrasi aditif. Migrasi opsi diterapkan dan jumlah produk serta rak diperiksa ulang. `/shop` mengembalikan HTTP 200 pada alamat LAN. |
| Safari dan HP fisik | NOT RUN. |

## Pencarian bawaan DataTables · 28 Desember 2026

Commit `7be984a`. Kolom pencarian lima daftar Data master dan Pelanggan berada di dalam DataTables. Form filter Pelanggan dan Piutang membawa kata kunci saat filter diterapkan. Tautan lama dengan parameter `search` dibaca saat halaman dimuat.

- PASS — `node scripts/qa-records.cjs` pada Chrome dan SQLite disposable. Delapan daftar memiliki satu input pencarian di dalam tabel pada 390, 834, dan 1440 px, dalam dua tema. Pencarian lima data master, penghapusan kata kunci dari URL lama, serta penerapan filter Pelanggan dan Piutang bersama kata kunci lulus. Screenshot Jenis produk desktop gelap dan Pelanggan HP gelap diperiksa.
- PASS — `node scripts/qa-cms-tables.cjs` pada Chrome dan SQLite disposable, 24 route dan 28 tabel. PHPUnit 131 tes dan 1.139 assertion pada SQLite in-memory. Build, Pint, sintaks JavaScript, dan `git diff --check` lulus.
- NOT RUN — Safari dan HP fisik.

Pada percobaan awal, browser menemukan payload quote mengacu pada variabel yang salah. Setelah payload memakai representasi yang sama dengan checkout, kedua rangkaian browser lulus. Pengujian MySQL memakai schema disposable pada server yang sama karena proses MySQL kedua gagal dimulai akibat library Homebrew yang hilang.

## Validasi pembayaran POS · 28 Desember 2026

Commit `41f69e9`. Panel POS sebelumnya mengizinkan pengiriman nominal Rp0 atau kurang dari total. Server memakai pesan yang sama untuk kekurangan pembayaran, total nol, dan syarat pembayaran utang. Dialog sekarang memperlihatkan total, sisa pembayaran, dan tombol **Isi sesuai total**. Total nol, pembayaran kurang, serta uang muka yang menyamai atau melebihi total diblokir dengan pesan sesuai kondisi.

| Pemeriksaan | Hasil |
| --- | --- |
| `php vendor/bin/phpunit --no-progress` pada SQLite in-memory | PASS, 123 tes dan 1.065 assertion. Regresi POS memeriksa nominal kurang, pelanggan untuk utang, uang muka penuh, diskon yang menghabiskan total, dan pembayaran pas. Permintaan invalid mempertahankan stok serta jumlah pembayaran dan penjualan. |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada Chrome dengan fixture SQLite disposable. Mencakup nominal kurang, pengisian pas, pilihan utang tanpa pelanggan, pembayaran tunai, dan kembalian pada struk. |
| Chrome 390 px, dark mode | PASS. Bantuan kekurangan terbaca, pengiriman diblokir saat nominal kurang, tombol pengisian pas bisa dipakai dengan keyboard, dan tombol bayar tetap terlihat. Penjualan valid dan kembalian diverifikasi pada database uji. |
| `npm run build`, Pint, sintaks JavaScript, dan `git diff --check` | PASS. |
| POS server LAN | PASS. Panel pembayaran terbaru terbuka di Chrome melalui HTTP LAN. Pengujian ini berhenti sebelum pengiriman transaksi. |
| HP fisik dan transaksi toko aktual | NOT RUN. |

## Cetak struk di tab baru · 28 Desember 2026

Commit `c0aa0df`. Saat cetak otomatis dipilih, POS membuka tab cetak dari aksi bayar dan memuat struk ke tab itu setelah transaksi berhasil. POS mengosongkan keranjang dan siap untuk transaksi berikutnya. Saat browser memblokir tab, POS menampilkan tautan **Cetak struk** untuk transaksi yang sudah tersimpan. Tombol cetak pada preview riwayat juga membuka tab baru dengan ukuran kertas yang dipilih.

| Pemeriksaan | Hasil |
| --- | --- |
| `php vendor/bin/phpunit --no-progress` | PASS, 123 tes dan 1.065 assertion pada SQLite in-memory. |
| `node scripts/qa-barcode.cjs` dengan fixture SQLite disposable | PASS. Kegagalan pengiriman menutup tab sementara dan mempertahankan keranjang. Retry memakai ID permintaan yang sama. Pembayaran berhasil membuka struk di tab terpisah. Cetak manual, simulasi blokir tab di lebar 390 px, preview tanpa cetak otomatis, PDF 58/80 mm, dan reload tab cetak lulus. |
| Riwayat POS di server LAN | PASS melalui Chrome 390 px. Cetak manual membuka tab terpisah dengan kertas 58 mm. Dialog cetak disimulasikan dan transaksi lama hanya dibaca. |
| `npm run build`, Pint, pemeriksaan sintaks JavaScript, dan `git diff --check` | PASS. |
| Printer fisik | NOT RUN. |

## Tema pagination katalog · 28 Desember 2026

Commit `a7a1262`. Pagination bawaan mengikuti preferensi gelap sistem. Pada Chrome dengan sistem gelap dan Warbun terang, latar tombol Next tercatat `rgb(31, 41, 55)`. Katalog sekarang memakai satu template Blade untuk render awal dan respons pencarian, dengan warna dari tema Warbun dan label sesuai bahasa. Layar sempit menampilkan halaman aktif serta kontrol sebelumnya dan berikutnya.

- PASS — Chrome pada `http://localhost:8000/shop`, lebar 360 dan 1440 px, tema Warbun terang dan gelap dengan preferensi sistem yang berlawanan. Screenshot ditinjau. Pindah halaman lewat keyboard memperbarui konten tanpa reload dan memindahkan fokus ke status katalog. Tautan tetap bekerja saat JavaScript dimatikan.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` pada fixture SQLite disposable. Termasuk tema pagination, pencarian, pagination tanpa reload, katalog, checkout, dan POS.
- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 123 tes dan 1.070 assertion. `npm run build`, Pint, pemeriksaan sintaks skrip browser, dan `git diff --check` juga lulus.
- NOT RUN — Safari dan HP fisik.

## Foto produk dan watermark katalog · 28 Desember 2026

Commit `ba27545`. Database development lokal sudah dibackup sebelum impor. `public/storage` sebelumnya menunjuk ke checkout lama. Symlink dibuat ulang dengan `php artisan storage:link`. Seluruh 53 foto disimpan sebagai WebP 640 × 640 melalui disk `public` yang dipakai CMS. Ada 40 foto referensi kemasan dan 13 foto referensi produk generik. Sumber per SKU dicatat di `storage/app/private/product-image-sources.json`. Foto beras dari Wikimedia Commons memiliki berkas atribusi di samping gambar.

Watermark warbun tampil di kanan atas foto kartu katalog. Halaman detail dan edit produk di CMS memperlihatkan foto yang tersimpan, dan formulir edit menampilkan pesan validasi unggahan.

| Pemeriksaan | Hasil |
| --- | --- |
| Validasi database dan HTTP di localhost | PASS. Seluruh 53 SKU cocok dengan manifest. Semua URL mengembalikan HTTP 200 dengan format dan ukuran file yang sesuai. Berkas atribusi beras dapat dibuka. |
| Chrome desktop 1440 px dan emulasi HP 360 px | PASS. Foto dan posisi watermark diperiksa di kartu awal, kartu hasil pencarian AJAX, serta daftar mobile pada mode gelap. Foto berhasil dimuat di panel produk dan preview detail serta edit CMS. Tangkapan layar desktop dan mobile ditinjau. |
| `php vendor/bin/phpunit --no-progress` | PASS, 124 tes dan 1.077 assertion pada SQLite in-memory, termasuk URL foto di katalog dan panel produk. |
| `npm run build`, `vendor/bin/pint --test`, dan `git diff --check` | PASS. |
| Safari dan HP fisik | NOT RUN. |

## Foto produk di landing, keranjang, dan POS · 28 Desember 2026

Commit `d29a5ca`. Etalase landing membaca foto dari disk publik CMS dan menampilkan watermark Warbun. Panel ringkas dan halaman keranjang memuat foto terbaru berdasarkan ID produk, termasuk untuk keranjang lama yang belum menyimpan foto. Di POS, foto muncul di kartu, dialog produk, dan daftar keranjang, termasuk saat produk dimasukkan lewat barcode. Produk tanpa foto memakai ikon.

| Pemeriksaan | Hasil |
| --- | --- |
| `php vendor/bin/phpunit --no-progress` | PASS, 126 tes dan 1.096 assertion di SQLite in-memory. Termasuk sumber foto landing, perubahan foto di quote, produk offline di storefront, serta respons katalog dan barcode POS. |
| Playwright Chrome pada SQLite disposable | PASS pada desktop 1440 px dan emulasi HP 360 px. Foto dan ikon fallback diperiksa di landing, panel dan halaman keranjang, SKU hasil pencarian POS, dialog, dan keranjang POS. Mengubah foto di fixture memperbarui keranjang tanpa mengubah jumlah. Hasil screenshot ditinjau setelah memperbaiki foto landing yang terpotong dan kontrol keranjang yang bertumpuk di HP. |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada uji ulang dengan database disposable. Mencakup landing, tema dan bahasa, interaksi keranjang, checkout, pembayaran POS, dan struk. Percobaan awal gagal pada satu pemeriksaan penggantian bahasa di login. Kegagalan tersebut tidak muncul pada uji ulang. |
| `npm run build`, `vendor/bin/pint --test`, `node --check` untuk modul terkait, dan `git diff --check` | PASS. |
| Landing di server localhost | PASS. Respons HTTP 200 memuat URL foto dari database development. |
| Safari, HP fisik, dan scanner fisik | NOT RUN. |

## Foto produk di port development 8080 · 28 Desember 2026

Commit `6163d67`. Sebelum perbaikan, HTML dari port 8080 masih membentuk URL foto ke port 8000 dari `APP_URL`. Disk publik sekarang memakai path `/storage` pada environment local dan testing, sehingga browser mengambil foto dari port yang sedang dibuka.

- PASS — Pemeriksaan HTTP pada server pengguna di port 8080. Landing dan katalog memakai path relatif ke host yang sama. Semua 53 file gambar mengembalikan HTTP 200 dengan tipe WebP.
- PASS — Chrome memuat foto dari port 8080 di landing, keranjang, daftar produk POS, dan preview edit CMS.
- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 126 tes dan 1.096 assertion. URL foto landing dan katalog diperiksa dengan nilai `/storage/...` yang eksplisit. Pint dan `git diff --check` lulus.

## Warna hover baris tabel CMS · 28 Desember 2026

Commit `797f759`. Di Riwayat Penjualan, hover dark mode sebelumnya memakai latar `rgb(250, 249, 246)` dengan teks terang. Aturan hover bersama sekarang memakai token tema Warbun dan berlaku pada perangkat yang mendukung hover. Tabel Audit memakai aturan yang sama dengan tabel CMS lain.

- PASS — Chrome 1440 dan 390 px, terang dan gelap, di Riwayat Penjualan, Produk, dan Audit dengan database disposable. Kontras teks sel yang diukur pada baris hover mencapai minimum 6,09:1 di tema terang dan 6,45:1 di tema gelap. Screenshot Riwayat Penjualan ditinjau. Tautan struk tetap bisa dibuka dengan keyboard.
- PASS — Chrome di server development port 8080. Hover Riwayat Penjualan dark mode memakai latar `rgb(48, 45, 40)` pada 1440 dan 390 px.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` pada fixture SQLite. Regresi baru memeriksa hover Riwayat Penjualan dan Audit pada dua tema. Alur checkout, pembayaran POS, dan struk juga lulus.
- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 126 tes dan 1.096 assertion. `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, dan `git diff --check` lulus.

## DataTables untuk seluruh tabel CMS · 28 Desember 2026

Commit `25d8d0d`. Ada 28 tabel di 24 halaman CMS. Sebanyak 18 tabel berpaginasi menjalankan pencarian, pengurutan, dan pengambilan halaman melalui kueri server yang mempertahankan filter serta akses route. Tabel ringkasan dan laporan yang sudah dimuat bekerja langsung di browser. Form stok opname bisa diurutkan dan menjaga semua baris input di dalam formulir.

| Pemeriksaan | Hasil |
| --- | --- |
| `node scripts/qa-cms-tables.cjs` pada Chrome dan fixture SQLite | PASS. Seluruh 24 halaman dan 28 tabel berpindah antara viewport 1440 dan 390 px tanpa overflow dokumen. Pagination server, pengurutan nominal lewat keyboard, pencarian melewati halaman awal, pemulihan saat jaringan gagal, tautan edit, fallback tanpa JavaScript, dan isi form opname setelah pengurutan lulus. Screenshot Produk desktop terang dan HP gelap ditinjau. |
| Pemeriksaan tambahan endpoint tabel | PASS. 90 kueri pengurutan di 18 tabel server, pencarian status berbahasa Indonesia, dan navigasi fallback ke halaman 2 diperiksa pada SQLite disposable. |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada fixture SQLite terpisah. Termasuk filter Produk, hover dua tema, keranjang, checkout, struk, dan transaksi POS uji. |
| Pemeriksaan baca saja di development | PASS. Riwayat Penjualan dapat mencari pembayaran Tunai di port 8080. MySQL lokal mengembalikan hasil pencarian Produk dan pengurutan berdasarkan relasi kategori. |
| `php vendor/bin/phpunit --no-progress` | PASS, 128 tes dan 1.110 assertion pada SQLite in-memory. Regresi mencakup pencarian dan pengurutan lintas halaman, izin, serta validasi parameter. |
| `npm run build`, Pint, sintaks JavaScript, dan `git diff --check` | PASS. |
| Safari dan perangkat HP fisik | NOT RUN. |

## Grup menu sidebar CMS · 28 Desember 2026

Commit `a2f221d`. Dasbor dan POS menjadi tautan langsung. Operasional, Katalog & stok, Data master, Pelanggan & piutang, Laporan, dan Pengelolaan memakai disclosure bawaan browser. Grup halaman aktif terbuka saat halaman dimuat. Tautan dan grup ditampilkan berdasarkan izin yang sudah ada.

- PASS — Chrome desktop 1440 px dan drawer pada 320, 390, serta 834 px dengan fixture SQLite. Ada 29 tujuan dan enam grup. Desktop membuka serta menutup Laporan dengan keyboard, submenu aktif terbuka saat pindah halaman, dan Escape pada drawer mengembalikan fokus ke tombol menu. Screenshot desktop terang dan drawer gelap ditinjau.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` pada fixture SQLite, termasuk submenu Laporan, hover tabel, navigasi, checkout, dan pembayaran POS.
- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 129 tes dan 1.120 assertion. Regresi memeriksa grup terbuka pada route aktif dan hak akses pengguna yang hanya bisa membuka satu laporan. Build, Pint, sintaks JavaScript, serta `git diff --check` lulus.
- NOT RUN — Safari dan HP fisik.

## Setup demo di checkout baru · 28 Desember 2026

Commit `e302786`. `composer setup` memakai SQLite sebagai konfigurasi bawaan clone baru. `warbun:setup` membuat app key bila kosong, menyiapkan symlink storage, menjalankan migrasi, serta mengisi data demo. Seeder menambahkan denah sembilan rak dan foto berdasarkan SKU. Dua foto fixture disertakan setelah sumber aslinya gagal pada percobaan awal. Foto lain mengikuti manifest sumber.

| Pemeriksaan | Hasil |
| --- | --- |
| `composer setup` dari salinan repo yang belum memiliki `.env`, vendor, node_modules, atau database | PASS. Instalasi, migrasi, seeder, storage link, dan Vite build selesai. Ada 53 foto dengan URL publik HTTP 200 serta sembilan posisi rak tersimpan. |
| Setup ulang serta pengecekan perlindungan database | PASS. App key dan jumlah baris tetap sama saat setup diulang. `--skip-photos` mengisi 53 SKU tanpa foto. Database berisi pengguna tanpa penanda demo dan environment production ditolak. |
| MySQL pada schema disposable | PASS. Setup dengan `--skip-photos` menghasilkan 53 SKU dan sembilan rak. Schema sementara dibersihkan. |
| Chrome dari checkout baru | PASS. Foto dimuat di landing, katalog, dan POS. Etalase langsung menampilkan rak, isi rak bisa dibuka, dan akun kasir demo memiliki shift aktif. |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada SQLite disposable dengan denah baru, termasuk penyimpanan denah, checkout, dan transaksi POS uji. |
| `php vendor/bin/phpunit --no-progress`, Pint, `composer validate --no-check-publish`, dan `git diff --check` | PASS. PHPUnit 130 tes dan 1.131 assertion pada SQLite in-memory. Tes gambar memeriksa file fixture, atribusi, pengulangan unduhan, dan foto unggahan CMS. |
| Windows, Linux, dan perangkat HP fisik | NOT RUN. |

## Label jenis pesanan POS · 28 Desember 2026

Commit `61a2e3e`. Opsi Langsung dan Diantar memakai warna tema saat terpilih. Radio sejajar dengan teks di panel desktop dan dialog keranjang HP.

- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` pada Chrome dengan SQLite disposable. Label dapat diklik, tombol panah memindahkan fokus, dan kolom pengiriman mengikuti pilihan. Kontras teks pada kedua pilihan terpilih adalah 12,03:1 di tema terang dan 12,69:1 di tema gelap pada 1440 dan 390 px. Screenshot diperiksa. Pengujian tambahan pada 320 dan 360 px memastikan radio dan teks sejajar tanpa overflow di tema gelap.
- PASS — `npm run build`, `php vendor/bin/phpunit --no-progress` pada SQLite in-memory (130 tes, 1.131 assertion), `vendor/bin/pint --test`, `node --check scripts/qa-final-revamp.cjs`, dan `git diff --check`. Aset CSS hasil build mengembalikan HTTP 200 pada port development 8080.
- NOT RUN — Safari dan HP fisik.

## Alur kasir dan stok opname · 28 Desember 2026

Commit `a15b7cb`. POS menempatkan pencarian dan scanner di atas katalog, lalu memindahkan tutup shift ke panel yang bisa dibuka. Kartu produk memiliki aksi tambah langsung dan akses ke detail rak. Keranjang memperbarui jumlah dan total pada panel serta tombol mobile. Stok opname menyediakan pencarian nama, SKU atau barcode, filter status hitung, selisih langsung, dan riwayat dengan persetujuan. Input kosong dikecualikan dari pengiriman dan angka 0 tetap dihitung.

Pola pencarian, perubahan kuantitas di keranjang, dan tahap persetujuan opname merujuk pada panduan Shopify. Product Design SOP dan Antislop UI diterapkan pada layout Warbun. Frame POS `25060` diperiksa lewat FigCraft sebelum implementasi. [Pencarian POS](https://help.shopify.com/en/manual/sell-in-person/shopify-pos/inventory-management/searching-for-products), [perubahan keranjang](https://help.shopify.com/en/manual/sell-in-person/shopify-pos/order-management/edit-remove-item), [stok opname](https://help.shopify.com/en/manual/inventory-and-locations/inventory-counts).

| Pemeriksaan | Hasil |
| --- | --- |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS pada Chrome dan SQLite disposable. Aksi langsung dengan keyboard, fokus stepper, jumlah dan total mobile, pemulihan katalog/estimasi ongkir, serta pembayaran sampai struk lulus. |
| `node scripts/qa-cms-tables.cjs` | PASS. 24 route dan 28 tabel. Opname mempertahankan nilai saat diurutkan atau difilter, mengirim satu hitungan nol, membuka rincian historis, dan menerapkan perubahan hanya setelah persetujuan. |
| `node scripts/qa-barcode.cjs` dan `node scripts/qa-pos-categories.cjs` | PASS. Antrean scan, batas stok, retry pembayaran, struk tab baru, kategori dan pencarian gabungan, serta keyboard lulus. Runner kategori dijalankan dari salinan sementara dengan URL fixture QA. |
| Review tampilan Chrome | PASS untuk 12 screenshot POS/opname pada 390, 834, dan 1440 px, tema terang dan gelap. Kolom alasan dipindah ke area kirim, dan lokasi panjang dipindah ke dialog produk setelah review. Kontras contoh untuk teks tombol tambah 12,03:1 dan 12,69:1. |
| `php vendor/bin/phpunit --no-progress`, `vendor/bin/pint --test`, `npm run build`, sintaks JS dan `git diff --check` | PASS. PHPUnit 131 tes dan 1.139 assertion pada SQLite in-memory. |
| Safari, HP fisik, scanner dan printer fisik | NOT RUN. Struk diuji lewat preview/PDF dan perilaku tab di Chrome. |

## Data master dan pelanggan & piutang · 28 Desember 2026

Commit `d0a9c85`. Delapan tujuan sidebar dan layar turunannya memakai tabel dengan pemisah baris, status teks, serta form dengan label dan aksi konsisten. Ringkasan piutang memakai tiga nilai dari data yang sudah ada. Tabel tetap menggunakan DataTables. Product Design SOP dan Antislop UI dipakai bersama acuan shell CMS Warbun di FigCraft pada node `20805`.

Form edit pelanggan sekarang memuat data existing dan mengirim PUT. Daftar dan rincian menampilkan aksi sesuai izin. Filter lewat jatuh tempo memakai tanggal dan sisa tagihan positif. Dialog pembayaran mempertahankan input dan terbuka kembali saat validasi gagal. Tunai tersedia ketika shift kasir aktif.

| Pemeriksaan | Hasil |
| --- | --- |
| `node scripts/qa-records.cjs` pada Chrome dan SQLite disposable | PASS. 132 render dari 22 route × 3 ukuran × 2 tema. Pembuatan, pencarian DataTables, dan edit lima data master, edit pelanggan, filter lewat jatuh tempo, fokus/Escape dialog, koreksi nominal pembayaran setelah penolakan, dan batas izin kasir lulus. |
| `node scripts/qa-cms-tables.cjs` | PASS untuk 24 route dan 28 tabel, termasuk pengurutan, pagination, retry, dan regresi stok opname. |
| Pemeriksaan visual dan interaksi tambahan | PASS. Screenshot desktop dan mobile dari seluruh 22 route diperiksa. Penjajaran aksi diuji pada 320 dan 390 px. Ringkasan piutang diperiksa pada 390, 834, dan 1440 px di dua tema setelah memastikan nominal dan status terbaca. Enam belas render berbahasa Inggris pada 320 px dan pilihan tunai dengan shift aktif lulus. |
| PHPUnit, build, Pint, sintaks JavaScript, dan `git diff --check` | PASS. PHPUnit 131 tes dan 1.139 assertion pada SQLite in-memory. |
| Safari dan HP fisik | NOT RUN. |

## Posisi pencarian dan dialog pembayaran POS · 28 Desember 2026

Commit `2af05f3` menempatkan kontrol pencarian bawaan DataTables di kanan atas pada desktop dan tablet. Commit `84e6d3f` memfokuskan dan menyeleksi nominal saat dialog POS dibuka, mendekatkan tombol isi sesuai total, dan melipat diskon, catatan, serta ukuran struk ke Opsi transaksi. Dialog tampil di tengah pada desktop dan menempel di bawah pada HP.

- PASS — `node scripts/qa-records.cjs` pada Chrome dengan SQLite disposable. 132 render, termasuk posisi kanan pada 834/1440 px dan satu input di dalam panel tabel. Screenshot Jenis produk tema gelap diperiksa.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs`. Fokus nominal, ketik langsung, buka ulang dengan seleksi nominal, pilih pelanggan untuk pembelian utang, isi sesuai total, kembalian, dan penyelesaian pembayaran lulus.
- PASS — `node scripts/qa-barcode.cjs`. Fokus input dan posisi dialog di HP, retry transaksi, pencetakan struk 58/80 mm di tab baru, dan pemulihan saat popup diblokir lulus. Dialog tema gelap diperiksa pada 1440×900, 390×844, dan 320×480 px.
- PASS — PHPUnit pada SQLite in-memory, 131 tes dan 1.139 assertion. Build, Pint, sintaks JavaScript, dan `git diff --check` lulus.
- NOT RUN — Safari, keyboard virtual HP fisik, dan printer fisik.

## Pilihan metode bayar POS · 28 Desember 2026

Commit `2389079`. Tunai, transfer, dompet digital, QR, dan utang memakai kotak radio yang dapat diklik di sepanjang label dan dipilih dengan tombol panah. Chrome melalui `qa-final-revamp.cjs` dan `qa-barcode.cjs` lulus untuk klik label, keyboard, fokus nominal, pembayaran dan struk pada SQLite disposable. Tampilan di 390 dan 1440 px ditinjau. Perubahan ini dipakai kembali oleh alur POS bertahap.

## Pengguna dan akses staf · 28 Desember 2026

Commit `d434dc8`. Daftar staf memakai pencarian dalam DataTables. Tambah dan edit lewat halaman tersendiri. Hak akses dipisah menurut peran dan bisa dicari tanpa menghapus pilihan izin yang sudah dicentang.

- PASS — `node scripts/qa-users.cjs` pada Chrome dan SQLite disposable. 32 render di 320, 390, 834, dan 1440 px dalam dua tema. Tambah pengguna, validasi, edit peran dan status, pencarian izin, serta pembatasan aksi dan URL langsung untuk manajer lulus. Screenshot mobile dan desktop diperiksa.
- PASS — `node scripts/qa-cms-tables.cjs` di 24 route dan 28 tabel, PHPUnit 131 tes dan 1.145 assertion pada SQLite in-memory, build, Pint, dan `git diff --check`.
- NOT RUN — Safari dan HP fisik.

## Checkout POS bertahap · 28 Desember 2026

Commit `892cbe4` dan `a7b9c57`. Kasir memilih metode pembayaran dan melengkapi pelanggan, lalu menentukan jenis pesanan. Pada utang, pemilihan pelanggan yang punya akses kredit wajib di langkah metode bayar. Pesanan diantar menunggu alamat dan ongkir. Nominal langsung fokus di konfirmasi, dan struk dibuka di tab baru setelah simpan. Jika popup ditolak, tautan struk tersedia di POS. Dialog anak memakai Escape bawaan browser agar menutup satu tingkat dan kembali ke kontrol pembuka.

| Pemeriksaan | Hasil |
| --- | --- |
| `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` | PASS di Chrome dengan SQLite disposable. Cek pilihan radio dan keyboard pada dua tema, pencarian nama/nomor dengan pemisah, utang dan diskon, nominal kurang dan kembalian, ongkir gagal dan retry, struk tunai/utang/pengiriman, modal pelanggan, dan penutupan dialog pada desktop dan layout HP. |
| `node scripts/qa-barcode.cjs` | PASS. Antrean scan, stok, kegagalan submit dan retry dengan ID permintaan yang sama, popup diblokir, preview tab baru tanpa cetak otomatis, dan PDF 58/80 mm lulus. |
| Review tampilan di Chrome | PASS setelah memperbaiki label langkah yang terlalu rapat pada 320 px. Regresi memeriksa lebar label dan screenshot diperiksa ulang. Dialog pembayaran juga diperiksa pada 390 dan 1440 px. |
| `php vendor/bin/phpunit --no-progress`, Pint, Vite build, sintaks JavaScript, dan `git diff --check` | PASS. 131 tes dan 1.145 assertion SQLite in-memory. Aset JS/CSS hasil build mengembalikan HTTP 200 di port development 8080. |
| Safari, keyboard virtual HP, scanner dan printer fisik | NOT RUN. |

## Akun login dan utang pelanggan existing · 29 Desember 2026

Commit `56e8c68`. Akun pelanggan dapat dibuat dan ditautkan saat menyimpan form edit. Persetujuan kredit pada profil `restricted` sekarang menghasilkan `eligible`, dengan pembatasan `suspended` dan `blocked` tetap berlaku. Product Design SOP dan Antislop UI dipakai bersama referensi shell CMS FigCraft node `20805`.

- PASS — `node scripts/qa-records.cjs` di Chrome dan SQLite disposable. 132 render regresi, ditambah form akun dan kredit pada 320, 390, 834, serta 1440 px dalam dua tema. Klik dan keyboard, kredit yang terkunci sebelum memilih buat akun, validasi konfirmasi kata sandi, tautan akun setelah simpan, limit dan status layak di POS, serta pemeriksaan visual desktop dan mobile lulus.
- PASS — PHPUnit 134 tes dan 1.179 assertion pada SQLite in-memory. Tes mencakup izin, email sudah dipakai, kata sandi tidak dikirim balik saat validasi gagal, larangan mengganti akun yang sudah tertaut, riwayat tetap pada profil yang sama, dan transaksi utang aktual setelah aktivasi. Vite build, Pint, sintaks JavaScript, dan `git diff --check` lulus.
- NOT RUN — Safari dan HP fisik. Pengujian mutasi memakai database disposable dan in-memory.

## Telegram untuk pesanan online · 30 Desember 2026

Commit `f1dccdd`. Ringkasan dikirim setelah checkout tersimpan. Bot bisa menerima tombol melalui polling tanpa URL publik atau lewat webhook HTTPS dengan secret. Konfirmasi, Mulai siapkan, dan Tandai siap mengikuti izin staf dan transisi Warbun. Nama, alamat, dan telepon pelanggan hanya tersedia di Warbun. [Telegram Bot API](https://core.telegram.org/bots/api#sendmessage).

- PASS — `php vendor/bin/phpunit --no-progress --filter TelegramOrderAlertsTest`. Delapan tes dan 70 assertion memakai HTTP palsu. Cakupan mencakup rollback dan checkout ulang, bot mati dan kegagalan Telegram, chat/topik, tombol bertahap, akses staf dan audit, status pembayaran, polling dengan offset, dan registrasi webhook.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 142 tes dan 1.249 assertion. `npm run build`, Pint, dan `git diff --check` lulus.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` di Chrome dengan database disposable dan Telegram dinonaktifkan. Checkout storefront, transaksi POS, dan monitor lulus.
- NOT RUN — pengiriman dan klik nyata di Telegram. Token, tujuan, dan akun staf belum dikonfigurasi. [Panduan aktivasi](README.md#notifikasi-pesanan-telegram).

## Pencatatan Utang dan Kasir POS di Telegram · 30 Desember 2026

Commit `c371a55`. Topik terpisah menerima pencatatan utang manual, cicilan dan pelunasan serta penjualan POS langsung. Ringkasan dikonfirmasi oleh akun staf pembuat draft. Pelanggan dicari dengan nama atau nomor HP dan produk dicari dengan nama, SKU, atau barcode. Harga dan saldo yang berubah memerlukan draft baru. Pesan notifikasi utang dibuat setelah commit, tanpa nama, telepon, alamat, atau catatan pelanggan.

- PASS — `php vendor/bin/phpunit --no-progress --filter 'Telegram(Operations|OrderAlerts)Test'`. 16 tes dan 152 assertion. Bot API palsu menguji webhook dan polling, pencarian, izin, pemilik draft, transaksi, kedaluwarsa, pembatalan, harga dan saldo usang, dan klik berulang.
- PASS — MySQL 9.4 disposable. `php artisan migrate`, `migrate:rollback --step=1`, lalu `migrate` mempertahankan data master fixture. Dua proses paralel mengonfirmasi draft POS yang sama dan dua proses mengonfirmasi draft utang yang sama. Hasilnya dua draft tersimpan dengan satu penjualan, satu pembayaran, satu pencatatan utang, satu pengurangan stok, dan dua entri audit atas operator. Database uji dibersihkan.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 150 tes dan 1.331 assertion. `npm run build`, Pint, `git diff --check`, serta `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` di Chrome dengan SQLite disposable lulus.
- NOT RUN — Telegram live. Konfigurasi grup/topik dan pemetaan staf masih diperlukan. Migrasi diuji di database disposable. [Panduan aktivasi](README.md#pencatatan-utang-dan-kasir-pos-di-telegram).

## Verifikasi konfigurasi Telegram · 30 Desember 2026

Commit `426e6bf`. Nama utama `TELEGRAM_BOT_TOKEN` diprioritaskan jika kedua nama token diisi. PHPUnit memakai nilai kosong untuk kedua nama di luar tes yang menyetel token palsu.

- PASS — Lookup Telegram live mengautentikasi bot. Setelah menambahkan tanda minus pada Chat ID lokal, `getChat` menemukan supergrup dengan topik dan `getChatMember` mengonfirmasi bot adalah anggota. Mode lokal memakai polling dan bot tidak punya webhook aktif. Ketiga Thread ID terisi, berbeda, dan lolos validasi format.
- PASS — Cek alias/prioritas token dengan nilai dummy, 16 tes dan 152 assertion Telegram di SQLite in-memory, Pint dan `git diff --check`.
- NOT RUN — Pengiriman dan klik di topik live. `TELEGRAM_STAFF` masih kosong dan tabel draft belum tersedia pada database lokal. Pemeriksaan database bersifat baca saja.

## Persiapan tombol Telegram · 30 Desember 2026

- PASS — `php artisan migrate --path=database/migrations/2026_12_30_000001_create_telegram_operation_drafts.php --no-interaction` di MySQL development lokal. `migrate:status` mengonfirmasi migrasi tercatat. Upgrade dan rollback sudah diuji sebelumnya pada MySQL disposable.
- BLOCKED — Tombol transaksi menunggu pemetaan `TELEGRAM_STAFF`. Saat pemeriksaan, pool worker dan poller belum berjalan dan antrean alert Telegram kosong. Pesan order memperoleh tombol aksi yang sesuai status ketika dirender setelah aktivasi.

## Pairing Admin dan polling Telegram lokal · 30 Desember 2026

- PASS — Bot API menerima pesan pairing dari satu pengirim di chat pribadi. Pemetaan lokal mengarah ke Admin Warbun ID 1 yang aktif. Prasyarat tabel draft, konfigurasi polling, dan queue database lulus.
- PASS — `php artisan warbun:telegram-poll` dan `php artisan queue:work --sleep=2` berjalan sebagai proses lokal. Offset polling tersimpan dan jumlah update tertunda turun menjadi nol.
- NOT RUN — Pengiriman pesanan dan draft transaksi ke topik grup oleh staf. Pengguna dapat memeriksa draft POS dengan perintah contoh lalu menekan Batal.

## Aksi restok dan pemulihan poller Telegram · 30 Desember 2026

Daftar Perlu Restok (`7a5805e`) dapat dibuka dari Dasbor. Persediaan bisa difilter untuk stok habis atau stok yang mencapai batas minimum. Tabel menampilkan pemasok dan membuka form Stok Masuk dengan produk terpilih bagi staf yang memiliki izin.

- PASS — `node scripts/qa-cms-tables.cjs` di Chrome dengan SQLite disposable, mencakup 24 route dan 28 DataTable. Alur restok mencakup filter dari dasbor, aksi baris dengan keyboard, fokus jumlah dan pengembalian fokus saat Escape, koreksi input melalui form yang terbuka kembali, pencatatan stok dengan harga modal desimal, dan produk keluar dari filter Stok habis setelah tersimpan. Tampilan terang di desktop dan dialog koreksi gelap di mobile ditinjau.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 152 tes dan 1.348 assertion. Regresi mencakup batas minimum, produk nonaktif, izin aksi stok, serta gangguan koneksi dan pembatasan frekuensi polling. `npm run build`, `vendor/bin/pint --test`, `node --check scripts/qa-cms-tables.cjs`, dan `git diff --check` lulus.

Poller lokal sebelumnya keluar setelah koneksi `getUpdates` gagal. Perbaikan (`e36e826`) mencoba lagi dengan offset yang sama setelah gangguan koneksi, HTTP 429, atau HTTP 5xx. Lock dilepas sebelum menunggu. Telegram menentukan jeda jika menyertakan `retry_after`. [Telegram Bot API](https://core.telegram.org/bots/api#responseparameters).

- PASS — Poller dijalankan ulang pada konfigurasi lokal yang sudah dipasangkan. Worker dan poller terlihat aktif, dan jumlah update tertunda turun dari empat ke nol.
- NOT RUN — Klik tombol dan konfirmasi draft transaksi di topik Telegram live. Pemeriksaan baca saja belum menemukan draft POS baru. Safari dan HP fisik juga belum diuji.

## Ringkasan kas saat tutup shift · 30 Desember 2026

Commit `a6d5d9c`. Kasir memasukkan tunai terhitung sebelum melihat ringkasan dan dapat menulis catatan opsional. POS menghitung ulang rincian kas dalam transaksi yang menyimpan penutupan. Riwayat menampilkan selisih dalam format rupiah dan dapat dicari berdasarkan catatan. Kolom `notes` yang sudah ada menyimpan catatan tanpa migrasi tambahan. Product Design SOP dan Antislop UI diterapkan dengan referensi POS FigCraft node `25060`.

- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 155 tes dan 1.395 assertion. Cakupan baru meliputi mata uang desimal, retur, pengecualian transaksi nontunai dari kas, izin dan shift milik kasir, perubahan total atau nominal setelah cek, konfirmasi lama, catatan dan audit.
- PASS — `node scripts/qa-cms-tables.cjs` di Chrome dengan SQLite disposable, 24 halaman dan 28 DataTable. Alur shift mencakup fokus dari keyboard, pemulihan saat jaringan gagal, edit hitungan, pembatalan, penolakan ringkasan lama setelah penjualan, penyimpanan catatan, tautan riwayat, serta konfirmasi tanpa JavaScript. Ringkasan desktop 1440 px tema terang serta 390 dan 320 px tema gelap ditinjau. Label kas dan lebar tombol disesuaikan agar terbaca di 320 px.
- PASS — `node scripts/qa-barcode.cjs` pada Chrome dan SQLite disposable. Regresi shift, scanner, keranjang, pembayaran, dan struk 58/80 mm lulus.
- PASS — MySQL 9.4 disposable. Konfirmasi menunggu transaksi penjualan tunai memegang lock dan menolak ringkasan lama setelah penjualan commit. Dua konfirmasi serentak atas ringkasan baru hanya mencatat satu penutupan dan satu audit. Database QA dibersihkan.
- PASS — `npm run build`, `vendor/bin/pint --test`, `node --check` untuk JS dan skrip yang diubah, `git diff --check`, dan kedua route tutup shift terdaftar.
- NOT RUN — Safari dan HP fisik. Transaksi pengujian dilakukan di database disposable dan in-memory.

## Mode Mudah dan pencatatan cicilan · 30 Desember 2026

Commit `70f48d2`. Mode Mudah memakai pekerjaan harian sesuai izin akun sebagai dasbor dan memperpendek navigasi. Mode Lengkap memakai dasbor dan menu operasional. Pilihan diterapkan tanpa reload dan disimpan per akun di browser. Kasir mulai di Mode Mudah. Product Design SOP dan Antislop UI dipakai dengan referensi shell CMS FigCraft node `20805`.

- PASS — `node scripts/qa-easy-mode.cjs` di Chrome dan SQLite disposable. Penetapan awal berdasarkan peran, persistensi setelah reload, pergantian mode tanpa kehilangan keranjang POS, navigasi keyboard, pencarian nomor HP dengan spasi, pemilihan metode, cicilan, pelunasan, ringkasan tersimpan, dan batas izin lulus. Screenshot desktop 1440 px terang, alur pembayaran 320 px gelap, dan hasil 390 px terang diperiksa. Tidak ada error JavaScript.
- PASS — `node scripts/qa-cms-tables.cjs` pada Chrome dan database disposable. 24 halaman, 28 DataTable, beserta regresi restok, opname, dan tutup shift lulus.
- PASS — `php vendor/bin/phpunit --no-progress` di SQLite in-memory, 157 tes dan 1.426 assertion. Dua tes baru juga lulus dengan 31 assertion di MySQL 9.4 disposable. Cakupan mencakup urutan jatuh tempo, pencarian, izin, saldo yang sudah berubah, pembayaran tunai tanpa shift, dan idempotensi. Database MySQL QA dibersihkan.
- PASS — `npm run build`, `vendor/bin/pint --test`, `node --check` untuk modul dan skrip baru, `git diff --check`, serta kedua route pencatatan cicilan terdaftar.
- NOT RUN — Uji langsung dengan pengguna lanjut usia, Safari, perangkat fisik, dan pembayaran dengan data toko.

## Pemilih mode, dasbor, dan tabel CMS · 30 Desember 2026

Commit `dcc77c3` mengganti dua kontrol mode menjadi menu di header yang menampilkan pilihan aktif. Commit `39661b5` menyusun ulang Mode Lengkap sebagai ringkasan hari ini, grafik penjualan bersih tujuh hari, daftar yang perlu dicek, penjualan terbaru, dan ringkasan piutang. Grafik memakai `ReportingService` dan izin `reports.sales`. Tabel CMS memakai gaya bersama, dengan pencarian di bagian atas dan kontrol halaman di bagian bawah. Filter pesanan mempertahankan pencarian tabel.

- PASS — `node scripts/qa-easy-mode.cjs` pada Chrome dan SQLite disposable. Pemilih mode lulus untuk keyboard, Escape, pemulihan fokus, klik di luar, mode tersimpan, serta pergantian tanpa menghapus keranjang POS. Tampilan pemilih terang 1440 px dan gelap 320 px ditinjau.
- PASS — `node scripts/qa-cms-tables.cjs` pada Chrome dan SQLite disposable. 24 halaman dan 28 DataTable lulus, meliputi grafik dasbor, filter pesanan, pencarian, urut, pagination, pemulihan jaringan, serta regresi restok, opname, dan tutup shift. Screenshot dasbor dan pesanan diperiksa di 1440 dan 320 px. Kontras teks pada sel pesanan yang di-hover dalam tema gelap memenuhi 4,5:1.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 158 tes dan 1.434 assertion. Regresi dasbor mencakup hari tanpa penjualan, penjualan desimal, hari bernilai negatif karena retur, dan larangan menampilkan grafik historis bagi akun tanpa izin laporan penjualan.
- PASS — `npm run build`, `vendor/bin/pint --test`, sintaks JavaScript, dan `git diff --check`. Halaman login dan aset CSS dilayani server lokal port 8008.
- NOT RUN — Safari dan perangkat fisik.

## Dark mode Riwayat Penjualan · 31 Desember 2026

Commit `ac8c009` mengganti pembungkus dan filter Riwayat Penjualan yang sebelumnya memakai warna border terang. Filter tanggal memakai toolbar DataTables yang sama dengan pencarian. Tabel CMS memakai pemisah horizontal, dan kartu di layar kecil dibedakan lewat warna permukaan. Pembungkus tabel lama mengikuti warna border tema.

- PASS — `node scripts/qa-cms-tables.cjs` di Chrome dengan SQLite disposable. Cakupan baru memeriksa toolbar gabungan, bingkai dan sisi baris tanpa garis, pencarian yang bertahan saat memfilter tanggal, serta hasil pada tanggal yang dipilih. Dark mode Riwayat Penjualan ditinjau di 1440 dan 320 px. Cek responsif, hover, urut, pagination, dan regresi 24 halaman CMS dengan 28 DataTable lulus.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 158 tes dan 1.434 assertion. Vite build, Pint, validasi sintaks JavaScript, dan `git diff --check` lulus. Server port 8008 mengarahkan pengunjung tanpa sesi ke login dan melayani CSS terbaru dengan HTTP 200.
- NOT RUN — Safari dan perangkat fisik.

## Aksi CMS tanpa reload halaman · 31 Desember 2026

Commit `de24da3`. Navigasi CMS dan pengiriman form memperbarui isi halaman dengan respons Blade. Middleware membatasi navigasi hasil simpan ke GET setelah redirect, dan respons CMS menggunakan `Cache-Control: private, no-store`. Server memeriksa sesi, izin, CSRF, dan data transaksi. Login, logout, dan pemilihan bahasa memakai navigasi browser. Struk bisa dicetak di tab terpisah.

- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory. 161 tes dan 1.457 assertion, termasuk middleware untuk redirect, pemulihan form, pemeriksaan izin, dan tujuan login.
- PASS — `node scripts/qa-workspace-navigation.cjs` di Chrome dan SQLite disposable. Server QA berjalan dengan CSRF aktif. Status pesanan di dialog mobile, filter, tombol Kembali, validasi, penolakan CSRF dan izin, serta pengalihan sesi yang berakhir lulus. Respons penyimpanan yang putus diuji setelah data tercatat. Klik ulang hanya menghasilkan satu catatan dan tombol Cek data terbaru memulihkan hasil ketika pembacaan setelah simpan gagal. Dialog monitor diperiksa pada lebar 320 dan 390 px.
- PASS — `qa-cms-tables.cjs` memeriksa 24 rute CMS dan 28 DataTable, filter, restok, opname, dan review tutup shift. `qa-records.cjs` memeriksa 132 render dan alur data master, pelanggan, serta piutang. `qa-users.cjs` memeriksa pengelolaan staf, peran, dan batas akses. `qa-easy-mode.cjs` memeriksa cicilan, pelunasan, dan keranjang kasir.
- PASS — `qa-barcode.cjs`, `qa-product-options.cjs`, dan `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` di Chrome dengan basis data disposable. Cakupan meliputi struk di tab terpisah, konfigurasi produk, pembayaran manual pesanan, perubahan status, retur, laporan opsi, keyboard, dan pergantian tema.
- PASS — `npm run build`, `vendor/bin/pint --test`, `node --check` pada modul JavaScript dan skrip QA yang diubah, serta `git diff --check`. Login dan aset hasil build merespons HTTP 200 di server lokal port 8008.
- NOT RUN — Safari dan perangkat fisik. Browser QA memakai SQLite disposable tanpa transaksi pada basis data toko.

## Antrean Monitor Pesanan dan toast CMS · 31 Desember 2026

Commit `44baf06`. Product Design SOP dan Antislop UI dipakai untuk meninjau frame Monitor FigCraft `27088` dan `27922`. Antrean satu kolom memprioritaskan urutan pesanan dan akses langsung ke langkah berikutnya. Rincian dalam baris mendukung papan ketik dan tetap terbuka saat aksi memperbarui antrean. Pada CMS, toast dibuat dari pesan sukses Laravel dan pengumumannya dapat dibaca melalui live region. Pesan validasi dapat dibaca kembali di halaman.

- PASS — `php vendor/bin/phpunit --no-progress` dengan PHP 8.3 dan SQLite in-memory, 161 tes dan 1.461 assertion. Pemeriksaan mencakup tautan pembayaran untuk pesanan siap, izin, penolakan penyelesaian pesanan sebelum dibayar, serta transisi pengantaran POS.
- PASS — `qa-workspace-navigation.cjs` di Chrome dengan CSRF aktif dan SQLite disposable. Konfirmasi, mulai siapkan, dan tandai siap berjalan tanpa reload. Rincian tetap terbuka, fokus mencapai aksi berikutnya, tombol Catat pembayaran membuka form, dan toast dapat ditutup. Filter, tombol Kembali, penolakan akses, dan penanganan koneksi yang putus lulus. Tema terang dan gelap diperiksa pada 320, 390, 834, dan 1440 px.
- PASS — `qa-status-colors.cjs`, `qa-cms-tables.cjs`, `qa-product-options.cjs`, `qa-records.cjs`, dan `qa-final-revamp.cjs` dalam mode interaksi. Palet status, responsivitas, restok, opname, shift, pembayaran, retur, akses keyboard, dan toast pada form CMS lulus. Screenshot desktop dan mobile ditinjau, termasuk perbaikan lebar pilihan status serta posisi tombol muat ulang.
- PASS — Vite build, Pint, pemeriksaan sintaks JavaScript, dan `git diff --check`. Aset terbaru dilayani di port lokal 8008.
- NOT RUN — Safari, perangkat fisik, dan pengujian langsung oleh staf.

## Pilihan status Monitor Pesanan · 31 Desember 2026

- PASS — `qa-workspace-navigation.cjs` dan `qa-status-colors.cjs` pada Chrome dan SQLite disposable. Delapan pilihan terlihat tanpa geser horizontal pada lebar 320, 390, 834, dan 1440 px di tema terang dan gelap. Pemilihan dengan klik dan tombol panah, pencarian gabungan, pengiriman filter tanpa reload, dan tombol Kembali lulus. Tampilan desktop dan mobile ditinjau.
- PASS — PHPUnit `OrderMonitoringTest` dengan PHP 8.3 dan SQLite in-memory, 10 tes dan 112 assertion. Riwayat Selesai tersedia sebagai pilihan filter dan penyelesaian pesanan siap yang belum dibayar tetap ditolak.
- PASS — Vite build, Pint, sintaks skrip JavaScript, dan `git diff --check`. CSS dilayani di port 8008.
- NOT RUN — Safari dan HP fisik.

## Filter Monitor Pesanan langsung · 31 Desember 2026

- PASS — `qa-workspace-navigation.cjs`, `qa-status-colors.cjs`, dan `qa-cms-tables.cjs` di Chrome dan SQLite disposable. Delapan label tampil bersamaan pada 320–1440 px. Filter langsung bekerja lewat klik dan papan ketik, border aktif mengikuti hasil, dan riwayat browser tetap berlaku. Pencarian otomatis, Enter, pemulihan fokus, serta ketikan saat respons sebelumnya tertunda lulus. Tema terang dan gelap ditinjau.
- PASS — PHPUnit PHP 8.3 dan SQLite in-memory, 161 tes dan 1.462 assertion. Vite, Pint, sintaks JavaScript, dan `git diff --check` lulus. Port 8008 melayani CSS dan JavaScript terbaru.
- NOT RUN — Safari dan HP fisik.

## Border tombol aksi tabel CMS · 31 Desember 2026

Commit `39da5ee`. Tombol Lihat, Struk, dan Stok Masuk memakai aksen teal. Ubah memakai burgundy, dan Hapus memakai merah. Ikon dan label mengikuti aksi yang tersedia sesuai izin.

- PASS — `qa-cms-tables.cjs` di Chrome dan SQLite disposable. Border 1 px, target minimal 44 × 44 px, dan kontras border minimal 3:1 terhadap permukaan tombol lulus di 13 halaman dengan aksi tabel, pada tema terang dan gelap. Regresi mencakup 24 halaman dan 28 DataTable. Screenshot Produk, Pesanan, Pelanggan, dan Riwayat Penjualan ditinjau, termasuk lebar 320 px.
- PASS — `qa-records.cjs` dan `qa-users.cjs` untuk alur data master, pelanggan, dan pengelolaan staf. PHPUnit lulus dengan 161 tes dan 1.462 assertion pada PHP 8.3 dan SQLite in-memory. Vite build, Pint, sintaks skrip JavaScript, dan `git diff --check` lulus.
- NOT RUN — Safari dan perangkat fisik.

## Uji satu shift kasir dengan Playwright · 31 Desember 2026

Satu sesi Mode Mudah berjalan dengan input sentuh Playwright pada emulasi Pixel 7 di Chrome. Server QA memakai SQLite disposable dan CSRF aktif. Data demo menghasilkan kas awal Rp 10.000, penjualan tunai Rp 2.500, cicilan tunai Rp 1.500, dan kas akhir Rp 14.000 dengan selisih Rp 0. Penjualan membuka struk di tab terpisah dan memanggil dialog cetak yang disimulasikan. Pesanan baru dari sesi pelanggan tampak di Monitor setelah Muat ulang antrean. Penjualan tunai pelanggan umum melewati empat langkah checkout.

- PASS — Alur shift dari buka sampai tutup, pencarian pelanggan dengan nomor HP, pencatatan cicilan, transisi pesanan dari antrean, dan pembacaan pesanan dari sesi pelanggan terpisah. Screenshot menampilkan Keranjang mengambang menutupi sebagian tombol Konfirmasi tutup shift. Perbaikan CSS di commit `2336579` menempatkan Keranjang di bawah formulir saat panel tutup shift terbuka. Uji ulang memastikan kedua tombol dapat dijangkau.
- PASS — `qa-easy-mode.cjs`, `qa-workspace-navigation.cjs`, `qa-barcode.cjs`, dan `qa-cms-tables.cjs`. Dua skrip terakhir diulang setelah perbaikan. Regresi baru memeriksa tombol konfirmasi pada lebar 320 dan 390 px serta kembalinya Keranjang mengambang saat form selesai. Vite build, sintaks skrip QA, dan `git diff --check` lulus. CSS hasil build dilayani di port 8008.
- PASS — 17 tes dan 158 assertion pada `TelegramOperationsTest` dan `TelegramOrderAlertsTest` dengan respons Telegram simulasi dan database in-memory.
- NOT RUN — Perangkat dan printer fisik, Safari, dan grup Telegram aktif.

## Audit loading storefront dan CMS · 31 Desember 2026

Observasi Playwright Chrome pada emulasi Pixel 7 dengan SQLite disposable dan respons GET tertahan. Screenshot ditinjau untuk masing-masing area.

| Area | Perilaku selama menunggu |
| --- | --- |
| Pencarian katalog | “Memuat produk...” dan 12 kartu dari hasil sebelumnya masih tampil. |
| Pencarian POS | “Memuat produk...” dan area daftar turun dari 52 kartu menjadi kosong sebelum hasil baru datang. |
| Filter Monitor | “Memuat halaman…” muncul sebagai banner dan empat baris antrean lama masih tampil. |

Rencana audit menggunakan bentuk skeleton sesuai area yang memuat data. Simpan dan pembayaran memakai indikator proses pada tombol. Observasi ini dilakukan pada implementasi yang ada sebelum pekerjaan komponen.

## Skeleton, dialog, dan feedback storefront serta CMS · 31 Desember 2026

Commit `d013a4d`. Skeleton tampil setelah 250 ms di katalog, panel produk, ringkasan checkout, POS, Monitor Pesanan, dan DataTables. Filter serta pencarian tetap dapat digunakan. Kerangka mengikuti bentuk konten dan preferensi reduced motion. Dialog produk POS, stok, dan pembayaran piutang berbagi header dan footer dengan area isi yang dapat digulir. Toast keranjang memiliki aksi Lihat keranjang. Tampilan kosong memiliki tindak lanjut sesuai konteks, dan pembacaan data yang gagal dapat dicoba ulang. Konfirmasi arsip, hapus, pembatalan, pembayaran, dan retur memperlihatkan konteks transaksi atau data ketika tersedia.

- PASS — `node scripts/qa-loading-feedback.cjs` melalui Chrome dan SQLite disposable. Penundaan respons memunculkan skeleton dengan kontrol di posisi semula dan menonaktifkan interaksi dengan hasil lama. Nominal checkout tertutup selama perhitungan dan pengiriman transaksi terkunci. Kegagalan POS serta DataTables menampilkan Coba lagi dan pulih. Escape mengembalikan fokus pada dialog produk dan stok. Batal arsip menghasilkan nol POST, persetujuan menghasilkan satu POST dan toast. Screenshot lebar 320, 390, dan 1440 px ditinjau. Tata letak foto dan harga detail produk POS diperbaiki dan diperiksa ulang pada 320 px dalam mode gelap.
- PASS — `qa-workspace-navigation.cjs` dengan CSRF aktif mencakup izin, validasi, navigasi tanpa reload, dan perlindungan aksi ganda. `qa-cms-tables.cjs` mencakup 24 halaman serta 28 tabel, restok, opname dan penutupan shift. `qa-records.cjs` mencakup 132 render, pengelolaan master dan pelanggan, serta validasi dan simpan pembayaran piutang.
- PASS — `qa-final-revamp.cjs` menjalankan 20 skenario dengan Chrome pada viewport 320–1440 px, termasuk katalog, checkout, POS empat tahap, dan struk di tab terpisah. `qa-product-options.cjs` mencakup opsi produk, checkout, Monitor, konfirmasi retur sebagian, dan laporan. `qa-barcode.cjs` lulus delapan skenario POS dan struk.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 161 tes dan 1.462 assertion. Vite build, Pint, `node --check`, dan `git diff --check` lulus. Server lokal port 8008 melayani aset CSS dan JavaScript hasil build dengan HTTP 200.
- NOT RUN — Safari, HP fisik, dan transaksi pada basis data toko.

## Layout halaman akun · 31 Desember 2026

Commit `dfec0e0`. Susunan visual dan form terpisah mengikuti referensi yang dibuka di Playwright. Warbun memakai panel teal dengan ilustrasi warung yang sama dengan landing, judul Georgia, dan tombol burgundy atau rose sesuai tema. Navbar toko tetap menyatukan keranjang, akun, tema, dan bahasa. Di bawah 768 px, layout beralih ke satu kolom berisi form. [Referensi Airtime](https://airtime.mobi/login).

- PASS — Product Design SOP dan Antislop UI memakai ritme form yang konsisten, satu tombol utama per layar, dan transisi interaksi standar. Frame navbar `7106` ditinjau lewat FigCraft. Screenshot keenam halaman diperiksa. Garis dan ukuran checkbox Ingat saya diperjelas setelah review 320 px. Rasio kontras teks yang diukur minimal 5,09:1 dan garis checkbox minimal 3,11:1 pada kedua tema.
- PASS — `QA_INTERACTIONS_ONLY=1 node scripts/qa-final-revamp.cjs` di Chrome dan SQLite disposable. Sebanyak 48 render guest mencakup 320, 390, 834, dan 1440 px dalam mode terang dan gelap. Konfirmasi sandi dan verifikasi email diperiksa dalam delapan render tambahan pada 320 dan 1440 px. Pengujian interaksi meliputi keyboard, Ingat saya, tampilkan sandi, validasi dekat field, daftar, permintaan tautan reset, penolakan token uji, serta kirim ulang verifikasi dengan mailer array. Regresi katalog dan checkout juga lulus.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 161 tes dan 1.462 assertion. Vite build, Pint, sintaks skrip Playwright, dan `git diff --check` lulus. Login, daftar, lupa sandi, dan CSS baru tersedia melalui port lokal 8008 dengan HTTP 200.
- NOT RUN — Safari, HP fisik, dan pengiriman email lewat provider aktif.

## Audit prioritas desain · 31 Desember 2026

Product Design SOP dan Antislop UI mengarahkan audit ke tugas belanja, kasir, dan penanganan pesanan. Chrome Playwright menampilkan halaman dari `c5b565b` dengan fixture SQLite disposable. Desktop diperiksa pada 1440 × 900 dan HP pada 390 × 844. Pengukuran posisi vertikal menggunakan CSS px dari awal halaman. Sampel POS berhenti di konfirmasi sebelum menyimpan penjualan.

| Prioritas | Observasi | Usulan |
| --- | --- | --- |
| 1. POS Mode Mudah | Penjualan tunai pelanggan umum melewati empat tahap meski hanya nominal yang perlu diisi. Nominal fokus di tahap akhir, dengan satu pintasan Isi sesuai total. Pesan kekurangan langsung muncul ketika nilai awal masih nol. | Jalur **Bayar tunai langsung** membuka total, nominal, **Uang pas**, dan kembalian dalam satu panel. Tampilkan tindakan alternatif dan syarat pelanggan atau alamat saat dipilih. Konfirmasi dan simpan tetap eksplisit. |
| 2. Monitor Pesanan | Delapan pilihan status dan pencarian mendahului antrean. Kartu pertama mulai pada y=623. Pembacaan antrean lewat tombol Muat ulang antrean. Uji lintas tab terdahulu melihat pesanan baru setelah muat ulang. | Perbarui indikator **Pesanan baru** dari data server. Staf dapat memuat antrean saat siap sambil mempertahankan filter, fokus, dan rincian yang terbuka. |
| 3. Beranda HP | Kategori mulai di y=712 dan kartu produk pertama di y=1.197. Ilustrasi tampil setelah pencarian. Sembilan kategori dan tautan lihat semua memakai perlakuan visual yang seragam. | Ringkas hero dan tampilkan beberapa kategori utama serta produk yang bisa dibeli lebih awal. Pertahankan jalur ke katalog lengkap. |
| 4. Dasbor Mode Lengkap | Pada HP, judul tren penjualan mulai di y=459. Judul Perlu dicek mulai di y=826. Mode Mudah sudah menampilkan empat tugas dengan label yang jelas. | Naikkan Perlu dicek di HP agar pesanan tertunda, stok menipis, dan pembayaran gagal terlihat sebelum grafik. |

Alur umum mendapat tindakan utama dan pilihan lanjutan muncul sesuai konteks. Target sentuh 44 × 44 CSS px menjadi sasaran desain untuk kontrol utama. [NN/g mengenai progressive disclosure](https://www.nngroup.com/articles/progressive-disclosure/), [NN/g mengenai pengguna lanjut usia](https://www.nngroup.com/reports/senior-citizens-on-the-web/), [W3C mengenai target sentuh](https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html).

Gunakan perbedaan ukuran, posisi, dan kontras untuk menunjukkan prioritas. Indikator status memakai teks yang dapat dibedakan dari tombol. Beranda mobile memperlihatkan cakupan katalog melalui kategori dan produk yang tersedia. [NN/g mengenai hierarki visual](https://www.nngroup.com/articles/visual-hierarchy-ux-definition/), [GOV.UK mengenai tag status](https://design-system.service.gov.uk/components/tag/), [Baymard mengenai cakupan katalog pada beranda](https://baymard.com/research-articles/inferring-product-catalog-from-homepage).

- PASS — Tinjau screenshot beranda dan katalog, dasbor kedua mode, Monitor, serta empat tahap pembayaran tunai. Catat posisi vertikal, kontrol yang terlihat, dan fokus saat masuk tahap nominal.
- NOT RUN — Uji usability dengan kasir atau pembeli lanjut usia pada HP fisik. Audit ini menghasilkan prioritas dan belum mengukur waktu penyelesaian oleh pengguna.

## Implementasi prioritas desain · 31 Desember 2026

- POS `84830e0`. Mode Mudah membuka panel tunai untuk penjualan langsung pelanggan umum. Input Uang diterima mendapat fokus, Uang pas mengisi total, dan kembalian diperbarui saat mengetik. Pilihan metode, pelanggan, dan antar dapat dibuka dari panel yang sama. Simpan memakai proses transaksi POS dan membuka struk di tab baru.
- Monitor `471f6ea`. Indikator membandingkan ID pesanan aktif online dan antar POS yang baru terlihat dengan pembacaan antrean terakhir. Browser mengecek sekitar setiap 12 detik selama tab terlihat. Antrean serta rincian yang terbuka tetap berada di layar sampai staf menekan Muat ulang antrean. Filter, fokus, dan rincian dipulihkan setelah pembacaan. Endpoint JSON hanya melayani staf dengan `orders.view` dan data respons berupa ID.
- Dasbor `e2a49c8` dan beranda `526b3fe`. Perlu dicek tampil sebelum grafik pada HP dan di kiri grafik pada desktop agar urutan baca dan fokus konsisten. Di HP, kategori Sembako, Makanan, Minuman, dan Camilan tampil di atas produk pertama. Pada 390 × 844, produk pertama mulai sekitar y=624 dari y=1.197 di audit. Ilustrasi warung tetap tampil dalam strip informasi pengambilan dan pengiriman.

- PASS — `qa-design-priorities.cjs` pada Chrome dengan SQLite disposable. Dua sesi membuktikan pesanan sungguhan dari checkout pelanggan menambah indikator di Monitor sambil membiarkan antrean lama dan fokus detail tetap ada. Filter dan muat ulang tanpa reload diuji. POS mencakup nominal kurang, Uang pas, kembalian, peralihan ke kredit, penyimpanan tunai, dan struk terpisah. Screenshot 320, 390, dan 1440 px ditinjau. Header Monitor dipertahankan di atas saat menggulir setelah review.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dan SQLite in-memory, 162 tes dan 1.472 assertion. Cakupan tambahan memeriksa daftar ID aktif, otorisasi, penghentian pesanan selesai, dan cache respons privat.
- PASS — `qa-final-revamp.cjs` dengan 21 skenario, `qa-workspace-navigation.cjs`, `qa-cms-tables.cjs`, `qa-barcode.cjs`, `qa-loading-feedback.cjs`, dan `qa-easy-mode.cjs` pada Chrome. Vite build, Pint, sintaks JavaScript, JSON terjemahan, dan `git diff --check` lulus. Beranda, login, dan aset build bisa dibuka pada port lokal 8008.
- NOT RUN — Safari, HP fisik, printer fisik, dan pengujian langsung dengan staf lanjut usia.

## Simulasi shift mobile lintas browser · 1 Januari 2027

Commit `dcd5cdd`. Playwright menjalankan `scripts/qa-shift-walkthrough.cjs` dengan Chrome dan profil Pixel 7 (412 CSS px) serta WebKit dan profil iPhone 13 (390 CSS px). Setiap browser memakai database SQLite disposable baru, sesi kasir, manajer, dan pelanggan terpisah, serta CSRF aktif. Skenario memakai sentuhan untuk tombol utama.

- PASS — Kasir buka shift Rp 10.000, jual Energen Rp 2.500, terima Rp 5.000, dan mendapat kembalian Rp 2.500. Struk terbuka di tab baru dan fungsi cetak dipanggil sekali. Pelanggan membuat pesanan demo, indikator muncul di Monitor, manajer mengonfirmasi, kasir menyiapkan dan mencatat pembayaran QR, lalu manajer menyelesaikan pesanan. Cicilan Rp 1.500 ditemukan melalui nomor HP. Shift ditutup dengan penerimaan tunai Rp 4.000, kas akhir Rp 14.000, dan selisih Rp 0.
- PASS — Sebelum perbaikan, area aksi kasir pada pesanan baru kosong sampai manajer mengonfirmasi. Monitor kini memberi petunjuk ketika penanggung jawab perlu mengonfirmasi atau menyelesaikan. Uji ulang kedua browser memeriksa kedua pesan dan alur serah terima. `qa-workspace-navigation.cjs` lulus kembali.
- PASS — Chrome menghasilkan masing-masing satu halaman PDF untuk struk demo 58 mm dan 80 mm. `pdfinfo` membaca lebar 165,12 dan 227,04 pt. `pdftotext` memuat nama barang, total Rp 2.500, uang diterima Rp 5.000, dan kembalian Rp 2.500. Dialog cetak disimulasikan oleh skrip.
- PASS — PHPUnit 162 tes dan 1.472 assertion, Vite build, Pint, `node --check`, JSON terjemahan, dan `git diff --check`. Aset build dilayani di port 8008.
- BLOCKED — `lpstat -p -d` mengembalikan tidak ada tujuan printer di Mac ini. HP fisik, keyboard sistem, printer toko, dan uji langsung dengan kasir tetap menjadi pemeriksaan perangkat. Gunakan skenario demo yang sama untuk mencocokkan keluaran kertas dan tombol saat keyboard HP terbuka.

## Pemulihan pembayaran POS · 1 Januari 2027

Commit `e15099a`. POS menyimpan permintaan pembayaran di penyimpanan sesi tab untuk akun kasir sebelum mengirim transaksi. Jika status belum bisa dipastikan, panel Transaksi terakhir menyediakan Cek transaksi setelah pemuatan ulang. Pemeriksaan memakai endpoint terautentikasi dengan CSRF, memeriksa transaksi milik kasir, dan mengembalikan respons privat tanpa cache. Bila hasil ditemukan, kasir mendapat Buka struk dan Lanjut jualan. Bila hasil belum ditemukan pada shift yang sama, kasir dapat mengirim ulang permintaan dengan kunci yang sama. Server memeriksa shift dan total saat menyimpan. Jika browser menolak penyimpanan sesi, permintaan dapat dipulihkan selama halaman tetap terbuka.

- PASS — `qa-pos-recovery.cjs` pada Chrome dan WebKit dengan PHP 8.3, SQLite disposable, dan CSRF aktif. Skenario pertama meneruskan permintaan ke server dan memutus respons setelah penjualan tercatat. Setelah refresh, cek status yang sempat gagal bisa diulang, struk asli bisa dibuka di tab baru, dan jumlah permintaan pembayaran tetap satu. Skenario kedua memutus permintaan sebelum sampai ke server. Setelah refresh, kirim ulang mengirim payload dan kunci yang identik. Stok turun satu kali per penjualan. Screenshot 320 px gelap dan 390 px terang diperiksa.
- PASS — `php vendor/bin/phpunit --no-progress`, 164 tes dan 1.495 assertion. Cakupan mencakup akses lintas kasir, akses pelanggan, respons privat, hasil transaksi dari shift yang sudah berakhir, dan penolakan pengiriman ulang pada shift atau total yang berubah.
- PASS — `qa-barcode.cjs`, `qa-shift-walkthrough.cjs` pada Chrome dan WebKit, serta 21 skenario `qa-final-revamp.cjs` pada Chrome. Vite, Pint, sintaks JavaScript dan JSON, serta `git diff --check` lulus. Login dan aset baru merespons HTTP 200 di port lokal 8008.
- NOT RUN — HP fisik, printer toko, dan transaksi pada basis data toko.

## Produk populer di POS dan beranda · 1 Januari 2027

Commit `039d333`. Mode Mudah menampilkan hingga enam barang dengan penjualan bersih terbanyak dari transaksi POS selesai dalam 30 hari terakhir. Angka penjualan memperhitungkan retur. Daftar hanya berisi barang aktif yang tersedia, muncul sesudah buka shift, dan disembunyikan selama pencarian, pemindaian, atau filter. Tombol Tambah memakai keranjang POS yang sama dan stok segar dimuat setelah transaksi selesai. Beranda menampilkan hingga empat barang populer yang dijual online, panel ambil atau antar, dan dua pertanyaan bantuan yang bisa dibuka lewat keyboard. Kartu populer membuka pemilih produk yang sama dengan etalase. Fokus kembali ke kartu setelah penambahan dari halaman yang punya fragmen seperti `#fulfillment`.

- PASS — `node scripts/qa-popular-products.cjs` pada Chrome dan WebKit dengan SQLite disposable dan CSRF aktif. Beranda diuji pada 320, 390, dan 1440 px dalam dua tema. Pada lebar HP, kartu pertama selesai sebelum y=760. POS memverifikasi pergantian mode, kegagalan endpoint, pemilihan barang, tambah cepat, kesamaan jumlah di katalog dan pintasan, filter, pemindaian, pembayaran, struk, dan stok sesudah transaksi. Screenshot POS pada 320 dan 390 px gelap serta desktop terang ditinjau.
- PASS — `php vendor/bin/phpunit --no-progress` pada PHP 8.3 dengan SQLite in-memory, 167 tes dan 1.513 assertion. `--filter=PopularProductsTest` juga lulus 3 tes dan 18 assertion pada schema MySQL 9.4 disposable. Tes mencakup urutan, batas 30 hari, retur parsial, transaksi yang dibatalkan atau dihapus, stok kosong, izin POS, dan pemisahan barang online dari barang kasir.
- PASS — `qa-design-priorities.cjs`, 21 skenario `qa-final-revamp.cjs`, `qa-pos-recovery.cjs` pada Chrome, serta `qa-shift-walkthrough.cjs` pada WebKit. Satu percobaan awal regresi penuh bertepatan dengan build Vite dan mendapat HTTP 500. Rerun setelah build selesai lulus. Vite build, Pint, sintaks JavaScript, JSON lokalisasi, dan `git diff --check` lulus. Beranda serta aset CSS dan JavaScript merespons HTTP 200 pada port lokal 8008.
- NOT RUN — HP fisik dan uji dengan kasir toko. Semua transaksi uji memakai data disposable.

## Penerimaan stok multi produk · 1 Januari 2027

Commit `40360db`. **Persediaan → Terima barang** menampung hingga 50 produk aktif per penerimaan. Staf bisa mencari berdasarkan nama, SKU, atau barcode, mengisi jumlah serta harga modal opsional, dan mencatat pemasok serta nomor nota. Rincian penerimaan menampilkan perubahan stok per produk dan tertaut dari riwayat. Draft disimpan di tab selama sesi browser. Pengecekan status memakai URL draft yang sama dan kembali ke penerimaan yang sudah tercatat bila respons simpan terputus.

- PASS — `node scripts/qa-stock-receipt.cjs` pada Chrome dan WebKit dengan SQLite disposable dan CSRF aktif. Uji mencakup barcode dengan nol di depan, pencarian, fokus keyboard, pemilihan ganda, hapus baris, pemulihan draft, validasi, dan riwayat. Putus sebelum simpan memulihkan draft untuk dicoba lagi. Putus sesudah simpan menampilkan satu penerimaan dan dua mutasi. Screenshot 320, 390, 834, dan 1440 px ditinjau. Ikon hapus dan lebar input HP diperbaiki lalu diverifikasi ulang.
- PASS — `php vendor/bin/phpunit --no-progress` pada SQLite in-memory, 171 tes dan 1.563 assertion. `--filter=StockReceiptTest` juga lulus 4 tes dan 50 assertion pada MySQL 9.4 dengan schema disposable. Dua proses dengan kunci sama menghasilkan satu penerimaan. Dua proses berbeda dengan produk yang sama mencatat masing-masing penerimaan dan saldo akhir yang tepat. Upgrade dan rollback kosong mempertahankan mutasi lama. Rollback tabel berisi penerimaan ditolak untuk mempertahankan referensi mutasi.
- PASS — `qa-cms-tables.cjs` dan `qa-barcode.cjs` pada Chrome, build Vite, Pint, sintaks JavaScript, JSON terjemahan, dan `git diff --check`. Migrasi aditif `2027_01_01_000001` terpasang pada MySQL development lokal. Beranda dan aset build merespons HTTP 200 pada port 8008.
- NOT RUN — Scanner dan HP fisik. Transaksi uji berjalan pada database disposable.

## Hero, ulasan pelanggan, dan kontak toko · 1 Januari 2027

Commit `eced125`. Hero memakai ilustrasi warung dari desain Warbun, ukuran judul dan komposisi baru, pencarian, serta pintasan kategori, pesanan, dan cara terima barang. Beranda dan footer menampilkan data yang disimpan di **Pengaturan toko**. Sesuai permintaan, localhost menampilkan email domain `.example`, alamat, nomor, dan jam buka berlabel contoh selama pengaturan kontak kosong. Ulasan berasal dari pemilik pesanan selesai dan ditampilkan setelah staf menerbitkannya dari **Pengaturan → Ulasan pelanggan**. Beranda menampilkan penilaian dan ulasan tanpa identitas akun atau nomor pesanan.

- PASS — `node scripts/qa-storefront-details.cjs` di Chrome dan WebKit dengan fixture SQLite. Uji di 320, 390, 834, dan 1440 px pada kedua tema, termasuk keyboard, reduced motion, tautan footer, kontak contoh, perubahan kontak lewat CMS, dan kirim serta moderasi ulasan. Ringkas ulang judul desktop setelah pencarian melewati sasaran posisi. Thumbnail populer yang terpotong pada WebKit 320 px juga diperbaiki dan diuji ulang.
- PASS — PHPUnit SQLite in-memory 174 tes dan 1.618 assertion. `StorefrontDetailsTest` lulus 3 tes dan 55 assertion pada schema MySQL 9.4 disposable. Uji mencakup kepemilikan pesanan, pesanan belum selesai, pengiriman ganda, izin moderasi, pelolosan karakter HTML, dan kontak publik. Upgrade dan rollback kosong mempertahankan pesanan lama. Rollback saat tabel ulasan berisi data dilindungi.
- PASS — `qa-popular-products.cjs`, `qa-design-priorities.cjs`, dan 21 skenario `qa-final-revamp.cjs` pada Chrome. Build, Pint, sintaks JS, JSON terjemahan, dan `git diff --check` lulus. Migrasi `2027_01_01_000002` terpasang di MySQL lokal, beranda serta CSS merespons 200 pada port 8008, dan contoh kontak terlihat pada respons beranda.
- NOT RUN — HP fisik. Publikasi dan penulisan ulasan uji menggunakan database disposable.
