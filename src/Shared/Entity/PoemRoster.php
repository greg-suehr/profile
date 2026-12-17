<?php

namespace App\Shared\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class PoemRoster
{
    /** @param list<int> $ids */
    public function __construct(
        #[ORM\Id, ORM\Column(length: 7)]
        public readonly string $edition,
        #[ORM\Column(type: 'json')]
        public readonly array $ids,
    ) {}
}
