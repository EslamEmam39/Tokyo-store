<?php

namespace App\Mail\Newsletter;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ProductAnnouncement extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Product $product, public int $subscriberId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Discover '.$this->product->getTranslation('name', 'en'));
    }

    public function content(): Content
    {
        $image = $this->product->images->first();

        return new Content(view: 'mail.newsletter.product', with: [
            'name' => $this->product->getTranslation('name', 'en'),
            'price' => number_format($this->product->price_piasters / 100, 2),
            'productUrl' => route('storefront.products.show', $this->product->slug),
            'imageUrl' => $image ? Storage::disk('public')->url($image->path) : null,
            'unsubscribeUrl' => URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $this->subscriberId]),
        ]);
    }
}
