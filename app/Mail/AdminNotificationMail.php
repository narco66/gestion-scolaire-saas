<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class AdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subjectLine;
    public $bodyMessage;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, $subjectLine, $bodyMessage)
    {
        $this->user = $user;
        $this->subjectLine = $subjectLine;
        $this->bodyMessage = $bodyMessage;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject($this->subjectLine)
            ->view('emails.admin_notification')
            ->with([
                'user' => $this->user,
                'bodyMessage' => $this->bodyMessage
            ]);
    }
}
