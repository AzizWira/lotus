# ENCOER.ID — GO JASTIP

Sistem Laravel terpisah dari `D:/gawean/GBUKPOP-KRJASTIP`. Project referensi tidak diubah. Database lokal memakai SQLite dan data demo; tidak mengambil customer, bukti transfer, `.env`, atau kredensial dari project referensi.

## Menjalankan di komputer ini

Jalankan `start-local.ps1` dari PowerShell. Buka http://127.0.0.1:8017. File `ACCESS.local.txt` berisi akses Owner lokal. Customer demo: `demo.naya@example.com`; staff demo: `admin.demo@example.com`; password keduanya `EncoerDemo2026!`.

Untuk menjalankan manual, gunakan tiga terminal di folder project:

```powershell
php artisan serve --host=127.0.0.1 --port=8017
php artisan queue:work --sleep=2 --tries=3
php artisan schedule:work
```

## Alur kerja

- Owner mengatur negara, kurs, ongkir, warehouse, GO, rekening, produk dan variasi, stok serta skema DP.
- Customer memilih variasi, memasukkan keranjang, checkout, lalu membayar tagihan. Owner dapat menerbitkan tagihan DP, cicilan, pelunasan dan penyesuaian dengan deadline. Beberapa tagihan dapat dipilih untuk satu bukti transfer.
- Pembayaran belum dianggap masuk sampai Owner memverifikasinya. Bukti transfer disimpan privat; halaman customer membatasi data berdasarkan pemilik akun.
- Batch mengelompokkan pesanan. Pembaruan status batch memperbarui pesanan dan tracking; notifikasi tersimpan di akun customer.
- Staff memilih mode Admin setelah login. Owner mengatur akses batch dan tracking melalui **Kontak, testimoni & akses**. Keuangan dan konfigurasi khusus Owner.
- Kontak publik ada di `/team`. Owner bisa menambah, mengubah, menyembunyikan, menghapus dan memulihkan kontak melalui **Kontak, testimoni & akses**. Centang **Tampilkan arsip** untuk melihat kontak yang dihapus. Tersedia pencarian dan pagination. Kontak contoh belum diberi nomor telepon.
- Testimoni ada di `/testimonials`. Hanya pesanan selesai milik customer yang dapat diberi testimoni, satu per pesanan. Customer bisa mengedit atau menghapus testimoninya sendiri; edit memerlukan persetujuan ulang. Owner dapat menyetujui, menarik publikasi, menghapus dan memulihkan testimoni. Hasil pemulihan masuk antrean review.
- Staff yang diberi akses tracking dapat membuat, mengedit dan menghapus tracking manual dari halaman Tracking. Tracking otomatis milik batch tetap diperbarui melalui Batch agar pesanan terkait sinkron.
- Rekening yang pernah dipakai pembayaran tidak boleh diubah identitas atau dihapus, termasuk jika pembayarannya diarsipkan. Catatan dan status aktifnya tetap bisa diubah. Negara warehouse yang sudah dipakai batch juga terkunci; tambahkan data baru untuk identitas/negara yang berbeda.

## Rekap otomatis

Menu **Rekap per batch (.xlsx)** membuat workbook terbaru dari database. Setiap batch mendapat sheet sendiri, termasuk batch kosong yang baru dibuat. Nama sheet menggunakan kode dan ID batch agar unik dan sesuai batas Excel.

Kolom awal mengikuti fungsi spreadsheet referensi: Batch, DN Line/Customer, Items, Harga IDR, Paid, Paid To/Tagihan, Details, Keterangan; ditambah Qty, Sisa IDR, Tracking, Status. `Paid To/Tagihan` berisi nomor tagihan, bukan rekening tujuan; rincian rekening tetap tersedia pada riwayat pembayaran. Nilai uang numerik, total berupa formula, header dibekukan dan filter aktif. Total mencerminkan tagihan yang sudah diterbitkan beserta dendanya, bukan biaya akhir yang belum ditagihkan.

