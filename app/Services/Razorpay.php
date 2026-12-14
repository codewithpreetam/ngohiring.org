<?php
declare(strict_types=1);

namespace App\Services;

/** Minimal Razorpay Orders API client (cURL) + signature verification. */
final class Razorpay
{
    public static function configured(): bool
    {
        return self::keyId() !== '' && self::secret() !== '';
    }

    public static function keyId(): string
    {
        $k = trim((string) setting('razorpay_key_id', ''));
        return preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/', $k) ? $k : '';
    }

    private static function secret(): string
    {
        return trim((string) setting('razorpay_key_secret', ''));
    }

    /** @return array{id:string,amount:int,currency:string} */
    public static function createOrder(int $amountPaise, string $receipt, array $notes = [], string $currency = 'INR'): array
    {
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERPWD => self::keyId() . ':' . self::secret(),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['amount' => $amountPaise, 'currency' => in_array($currency, ['INR', 'USD'], true) ? $currency : 'INR', 'receipt' => mb_substr($receipt, 0, 40), 'notes' => $notes]),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data) || empty($data['id'])) {
            throw new \RuntimeException('Payment gateway error. Please try again.');
        }
        return $data;
    }

    public static function verifyPayment(string $orderId, string $paymentId, string $signature): bool
    {
        if ($orderId === '' || $paymentId === '' || $signature === '' || self::secret() === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, self::secret()), $signature);
    }

    public static function verifyWebhook(string $payload, string $signature): bool
    {
        $secret = trim((string) setting('razorpay_webhook_secret', ''));
        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }
}
