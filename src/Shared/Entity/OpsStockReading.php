<?php

declare(strict_types=1);

namespace App\Shared\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * One stock (a Notes folder today; a PR queue or anything countable later) as counted in one OpsSnapshot,
 * with the caps that applied at that moment, so history keeps the caps it was judged against.
 *
 * Status is always worked out here from the counts and caps, never taken from the client.
 */
#[ORM\Entity]
#[ORM\Index(name: 'idx_ops_stock_reading_path', columns: ['path'])]
class OpsStockReading
{
    /** notes = items directly in the stock; subfolders = direct children; total = everything below it. */
    public const METRICS = ['notes', 'subfolders', 'total'];

    public const OK = 'ok';
    public const WARN = 'WARN';
    public const FULL = 'FULL';
    public const OVER = 'OVER';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'readings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?OpsSnapshot $snapshot = null;

    public function __construct(
        /** Order in the import (parents before children), so the board reads like the folder tree. */
        #[ORM\Column]
        private int $position,
        /** Slash-separated path, e.g. "Apps/CD/SRE". */
        #[ORM\Column(length: 255)]
        private string $path,
        #[ORM\Column]
        private int $notes,
        #[ORM\Column]
        private int $subfolders,
        #[ORM\Column]
        private int $total,
        /** One of METRICS, or null for an uncapped stock (counted but not judged). */
        #[ORM\Column(length: 16, nullable: true)]
        private ?string $metric = null,
        #[ORM\Column(nullable: true)]
        private ?int $warnAt = null,
        #[ORM\Column(nullable: true)]
        private ?int $maxAt = null,
    ) {
    }

    /**
     * ok below warn, WARN from warn, FULL at max, OVER past max.
     */
    public static function statusFor(int $value, int $warnAt, int $maxAt): string
    {
        return match (true) {
            $value > $maxAt => self::OVER,
            $value === $maxAt => self::FULL,
            $value >= $warnAt => self::WARN,
            default => self::OK,
        };
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSnapshot(): ?OpsSnapshot
    {
        return $this->snapshot;
    }

    public function setSnapshot(OpsSnapshot $snapshot): void
    {
        $this->snapshot = $snapshot;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getNotes(): int
    {
        return $this->notes;
    }

    public function getSubfolders(): int
    {
        return $this->subfolders;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getMetric(): ?string
    {
        return $this->metric;
    }

    public function getWarnAt(): ?int
    {
        return $this->warnAt;
    }

    public function getMaxAt(): ?int
    {
        return $this->maxAt;
    }

    public function isCapped(): bool
    {
        return null !== $this->metric && null !== $this->warnAt && null !== $this->maxAt;
    }

    /** The count the cap is judged on, or null when uncapped. */
    public function getValue(): ?int
    {
        return match ($this->metric) {
            'notes' => $this->notes,
            'subfolders' => $this->subfolders,
            'total' => $this->total,
            default => null,
        };
    }

    public function getStatus(): ?string
    {
        if (!$this->isCapped()) {
            return null;
        }

        return self::statusFor((int) $this->getValue(), (int) $this->warnAt, (int) $this->maxAt);
    }

    /** 0 for a top-level stock, 1 for its children, and so on. */
    public function getDepth(): int
    {
        return substr_count($this->path, '/');
    }

    /** The last path segment ("SRE" for "Apps/CD/SRE"). */
    public function getName(): string
    {
        $pos = strrpos($this->path, '/');

        return false === $pos ? $this->path : substr($this->path, $pos + 1);
    }
}
