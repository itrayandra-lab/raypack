<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Mail;
use App\Mail\GeneralEmail;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class EmailHelper
{
    /**
     * Send an email using the configured SMTP server.
     *
     * @param string|array $to Recipient email address(es)
     * @param string $subject Email subject
     * @param string $body Email body (HTML or plain text)
     * @param array $cc CC recipient email address(es)
     * @param string|null $from Sender email address (defaults to config)
     * @param string|null $fromName Sender name (defaults to config)
     * @param array $attachments Array of file paths to attach
     * @return array Success status and message
     */
    public static function sendEmail(
        $to,
        string $subject,
        string $body,
        array $cc = [],
        ?string $from = null,
        ?string $fromName = null,
        array $attachments = []
    ): array {
        try {
            $from = $from ?? config('mail.from.address');
            $fromName = $fromName ?? config('mail.from.name');

            if (empty($to) || !$subject || !$body || !$from) {
                throw new \Exception('Missing required email parameters.');
            }

            $emailData = [
                'subject' => $subject,
                'body' => $body,
                'from' => $from,
                'fromName' => $fromName,
            ];

            $mail = Mail::to(is_array($to) ? $to : [$to]);
            if (!empty($cc)) {
                $mail->cc($cc);
            }
            $mail->send(new GeneralEmail($emailData, $attachments));

            Notification::createNotification($body, $to);

            return [
                'success' => true,
                'message' => 'Email sent successfully to ' . (is_array($to) ? implode(', ', $to) : $to),
            ];
        } catch (\Exception $e) {
            Log::error('Email sending failed: ' . $e->getMessage(), [
                'to' => $to,
                'subject' => $subject,
                'cc' => $cc,
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage(),
            ];
        }
    }


    // EmailHelper::sendEmail(
    //     to: 'rizkikuliit@gmail.com',
    //     subject: 'Welcome to Our Application',
    //     body: '<h1>Hello!</h1><p>Thank you for joining our platform. This is a confirmation email.</p>'
    // );

   
}