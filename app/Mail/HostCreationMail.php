<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HostCreationMail extends Mailable
{
    public $host;

    public function __construct($host)
    {
        $this->host = $host;
    }

    public function build()
    {
        return $this->subject('Your Host Account Has Been Created')
                    ->view('emails.host_created');
    }
}
