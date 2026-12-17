<?php

declare(strict_types=1);

namespace App\Shared\Entity;

use App\Shared\Repository\OpsSnapshotRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One import of stock counts for one portfolio (e.g. "PCT" from the Apple Notes script),
 * posted to gregsuehr.com /ops/ingest and shown on /work. See SnapshotParser for the payload.
 */
#[ORM\Entity(repositoryClass: OpsSnapshotRepository::class)]
#[ORM\Index(name: 'idx_ops_snapshot_portfolio_taken_at', columns: ['portfolio', 'taken_at'])]
class OpsSnapshot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var Collection<int, OpsStockReading> */
    #[ORM\OneToMany(targetEntity: OpsStockReading::class, mappedBy: 'snapshot', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $readings;

    public function __construct(
        /** Which portfolio of work this covers, e.g. "PCT". */
        #[ORM\Column(length: 32)]
        private string $portfolio,
        /** Where the counts came from, e.g. "apple-notes". */
        #[ORM\Column(length: 32)]
        private string $source,
        /** Source-specific account, e.g. the Notes account "On My Mac". */
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $account,
        /** When the counts were taken (the client's clock). */
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $takenAt,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $receivedAt,
    ) {
        $this->readings = new ArrayCollection();
    }

    public function addReading(OpsStockReading $reading): void
    {
        $reading->setSnapshot($this);
        $this->readings->add($reading);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPortfolio(): string
    {
        return $this->portfolio;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getAccount(): ?string
    {
        return $this->account;
    }

    public function getTakenAt(): \DateTimeImmutable
    {
        return $this->takenAt;
    }

    public function getReceivedAt(): \DateTimeImmutable
    {
        return $this->receivedAt;
    }

    /** @return list<OpsStockReading> */
    public function getReadings(): array
    {
        return array_values($this->readings->toArray());
    }

    /** @return array{OVER: int, FULL: int, WARN: int, ok: int} */
    public function getStatusCounts(): array
    {
        $counts = [OpsStockReading::OVER => 0, OpsStockReading::FULL => 0, OpsStockReading::WARN => 0, OpsStockReading::OK => 0];
        foreach ($this->getReadings() as $reading) {
            $status = $reading->getStatus();
            if (null !== $status) {
                ++$counts[$status];
            }
        }

        return $counts;
    }
}
