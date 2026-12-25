<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** The Firebase key file of the server. It signs a short request and gets an access token for an hour. */
final readonly class ServiceAccount
{
    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const int MINUTES = 50;

    private function __construct(public string $project, private string $email, private string $key) {}

    /** @param array<string, mixed>|null $file */
    public static function from(?array $file): ?self
    {
        $known = isset($file['project_id'], $file['client_email'], $file['private_key']) && openssl_pkey_get_private($file['private_key']) !== false;

        return $known ? new self($file['project_id'], $file['client_email'], $file['private_key']) : null;
    }

    public function accessToken(): string
    {
        return Cache::remember('messaging:fcm:'.sha1($this->email.$this->key), now()->addMinutes(self::MINUTES), fn (): string => Http::asForm()->timeout(15)
            ->post(self::TOKEN_URL, ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $this->assertion()])
            ->throw()->json('access_token') ?? throw new RuntimeException('Google sent no access token.'));
    }

    private function assertion(): string
    {
        $encode = fn (string $part): string => rtrim(strtr(base64_encode($part), '+/', '-_'), '=');
        $claims = ['iss' => $this->email, 'scope' => self::SCOPE, 'aud' => self::TOKEN_URL, 'iat' => time(), 'exp' => time() + 3600];
        $unsigned = $encode('{"alg":"RS256","typ":"JWT"}').'.'.$encode(json_encode($claims, JSON_THROW_ON_ERROR));
        openssl_sign($unsigned, $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $unsigned.'.'.$encode($signature);
    }
}
