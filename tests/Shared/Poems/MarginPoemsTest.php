<?php

namespace App\Tests\Shared\Poems;

use App\Shared\Entity\Poem;
use App\Shared\Service\MarginPoems;
use PHPUnit\Framework\TestCase;

final class MarginPoemsTest extends TestCase
{
    public function testServerQuarterUsesUtc(): void
    {
        foreach ([
            '2027-01-31' => '2026-12',
            '2027-03-01T00:01:00+01:00' => '2026-12',
            '2027-03-01T00:00:00Z' => '2027-03',
            '2027-06-01' => '2027-06',
            '2027-09-01' => '2027-09',
            '2027-12-01' => '2027-12',
        ] as $date => $expected) {
            self::assertSame($expected, MarginPoems::edition(new \DateTimeImmutable($date, new \DateTimeZone('UTC'))));
        }
    }

    public function testFreezeAndWithdrawal(): void
    {
        $poems = [];
        foreach ([1, 2, 3, 4] as $id) {
            $poem = (new Poem())->setBody(" verse $id ")->setIsPublished(true)->setTags(['Margin']);
            (new \ReflectionProperty(Poem::class, 'id'))->setValue($poem, $id);
            $poems[$id] = $poem;
        }
        $poems[2]->setTags(['HAIKU']);
        $poems[3]->setCollectionName('Haiku');
        $poems[4]->setBody(" \n");
        [$pool, $fallback] = MarginPoems::collect($poems);
        self::assertSame([1, 3], array_keys($pool));
        self::assertSame(['verse 2', 'verse 3'], $fallback);

        $poems[1]->setBody("雪\n&")->setTags([]);
        $poems[2]->setTags(['margin']);
        $poems[3]->setIsPublished(false);
        self::assertSame([[1 => base64_encode("雪\n&")], []], MarginPoems::collect($poems, array_keys($pool)));
    }
}
