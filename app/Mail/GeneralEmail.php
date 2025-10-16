<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GeneralEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $emailData;
    public $attachments;

    /**
     * Create a new message instance.
     *
     * @param array $emailData Email data (subject, body, from, fromName)
     * @param array $attachments Array of file paths
     */
    public function __construct(array $emailData, array $attachments = [])
    {
        $this->emailData = $emailData;
        $this->attachments = $attachments;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $mail = $this->from($this->emailData['from'], $this->emailData['fromName'])
            ->subject($this->emailData['subject'])
            ->view('pages.emails.general')
            ->with([
                'body' => $this->emailData['body'],
                'subject' => $this->emailData['subject'],
            ]);

        foreach ($this->attachments as $attachment) {
            if (file_exists($attachment)) {
                $mail->attach($attachment);
            }
        }

        return $mail;
    }
}
