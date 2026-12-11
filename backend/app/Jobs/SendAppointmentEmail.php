<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAppointmentEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 40;

    public function __construct(
        public string $recipient,
        public string $subjectLine,
        public string $headline,
        public string $bodyText,
        public string $badgeText,
        public string $badgeColor = '#00b5a6',
    ) {
        $this->onQueue('default');
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        // En cas d'échec SMTP, laisser Laravel réessayer et tracer la tâche échouée.
        Mail::send(
            ['html' => 'emails.appointment-notice', 'text' => 'emails.appointment-notice-text'],
            [
                'headline' => $this->headline,
                'bodyText' => $this->bodyText,
                'badgeText' => $this->badgeText,
                'badgeColor' => $this->badgeColor,
            ],
            function ($mail) {
                $mail->to($this->recipient)->subject($this->subjectLine);
            },
        );
    }
}
