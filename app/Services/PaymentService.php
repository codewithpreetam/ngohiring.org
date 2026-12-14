<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Shared payment completion for every paid product (job alerts, Profile Spotlight). */
final class PaymentService
{
    /** Mark a payment row as paid and activate what was bought. Idempotent. */
    public static function markPaid(array $pay, string $paymentId, string $status = 'paid'): void
    {
        if ($pay['status'] === 'paid' || $pay['status'] === 'manual') {
            return;
        }
        DB::update('payments', ['payment_id' => $paymentId ?: null, 'status' => $status, 'updated_at' => now_utc()], 'id = :id', ['id' => $pay['id']]);
        if (($pay['purpose'] ?? 'alert') === 'spotlight' && $pay['candidate_id']) {
            CandidateService::activateSpotlight((int) $pay['candidate_id']);
        } elseif ($pay['alert_id']) {
            AlertService::activate((int) $pay['alert_id']);
        }
    }
}
