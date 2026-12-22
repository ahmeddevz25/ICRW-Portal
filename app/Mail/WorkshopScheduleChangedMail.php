<?php

namespace App\Mail;

use App\Models\WorkshopRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkshopScheduleChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public WorkshopRegistration $registration;
    public string $previousSchedule;
    public string $newSchedule;
    public ?string $previousDuration;

    /**
     * Create a new message instance.
     */
    public function __construct(
        WorkshopRegistration $registration,
        string $previousSchedule,
        string $newSchedule,
        ?string $previousDuration = null
    ) {
        $this->registration = $registration->load('workshop.category');
        $this->previousSchedule = $previousSchedule;
        $this->newSchedule = $newSchedule;
        $this->previousDuration = $previousDuration;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $workshopTitle = $this->registration->workshop->title ?? 'Live Masterclass';

        return $this->subject("Schedule updated: {$workshopTitle}")
                    ->view('emails.workshop-schedule-changed')
                    ->with([
                        'registration'     => $this->registration,
                        'workshop'         => $this->registration->workshop,
                        'previousSchedule' => $this->previousSchedule,
                        'newSchedule'      => $this->newSchedule,
                        'previousDuration' => $this->previousDuration,
                    ]);
    }
}
