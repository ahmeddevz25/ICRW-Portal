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
        $siteName = cms_setting('site_name', 'Institute of Creative and Research Writing');

        return $this->subject("Registration Received & Fee Payment Details: {$workshopTitle} — {$siteName}")
                    ->view('emails.workshop-registration')
                    ->with([
                        'registration'  => $this->registration,
                        'workshop'      => $this->registration->workshop,
                        'plainPassword' => $this->plainPassword,
                    ]);
    }
}
