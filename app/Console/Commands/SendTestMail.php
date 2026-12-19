<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Kirim satu email uji secara langsung (tanpa antrean) untuk memeriksa pengaturan SMTP. */
class SendTestMail extends Command
{
    protected $signature = 'mail:test {to : Alamat email tujuan}';

    protected $description = 'Kirim email uji untuk memeriksa pengaturan MAIL_* (mis. Brevo SMTP)';

    public function handle(): int
    {
        $mailer = config('mail.default');
        if ($mailer === 'log') {
            $this->warn('MAIL_MAILER masih "log": email hanya ditulis ke storage/logs/laravel.log, tidak terkirim.');
        }

        try {
            Mail::raw(
                "Halo,\n\nIni email uji dari ".config('app.name')." (".config('app.url').").\nKalau email ini sampai, pengaturan pengiriman email sudah benar.\n",
                fn ($m) => $m->to($this->argument('to'))->subject('Email uji '.config('app.name'))
            );
        } catch (Throwable $e) {
            $this->error('Gagal mengirim: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Email uji dikirim ke {$this->argument('to')} lewat mailer \"{$mailer}\" dari ".config('mail.from.address').'.');

        return self::SUCCESS;
    }
}
