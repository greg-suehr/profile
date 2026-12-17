<?php

namespace App\Shared\Controller;

use App\Shared\Entity\PoemRoster;
use App\Shared\Service\MarginPoems;
use Doctrine\ORM\EntityManagerInterface;
use App\Shared\Repository\AlbumRepository;
use App\Shared\Repository\EssayRepository;
use App\Shared\Repository\PlayRepository;
use App\Shared\Repository\PoemRepository;
use App\Shared\Repository\ProfileReadingListItemRepository;
use App\Shared\Repository\ProfileDocumentRepository;
use App\Shared\Repository\ProfileInfluenceRepository;

use App\Shared\Contact\ContactSubmissionHandler;
use App\Shared\Ops\OpsBoard;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(condition: "request.getHost() matches '%gregsuehr_match%'")]
final class ProfileController extends AbstractController
{
  #[Route('/', name: 'profile_landing')]
  public function resume(): Response { return $this->render('professional/index.html.twig'); }

  #[Route('/research', name: 'profile_research')]
  public function research(): Response { return $this->render('professional/research.html.twig'); }

  #[Route('/philosophy', name: 'profile_philosophy')]
  public function philosophy(): Response { return $this->render('greg/philosophy.html.twig'); }

  #[Route('/etal', name: 'profile_acknowledgements')]
  public function ackowledgements(): Response { return $this->render('professional/acknowledgements.html.twig'); }
  
  #[Route('/archive', name: 'profile_archive')]
  public function archive(): Response {
      $projectsPath = $this->getParameter('kernel.project_dir') . '/assets/data/projects.json';
      $projects = [];
      
      if (file_exists($projectsPath)) {
        $projectsJson = file_get_contents($projectsPath);
        $projects = json_decode($projectsJson, true) ?? [];
      }
      
      return $this->render('professional/archive.html.twig', [
        'projects' => $projects
      ]
      );
  }

  #[Route('/reading', name: 'profile_reading')]
  public function reading(ProfileReadingListItemRepository $repo): Response
  {
    $items = $repo->findAllOrdered();
    $tags  = $repo->findAllTags();

    return $this->render('professional/reading.html.twig', [
      'items'    => $items,
      'allTags'  => $tags,
      'statuses' => \App\Shared\Entity\ProfileReadingListItem::STATUSES,
    ]);
  }

  #[Route('/research/documents', name: 'profile_documents')]
  public function documents(ProfileDocumentRepository $repo): Response
  {
    $documents = $repo->findPublished();

    
    $allTags = [];
    foreach ($documents as $doc) {
      foreach ($doc->getTags() as $tag) {
        $allTags[$tag] = true;
      }
    }
    ksort($allTags);

    return $this->render('professional/documents.html.twig', [
      'documents' => $documents,
      'allTags'   => array_keys($allTags),
    ]);
  }

  #[Route('/etal/more', name: 'profile_acknowledgements_more')]
  public function acknowledgements_more(ProfileInfluenceRepository $repo): Response
  {
    $items = $repo->findPublished();
    $tags  = $repo->findAllTags();
    $domains = $repo->findAllDomains(); 

    return $this->render('professional/extended_acknowledgements.html.twig', [
      'influences' => $items,
      'allTags'    => $tags,
      'allDomains' => $domains,
    ]);
  }  

  # TODO: add links
  #[Route('/about', name: 'profile_about')]
  public function overview(): Response
  {
    return $this->render('greg/about.html.twig');
  }

  /** Stock counts and WIP caps per portfolio (data from POST /ops/ingest, see OpsIngestController). */
  #[Route('/work', name: 'profile_work')]
  #[IsGranted('ROLE_ADMIN')]
  public function work(OpsBoard $board): Response
  {
    return $this->render('greg/work.html.twig', ['portfolios' => $board->portfolios()]);
  }

