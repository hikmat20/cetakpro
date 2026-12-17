<?php

return [
    // Biaya layanan per pesanan (rupiah).
    'service_fee' => 2500,

    // Batas waktu pembayaran sejak pesanan dibuat.
    'payment_expiry_hours' => 24,

    /*
     * Kurir. Tarif ini tetap (contoh). Pada tahap berikutnya diganti hasil
     * panggilan API RajaOngkir atau Biteship berdasarkan alamat dan berat.
     */
    'couriers' => [
        ['code' => 'reguler', 'label' => 'Reguler', 'description' => 'Estimasi tiba 2–3 hari setelah produksi', 'price' => 18000],
        ['code' => 'express', 'label' => 'Express', 'description' => 'Estimasi tiba 1 hari setelah produksi', 'price' => 32000],
        ['code' => 'sameday', 'label' => 'Same day', 'description' => 'Khusus Jabodetabek dan Bandung', 'price' => 45000,
            'cities' => ['Bandung', 'Bekasi', 'Bogor', 'Jakarta Selatan', 'Tangerang']],
    ],

    'payment_methods' => [
        'va' => ['label' => 'Transfer Bank (Virtual Account)', 'description' => 'Pilih bank pada langkah berikutnya'],
        'qris' => ['label' => 'QRIS', 'description' => 'Scan dengan aplikasi bank atau e-wallet apa pun'],
        'ewallet' => ['label' => 'E-Wallet', 'description' => 'Tautkan dompet digital Anda'],
        'card' => ['label' => 'Kartu Kredit / Debit', 'description' => 'Visa dan Mastercard'],
    ],

    // Nama bank dan prefiks virtual account (contoh).
    'banks' => [['BCA', '39201'], ['BNI', '8277'], ['BRI', '77777'], ['Mandiri', '88608']],
    'ewallets' => ['GoPay', 'OVO', 'DANA', 'ShopeePay'],

    // Kode promo: persen dari subtotal produk.
    'promos' => [
        'CETAKBARU' => 10,
    ],

    // Provinsi dan kota yang bisa dipilih (contoh, nanti dari API wilayah).
    'regions' => [
        'Jawa Barat' => ['Bandung', 'Bekasi', 'Bogor'],
        'DKI Jakarta' => ['Jakarta Selatan'],
        'Jawa Tengah' => ['Semarang'],
        'Jawa Timur' => ['Surabaya'],
        'Banten' => ['Tangerang'],
    ],

    /*
     * Payment gateway. "simulated" membuat nomor VA/QRIS contoh dan
     * menyediakan tombol "Saya Sudah Bayar" untuk uji coba. Ganti dengan
     * "midtrans" atau "xendit" setelah adaptornya dibuat.
     */
    'gateway' => env('PAYMENT_GATEWAY', 'simulated'),
    'simulate_payment' => (bool) env('SIMULATE_PAYMENT', env('APP_ENV') !== 'production'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
];
