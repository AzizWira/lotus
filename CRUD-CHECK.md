# Pemeriksaan CRUD ENCOER.ID

## Kontak admin

Kekurangan yang diperbaiki: endpoint dan tombol hapus sebelumnya tidak tersedia. Sekarang Owner bisa membuat, mengubah, menyembunyikan, menghapus dan memulihkan kontak. Penghapusan menghilangkan kontak dari daftar aktif dan halaman publik. Arsip tersedia dengan filter **Tampilkan arsip**. Input form tetap tersimpan saat validasi gagal. Customer dan staff tidak bisa memodifikasi kontak.

Alur tambah → edit → hapus → arsip → pulihkan berhasil diuji melalui browser memakai kontak QA sementara, sebelum database di-reset.

## Testimoni

Ditambahkan edit/hapus milik customer, hapus/pulihkan oleh Owner, serta persetujuan ulang setelah edit atau pemulihan. Customer lain tidak dapat mengubah atau menghapus ulasan milik orang lain. Testimoni yang sudah dihapus dapat dikirim ulang untuk order yang sama tanpa benturan constraint unik. Foto lama diganti/dihapus saat customer memperbarui foto; foto pada arsip tetap disimpan untuk pemulihan.

## Tracking dan akses staff

Tombol edit/hapus dan form tambah tracking manual sekarang mengikuti izin tracking staff. Checkbox publik yang tidak dicentang benar-benar membuat tracking baru privat. Negara tracking manual dapat diubah. Tracking otomatis milik batch tetap dikelola dari Batch. Referensi manual tidak boleh dialihkan menjadi referensi batch sistem.

## Produk, variasi dan stok

Ready Stock menolak stok kosong/null; stok nol tetap valid. Variasi tanpa riwayat order dapat diedit/dihapus. Produk/variasi yang sudah dipakai order tidak boleh dihapus permanen. Jenis dan negara produk yang sudah dipakai order tidak dapat diganti karena akan memengaruhi relasi PO dan mata uang. Perubahan ke Ready Stock membutuhkan stok terisi pada semua variasi.

## Data master

Lifecycle tambah/edit/hapus data yang belum dipakai diuji untuk shipping, warehouse, GO, rekening dan status custom. Kode negara dinormalisasi sebelum validasi unik sehingga input `kr` atau ` KR ` tidak menyebabkan collision saat disimpan sebagai `KR`.

Negara warehouse yang sudah dipakai batch dilindungi dari pemindahan ke negara lain. Identitas rekening dengan histori pembayaran dilindungi dari perubahan dan penghapusan; pengecekan mencakup pembayaran terarsip. Penghapusan GO/status juga memperhitungkan order terarsip. Status inti dan master yang masih berelasi tetap tidak dapat dihapus; gunakan nonaktifkan sesuai petunjuk di halaman.

## Batch, pesanan, customer, akun staff dan keuangan

Batch kosong dapat dibuat, diedit dan dihapus bersama tracking otomatisnya. Aturan penghapusan pesanan/customer dan permintaan persetujuan customer yang sudah ada tetap diuji oleh suite. Pemberian/pencabutan akses staff tetap menjaga akun customer. Tagihan tanpa proses pembayaran dapat diubah atau dibatalkan. Tagihan yang sudah dibayar tetap terkunci dan tidak dihapus; transaksi pembayaran tetap memakai verifikasi/reject agar histori terjaga.

## Hasil pengujian

`php vendor/phpunit/phpunit/phpunit --no-progress`: **82 tests, 553 assertions, lulus**.

`php artisan view:cache`: berhasil.

Tambahan regresi: `tests/Feature/CrudLifecycleTest.php` mencakup **11 tests, 142 assertions** dan termasuk dalam hasil keseluruhan di atas. Suite memakai SQLite in-memory, terpisah dari database aplikasi. Tidak ada pengujian kompatibilitas MySQL dalam pemeriksaan ini.

Sesuai permintaan pengguna, setelah pengujian dilakukan `php artisan migrate:fresh --seed --force` pada SQLite ENCOER yang lokasinya diverifikasi. Backup sebelum reset tersimpan privat di `storage/app/private/backups/`. Database reference GBUKPOP tidak diubah.
