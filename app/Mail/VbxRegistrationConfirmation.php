<?php

namespace App\Mail;

use App\Models\VbxRegistration;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VbxRegistrationConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public VbxRegistration $registration)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're in! Your VBX 2027 ticket ({$this->registration->reference_number})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vbx-confirmation',
            with: [
                'registration' => $this->registration,
                'event' => config('vbx'),
            ],
        );
    }

    public function attachments(): array
    {
        $ticketService = app(TicketService::class);

        $logoPath = public_path('images/vbx-logo.png');

        $pdfBytes = $ticketService->pdf('tickets.vbx', [
            'registration' => $this->registration,
            'event' => config('vbx'),
            'qrDataUri' => $ticketService->qrDataUri($this->registration->reference_number),
            'logoDataUri' => file_exists($logoPath)
                ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
                : null,
        ]);

        return [
            Attachment::fromData(fn () => $pdfBytes, "VBX2027-ticket-{$this->registration->reference_number}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
