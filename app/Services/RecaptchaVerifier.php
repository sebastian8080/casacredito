<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecaptchaVerifier
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /** @var string|null */
    private $secret;

    /** @var float */
    private $minScore;

    public function __construct(?string $secret, float $minScore = 0.7)
    {
        $this->secret = $secret;
        $this->minScore = $minScore;
    }

    /**
     * Whether the token was issued by reCAPTCHA v3 to a likely human.
     */
    public function passes(?string $token, ?string $ip = null): bool
    {
        if (empty($this->secret) || empty($token)) {
            return false;
        }

        try {
            $result = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => $this->secret,
                'response' => $token,
                'remoteip' => $ip,
            ]))->json();
        } catch (Throwable $e) {
            Log::warning('reCAPTCHA verification failed', ['error' => $e->getMessage()]);

            return false;
        }

        return ($result['success'] ?? false) === true
            && (float) ($result['score'] ?? 0) >= $this->minScore;
    }
}
