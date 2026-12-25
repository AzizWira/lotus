<?php

return [
    'policies' => [
        'terms' => <<<'TEXT'
Pemesanan
Pisahkan checkout pre-order dan ready stock. Estimasi PO mengikuti seller atau maker. Periksa rincian produk, variasi, dan Benefit + Batch sebelum checkout.

Payment 1
Bayar harga barang penuh dan unggah satu foto bukti dalam dua jam sejak checkout. Pesanan tanpa bukti dalam batas ini dibatalkan. Tidak tersedia DP atau cicilan.

Payment 2
Tagihan mencakup pajak, pengiriman internasional, dan biaya terkait yang dicantumkan. Denda Rp1.000 per hari setelah deadline, maksimal Rp15.000 total. Denda berhenti ketika bukti dikirim dan tidak bertambah lagi bila bukti ditolak.

Bukti pembayaran
Owner mencocokkan pembayaran sebelum tagihan ditandai lunas. Jika bukti ditolak, unggah ulang dalam 24 jam. Jika belum ada kabar, tim Lotus menghubungi secara pribadi. Owner dapat membatalkan payment 1 bila tetap tidak ada respons.

Pengiriman dan timbun
Pengiriman internasional memakai SEA Cargo. Estimasi dapat berubah mengikuti kondisi ekspedisi dan bea cukai. Gunakan link Shopee sesuai ukuran paket untuk packing, biaya admin Shopee, dan ongkir domestik. Barang lunas yang belum checkout Shopee dapat ditimbun dan akan mendapat pengingat.

Tunggakan
Jika payment 2 tertunggak enam bulan sejak deadline dan pengingat pribadi sudah disampaikan setiap bulan, barang dapat dijual kembali. Jika customer kemudian menagih barang, berlaku refund 70% dari harga awal barang yang dibayarkan pada payment 1. Barang yang sudah lunas tidak mengikuti aturan tunggakan ini.
TEXT,
        'refund' => <<<'TEXT'
Pembatalan dan refund ditangani oleh owner setelah berkomunikasi dengan customer. Pembatalan dapat berlaku hanya untuk barang tertentu sehingga barang lain tetap diproses.

Jika stok tidak tersedia, nilai barang yang terdampak dikembalikan penuh dengan target maksimal 24 jam. Jika produksi dibatalkan seller, refund diproses maksimal 24 jam sejak dana diterima Jajanan Lotus. Nominalnya mengikuti jumlah yang dikembalikan seller.

Refund dilakukan secara manual. Status barang dan catatan refund dapat dilihat pada detail pesanan.
TEXT,
        'faq' => <<<'TEXT'
Bagaimana cara memesan?
Buka katalog atau event, pilih barang, lalu checkout. Pesanan langsung muncul di akun setelah checkout.

Apakah bukti pembayaran langsung membuat tagihan lunas?
Bukti masuk untuk diperiksa. Tagihan diperbarui setelah owner menyetujui pembayaran.

Berapa biaya QRIS?
Satu transaksi hingga Rp500.000 bebas tambahan. Di atas Rp500.000 dikenakan 0,3% dari seluruh nominal transaksi. Jika dibayar melalui beberapa transaksi, gabungkan seluruh bukti ke dalam satu gambar.

Bagaimana cek barang dan pengiriman?
Buka Pesanan untuk detail barang atau Tracking untuk ringkasan perjalanan per batch. Link Shopee tercantum pada tagihan yang memiliki pengaturan pengiriman.

Bagaimana jika bukti ditolak?
Unggah ulang dalam 24 jam sejak penolakan. Hubungi tim Lotus jika perlu bantuan.
TEXT,
    ],
];
