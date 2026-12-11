<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ReparaliVerificationCodeMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Les codes restent chiffrés dans la file d'attente Laravel.
 * Le déclencheur et les règles de sécurité restent dans ReparaliVerification.
 */
class SendReparaliCode implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 40;

    public function __construct(public string $email, public string $code)
    {
    }

    public function handle(): void
    {
        Mail::to($this->email)->send(
            new ReparaliVerificationCodeMail($this->code)
        );
    }
}