Perubahan batch, pesanan, item dan tagihan memicu job pembaruan rekap. Queue worker harus berjalan. File otomatis disimpan privat pada `storage/app/private/recaps/status-barang.xlsx`. Pengunduhan Owner membangun ulang dari data terkini; scheduler juga memperbarui setiap hari pukul 01.00 Asia/Jakarta. Gunakan `php artisan encoer:recap` untuk membangun manual.

## PWA dan push notification

Tombol **Pasang aplikasi** tersedia tanpa login di header desktop dan menu HP. Banner ajakan instal tampil pada beranda/katalog ketika browser menawarkan instalasi atau saat dibuka melalui browser HP pada koneksi aman. Pilihan **Nanti saja** menyembunyikan ajakan selama tujuh hari pada browser tersebut. Aplikasi yang sedang terbuka dalam mode standalone tidak menampilkan ajakan instal. Di luar halaman belanja, pemasangan tetap dapat dibuka melalui tombol menu.

Klik tombol memanggil popup instal bawaan jika `beforeinstallprompt` tersedia. Jika belum tersedia, dialog menampilkan panduan sesuai perangkat/browser, termasuk Safari iPhone. Tidak ada berkas APK yang diunduh; hasilnya aplikasi web di layar utama.

Untuk menguji push dari perangkat nyata: buka situs HTTPS di HP, masuk, buka **Notifikasi & aplikasi**, pilih **Aktifkan notifikasi**, izinkan permintaan browser, kemudian pilih **Kirim notifikasi percobaan**. Worker `php artisan queue:work --sleep=2 --tries=3` harus berjalan. Tombol percobaan hanya mengantrekan pesan ke perangkat milik akun yang sedang login dan dibatasi tiga permintaan per menit. Respons antrean tidak dianggap sebagai bukti pesan sudah diterima HP.

