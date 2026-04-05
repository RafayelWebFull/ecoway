<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class SimpleMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $mailData;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(array $mailData)
    {
        $this->mailData = $mailData;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject($this->mailData['subject'])
            ->from(config('mail.from')['info'], $this->mailData['data'])
            ->view('mail/'.$this->mailData['data']['example'], $this->mailData['data']);
    }
}
