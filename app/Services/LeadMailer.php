<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Sends lead notifications through PHP's mail(), as the site always has.
 *
 * Every user-supplied value is escaped in the e-mail template and the
 * subject is stripped of line breaks to prevent header injection.
 */
class LeadMailer
{
    /** @var array */
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * @param  string  $subject  E-mail subject (may contain user input).
     * @param  string  $title    Heading shown inside the e-mail.
     * @param  array<string, string|null>  $fields  Label => value pairs.
     * @param  bool  $isHuman  Unverified leads are tagged and go to bot recipients if configured.
     * @return bool  Whether every e-mail was accepted for delivery.
     */
    public function send(string $subject, string $title, array $fields, bool $isHuman): bool
    {
        $recipients = $this->config['recipients'] ?? [];

        // Suspected bots go to a separate inbox when one is configured; otherwise
        // they still reach the team (tagged) so a misconfiguration never loses leads.
        if (! $isHuman && ! empty($this->config['bot_recipients'])) {
            $recipients = $this->config['bot_recipients'];
        }

        if (empty($recipients)) {
            return true;
        }

        $subject = self::sanitizeHeader(($isHuman ? '' : '[Bot] ') . $subject);
        $body = view('emails.lead', compact('title', 'fields', 'isHuman'))->render();

        $sent = true;
        foreach ($recipients as $to) {
            if (! $this->deliver($to, $subject, $body, $this->headers())) {
                Log::error('Lead e-mail could not be sent', ['to' => $to, 'subject' => $subject]);
                $sent = false;
            }
        }

        return $sent;
    }

    /**
     * Remove line breaks and control characters so a value cannot add headers.
     */
    public static function sanitizeHeader(?string $value): string
    {
        return trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags((string) $value)));
    }

    protected function headers(): string
    {
        return implode("\r\n", [
            'From: ' . self::sanitizeHeader($this->config['from'] ?? 'leads@casacredito.com'),
            'Reply-To: ' . self::sanitizeHeader($this->config['reply_to'] ?? 'info@casacredito.com'),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
        ]);
    }

    protected function deliver(string $to, string $subject, string $body, string $headers): bool
    {
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
}