HTTP melalui alamat IP lokal tidak mendukung service worker/push; localhost pada komputer merupakan pengecualian untuk pengembangan. iPhone memerlukan iOS 16.4+ dan aplikasi dipasang/dibuka dari Layar Utama. Native popup tidak bisa dipaksa muncul pada browser yang tidak mendukung atau belum menawarkan pemasangan. Referensi: [Apple Web Push](https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/), [MDN beforeinstallprompt](https://developer.mozilla.org/en-US/docs/Web/API/Window/beforeinstallprompt_event).

Verifikasi perubahan instalasi/push: **88 tes PHP, 761 assertions lulus**, serta **11 tes frontend lulus** dengan `node --test tests/Frontend/pwa.test.mjs`. Tombol instal dan dialog diperiksa melalui browser desktop dan ukuran HP. Pengujian frontend memakai simulasi API browser; pemasangan native dan penerimaan push pada HP nyata belum diuji.

Manifest, ikon aplikasi, service worker, halaman offline dan Web Push VAPID sudah tersedia. Halaman `/notifications` menyediakan instalasi, persetujuan dan penghentian push perangkat. Data customer tidak disimpan dalam cache offline.

Di produksi gunakan domain HTTPS, `APP_URL` yang benar, kunci VAPID dan queue worker. Buat kunci sekali dengan `php artisan encoer:vapid`; jangan regenerasi saat sudah ada langganan aktif. Pada PHP Windows yang memerlukan konfigurasi OpenSSL, set `OPENSSL_CONF` ke file `openssl.cnf` instalasi PHP sebelum menjalankan perintah tersebut. Di iPhone, tambahkan situs ke Layar Utama dan buka dari sana; dukungan Web Push mulai iOS 16.4. Push dikirim melalui layanan push browser setelah customer menyetujuinya.

Pengujian end-to-end notifikasi ke HP belum dilakukan karena domain HTTPS dan perangkat belum terhubung. SMTP lokal sudah dikonfigurasi dari `.env` project ayahku sesuai instruksi pengguna, dengan nama pengirim **ENCOER.ID**. Alamat pengirim tetap memakai alamat dari konfigurasi sumber agar sesuai dengan akun SMTP. Koneksi dan autentikasi SMTP berhasil diuji tanpa mengirim email. Kredensial hanya disimpan di `.env`, tidak masuk source ZIP.

Semua 12 jenis notifikasi email memakai desain ENCOER.ID: lavender, krem dan cokelat, satu logo transparan, motif pita/pir/bintang/hati, kategori pesan, ringkasan transaksi, tombol aksi, tautan cadangan dan footer bantuan. Aset logo dan motif disertakan sebagai inline MIME attachments. Email juga memiliki versi teks biasa. Status pembayaran terverifikasi memakai aksen sage; peringatan memakai aksen kuning hangat.

Tes email mencakup 14 variasi pesan, termasuk pembayaran disetujui/ditolak dan perubahan status barang, tanpa pengiriman eksternal. Hasil suite setelah perubahan email: **84 tests, 741 assertions lulus**. Pratinjau browser desktop dan HP diperiksa; rendering di inbox Gmail/Outlook aktual belum diuji.

## Instalasi baru / produksi

PHP 8.3+, Composer, ekstensi SQLite atau driver MySQL, GD, Zip, mbstring, curl dan OpenSSL diperlukan. Jalankan `composer install`, salin `.env.example` menjadi `.env`, isi database serta akun Owner, kemudian `php artisan key:generate`, `php artisan migrate --seed --force`, `php artisan db:seed --class=EncoerCommunitySeeder`, dan `php artisan storage:link`.

Set `APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`; gunakan database baru, rekening resmi, kurs yang disetujui, kontak resmi dan password Owner baru. Data demo tidak dihapus hanya dengan mengganti flag. Google login opsional baru aktif setelah OAuth dikonfigurasi. Untuk operasi multi-user produksi gunakan MySQL/PostgreSQL dengan database dan penyimpanan yang dicadangkan. Jalankan scheduler setiap menit dan queue worker sebagai service. Document root harus `public/`.

Runtime Laravel/PHP memerlukan hosting PHP/VPS; tidak dipublikasikan ke hosting Sites yang memakai Cloudflare Workers. Situs saat ini dapat ditinjau lokal.

## Verifikasi

```powershell
php vendor/phpunit/phpunit/phpunit --no-progress
php artisan view:cache
composer audit --locked
```

Test tambahan memeriksa kepemilikan testimoni, moderasi, hak akses staff, kerahasiaan notifikasi, validasi subscription push, dispatch job dan penambahan sheet batch baru. Push ke HP, SMTP nyata dan beban produksi perlu diuji pada lingkungan deployment.

Pemeriksaan CRUD terakhir: **82 tes, 553 assertions lulus**. Termasuk lifecycle tambah/edit/hapus/pulihkan kontak dan testimoni, tracking staff, validasi stok, normalisasi kode negara, perlindungan histori rekening/warehouse, CRUD data master, produk/variasi, batch, dan pembatalan tagihan. Alur kontak juga diuji melalui browser. Detail tersedia di `CRUD-CHECK.md`.

## Aset visual

Logo transparan: `public/images/encoer-logo.png`. Latar putih luar dihapus dengan built-in imagegen dari logo yang diberikan pengguna. Prompt: “Remove only the exterior pale white/pink background from the supplied ENCOER.ID logo. Produce transparent PNG cutout. Preserve the entire logo artwork, exact lettering ENCOER.ID, all characters, colors, fine outlines, purple decorations and white sticker borders internal to the artwork. No redesign or additional elements. Keep original composition.”

Motif pir, pita, bintang dan hati pada `public/images/pattern.svg`, serta sepuluh ikon SVG, digambar langsung sebagai aset vektor khusus. Foto produk dan testimoni tidak dibuat seolah-olah merupakan barang atau ulasan asli; gunakan unggahan resmi dari Owner dan pembeli.
