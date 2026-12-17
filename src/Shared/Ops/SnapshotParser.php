<?php

declare(strict_types=1);

namespace App\Shared\Ops;

use App\Shared\Entity\OpsSnapshot;
use App\Shared\Entity\OpsStockReading;

/**
 * Turns a decoded /ops/ingest payload into an OpsSnapshot (not persisted).
 *
 * Payload (what scripts/pct-stocks.applescript sends):
 *
 *   {
 *     "portfolio": "PCT",                    required, letters/digits/space . _ -, ≤ 32
 *     "source": "apple-notes",               optional, same rule
 *     "account": "On My Mac",                optional, ≤ 64
 *     "taken_at": "2026-12-17T15:11:00Z",    optional ISO 8601; defaults to now
 *     "stocks": [                            1–500 items, unique paths
 *       {"path": "Apps/CD", "notes": 2, "subfolders": 2, "total": 5,
 *        "metric": "notes", "warn": 2, "max": 3}   metric null (or absent) = uncapped
 *     ]
 *   }
 *
 * Any "status" the client sends is ignored; OpsStockReading works it out.
 */
final class SnapshotParser
{
    public const MAX_STOCKS = 500;
    private const MAX_COUNT = 1_000_000;
    private const NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9 ._-]{0,31}$/';

    public function parse(mixed $data, \DateTimeImmutable $now): OpsSnapshot
    {
        if (!\is_array($data) || ([] !== $data && array_is_list($data))) {
            throw new InvalidSnapshot('Expected a JSON object.');
        }

        $portfolio = $this->name($data['portfolio'] ?? null, 'portfolio');
        if (null === $portfolio) {
            throw new InvalidSnapshot('portfolio is required.');
        }
        $source = $this->name($data['source'] ?? null, 'source') ?? 'unknown';
        $account = $this->account($data['account'] ?? null);
        $takenAt = $this->takenAt($data['taken_at'] ?? null, $now);

        $stocks = $data['stocks'] ?? null;
        if (!\is_array($stocks) || !array_is_list($stocks) || [] === $stocks) {
            throw new InvalidSnapshot('stocks must be a non-empty list.');
        }
        if (\count($stocks) > self::MAX_STOCKS) {
            throw new InvalidSnapshot(sprintf('stocks has more than %d items.', self::MAX_STOCKS));
        }

        $snapshot = new OpsSnapshot($portfolio, $source, $account, $takenAt, $now);
        $seen = [];
        foreach ($stocks as $i => $stock) {
            $reading = $this->reading($stock, $i);
            if (isset($seen[$reading->getPath()])) {
                throw new InvalidSnapshot(sprintf('stocks[%d].path "%s" appears twice.', $i, $reading->getPath()));
            }
            $seen[$reading->getPath()] = true;
            $snapshot->addReading($reading);
        }

        return $snapshot;
    }

    private function reading(mixed $stock, int $i): OpsStockReading
    {
        if (!\is_array($stock) || ([] !== $stock && array_is_list($stock))) {
            throw new InvalidSnapshot(sprintf('stocks[%d] must be an object.', $i));
        }

        $path = $stock['path'] ?? null;
        $path = \is_string($path) ? trim($path, " \t/") : '';
        if ('' === $path || mb_strlen($path) > 255 || 1 === preg_match('/[\x00-\x1F]/', $path)) {
            throw new InvalidSnapshot(sprintf('stocks[%d].path must be 1–255 printable characters.', $i));
        }

        $notes = $this->count($stock['notes'] ?? null, $i, 'notes');
        $subfolders = $this->count($stock['subfolders'] ?? 0, $i, 'subfolders');
        $total = $this->count($stock['total'] ?? $notes, $i, 'total');

        $metric = $stock['metric'] ?? null;
        if (null === $metric) {
            return new OpsStockReading($i, $path, $notes, $subfolders, $total);
        }
        if (!\in_array($metric, OpsStockReading::METRICS, true)) {
            throw new InvalidSnapshot(sprintf('stocks[%d].metric must be one of %s, or null.', $i, implode(', ', OpsStockReading::METRICS)));
        }
        $warn = $this->count($stock['warn'] ?? null, $i, 'warn');
        $max = $this->count($stock['max'] ?? null, $i, 'max');
        if ($warn > $max) {
            throw new InvalidSnapshot(sprintf('stocks[%d]: warn (%d) is above max (%d).', $i, $warn, $max));
        }

        return new OpsStockReading($i, $path, $notes, $subfolders, $total, $metric, $warn, $max);
    }

    private function count(mixed $value, int $i, string $field): int
    {
        if (!\is_int($value) || $value < 0 || $value > self::MAX_COUNT) {
            throw new InvalidSnapshot(sprintf('stocks[%d].%s must be a whole number from 0 to %d.', $i, $field, self::MAX_COUNT));
        }

        return $value;
    }

    private function name(mixed $value, string $field): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value) || 1 !== preg_match(self::NAME_PATTERN, $value)) {
            throw new InvalidSnapshot(sprintf('%s must be 1–32 letters, digits, spaces, dots, dashes or underscores.', $field));
        }

        return $value;
    }

    private function account(mixed $value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value) || mb_strlen($value) > 64 || 1 === preg_match('/[\x00-\x1F]/', $value)) {
            throw new InvalidSnapshot('account must be at most 64 printable characters.');
        }

        return $value;
    }

    private function takenAt(mixed $value, \DateTimeImmutable $now): \DateTimeImmutable
    {
        $utc = new \DateTimeZone('UTC');
        if (null === $value || '' === $value) {
            return $now->setTimezone($utc);
        }
        if (!\is_string($value)) {
            throw new InvalidSnapshot('taken_at must be an ISO 8601 date-time.');
        }
        try {
            $takenAt = new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw new InvalidSnapshot('taken_at must be an ISO 8601 date-time.');
        }
        if ($takenAt > $now->modify('+1 day')) {
            throw new InvalidSnapshot('taken_at is in the future.');
        }

        return $takenAt->setTimezone($utc);
    }
}
