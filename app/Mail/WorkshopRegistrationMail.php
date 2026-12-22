<?php

namespace App\Mail;

use App\Models\WorkshopRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkshopRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public WorkshopRegistration $registration;
    public ?string $plainPassword;

    /**
     * Create a new message instance.
     */
    public function __construct(WorkshopRegistration $registration, ?string $plainPassword = null)
    {
        $this->registration = $registration->load('workshop.category');
        $this->plainPassword = $plainPassword;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $workshopTitle = $this->registration->workshop->title ?? 'Masterclass';
        $refCode = $this->registration->registration_code ?? '';
        $subject = $refCode
            ? "Registration received: {$workshopTitle} ({$refCode})"
            : "Registration received: {$workshopTitle}";

        return $this->subject($subject)
                    ->view('emails.workshop-registration')
                    ->with([
                        'registration'  => $this->registration,
                        'workshop'      => $this->registration->workshop,
                        'plainPassword' => $this->plainPassword,
                    ]);
    }
}
