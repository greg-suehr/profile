<?php

declare(strict_types=1);

namespace App\Tests\Shared\Ops;

use App\Shared\Entity\OpsStockReading;
use App\Shared\Ops\InvalidSnapshot;
use App\Shared\Ops\OpsBoard;
use App\Shared\Ops\SnapshotParser;
use PHPUnit\Framework\TestCase;

final class SnapshotParserTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-17T15:11:00Z');
    }

    /** @return array<string, mixed> */
    private function payload(array $stocks): array
    {
        return ['portfolio' => 'PCT', 'source' => 'apple-notes', 'account' => 'On My Mac', 'taken_at' => '2026-12-17T15:10:00Z', 'stocks' => $stocks];
    }

    public function testStatusIsWorkedOutFromTheCountsAndIgnoresTheClient(): void
    {
        $snapshot = (new SnapshotParser())->parse($this->payload([
            ['path' => 'PCT Docs', 'notes' => 16, 'subfolders' => 3, 'total' => 45, 'metric' => 'notes', 'warn' => 3, 'max' => 10, 'status' => 'ok'],
            ['path' => 'PCT Docs/Big Projects', 'notes' => 5, 'subfolders' => 4, 'total' => 20, 'metric' => 'subfolders', 'warn' => 3, 'max' => 5],
            ['path' => 'Apps/CD', 'notes' => 3, 'subfolders' => 2, 'total' => 5, 'metric' => 'notes', 'warn' => 2, 'max' => 3],
            ['path' => 'Apps/ParkPgh', 'notes' => 1, 'subfolders' => 0, 'total' => 1, 'metric' => 'notes', 'warn' => 2, 'max' => 3],
            ['path' => 'ZZ-Planning', 'notes' => 15, 'subfolders' => 4, 'total' => 27, 'metric' => null],
        ]), $this->now);

        $statuses = array_map(static fn (OpsStockReading $r) => $r->getStatus(), $snapshot->getReadings());
        self::assertSame(['OVER', 'WARN', 'FULL', 'ok', null], $statuses);
        self::assertSame(['OVER' => 1, 'FULL' => 1, 'WARN' => 1, 'ok' => 1], $snapshot->getStatusCounts());
        self::assertSame('2026-12-17 15:10:00', $snapshot->getTakenAt()->format('Y-m-d H:i:s'));
        self::assertSame('Big Projects', $snapshot->getReadings()[1]->getName());
        self::assertSame(1, $snapshot->getReadings()[1]->getDepth());
    }

    /** @return iterable<string, array{0: array<string, mixed>}> */
    public static function badPayloads(): iterable
    {
        $ok = ['path' => 'Apps', 'notes' => 2, 'subfolders' => 4, 'total' => 35];
        yield 'list instead of object' => [[1, 2]];
        yield 'missing portfolio' => [['stocks' => [$ok]]];
        yield 'portfolio with a slash' => [['portfolio' => 'PCT/x', 'stocks' => [$ok]]];
        yield 'no stocks' => [['portfolio' => 'PCT', 'stocks' => []]];
        yield 'count as a string' => [['portfolio' => 'PCT', 'stocks' => [['path' => 'Apps', 'notes' => '2']]]];
        yield 'negative count' => [['portfolio' => 'PCT', 'stocks' => [['path' => 'Apps', 'notes' => -1]]]];
        yield 'empty path' => [['portfolio' => 'PCT', 'stocks' => [['path' => ' / ', 'notes' => 1]]]];
        yield 'unknown metric' => [['portfolio' => 'PCT', 'stocks' => [$ok + ['metric' => 'pages', 'warn' => 1, 'max' => 2]]]];
        yield 'capped without max' => [['portfolio' => 'PCT', 'stocks' => [$ok + ['metric' => 'notes', 'warn' => 1]]]];
        yield 'warn above max' => [['portfolio' => 'PCT', 'stocks' => [$ok + ['metric' => 'notes', 'warn' => 5, 'max' => 3]]]];
        yield 'duplicate path' => [['portfolio' => 'PCT', 'stocks' => [$ok, $ok]]];
        yield 'taken_at in the future' => [['portfolio' => 'PCT', 'taken_at' => '2027-01-01T00:00:00Z', 'stocks' => [$ok]]];
        yield 'taken_at nonsense' => [['portfolio' => 'PCT', 'taken_at' => 'yesterday-ish', 'stocks' => [$ok]]];
    }

    /**
     * @dataProvider badPayloads
     *
     * @param array<mixed> $payload
     */
    public function testMalformedPayloadsAreRejected(array $payload): void
    {
        $this->expectException(InvalidSnapshot::class);
        (new SnapshotParser())->parse($payload, $this->now);
    }

    public function testBoardShowsOnlyCappedStocks(): void
    {
        $snapshot = (new SnapshotParser())->parse(['portfolio' => 'PCT', 'stocks' => [
            ['path' => 'Apps/CD', 'notes' => 3, 'subfolders' => 2, 'total' => 6, 'metric' => 'notes', 'warn' => 2, 'max' => 3],
            ['path' => 'Apps/Tooling', 'notes' => 3, 'subfolders' => 0, 'total' => 3],
        ]], $this->now);

        $board = OpsBoard::buildPortfolio('PCT', [$snapshot]);

        self::assertCount(1, $board['rows'], 'uncapped stocks are not shown');
        self::assertSame('FULL', $board['rows'][0]['status']);
        self::assertSame(3, $board['rows'][0]['count']);
        self::assertSame(100.0, $board['rows'][0]['fill']);
        self::assertSame($snapshot->getTakenAt(), $board['taken_at']);
    }

    public function testBoardMergesTheLatestImportOfEachSource(): void
    {
        $parser = new SnapshotParser();
        $claude = $parser->parse(['portfolio' => 'PCT', 'source' => 'claude', 'taken_at' => '2026-12-17T15:00:00Z', 'stocks' => [
            ['path' => 'Claude', 'notes' => 30, 'subfolders' => 4, 'total' => 40, 'metric' => 'total', 'warn' => 35, 'max' => 65],
            ['path' => 'Claude/cd-pct', 'notes' => 6, 'subfolders' => 0, 'total' => 6, 'metric' => 'total', 'warn' => 25, 'max' => 50],
            ['path' => 'Claude/dev', 'notes' => 4, 'subfolders' => 0, 'total' => 4],
        ]], $this->now);
        $notes = $parser->parse(['portfolio' => 'PCT', 'source' => 'apple-notes', 'taken_at' => '2026-12-16T09:00:00Z', 'stocks' => [
            ['path' => 'PCT Docs/Big Projects', 'notes' => 0, 'subfolders' => 4, 'total' => 9, 'metric' => 'subfolders', 'warn' => 3, 'max' => 5],
        ]], $this->now);

        $board = OpsBoard::buildPortfolio('PCT', [$claude, $notes]);

        self::assertSame(['PCT Docs/Big Projects', 'Claude', 'Claude/cd-pct'], array_column($board['rows'], 'path'), 'sources in name order');
        self::assertSame(['folders', 'chats', 'chats'], array_column($board['rows'], 'unit'));
        self::assertSame(['WARN', 'WARN', 'ok'], array_column($board['rows'], 'status'));
        self::assertSame(1, $board['rows'][2]['depth']);
        self::assertSame($notes->getTakenAt(), $board['taken_at'], 'the oldest import time');
    }
}
