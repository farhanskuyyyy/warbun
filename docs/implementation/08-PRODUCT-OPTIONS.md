# Tasklist opsi dan varian produk

Status fitur **DONE** untuk storefront dan CMS. Rencana ini meneruskan panel produk dinamis di `/shop?product=ID#add-menu` dari commit `ba62cfb`. Panel menerima grup pilihan gratis, berbayar, atau varian dari SKU yang sudah terdaftar. Identitas baris memuat ID produk katalog, ID pilihan terurut, dan catatan. Stok dihitung gabungan per SKU. Struk, monitor, retur, dan laporan memakai pilihan yang tersimpan saat transaksi.

## Cakupan dan urutan

| Tahap | Hasil yang bisa diuji | Dependensi |
| --- | --- | --- |
| 1. Model dan konfigurasi CMS | Staf yang berwenang dapat menetapkan grup dan pilihan ke produk | Keputusan model di bawah |
| 2. Quote, checkout, dan stok | Pilihan sah dihitung server dan tersimpan di baris pesanan | 1 |
| 3. Panel pelanggan dan keranjang | Pelanggan dapat memilih opsi, memesan, mengecek struk, dan pesan ulang | 1–2 |
| 4. Monitoring dan retur | Petugas melihat konfigurasi yang harus disiapkan dan dapat memproses pengembalian per baris | 2–3 |
| 5. Laporan dan rilis | Penjualan dan retur opsi dapat ditelusuri serta direkonsiliasi dengan laporan existing | 2–4 |

Selesaikan dan uji tiap tahap sebelum mengaktifkan fitur pada katalog pelanggan. Peluncuran awal mencakup storefront dan CMS. Evaluasi alur pemilihan opsi di POS setelah alur online lulus QA. Laporan gabungan tetap memuat transaksi POS existing sebagai transaksi dasar.

## 1. Model data dan CMS

- [x] Tetapkan dua jenis pilihan. **Opsi** menyesuaikan satu SKU, misalnya level gula atau tambahan saus, dengan tambahan harga per unit yang bisa nol. **Varian stok** menunjuk SKU yang punya harga, barcode, dan stok tersendiri, misalnya ukuran kemasan yang diperdagangkan sebagai SKU terpisah.
- [x] Opsi memakai stok SKU utama. Varian memakai harga dan stok SKU yang dipilih. Stok topping sebagai komponen terpisah masuk pekerjaan lanjutan.
- [x] Rancang migrasi aditif untuk grup opsi, pilihan, dan konfigurasi produk. Simpan nama, urutan, status aktif, batas pemilihan minimum/maksimum, nilai bawaan opsional, dan tambahan harga. Tetapkan ID stabil, referensi SKU varian, serta kebijakan pengarsipan dan publikasi revisi.
- [x] Tambah bagian **Opsi produk** pada halaman tambah, edit, dan detail produk CMS. Tampilkan harga dasar, aturan pilihan, pratinjau panel pelanggan, serta cara menonaktifkan opsi atau grup. Atur validasi default, pilihan wajib, dan urutan dari server.
- [x] Gunakan otorisasi produk existing jika sesuai dan tegakkan di tiap endpoint. Catat perubahan konfigurasi dan harga ke audit log. Pengarsipan produk atau pilihan mencabut opsi dari katalog tanpa menghapus snapshot transaksi. Form menyimpan ID pilihan lama selama baris tersebut masih ada. Impor atau duplikasi konfigurasi melalui CSV masuk pekerjaan lanjutan.
- [x] Uji bahwa produk tanpa grup tetap bisa diterbitkan dan dibeli. Uji grup satu pilihan wajib, grup beberapa pilihan, pilihan gratis dan berbayar, urutan, opsi habis/nonaktif, serta larangan edit oleh role yang tidak berizin.

**Titik masuk** — form dan detail CMS produk, `ProductController`, `Product`, permission produk, serta audit log existing.

## 2. Quote, checkout, dan stok

