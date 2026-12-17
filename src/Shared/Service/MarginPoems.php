<?php

namespace App\Shared\Service;

use App\Shared\Entity\Poem;

final class MarginPoems
{
    public const TAG = 'margin';

    public static function edition(\DateTimeImmutable $now): string
    {
        $month = $now->setTimezone(new \DateTimeZone('UTC'))->modify('first day of this month');
        $offset = (int) $month->format('n') % 3;

        return $month->modify("-$offset months")->format('Y-m');
    }

    /** @param list<Poem> $published */
    public static function collect(array $published, ?array $roster = null): array
    {
        $eligible = $haiku = [];
        $allowed = $roster === null ? null : array_flip($roster);
        foreach ($published as $poem) {
            $id = $poem->getId();
            $body = trim((string) $poem->getBody());
            if (!$poem->isPublished() || $id === null || $body === '') {
                continue;
            }
            $tags = array_map('strtolower', $poem->getTags());
            if (strtolower((string) $poem->getCollectionName()) === 'haiku' || in_array('haiku', $tags, true)) {
                $haiku[] = $body;
            }
            if ($allowed === null ? in_array(self::TAG, $tags, true) : isset($allowed[$id])) {
                $eligible[$id] = base64_encode($body);
            }
        }
        ksort($eligible);

        return [$eligible, $haiku];
    }
}
