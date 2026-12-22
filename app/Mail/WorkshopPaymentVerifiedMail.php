<?php

namespace App\Mail;

use App\Models\WorkshopRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkshopPaymentVerifiedMail extends Mailable
{
    use Queueable, SerializesModels;

    public WorkshopRegistration $registration;

    /**
     * Create a new message instance.
     */
    public function __construct(WorkshopRegistration $registration)
    {
        $this->registration = $registration->load('workshop.category');
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $workshopTitle = $this->registration->workshop->title ?? 'Masterclass';

        return $this->subject("Seat confirmed: {$workshopTitle}")
                    ->view('emails.workshop-verified')
                    ->with([
                        'registration' => $this->registration,
                        'workshop'     => $this->registration->workshop,
                    ]);
    }
}
