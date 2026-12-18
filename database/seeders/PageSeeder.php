<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Isi awal halaman informasi. Ini TEMPLATE yang perlu disesuaikan dan
 * sebaiknya diperiksa ahli hukum sebelum toko dibuka.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'syarat-ketentuan' => ['Syarat & Ketentuan', <<<'MD'
> Template awal. Sesuaikan dengan kebijakan toko Anda dan periksakan ke ahli hukum sebelum dipakai.

## 1. Pemesanan
Dengan melakukan checkout, Anda menyetujui harga, spesifikasi, dan jumlah yang tertera di ringkasan pesanan. Akun dibuat otomatis dari data pembeli agar pesanan dapat dilacak.

## 2. File desain
Anda bertanggung jawab atas isi dan hak cipta file yang diunggah. Kami memeriksa kelayakan cetak (resolusi, ukuran, margin), bukan kebenaran isi seperti ejaan atau nomor telepon. Bila file perlu diperbaiki, kami meminta revisi lewat halaman pesanan dan produksi menunggu file revisi.

## 3. Pembayaran
Pembayaran diproses oleh mitra payment gateway. Pesanan yang tidak dibayar dalam batas waktu yang tertera akan dibatalkan otomatis.

## 4. Produksi dan pengiriman
Lama produksi dihitung setelah desain disetujui. Estimasi pengiriman mengikuti layanan kurir yang dipilih. Risiko keterlambatan dari pihak kurir berada di luar kendali kami.

## 5. Perbedaan warna
Warna hasil cetak dapat sedikit berbeda dari tampilan layar karena perbedaan sistem warna (RGB dan CMYK) serta bahan.

## 6. Pembatalan dan pengembalian dana
Pesanan dapat dibatalkan sebelum masuk produksi. Bila sudah dibayar, dana dikembalikan penuh ke rekening Anda. Pesanan yang sudah diproduksi tidak dapat dibatalkan.

## 7. Komplain dan cetak ulang
Komplain disampaikan paling lambat 3 hari setelah barang diterima, disertai foto dan video unboxing. Bila kesalahan berasal dari kami, produk dicetak ulang tanpa biaya.

## 8. Kontak
Hubungi kami melalui WhatsApp atau email yang tertera di bagian bawah situs.
MD, 'syarat dan ketentuan'],
            'kebijakan-privasi' => ['Kebijakan Privasi', <<<'MD'
> Template awal. Sesuaikan dengan praktik toko Anda dan ketentuan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.

## Data yang kami kumpulkan
- Nama, email, dan nomor WhatsApp saat checkout atau pembuatan akun.
- Alamat dan data penerima untuk pengiriman.
- File desain yang Anda unggah.
- Data transaksi dari payment gateway (status dan nominal, tanpa nomor kartu).

## Cara kami memakai data
Untuk memproses dan mengirim pesanan, menghubungi Anda terkait pesanan atau revisi desain, serta mengirim konfirmasi lewat email. Kami tidak menjual data Anda.

## Pihak yang menerima data
Mitra pembayaran (Xendit) untuk memproses pembayaran, dan kurir (melalui RajaOngkir) untuk menghitung ongkir dan mengirim paket.

## Penyimpanan
Data akun dan pesanan disimpan selama akun aktif dan selama diperlukan untuk kewajiban pembukuan. File desain dapat dihapus setelah pesanan selesai dalam jangka waktu yang kami tentukan.

## Hak Anda
Anda dapat meminta salinan, perbaikan, atau penghapusan data pribadi Anda dengan menghubungi kami.

## Perubahan
Kebijakan ini dapat diperbarui. Tanggal pembaruan terakhir tertera di halaman ini.
MD, 'kebijakan privasi'],
            'tentang' => ['Tentang Kami', <<<'MD'
> Ganti dengan cerita toko Anda.

CetakPro adalah layanan digital printing online untuk bisnis, komunitas, dan acara. Pesan kartu nama, brosur, stiker, banner, kaos, hingga kemasan dari mana saja: unggah desain, bayar, lalu pantau produksinya sampai paket tiba.

## Kenapa memilih kami
- Harga langsung tampil sesuai bahan, finishing, dan jumlah.
- File desain diperiksa gratis sebelum dicetak.
- Kirim ke seluruh Indonesia dengan kurir pilihan.
MD, 'percetakan online'],
        ];

        foreach ($pages as $slug => [$title, $body, $keyword]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body, 'focus_keyword' => $keyword]);
        }
    }
}
