<?php

declare(strict_types=1);

namespace App\Shared\Waitlist;

use App\Shared\Entity\WaitlistRejection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Logs one blocked form submission (waitlist or contact) to waitlist_rejection.
 * Keeps the full email only when Turnstile passed (likely a real person), and only for 30 days.
 */
final class WaitlistRejectionRecorder
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function record(Request $request, string $source, string $reason, ?string $email = null, ?bool $turnstilePassed = null): void
    {
        $email = null === $email ? null : trim((string) preg_replace('/\p{C}+/u', '', $email));
        $at = null === $email ? false : strrpos($email, '@');
        $domain = false === $at ? null : strtolower(substr($email, $at + 1));
        $country = strtoupper(trim((string) $request->headers->get('CF-IPCountry')));
        $userAgent = trim((string) preg_replace('/\p{C}+/u', '', (string) $request->headers->get('User-Agent')));

        $this->entityManager->persist(new WaitlistRejection(
            source: $source,
            reason: $reason,
            emailDomain: '' === (string) $domain ? null : mb_substr($domain, 0, 255),
            country: 1 === preg_match('/^[A-Z0-9]{2}$/', $country) ? $country : null,
            userAgent: '' === $userAgent ? null : mb_substr($userAgent, 0, 255),
            turnstilePassed: $turnstilePassed,
            email: true === $turnstilePassed && null !== $email && '' !== $email ? mb_substr($email, 0, 255) : null,
        ));
        $this->entityManager->flush();
        $this->entityManager->getConnection()->executeStatement(
            "UPDATE waitlist_rejection SET email = NULL WHERE email IS NOT NULL AND created_at < NOW() - INTERVAL '30 days'"
        );
    }
}