  /** The old /work page, shelved 2026-12-17 (see SHELVED-gregsuehr.md). */
  #[Route('/work/shelved', name: 'profile_work_shelved')]
  #[IsGranted('ROLE_ADMIN')]
  public function workShelved(): Response
  {
    return $this->render('greg/work-shelved.html.twig');
  }

  
  #[Route('/hire', name: 'profile_hire')]
  public function hire(): Response
  {
    return $this->render('greg/hire.html.twig');
  }  
    
  #[Route('/plays', name: 'profile_plays')]
  public function plays(PlayRepository $repo): Response
  {
    return $this->render('greg/plays.html.twig', [
      'plays' => $repo->findPublished(),
    ]);
  }

  #[Route('/plays/{slug}', name: 'profile_play_show', requirements: ['slug' => '(?!purchase$|read$)[a-zA-Z0-9-]+'])]
  public function playShow(string $slug, PlayRepository $repo): Response
  {
    $play = $repo->findOnePublishedBySlug($slug);
    if (!$play) {
      throw $this->createNotFoundException('Play not found.');
    }

    return $this->render('greg/play-show.html.twig', [
      'play' => $play,
    ]);
  }

  # ?from=<slug> is the secret "source": which call to action sent the visitor (home, music…).
  #[Route('/contact', name: 'profile_contact', methods: ['GET'])]
  public function contact(Request $request): Response
  {
    return $this->render('greg/contact.html.twig', [
      'source' => ContactSubmissionHandler::cleanSource($request->query->all()['from'] ?? null),
    ]);
  }

  # The form posts with fetch (JSON back). A plain POST (no JS) re-renders the page instead.
  #[Route('/contact', name: 'profile_contact_submit', methods: ['POST'])]
  public function contactSubmit(Request $request, ContactSubmissionHandler $handler): Response
  {
    $outcome = $handler->handle($request);

    if ($request->isXmlHttpRequest()) {
      return new JsonResponse(['success' => $outcome->looksSuccessful(), 'message' => $outcome->error], $outcome->httpStatus);
    }

    return $this->render('greg/contact.html.twig', [
      'source' => ContactSubmissionHandler::cleanSource($request->request->all()[ContactSubmissionHandler::SOURCE_FIELD] ?? null),
      'sent' => $outcome->looksSuccessful(),
      'error' => $outcome->error,
    ], new Response(status: $outcome->httpStatus));
  }

  # TODO: this one
  #[Route('/hire/develop', name: 'profile_hire_me_develop')]
  public function hire_me_tech(): Response
  {
    return $this->render('greg/hire-me-develop.html.twig');
  }

  #[Route('/hire/consult', name: 'profile_hire_me_consult')]
  public function hire_me_consult(): Response
  {
   return $this->render('greg/hire-me-consult.html.twig');
  }

  #[Route('/hire/create', name: 'profile_hire_me_create')]
  public function hire_me_create(): Response
  {
    return $this->render('greg/hire-me-create.html.twig');
  }

  #[Route('/hire/research', name: 'profile_hire_me_research')]
  public function hire_me_research(): Response
  {
    return $this->render('greg/hire-me-research.html.twig');
  }

  # TODO: implement payments
  #[Route('/plays/purchase', name: 'profile_plays_purchase')]
  public function plays_purchase(): Response
  {
    return $this->renderOr404('greg/plays-purchase.html.twig');
  }

  # TODO: implement PDF sample file hosting
  #[Route('/plays/read', name: 'profile_plays_read')]
  public function plays_read(): Response
  {
    return $this->renderOr404('greg/plays-read.html.twig');
  }

