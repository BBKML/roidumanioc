<?php

namespace App\Mail;

use App\Models\CropOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CropOrderPaymentDeclaredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CropOrder $cropOrder) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Paiement déclaré par votre acheteur');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.crop-order.payment-declared', with: ['cropOrder' => $this->cropOrder]);
    }
}
