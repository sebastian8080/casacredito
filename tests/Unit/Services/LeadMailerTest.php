<?php

namespace Tests\Unit\Services;

use App\Services\LeadMailer;
use Tests\TestCase;

class LeadMailerTest extends TestCase
{
    /** @var array<int, array{to: string, subject: string, body: string, headers: string}> */
    private $sent = [];

    private function mailer(array $config = []): LeadMailer
    {
        $config += [
            'from' => 'leads@casacredito.com',
            'reply_to' => 'info@casacredito.com',
            'recipients' => ['sales@example.com', 'owner@example.com'],
            'bot_recipients' => ['bots@example.com'],
        ];

        $outbox = &$this->sent;

        return new class($config, $outbox) extends LeadMailer {
            private $outbox;

            public function __construct(array $config, array &$outbox)
            {
                parent::__construct($config);
                $this->outbox = &$outbox;
            }

            protected function deliver(string $to, string $subject, string $body, string $headers): bool
            {
                $this->outbox[] = compact('to', 'subject', 'body', 'headers');

                return true;
            }
        };
    }

    public function test_verified_leads_go_to_every_recipient(): void
    {
        $this->assertTrue($this->mailer()->send('Lead', 'Nuevo Lead', ['Nombre' => 'Ana'], true));

        $this->assertSame(['sales@example.com', 'owner@example.com'], array_column($this->sent, 'to'));
        $this->assertSame('Lead', $this->sent[0]['subject']);
        $this->assertStringContainsString('Ana', $this->sent[0]['body']);
    }

    public function test_bot_leads_go_only_to_bot_recipients_and_are_tagged(): void
    {
        $this->mailer()->send('Lead', 'Nuevo Lead', ['Nombre' => 'Bot'], false);

        $this->assertSame(['bots@example.com'], array_column($this->sent, 'to'));
        $this->assertSame('[Bot] Lead', $this->sent[0]['subject']);
    }

    public function test_bot_leads_fall_back_to_regular_recipients_when_no_bot_inbox_is_configured(): void
    {
        $this->mailer(['bot_recipients' => []])->send('Lead', 'Nuevo Lead', [], false);

        $this->assertSame(['sales@example.com', 'owner@example.com'], array_column($this->sent, 'to'));
        $this->assertSame('[Bot] Lead', $this->sent[0]['subject']);
        $this->assertStringContainsString('Posible bot', $this->sent[0]['body']);
    }

    public function test_subject_cannot_inject_headers(): void
    {
        $this->mailer()->send("Lead: Ana\r\nBcc: victim@example.com", 'Nuevo Lead', [], true);

        $this->assertStringNotContainsString("\n", $this->sent[0]['subject']);
        $this->assertStringNotContainsString("\r", $this->sent[0]['subject']);
    }

    public function test_user_input_is_escaped_in_the_body(): void
    {
        $this->mailer()->send('Lead', 'Nuevo Lead', [
            'Mensaje' => '<script>alert(1)</script><a href="http://phish.test">click</a>',
        ], true);

        $body = $this->sent[0]['body'];
        $this->assertStringNotContainsString('<script>', $body);
        $this->assertStringNotContainsString('<a href="http://phish.test">', $body);
        $this->assertStringContainsString('&lt;script&gt;', $body);
    }

    public function test_empty_fields_are_omitted(): void
    {
        $this->mailer()->send('Lead', 'Nuevo Lead', ['Nombre' => 'Ana', 'Monto' => null, 'Mensaje' => ''], true);

        $this->assertStringNotContainsString('Monto', $this->sent[0]['body']);
        $this->assertStringNotContainsString('Mensaje', $this->sent[0]['body']);
    }
}
