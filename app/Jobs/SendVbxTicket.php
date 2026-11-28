<?php

namespace App\Jobs;

use App\Mail\VbxRegistrationConfirmation;
use App\Models\VbxRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Builds the PDF ticket and emails it in the background, so registration
 * responds instantly and a slow/failed SMTP server never blocks a sign-up.
 * Run a worker: php artisan queue:work --queue=emails,default
 */
class SendVbxTicket implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public int $timeout = 120;

    // If the registration is deleted before the job runs, drop the job quietly.
    public bool $deleteWhenMissingModels = true;

    public function __construct(public VbxRegistration $registration)
    {
        $this->onQueue('emails');
    }

    /** Seconds to wait between retries. */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(): void
    {
        $mail = Mail::to($this->registration->email);

        if ($admin = config('mail.admin_notification_address')) {
            $mail->bcc($admin);
        }

        $mail->send(new VbxRegistrationConfirmation($this->registration));

        $this->registration->update(['confirmation_sent_at' => now()]);
    }

    public function failed(\Throwable $e): void
    {
        // Stays "Email pending" in the admin list; use "Resend ticket" once mail is fixed.
        report($e);
    }
}