  #[Route('/poems', name: 'profile_poems')]
  public function poems(PoemRepository $repo, EntityManagerInterface $em, Request $request): Response
  {
    $edition = MarginPoems::edition(new \DateTimeImmutable());
    // Carry the last frozen roster forward until a new one takes effect.
    $roster = $em->createQueryBuilder()->select('r')->from(PoemRoster::class, 'r')
      ->where('r.edition <= :edition')->setParameter('edition', $edition)
      ->orderBy('r.edition', 'DESC')->setMaxResults(1)->getQuery()->getOneOrNullResult();
    [$pool, $haiku] = MarginPoems::collect($repo->findPublished(), $roster?->ids ?? []);

    $compare = $this->getParameter('kernel.environment') === 'dev' && $request->query->has('compare');
    if ($compare && count($pool) < 2) {
      $pool = [];
      foreach (range(1, 30) as $id) {
        $pool[$id] = base64_encode($id === 1 ? "One\nline" : "Sample $id\nA longer line across the margin\nLast line");
      }
    }

    $fallback = $haiku ? $haiku[array_rand($haiku)] : ($pool ? base64_decode(reset($pool)) : null);
    if ($compare && $request->query->get('compare') === 'fallback') {
      $pool = [];
      $compare = false;
    }
    $frame = $fallback === null ? null : base64_encode($this->renderView('greg/_poem_fallback.html.twig', [
      'body' => $fallback,
    ]));

    $response = $this->render('greg/poems.html.twig', compact('pool', 'edition', 'frame', 'compare'));
    $response->headers->addCacheControlDirective('no-store');
    return $response;
  }

  #[Route('/poems/{slug}', name: 'profile_poem_show', requirements: ['slug' => '(?!purchase$|read$)[a-zA-Z0-9-]+'])]
  public function poemShow(string $slug, PoemRepository $repo): Response
  {
    $poem = $repo->findOnePublishedBySlug($slug);
    if (!$poem) {
      throw $this->createNotFoundException('Poem not found.');
    }

    return $this->render('greg/poem-show.html.twig', [
      'poem' => $poem,
    ]);
  }

  #[Route('/essays', name: 'profile_essays')]
  public function essays(EssayRepository $repo): Response
  {
    return $this->render('greg/essays.html.twig', [
      'essays' => $repo->findPublished(),
    ]);
  }

  #[Route('/essays/{slug}', name: 'profile_essay_show', requirements: ['slug' => '[a-zA-Z0-9-]+'])]
  public function essayShow(string $slug, EssayRepository $repo): Response
  {
    $essay = $repo->findOnePublishedBySlug($slug);
    if (!$essay) {
      throw $this->createNotFoundException('Essay not found.');
    }

    return $this->render('greg/essay-show.html.twig', [
      'essay' => $essay,
    ]);
  }

  #[Route('/albums', name: 'profile_albums')]
  public function albums(AlbumRepository $repo): Response
  {
    return $this->render('greg/albums.html.twig', [
      'albums' => $repo->findPublished(),
    ]);
  }

  #[Route('/albums/{slug}', name: 'profile_album_show', requirements: ['slug' => '[a-zA-Z0-9-]+'])]
  public function albumShow(string $slug, AlbumRepository $repo): Response
  {
    $album = $repo->findOnePublishedBySlug($slug);
    if (!$album) {
      throw $this->createNotFoundException('Album not found.');
    }

    return $this->render('greg/album-show.html.twig', [
      'album' => $album,
    ]);
  }

  # TODO: implement payments
  #[Route('/poems/purchase', name: 'profile_poems_purchase')]
  public function poems_purchase(): Response
  {
    return $this->renderOr404('greg/poems-purchase.html.twig');
  }

  #[Route('/poems/read', name: 'profile_poems_read')]
  public function poems_read(): Response
  {
    # TODO: fetch by ID from CMS
    return $this->renderOr404('greg/poems-read.html.twig');
  }

  #[Route('/work/simulations', name: 'profile_simulations')]
  public function simulations(): Response
  {
    return $this->renderOr404('greg/simulations.html.twig');
  }

  /**
   * Render a template that may not exist yet (shelved routes; see SHELVED-gregsuehr.md).
   * A missing template is a 404, not a 500.
   */
  private function renderOr404(string $template): Response
  {
    if (!$this->container->get('twig')->getLoader()->exists($template)) {
      throw $this->createNotFoundException();
    }

    return $this->render($template);
  }
}
