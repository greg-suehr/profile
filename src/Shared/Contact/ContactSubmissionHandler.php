<?php

declare(strict_types=1);

namespace App\Shared\Contact;

use App\Shared\Entity\ContactMessage;
use App\Shared\Waitlist\TurnstileVerifier;
use App\Shared\Waitlist\WaitlistGuard;
use App\Shared\Waitlist\WaitlistRejectionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * The contact forms on gregsuehr.com and gregishere.com (see ContactSite). Same defences as the waitlist (rate limits, CSRF, WaitlistGuard,
 * Turnstile, rejection log), then: save the message, then email Greg about it.
 */
final class ContactSubmissionHandler
{
    public const CSRF_ID = 'contact';
    public const TURNSTILE_ACTION = 'contact';

    public const NAME_FIELD = 'name';
    public const MESSAGE_FIELD = 'message';
    public const SOURCE_FIELD = 'source';

    public const NAME_MAX = 120;
    public const MESSAGE_MAX = 5000;

    public function __construct(
        private readonly WaitlistGuard $guard,
        private readonly TurnstileVerifier $turnstile,
        private readonly RateLimiterFactory $contactBurstLimiter,
        private readonly RateLimiterFactory $contactDailyLimiter,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly WaitlistRejectionRecorder $rejections,
        private readonly ContactNotifier $notifier,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * The secret "source" a call to action passes as ?from=…: a short slug, or nothing.
     */
    public static function cleanSource(mixed $value): ?string
    {
        return \is_string($value) && 1 === preg_match('/^[a-z0-9-]{1,32}$/', $value) ? $value : null;
    }

    public function handle(Request $request, ContactSite $site = ContactSite::GregSuehr): ContactOutcome
    {
        $ip = $request->getClientIp() ?? 'unknown';
        foreach ([$this->contactBurstLimiter, $this->contactDailyLimiter] as $limiter) {
            if (!$limiter->create($ip)->consume()->isAccepted()) {
                return $this->reject($request, $site, 'rate_limited', ContactOutcome::error(429, 'Too many messages. Please try again later.'));
            }
        }

        $input = $request->request->all();

        $csrf = $input['_token'] ?? null;
        if (!\is_string($csrf) || !$this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_ID, $csrf))) {
            return $this->reject($request, $site, 'csrf', ContactOutcome::error(400, 'Invalid security token. Please refresh and try again.'));
        }

        $verdict = $this->guard->inspect($request);
        if ($verdict->silent) {
            return $this->reject($request, $site, (string) $verdict->reason, ContactOutcome::dropped(), $verdict->email, $this->turnstilePassed($request));
        }
        if (!$verdict->passed) {
            return $this->reject($request, $site, 'expired', ContactOutcome::error(400, 'This form has expired. Please refresh the page and try again.'));
        }

        $email = trim((string) $verdict->email);
        $name = self::singleLine($input[self::NAME_FIELD] ?? null);
        $message = self::multiLine($input[self::MESSAGE_FIELD] ?? null);

        if ('' === $name && $site->requiresName()) {
            return $this->reject($request, $site, 'missing_name', ContactOutcome::error(400, 'Please tell me your name.'), $email);
        }
        if (mb_strlen($name) > self::NAME_MAX) {
            return $this->reject($request, $site, 'long_name', ContactOutcome::error(400, 'That name is a little long. Please shorten it.'), $email);
        }
        if ('' === $email || \strlen($email) > 255 || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            return $this->reject($request, $site, 'invalid_email', ContactOutcome::error(400, 'Please enter a valid email address.'), $email);
        }
        if ('' === $message) {
            return $this->reject($request, $site, 'missing_message', ContactOutcome::error(400, 'Please write a message.'), $email);
        }
        if (mb_strlen($message) > self::MESSAGE_MAX) {
            return $this->reject($request, $site, 'long_message', ContactOutcome::error(400, sprintf('Please keep your message under %s characters.', number_format(self::MESSAGE_MAX))), $email);
        }

        if (!$this->turnstilePassed($request)) {
            return $this->reject($request, $site, 'turnstile', ContactOutcome::error(400, "We couldn't verify you're human. Please try again."), $email, false);
        }

        $contact = new ContactMessage(
            name: $name,
            email: $email,
            message: $message,
            source: self::cleanSource($input[self::SOURCE_FIELD] ?? null),
            createdAt: $this->clock->now(),
            site: $site->value,
        );
        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        $this->notifier->notify($contact);
        $this->entityManager->flush();

        return ContactOutcome::saved($contact);
    }

    private function reject(Request $request, ContactSite $site, string $reason, ContactOutcome $outcome, ?string $email = null, ?bool $turnstilePassed = null): ContactOutcome
    {
        $this->rejections->record($request, $site->rejectionSource(), $reason, $email, $turnstilePassed);

        return $outcome;
    }

    private function turnstilePassed(Request $request): bool
    {
        $token = $request->request->all()[TurnstileVerifier::TOKEN_FIELD] ?? null;

        return $this->turnstile->verify(\is_string($token) ? $token : null, $request->getClientIp(), self::TURNSTILE_ACTION, $request->getHost());
    }

    /** Names: no control characters or line breaks (they would end up in an email header). */
    private static function singleLine(mixed $value): string
    {
        if (!\is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        return trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $value));
    }

    /** Messages: keep line breaks and tabs, drop other control characters. */
    private static function multiLine(mixed $value): string
    {
        if (!\is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        $value = str_replace(["\r\n", "\r"], "\n", $value);

        return trim((string) preg_replace('/[^\P{C}\n\t]+/u', '', $value));
    }
}
