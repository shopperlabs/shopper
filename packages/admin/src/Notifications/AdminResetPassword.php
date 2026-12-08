<?php

declare(strict_types=1);

namespace Shopper\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class AdminResetPassword extends Notification
{
    public function __construct(
        public string $token
    ) {}

    public static function resetUrl(string $token, string $email): string
    {
        $root = config('app.url');

        if (filled($domain = config('shopper.admin.domain'))) {
            $root = Str::replaceFirst(parse_url($root, PHP_URL_HOST), $domain, $root);
        }

        return mb_rtrim($root, '/').route('shopper.password.reset', ['token' => $token, 'email' => $email], false);
    }

    /**
     * @return array<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('shopper::pages/auth.email.mail.subject'))
            ->line(__('shopper::pages/auth.email.mail.content'))
            ->action(
                __('shopper::pages/auth.email.mail.action'),
                self::resetUrl($this->token, $notifiable->getEmailForPasswordReset()) // @phpstan-ignore-line
            )
            ->line(__('shopper::pages/auth.email.mail.message'));
    }
}
