<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailService
{
    public function sendHtml(
        string|array $to,
        string $subject,
        string $html,
        ?string $fromAddress = null,
        ?string $fromName = null,
        ?string $replyTo = null,
        array $cc = [],
        array $bcc = [],
    ): bool {
        try {
            $from = $fromAddress ?? config('mail.from.address');
            $name = $fromName ?? config('mail.from.name');

            Mail::html($html, function (Message $message) use (
                $to,
                $subject,
                $from,
                $name,
                $replyTo,
                $cc,
                $bcc
            ) {
                $message->to($to)->subject($subject);

                if ($from) {
                    $message->from($from, $name);
                }

                if ($replyTo) {
                    $message->replyTo($replyTo);
                }

                if ($cc !== []) {
                    $message->cc($cc);
                }

                if ($bcc !== []) {
                    $message->bcc($bcc);
                }
            });

            return true;
        } catch (Throwable $e) {
            Log::error('EmailService sendHtml failed', [
                'to'      => $to,
                'subject' => $subject,
                'error'   => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function sendInquiryReply(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        string $replyBody,
        ?string $replyTo = 'fermielectritech@gmail.com',
    ): bool {
        $safeName = e($recipientName);
        $safeBody = nl2br(e($replyBody));

        $html = <<<HTML
        <div style="font-family: Arial, sans-serif; line-height: 1.5; color: #111827;">
            <p>Hello {$safeName},</p>
            <p>{$safeBody}</p>
            <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;">
            <p style="font-size: 13px; color: #4b5563;">
                <strong>FERMI Security &amp; Electrical Solutions</strong><br>
                <a href="https://fermi.co.ug/">https://fermi.co.ug/</a>
            </p>
        </div>
        HTML;

        return $this->sendHtml(
            to: $recipientEmail,
            subject: $subject,
            html: $html,
            replyTo: $replyTo,
        );
    }
}