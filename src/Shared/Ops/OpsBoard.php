<?php

declare(strict_types=1);

namespace App\Shared\Ops;

use App\Shared\Entity\OpsSnapshot;
use App\Shared\Repository\OpsSnapshotRepository;

/**
 * Builds what gregsuehr.com /work shows: for each portfolio, the capped stocks of the latest import
 * from each of its sources (e.g. "apple-notes" and "claude" both feed PCT), merged into one card.
 * Sources are imported independently, so a new Claude import never hides the last Notes import.
 */
final class OpsBoard
{
    /** What a source's rows count, for the row tooltip. Sources not listed count notes (or folders). */
    private const UNITS = ['claude' => 'chats'];

    public function __construct(private readonly OpsSnapshotRepository $snapshots)
    {
    }

    /** @return list<array<string, mixed>> */
    public function portfolios(): array
    {
        $out = [];
        foreach ($this->snapshots->portfolios() as $portfolio) {
            $latest = $this->snapshots->latestPerSource($portfolio);
            if ([] !== $latest) {
                $out[] = self::buildPortfolio($portfolio, $latest);
            }
        }

        return $out;
    }

    /**
     * Capped stocks only: sources in name order, each in import order (parents before children).
     * taken_at is the OLDEST of the sources' import times, so a card never looks fresher than its stalest data.
     *
     * @param list<OpsSnapshot> $latestPerSource one snapshot per source, at least one
     *
     * @return array<string, mixed>
     */
    public static function buildPortfolio(string $name, array $latestPerSource): array
    {
        usort($latestPerSource, static fn (OpsSnapshot $a, OpsSnapshot $b) => strcmp($a->getSource(), $b->getSource()));

        $rows = [];
        $takenAt = null;
        foreach ($latestPerSource as $snapshot) {
            if (null === $takenAt || $snapshot->getTakenAt() < $takenAt) {
                $takenAt = $snapshot->getTakenAt();
            }
            foreach ($snapshot->getReadings() as $reading) {
                if (!$reading->isCapped()) {
                    continue;
                }
                $count = (int) $reading->getValue();
                $max = (int) $reading->getMaxAt();
                $rows[] = [
                    'path' => $reading->getPath(),
                    'name' => $reading->getName(),
                    'depth' => $reading->getDepth(),
                    'source' => $snapshot->getSource(),
                    'status' => $reading->getStatus(),
                    'count' => $count,
                    'unit' => self::UNITS[$snapshot->getSource()] ?? ('subfolders' === $reading->getMetric() ? 'folders' : null),
                    'warn' => $reading->getWarnAt(),
                    'max' => $max,
                    'fill' => self::percent($count, $max),
                    'warn_mark' => self::percent((int) $reading->getWarnAt(), $max),
                ];
            }
        }

        return [
            'name' => $name,
            'taken_at' => $takenAt,
            'rows' => $rows,
        ];
    }

    /** value as a share of max, clipped to 0–100 (a full bar means at or over max). */
    private static function percent(int $value, int $max): float
    {
        if ($max <= 0) {
            return $value > 0 ? 100.0 : 0.0;
        }

        return round(min(100.0, 100.0 * $value / $max), 1);
    }
}
