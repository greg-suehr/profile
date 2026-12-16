<?php

declare(strict_types=1);

namespace App\Shared\Contact;

/**
 * Which site's contact form a message came through. The value is stored on the message
 * and shown in the email subject, so Greg can tell gregsuehr.com mail from gregishere.com mail.
 */
enum ContactSite: string
{
    case GregSuehr = 'gregsuehr.com';
    case GregIsHere = 'gregishere.com';

    /** The gregishere.com form is email + message only (the 30-second path); gregsuehr.com asks for a name. */
    public function requiresName(): bool
    {
        return self::GregSuehr === $this;
    }

    /** `source` column of waitlist_rejection (max 32 characters). */
    public function rejectionSource(): string
    {
        return match ($this) {
            self::GregSuehr => 'gregsuehr_contact',
            self::GregIsHere => 'gregishere_contact',
        };
    }
}
