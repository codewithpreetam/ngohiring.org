<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Http;
use App\Core\Security;
use App\Core\Session;

/**
 * "Sign in with Google" using the server-side OAuth 2.0 authorisation-code flow with PKCE.
 * No Google JavaScript is loaded on the site. The ID token is received directly from
 * Google's token endpoint over TLS, and its audience, issuer, expiry and email
 * verification are checked before it is trusted.
 */
final class GoogleAuth
{
    private const AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN = 'https://oauth2.googleapis.com/token';

    public static function configured(): bool
    {
        return self::clientId() !== '' && self::secret() !== '';
    }

    public static function clientId(): string
    {
        return trim((string) setting('google_client_id', ''));
    }

    private static function secret(): string
    {
        return trim((string) setting('google_client_secret', ''));
    }

    public static function redirectUri(): string
    {
        return url('auth/google/callback');
    }

    public static function authUrl(string $next): string
    {
        Session::start();
        $state = Security::token(24);
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $_SESSION['g_oauth'] = ['state' => $state, 'verifier' => $verifier, 'next' => $next, 'at' => time()];
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return self::AUTH . '?' . http_build_query([
            'client_id' => self::clientId(),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    /**
     * Exchange the code and return the verified profile.
     * @return array{sub:string,email:string,name:string,picture:?string,next:string}
     */
    public static function handleCallback(string $code, string $state): array
    {
        Session::start();
        $saved = $_SESSION['g_oauth'] ?? null;
        unset($_SESSION['g_oauth']);
        if (!is_array($saved) || $state === '' || !hash_equals((string) $saved['state'], $state) || time() - (int) $saved['at'] > 600) {
            throw new \RuntimeException('Your sign-in session expired. Please try again.');
        }
        $http = new Http();
        $http->respectRobots = false;
        $http->minIntervalMs = 0;
        $http->timeout = 15;
        $res = $http->request('POST', self::TOKEN, http_build_query([
            'code' => $code,
            'client_id' => self::clientId(),
            'client_secret' => self::secret(),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => (string) $saved['verifier'],
        ]), ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json']);
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200 || !is_array($data) || empty($data['id_token'])) {
            throw new \RuntimeException('Google sign-in failed. Please try again.');
        }
        $parts = explode('.', (string) $data['id_token']);
        $claims = count($parts) === 3 ? json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true) : null;
        if (!is_array($claims)
            || !in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($claims['aud'] ?? '') !== self::clientId()
            || (int) ($claims['exp'] ?? 0) < time() - 60
            || empty($claims['sub'])
            || empty($claims['email']) || !Security::validEmail((string) $claims['email'])
            || !filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new \RuntimeException('We could not verify your Google account. Please use email sign-in instead.');
        }
        $pic = (string) ($claims['picture'] ?? '');
        return [
            'sub' => (string) $claims['sub'],
            'email' => strtolower((string) $claims['email']),
            'name' => mb_substr(trim((string) ($claims['name'] ?? '')) ?: strstr((string) $claims['email'], '@', true), 0, 120),
            'picture' => preg_match('#^https://[a-z0-9.-]+\.googleusercontent\.com/#i', $pic) ? $pic : null,
            'next' => (string) ($saved['next'] ?? '/account'),
        ];
    }
}
