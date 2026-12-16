<?php

declare(strict_types=1);

namespace App\Shared\Contact;

use App\Shared\Entity\ContactMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Emails Greg about a saved contact message.
 *
 * Sends straight through the mailer transport, not MailerInterface: messenger.yaml routes
 * SendEmailMessage to the async queue and no worker consumes it, so a queued email would never leave.
 * The recipient comes from CONTACT_TO (an Upsun variable), so it is never in the page or the repo.
 * Never throws: a failed email is recorded on the message, which is already saved.
 */
final class ContactNotifier
{
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $clock,
        #[Autowire(env: 'CONTACT_TO')]
        private readonly string $to,
        #[Autowire(env: 'CONTACT_FROM')]
        private readonly string $from,
    ) {
    }

    public function notify(ContactMessage $message): void
    {
        if ('' === trim($this->to)) {
            $this->logger->warning('Contact message saved but not emailed: CONTACT_TO is not set', ['id' => $message->getId()]);
            $message->markNotifyFailed('CONTACT_TO is not set');

            return;
        }

        try {
            $this->transport->send($this->compose($message));
            $message->markNotified($this->clock->now());
        } catch (\Throwable $e) {
            $this->logger->error('Contact message saved but the email failed', ['id' => $message->getId(), 'exception' => $e]);
            $message->markNotifyFailed($e::class.': '.$e->getMessage());
        }
    }

    public function compose(ContactMessage $message): Email
    {
        $email = (new Email())
            ->from(Address::create($this->from))
            ->to(Address::create($this->to))
            ->subject(sprintf('Message from %s via %s', mb_substr($this->sender($message), 0, 80), $message->getSite() ?? ContactSite::GregSuehr->value))
            ->text($this->body($message));

        try {
            $email->replyTo(new Address($message->getEmail(), $message->getName()));
        } catch (\Throwable) {
            // An address PHP accepted but the mailer won't: still send; the address is in the body.
        }

        return $email;
    }

    /** Who to name in the subject: the name they gave, or their address when the form didn't ask. */
    private function sender(ContactMessage $message): string
    {
        return '' === $message->getName() ? $message->getEmail() : $message->getName();
    }

    private function body(ContactMessage $message): string
    {
        return implode("\n", [
            $message->getMessage(),
            '',
            '--',
            sprintf('From: %s', (string) $message),
            sprintf('Came from: %s', $message->getSource() ?? 'the contact page'),
            sprintf('Sent: %s', $message->getCreatedAt()->format('D j M Y, H:i T')),
            '',
            'Reply to this email to answer them directly.',
        ]);
    }
}
