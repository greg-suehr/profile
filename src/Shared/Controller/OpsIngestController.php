<?php

declare(strict_types=1);

namespace App\Shared\Controller;

use App\Shared\Ops\InvalidSnapshot;
use App\Shared\Ops\SnapshotParser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * POST /ops/ingest — stock counts from scripts (scripts/pct-stocks.applescript), shown on /work.
 *
 * Not behind the login (scripts can't hold a session): instead every request must carry
 * "Authorization: Bearer <OPS_INGEST_TOKEN>". With the variable unset, ingest is switched off.
 */
#[Route(condition: "request.getHost() matches '%gregsuehr_match%'")]
final class OpsIngestController extends AbstractController
{
    private const MAX_BYTES = 262_144;

    public function __construct(
        private readonly SnapshotParser $parser,
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        #[Autowire(env: 'OPS_INGEST_TOKEN')]
        private readonly string $token,
    ) {
    }

    #[Route('/ops/ingest', name: 'ops_ingest', methods: ['POST'])]
    public function ingest(Request $request): JsonResponse
    {
        if ('' === $this->token) {
            return $this->error('Ingest is switched off (OPS_INGEST_TOKEN is not set).', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $header = (string) $request->headers->get('Authorization', '');
        $given = str_starts_with($header, 'Bearer ') ? substr($header, 7) : '';
        if ('' === $given || !hash_equals($this->token, $given)) {
            $response = $this->error('Missing or wrong token.', Response::HTTP_UNAUTHORIZED);
            $response->headers->set('WWW-Authenticate', 'Bearer');

            return $response;
        }

        $body = $request->getContent();
        if (\strlen($body) > self::MAX_BYTES) {
            return $this->error('Payload too large.', Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        try {
            $data = json_decode($body, true, 16, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->error('Body is not valid JSON.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $snapshot = $this->parser->parse($data, $this->clock->now());
        } catch (InvalidSnapshot $e) {
            return $this->error($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($snapshot);
        $this->em->flush();

        return new JsonResponse([
            'snapshot' => $snapshot->getId(),
            'portfolio' => $snapshot->getPortfolio(),
            'stocks' => \count($snapshot->getReadings()),
            'status' => $snapshot->getStatusCounts(),
        ], Response::HTTP_CREATED);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status);
    }
}