- [x] Kirim ID produk/SKU, ID pilihan, kuantitas dan catatan opsional per baris. Validasi pilihan memang terkait produk, aktif, memenuhi minimum/maksimum, dan bebas ID duplikat. Harga dan stok dibaca dari server.
- [x] Bentuk identitas baris dari SKU dan kombinasi pilihan yang diurutkan. Tentukan perlakuan catatan untuk identitas baris. Dua unit dengan konfigurasi berbeda tetap menjadi dua baris pesanan. Kuantitas persediaan dihitung agregat per SKU di seluruh baris.
- [x] Hitung harga dasar, tambahan harga per opsi, dan total baris dengan satuan minor lewat `Money`. Susun subtotal sebelum kebijakan promo, ongkir, dan biaya pembayaran. Pastikan Pratinjau browser, quote, dan pembayaran memakai data perhitungan server yang sama.
- [x] Masukkan ID pilihan, kuantitas, revisi konfigurasi dan harga yang dipakai ke identitas quote. Perubahan harga, ketersediaan, atau aturan pilihan sebelum checkout harus meminta review ulang. Pertahankan validasi quote, kunci idempotensi checkout, transaksi, serta urutan lock yang konsisten dengan stok dan penyimpanan konfigurasi.
- [x] Simpan snapshot pada baris pesanan. Minimal memuat nama grup/pilihan, harga dasar, delta harga, ID stabil, SKU varian, kuantitas dan catatan bila diaktifkan. Jadikan snapshot sumber struk, monitoring, retur dan laporan historis. Baris lama yang belum punya snapshot tetap terbaca sebagai item dasar.
- [x] Uji dua konfigurasi untuk SKU sama, stok terakhir, pilihan nonaktif selama checkout, payload harga diubah, konkurensi checkout, dan replay request. Verifikasi pembatalan mengembalikan stok sekali, termasuk ketika beberapa konfigurasi memakai SKU yang sama.

**Titik masuk** — `CustomerFrontController::quote`, validasi checkout, `CheckoutPolicy`, `OrderService`, `OrderItem`, `StockService`, dan alur pembayaran existing.

## 3. Pelanggan dan keranjang

- [x] Perluas detail JSON produk agar panel hanya menampilkan grup yang berlaku untuk produk itu. Pilihan tunggal memakai radio, pilihan jamak memakai checkbox. Tampilkan aturan wajib, batas pemilihan, tambahan harga, stok varian, dan catatan opsional bila diaktifkan.
- [x] Perlihatkan perubahan harga dan subtotal saat pengguna mengganti opsi atau jumlah. Tampilkan status loading, habis, konfigurasi tidak tersedia, dan gagal jaringan. Fokus keyboard mengikuti grup yang harus dilengkapi. Terapkan tema light/dark dan bahasa ID/EN.
- [x] Pertahankan link panel `/shop?product=ID#add-menu`, filter katalog, Back/Forward, dan fokus setelah sheet ditutup. Simpan pilihan serta catatan di keranjang sesi, bukan di URL publik.
- [x] Tampilkan pilihan per baris di cart sheet dan checkout. Tambah aksi edit opsi yang membuka panel dengan nilai sebelumnya. Pertahankan tambah cepat untuk produk biasa, badge jumlah, pembaruan antar-tab, dan keranjang yang terbawa setelah login.
- [x] Tampilkan snapshot opsi di sukses pesanan, riwayat, detail, dan struk. Saat pesan ulang, padankan opsi dengan konfigurasi aktif dan minta pelanggan meninjau pilihan yang berubah, habis, atau diarsipkan.
- [x] Uji produk tanpa opsi, produk satu pilihan wajib, beberapa opsi berbayar, edit baris, dua konfigurasi pada produk yang sama, sesi tamu sampai checkout, serta pembatalan panel tanpa perubahan keranjang.

**Titik masuk** — `store-overlays.js`, `catalog.js`, `cart.js`, `checkout.js`, dan view katalog, detail, checkout, riwayat serta struk pelanggan.

## 4. Monitoring dan retur

