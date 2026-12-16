<?php

declare(strict_types=1);

namespace App\Shared\Entity;

use App\Shared\Repository\ContactMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A message sent through a contact form: gregsuehr.com /contact or gregishere.com (see ContactSite).
 * The row is the record; the email to Greg is only a notification (see ContactNotifier).
 */
#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
#[ORM\Index(name: 'idx_contact_message_created_at', columns: ['created_at'])]
class ContactMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $notifiedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notifyError = null;

    public function __construct(
        #[ORM\Column(length: 120)]
        private string $name,
        #[ORM\Column(length: 255)]
        private string $email,
        #[ORM\Column(type: Types::TEXT)]
        private string $message,
        /** Which call to action sent the visitor here (?from=…), e.g. "home" or "music". */
        #[ORM\Column(length: 32, nullable: true)]
        private ?string $source,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $createdAt,
        /** The site whose form it came through ("gregsuehr.com", "gregishere.com"); null on rows from before 2026-12-16. */
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $site = null,
    ) {
    }

    public function __toString(): string
    {
        return '' === $this->name ? $this->email : sprintf('%s <%s>', $this->name, $this->email);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function getSite(): ?string
    {
        return $this->site;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getNotifiedAt(): ?\DateTimeImmutable
    {
        return $this->notifiedAt;
    }

    public function getNotifyError(): ?string
    {
        return $this->notifyError;
    }

    public function markNotified(\DateTimeImmutable $at): void
    {
        $this->notifiedAt = $at;
        $this->notifyError = null;
    }

    public function markNotifyFailed(string $error): void
    {
        $this->notifiedAt = null;
        $this->notifyError = mb_substr($error, 0, 255);
    }
}
