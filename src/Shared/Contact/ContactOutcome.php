<?php

declare(strict_types=1);

namespace App\Shared\Contact;

use App\Shared\Entity\ContactMessage;

final class ContactOutcome
{
    private function __construct(
        public readonly ?string $error,
        public readonly int $httpStatus,
        public readonly ?ContactMessage $message,
    ) {
    }

    public static function saved(ContactMessage $message): self
    {
        return new self(null, 200, $message);
    }

    /** A bot was caught: answer exactly like a success so it learns nothing. */
    public static function dropped(): self
    {
        return new self(null, 200, null);
    }

    public static function error(int $httpStatus, string $message): self
    {
        return new self($message, $httpStatus, null);
    }

    public function looksSuccessful(): bool
    {
        return null === $this->error;
    }
}
