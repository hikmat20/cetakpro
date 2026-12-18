<?php

return [
    // Nilai bawaan. Bisa diubah dari panel admin (tabel settings).
    'name' => 'CetakPro',
    'whatsapp' => '0812 3456 7890',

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

    // Xendit (pembayaran lewat Invoice: halaman bayar Xendit memuat VA, QRIS, e-wallet, kartu).
    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
    ],

    /*
     * Ongkir. "static" memakai tarif tetap di atas; "rajaongkir" memakai API
     * RajaOngkir (Komerce). Origin adalah ID lokasi toko dari pencarian destinasi.
     */
    'shipping' => env('SHIPPING_PROVIDER', 'static'),
    'default_weight' => 500, // gram per produk di keranjang; bisa diubah per kategori (options.weight)
    'rajaongkir' => [
        'key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'origin' => env('RAJAONGKIR_ORIGIN'),
        'origin_label' => env('RAJAONGKIR_ORIGIN_LABEL'),
        'couriers' => env('RAJAONGKIR_COURIERS', 'jne,sicepat,jnt'),
    ],
    'simulate_payment' => (bool) env('SIMULATE_PAYMENT', env('APP_ENV') !== 'production'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
];
