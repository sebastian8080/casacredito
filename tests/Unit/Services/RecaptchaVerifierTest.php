<?php

namespace Tests\Unit\Services;

use App\Services\RecaptchaVerifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaVerifierTest extends TestCase
{
    public function test_passes_when_google_confirms_a_high_score(): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9])]);

        $this->assertTrue((new RecaptchaVerifier('secret', 0.7))->passes('token', '1.2.3.4'));

        Http::assertSent(function (Request $request) {
            return $request['secret'] === 'secret'
                && $request['response'] === 'token'
                && $request['remoteip'] === '1.2.3.4';
        });
    }

    public function test_fails_when_score_is_below_threshold(): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.3])]);

        $this->assertFalse((new RecaptchaVerifier('secret', 0.7))->passes('token'));
    }

    public function test_fails_when_google_rejects_the_token(): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => false])]);

        $this->assertFalse((new RecaptchaVerifier('secret'))->passes('token'));
    }

    public function test_fails_without_calling_google_when_token_or_secret_is_missing(): void
    {
        Http::fake();

        $this->assertFalse((new RecaptchaVerifier('secret'))->passes(null));
        $this->assertFalse((new RecaptchaVerifier(null))->passes('token'));

        Http::assertNothingSent();
    }

    public function test_fails_when_google_is_unreachable(): void
    {
        Http::fake(function () {
            throw new ConnectionException('timeout');
        });

        $this->assertFalse((new RecaptchaVerifier('secret'))->passes('token'));
    }
}
