<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Pemberitahuan ke pemilik toko bahwa ada permintaan penawaran baru. */
class QuoteReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteRequest $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Permintaan penawaran baru '.$this->quote->number.' dari '.$this->quote->name, replyTo: [$this->quote->email]);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.quote-received');
    }
}
