<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Security;
use App\Services\AlertService;
use App\Services\Razorpay;
use App\Services\Seo;

final class AlertController extends Controller
{
    public const FAQ = [
        ['What are NGO job alerts?', 'Personalised emails with new NGO jobs, internships, fellowships, scholarships and grants that match the cause areas, locations, experience and work mode you choose. They are sent automatically — daily, weekly or monthly.'],
        ['Does my pass renew automatically?', 'No. Passes never auto-renew, and we remind you before yours ends.'],
        ['Can I change how often I receive alerts?', 'Yes, from the manage link in every email or from your account dashboard. You can pause or stop alerts at any time.'],
        ['How do I pay?', 'Securely through Razorpay: in India with UPI, cards, net banking or wallets (in rupees); from other countries with international cards or PayPal (in US dollars). If online payment is unavailable, we email you payment details and activate your alert as soon as payment is confirmed.'],
        ['Are job alerts free?', 'Yes. The free weekly alert emails you new opportunities that match your positions, causes, locations and experience every week, for as long as you like. The paid passes add daily emails, monthly round-ups and priority emails for roles that close soon.'],
    ];

    public function form(): void
    {
        $crumbs = ['Home' => url('/'), 'Job alerts' => null];
        $this->render('alerts/form', [
            'faq' => self::FAQ,
            'seo' => ['title' => 'NGO Job Alerts – Daily, Weekly & Monthly Opportunity Alerts', 'description' => 'Free weekly NGO job alerts by email, matched to your cause, location and experience. Daily alerts with the weekly pass ' . AlertService::priceText('weekly') . ', monthly pass ' . AlertService::priceText('monthly') . '. Choose cause area, location and frequency.', 'canonical' => url('job-alerts')],
            'ld' => [Seo::breadcrumbLd($crumbs), Seo::faqLd(self::FAQ), [
                '@context' => 'https://schema.org', '@type' => 'Product', 'name' => setting('site_name', 'NGO Hiring') . ' Opportunity Alerts',
                'description' => 'Personalised email alerts for NGO jobs, fellowships, scholarships and grants.',
                'brand' => ['@type' => 'Brand', 'name' => setting('site_name', 'NGO Hiring')],
                'offers' => [
                    ['@type' => 'Offer', 'name' => 'Free weekly alert', 'price' => '0', 'priceCurrency' => \App\Services\Region::currency(), 'url' => url('job-alerts'), 'availability' => 'https://schema.org/InStock'],
                    ['@type' => 'Offer', 'name' => 'Weekly Pass', 'price' => (string) AlertService::price('weekly'), 'priceCurrency' => \App\Services\Region::currency(), 'url' => url('job-alerts'), 'availability' => 'https://schema.org/InStock'],
                    ['@type' => 'Offer', 'name' => 'Monthly Pass', 'price' => (string) AlertService::price('monthly'), 'priceCurrency' => \App\Services\Region::currency(), 'url' => url('job-alerts'), 'availability' => 'https://schema.org/InStock'],
                ],
            ]],
            'crumbs' => $crumbs,
            'categories' => DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order"),
            'enabled' => setting('alerts_enabled', '1') === '1',
        ], 'page');
    }

