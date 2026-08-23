<?php

namespace App\Services\Mail;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Throwable;

final class BusinessMailService
{
    public function enabled(): bool
    {
        $transport = strtolower((string) config('business_mail.transport', 'smtp'));

        return (bool) config('business_mail.enabled', true)
            && ! in_array($transport, ['', 'array', 'log'], true);
    }

    public function configured(): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $transport = strtolower((string) config('business_mail.transport', 'smtp'));
        if ($transport !== 'smtp') {
            return true;
        }

        return trim((string) config('business_mail.smtp.host')) !== ''
            && (int) config('business_mail.smtp.port', 0) > 0
            && filter_var((string) config('business_mail.from.address'), FILTER_VALIDATE_EMAIL);
    }

    /**
     * Send customer-facing notifications immediately so a queue worker is not
     * required for transactional mail. SMTP failure never rolls back the
     * business transaction that already succeeded.
     */
    public function sendNow(object $notifiable, Notification $notification): bool
    {
        if (! $this->configured()) {
            Log::warning('Business email delivery skipped because mail is not configured.', [
                'notification' => $notification::class,
                'transport' => (string) config('business_mail.transport', ''),
            ]);

            return false;
        }

        try {
            NotificationFacade::sendNow($notifiable, $notification);
            return true;
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Business email delivery failed.', [
                'notification' => $notification::class,
                'recipient' => method_exists($notifiable, 'routeNotificationFor')
                    ? $notifiable->routeNotificationFor('mail')
                    : ($notifiable->email ?? null),
                'error' => $exception->getMessage(),
            ]);
            return false;
        }
    }

    public function decorate(MailMessage $message): MailMessage
    {
        $fromAddress = trim((string) config('business_mail.from.address', config('mail.from.address')));
        $fromName = trim((string) config('business_mail.from.name', config('mail.from.name', config('app.name'))));
        if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            $message->from($fromAddress, $fromName !== '' ? $fromName : null);
        }

        $replyToAddress = trim((string) config('business_mail.reply_to.address', ''));
        $replyToName = trim((string) config('business_mail.reply_to.name', ''));
        if (filter_var($replyToAddress, FILTER_VALIDATE_EMAIL)) {
            $message->replyTo($replyToAddress, $replyToName !== '' ? $replyToName : null);
        }

        return $message;
    }

    public function frontendUrl(string $path = '/'): string
    {
        $base = rtrim((string) config('business_mail.frontend_url', config('app.url')), '/');
        $path = '/'.ltrim($path, '/');
        return $base.$path;
    }

    public function frontendUrlFromRoute(string $url): string
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        $query = (string) (parse_url($url, PHP_URL_QUERY) ?: '');
        return $this->frontendUrl($path).($query !== '' ? '?'.$query : '');
    }
}
