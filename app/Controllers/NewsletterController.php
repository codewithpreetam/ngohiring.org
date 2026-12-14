<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\DB;
use App\Core\Request;
use App\Core\Security;
use App\Services\NewsletterService;

final class NewsletterController extends Controller
{
    public function subscribe(): void
    {
        $back = url('/') . '#newsletter';
        $err = Csrf::verifyPublic('newsletter', 2);
        if ($err === 'spam') {
            $this->formResult(true, 'Thanks for subscribing!', $back);
            return;
        }
        if ($err !== null) {
            $this->formResult(false, $err, $back);
            return;
        }
        if (!Security::rateLimit('nl:' . Request::ipHash(), 6, 3600)) {
            Security::tooMany();
        }
        $email = strtolower(Request::str('email', 190));
        if (!Security::validEmail($email)) {
            $this->formResult(false, 'Please enter a valid email address.', $back);
            return;
        }
        if (empty($_POST['consent'])) {
            $this->formResult(false, 'Please tick the box to agree to receive emails.', $back);
            return;
        }
        $r = NewsletterService::subscribe($email, Request::str('name', 120) ?: null, Request::str('source', 60) ?: 'website');
        $msg = match ($r) {
            'confirm_sent' => 'Almost done! Check your inbox and click the confirmation link.',
            'already' => 'You are already subscribed — thank you!',
            default => 'You are subscribed. Welcome aboard!',
        };
        $this->formResult(true, $msg, $back);
    }

    public function confirm(array $p): void
    {
        $sub = DB::one('SELECT * FROM newsletter_subscribers WHERE token = ?', [$p['token']]);
        if ($sub && $sub['status'] !== 'subscribed') {
            DB::update('newsletter_subscribers', ['status' => 'subscribed', 'confirmed_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $sub['id']]);
        }
        $this->render('pages/message', [
            'seo' => ['title' => 'Subscription confirmed', 'robots' => 'noindex'],
            'icon' => $sub ? 'success' : 'error',
            'heading' => $sub ? 'You\'re subscribed!' : 'Link not valid',
            'text' => $sub ? 'Thanks for confirming. Look out for handpicked NGO jobs and opportunities in your inbox.' : 'This confirmation link is invalid or has expired.',
        ]);
    }

    public function unsubscribe(array $p): void
    {
        $sub = DB::one('SELECT * FROM newsletter_subscribers WHERE token = ?', [$p['token']]);
        // One-click unsubscribe (RFC 8058) via POST, or GET confirmation page.
        if ($sub && (Request::method() === 'POST' || isset($_GET['confirm']))) {
            DB::update('newsletter_subscribers', ['status' => 'unsubscribed', 'unsubscribed_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $sub['id']]);
            if (Request::method() === 'POST' && !isset($_POST['_ui'])) {
                http_response_code(200);
                echo 'Unsubscribed';
                return;
            }
            $this->render('pages/message', ['seo' => ['title' => 'Unsubscribed', 'robots' => 'noindex'], 'icon' => 'success', 'heading' => 'You have been unsubscribed', 'text' => 'You will no longer receive our newsletter. Changed your mind? You can subscribe again anytime.']);
            return;
        }
        $this->render('pages/message', [
            'seo' => ['title' => 'Unsubscribe', 'robots' => 'noindex'],
            'icon' => $sub ? 'info' : 'error',
            'heading' => $sub ? 'Unsubscribe from our newsletter?' : 'Link not valid',
            'text' => $sub ? 'Click below to stop receiving the ' . setting('site_name', 'NGO Hiring') . ' newsletter at ' . $sub['email'] . '.' : 'This link is invalid.',
            'action' => $sub ? ['label' => 'Unsubscribe', 'href' => url('newsletter/unsubscribe/' . $sub['token'], ['confirm' => 1])] : null,
        ]);
    }
}