    public function submit(): void
    {
        $back = url('job-alerts') . '#subscribe';
        $err = Csrf::verifyPublic('alerts');
        if ($err !== null) {
            $this->formResult(false, $err === 'spam' ? 'Please try again.' : $err, $back);
            return;
        }
        if (!Security::rateLimit('alert:' . Request::ipHash(), 6, 3600)) {
            Security::tooMany();
        }
        $plan = Request::str('plan', 20);
        $freq = Request::str('frequency', 20);
        $name = Request::str('name', 120);
        $email = strtolower(Request::str('email', 190));
        if (!isset(AlertService::PLANS[$plan]) || !isset(AlertService::FREQUENCIES[$freq]) || $name === '' || !Security::validEmail($email) || empty($_POST['consent'])) {
            $this->formResult(false, 'Please complete your name, email, plan, frequency and agree to the terms.', $back);
            return;
        }
        if (($plan === 'weekly' && $freq === 'monthly') || $plan === 'free') {
            $freq = 'weekly';
        }
        if ($plan === 'free' && ($old = DB::one("SELECT * FROM job_alerts WHERE email = ? AND plan = 'free' AND status IN ('active','unconfirmed','paused') ORDER BY id DESC LIMIT 1", [$email]))) {
            // One free alert per email: send its link again instead of creating another.
            Mailer::send($email, 'Your ' . setting('site_name', 'NGO Hiring') . ' job alert', Mailer::template('You already have a free alert',
                '<p>Hello ' . e($name) . ',</p><p>This email address already has a free weekly alert. ' . ($old['status'] === 'unconfirmed'
                    ? '<a href="' . e(url('job-alerts/confirm/' . $old['token'])) . '">Confirm it here</a> to start receiving emails.'
                    : 'You can <a href="' . e(url('job-alerts/manage/' . $old['token'])) . '">change its preferences here</a>.') . '</p>'));
            $this->formResult(true, 'This email already has a free alert. We have emailed you its link.', $back);
            return;
        }
        $cats = array_values(array_intersect(Request::arr('categories'), DB::col("SELECT slug FROM categories WHERE kind = 'job'")));
        $types = array_values(array_intersect(Request::arr('opportunity_types'), array_keys(AlertService::OPP_TYPES)));
        $modes = array_values(array_intersect(Request::arr('work_modes'), ['remote', 'hybrid', 'onsite']));
        $exp = Request::str('experience', 10);
        $token = sha1(random_bytes(24));
        $now = now_utc();
        $id = DB::insert('job_alerts', [
            'name' => $name, 'email' => $email,
            'phone' => preg_replace('/[^0-9+ -]/', '', Request::str('phone', 30)) ?: null,
            'plan' => $plan, 'frequency' => $freq, 'price' => AlertService::price($plan), 'currency' => \App\Services\Pricing::currency(),
            'opportunity_types' => implode(',', $types ?: ['jobs']),
            'categories' => implode(',', $cats) ?: null,
            'locations' => mb_substr(implode(',', array_map(static fn ($l) => trim(preg_replace('/[^\p{L}\p{N} .-]/u', '', $l) ?? ''), explode(',', Request::str('locations', 400)))), 0, 500) ?: null,
            'work_modes' => implode(',', $modes) ?: null,
            'experience' => isset(\App\Services\JobQuery::EXPERIENCE[$exp]) ? $exp : null,
            'keywords' => mb_substr(implode(', ', AlertService::terms(Request::str('keywords', 200))), 0, 255) ?: null,
            'positions' => mb_substr(implode(', ', AlertService::terms(Request::str('positions', 500))), 0, 500) ?: null,
            'status' => $plan === 'free' ? 'unconfirmed' : 'pending_payment', 'token' => $token, 'ip_hash' => Request::ipHash(),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $to = (string) setting('notification_email', '');
        if ($to !== '') {
            Mailer::send($to, 'New job alert sign-up: ' . $name . ' (' . $plan . ')', Mailer::template('New alert subscription #' . $id,
                '<p>' . e($name) . ' &lt;' . e($email) . '&gt; chose the <strong>' . e($plan) . '</strong> plan (' . e($freq) . ').</p><p><a href="' . e(admin_url('alerts')) . '">View in admin</a></p>'));
        }
        if ($plan === 'free') {
            Mailer::send($email, 'Confirm your free ' . setting('site_name', 'NGO Hiring') . ' job alert', Mailer::template('One click to start your alert',
                '<p>Hello ' . e($name) . ',</p><p>Please confirm your email address to start your free weekly alert of new NGO and development opportunities.</p>'
                . '<p><a href="' . e(url('job-alerts/confirm/' . $token)) . '" style="display:inline-block;background:#560515;color:#fff;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:700">Confirm my alert</a></p>'
                . '<p style="color:#6f5d50;font-size:13px">If you did not ask for this, ignore this email and nothing will be sent.</p>'));
            $this->formResult(true, 'Almost done! We have emailed ' . $email . ' a link. Click it to start your free weekly alert.', $back);
            return;
        }
        if (Request::wantsJson()) {
            $this->json(['ok' => true, 'redirect' => url('job-alerts/pay/' . $token)]);
            return;
        }
        redirect(url('job-alerts/pay/' . $token));
    }

    /** The link in the confirmation email starts a free alert. */
    public function confirm(array $p): void
    {
        $a = DB::one('SELECT * FROM job_alerts WHERE token = ?', [$p['token']]);
        if (!$a) {
            abort(404);
        }
        if ($a['status'] === 'unconfirmed') {
            AlertService::activate((int) $a['id']);
            flash('success', 'Your free weekly alert is on. The first email arrives within a week.');
        }
        redirect(url('job-alerts/manage/' . $a['token']));
    }

    public function pay(array $p): void
    {
        $a = DB::one('SELECT * FROM job_alerts WHERE token = ?', [$p['token']]);
        if (!$a) {
            abort(404);
        }
        if ($a['plan'] === 'free') {
            redirect(url('job-alerts/manage/' . $a['token']));
        }
        $order = null;
        $error = null;
        if ($a['status'] === 'pending_payment' && Razorpay::configured()) {
            try {
                $existing = DB::one("SELECT * FROM payments WHERE alert_id = ? AND status = 'created' ORDER BY id DESC LIMIT 1", [$a['id']]);
                $cur = $a['currency'] ?: 'INR'; // fixed when the visitor signed up (₹ in India, $ elsewhere)
                if ($existing && (float) $existing['amount'] === (float) $a['price'] && $existing['currency'] === $cur) {
                    $order = ['id' => $existing['order_id'], 'amount' => (int) round($a['price'] * 100), 'currency' => $cur];
                } else {
                    $order = Razorpay::createOrder((int) round($a['price'] * 100), 'alert_' . $a['id'], ['alert_id' => (string) $a['id']], $cur);
                    $order['currency'] = $cur;
                    DB::insert('payments', ['alert_id' => $a['id'], 'order_id' => $order['id'], 'amount' => $a['price'], 'currency' => $cur, 'status' => 'created', 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }
        $this->render('alerts/pay', [
            'seo' => ['title' => 'Complete your alert subscription', 'robots' => 'noindex,nofollow'],
            'a' => $a, 'order' => $order, 'error' => $error, 'keyId' => Razorpay::keyId(), 'configured' => Razorpay::configured(),
            'plan' => AlertService::PLANS[$a['plan']],
        ], 'page');
    }

    /** Called by checkout.js handler after successful payment. */
    public function verify(): void
    {
        $orderId = Request::str('razorpay_order_id', 100);
        $paymentId = Request::str('razorpay_payment_id', 100);
        $sig = Request::str('razorpay_signature', 200);
        $pay = DB::one('SELECT * FROM payments WHERE order_id = ?', [$orderId]);
        if (!$pay || !Razorpay::verifyPayment($orderId, $paymentId, $sig)) {
            $this->json(['ok' => false, 'message' => 'Payment could not be verified. If money was deducted, contact us with your payment ID.'], 400);
            return;
        }
        \App\Services\PaymentService::markPaid($pay, $paymentId);
        if (($pay['purpose'] ?? 'alert') === 'spotlight') {
            flash('success', 'Payment received — your profile is now in the spotlight!');
            $this->json(['ok' => true, 'redirect' => url('account/spotlight')]);
            return;
        }
        $token = DB::val('SELECT token FROM job_alerts WHERE id = ?', [$pay['alert_id']]);
        $this->json(['ok' => true, 'redirect' => url('job-alerts/manage/' . $token, ['welcome' => 1])]);
    }

    /** Razorpay webhook (payment.captured / order.paid) as a backup to client verification. */
    public function webhook(): void
    {
        $payload = (string) file_get_contents('php://input', false, null, 0, 200000);
        if (!Razorpay::verifyWebhook($payload, (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? ''))) {
            http_response_code(400);
            exit('invalid');
        }
        $data = json_decode($payload, true);
        $event = (string) ($data['event'] ?? '');
        $entity = $data['payload']['payment']['entity'] ?? [];
        if (in_array($event, ['payment.captured', 'order.paid'], true) && !empty($entity['order_id'])) {
            $pay = DB::one('SELECT * FROM payments WHERE order_id = ?', [$entity['order_id']]);
            if ($pay && $pay['status'] !== 'paid' && (int) ($entity['amount'] ?? 0) === (int) round($pay['amount'] * 100)
                && strtoupper((string) ($entity['currency'] ?? $pay['currency'])) === strtoupper((string) $pay['currency'])) {
                \App\Services\PaymentService::markPaid($pay, (string) ($entity['id'] ?? ''));
            }
        }
        echo 'ok';
    }

    public function manage(array $p): void
    {
        $a = DB::one('SELECT * FROM job_alerts WHERE token = ?', [$p['token']]);
        if (!$a) {
            abort(404);
        }
        if (Request::method() === 'POST') {
            $err = Csrf::verifyPublic('alert-manage', 1, 86400);
            if ($err === null && ($_POST['action'] ?? '') === 'cancel' && in_array($a['status'], ['active', 'pending_payment', 'unconfirmed', 'paused'], true)) {
                DB::update('job_alerts', ['status' => 'cancelled', 'updated_at' => now_utc()], 'id = :id', ['id' => $a['id']]);
                flash('success', 'Your alerts have been stopped.');
            } elseif ($err === null && ($_POST['action'] ?? '') === 'prefs' && in_array($a['status'], ['active', 'paused', 'pending_payment'], true)) {
                DB::update('job_alerts', AlertService::prefsFromRequest() + ['updated_at' => now_utc()], 'id = :id', ['id' => $a['id']]);
                flash('success', 'Your preferences are saved. The next email uses them.');
            } elseif ($err === null && ($_POST['action'] ?? '') === 'frequency' && isset(AlertService::FREQUENCIES[$_POST['frequency'] ?? '']) && ($a['plan'] !== 'free' || $_POST['frequency'] === 'weekly')) {
                DB::update('job_alerts', ['frequency' => $_POST['frequency'], 'updated_at' => now_utc()], 'id = :id', ['id' => $a['id']]);
                flash('success', 'Delivery frequency updated.');
            }
            redirect(url('job-alerts/manage/' . $a['token']));
        }
        $this->render('alerts/manage', ['seo' => ['title' => 'Manage your alert', 'robots' => 'noindex,nofollow'], 'a' => $a, 'welcome' => isset($_GET['welcome']),
            'categories' => DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order")], 'page');
    }
}
