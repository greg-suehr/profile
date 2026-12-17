<?php

declare(strict_types=1);

namespace App\Shared\Ops;

use App\Shared\Entity\OpsSnapshot;
use App\Shared\Repository\OpsSnapshotRepository;

/**
 * Builds what gregsuehr.com /work shows: for each portfolio, the capped stocks of its latest import.
 */
final class OpsBoard
{
    /** Only the latest import is shown; fetch one per portfolio. */
    public const HISTORY = 1;

    public function __construct(private readonly OpsSnapshotRepository $snapshots)
    {
    }

    /** @return list<array<string, mixed>> */
    public function portfolios(): array
    {
        $out = [];
        foreach ($this->snapshots->portfolios() as $portfolio) {
            $recent = $this->snapshots->recentForPortfolio($portfolio, self::HISTORY);
            if ([] !== $recent) {
                $out[] = self::buildPortfolio($portfolio, $recent);
            }
        }

        return $out;
    }

    /**
     * Capped stocks only, in import order (parents before children).
     *
     * @param list<OpsSnapshot> $newestFirst at least one snapshot
     *
     * @return array<string, mixed>
     */
    public static function buildPortfolio(string $name, array $newestFirst): array
    {
        $latest = $newestFirst[0];

        $rows = [];
        foreach ($latest->getReadings() as $reading) {
            if (!$reading->isCapped()) {
                continue;
            }
            $count = (int) $reading->getValue();
            $max = (int) $reading->getMaxAt();
            $rows[] = [
                'path' => $reading->getPath(),
                'name' => $reading->getName(),
                'depth' => $reading->getDepth(),
                'status' => $reading->getStatus(),
                'count' => $count,
                'unit' => 'subfolders' === $reading->getMetric() ? 'folders' : null,
                'warn' => $reading->getWarnAt(),
                'max' => $max,
                'fill' => self::percent($count, $max),
                'warn_mark' => self::percent((int) $reading->getWarnAt(), $max),
            ];
        }

        return [
            'name' => $name,
            'taken_at' => $latest->getTakenAt(),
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
