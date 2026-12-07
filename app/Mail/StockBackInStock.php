<?php

namespace App\Mail;

use App\Models\ProductVariant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StockBackInStock extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ProductVariant $variant,
        public string $productName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Volvió el stock: {$this->productName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.stock-back-in-stock',
        );
    }
}