- [x] Tampilkan nama produk, SKU/varian, kuantitas, opsi dan catatan di detail pesanan dan panel monitor operasional. Dua konfigurasi untuk produk yang sama perlu tampil sebagai baris yang bisa dibedakan.
- [x] Pertahankan akses berdasarkan permission dan minimalkan data di layar staf. Gunakan snapshot pesanan agar opsi yang sudah diubah di CMS tetap tampil sesuai permintaan awal.
- [x] Cek keterbacaan di kartu antrian, tampilan detail mobile, serta struk/lembar penyiapan bila digunakan. Lanjutkan aksi konfirmasi, siapkan, siap, selesai, dan batal melalui transisi pesanan existing.
- [x] Proses retur berdasarkan baris pesanan dan jumlah item yang dipilih. Gunakan nilai base/delta dan alokasi diskon dari transaksi awal. Uji retur sebagian, pengembalian ke stok sesuai kebijakan retur existing, serta audit pengembalian dana.
- [x] Uji petugas bisa membedakan dua pesanan dari produk sama dengan opsi berbeda. Pastikan monitoring online dan POS tetap bisa dibaca pada layar yang sama.

**Titik masuk** — `OrderMonitorController`, view monitor/detail order, `OrderService::transition`, dan `RefundService`.

## 5. Laporan, rekonsiliasi, dan rilis

- [x] Tambah rincian opsi ke laporan penjualan dengan filter tanggal, kanal, produk, varian/SKU, dan grup atau pilihan. Tampilkan jumlah unit dengan opsi, pendapatan tambahan, diskon teralokasi bila relevan, retur, dan nilai bersih. Definisikan unit terjual sebagai kuantitas baris dengan pilihan tersebut.
- [x] Ambil nama dan tambahan harga dari snapshot baris transaksi. Rekonsiliasi subtotal produk dan tambahan opsi tepat satu kali terhadap penjualan existing. Retur sebagian mengurangi unit dan nilai menurut transaksi awal. Pisahkan metrik penjualan dari penerimaan pembayaran.
- [x] Ikuti konvensi rentang tanggal, status transaksi, zona waktu dan permissions laporan existing. Laporan penjualan saat ini tersedia di layar. Ekspor masuk pekerjaan lanjutan. Sertakan baris produk biasa, transaksi lama, dan POS tanpa opsi dalam rekonsiliasi.
- [x] Latih migrasi aditif dan rollback pada salinan disposable yang berisi order, pembayaran dan refund lama. Uji laporan dengan fixture berisi pesanan di dua kanal dan retur sebagian. Jalankan regresi PHP, Chrome light/dark dan keyboard, serta schema MySQL disposable untuk checkout bersamaan.
- [x] Catat hasil aktual di `QA_REPORT.md` dan `STATUS.md`. Uji persetujuan rilis dengan satu alur penuh dari konfigurasi CMS, pembelian, monitoring, retur, sampai laporan sebelum mengaktifkan opsi produk.

**Titik masuk** — `ReportingService`, `ReportController`, view laporan penjualan, refund dan pembayaran existing.

## Catatan penggunaan

- Buka **Produk → Edit → Opsi produk**. Untuk varian stok, buat SKU dengan harga, barcode bila dipakai, satuan dan persediaan sendiri lebih dahulu. SKU varian bisa tetap disembunyikan sebagai kartu di katalog online.
- Pilihan otomatis hanya bisa dipakai pada opsi aktif yang gratis. Nonaktifkan grup atau pilihan untuk mencabutnya dari katalog. Urutan grup dan pilihan mengikuti editor CMS.
- Retur per item ada di detail pesanan siap atau selesai yang pembayarannya sudah tercatat. Sistem mengembalikan stok ke SKU asal. Retur tunai tetap memakai aturan shift kasir.
- **Laporan → Penjualan** memuat rincian opsi. Periode penjualan mengikuti tanggal order dan periode retur mengikuti tanggal pengembalian dana. Tiap opsi pada baris dihitung per unit, sehingga hitungan unit antaropsi bisa memuat unit yang sama.
- Pemasangan pada lingkungan lain memerlukan migrasi `2026_12_27_000001_add_product_options` dan build aset. Rollback skema menghapus definisi dan snapshot opsi yang dibuat setelah pemasangan, jadi simpan backup sebelum rollback.
- Pekerjaan lanjutan mencakup stok komponen dan pilihan di POS. [Hasil QA](../../QA_REPORT.md#opsi-produk-dari-cms-sampai-laporan--27-desember-2026).
