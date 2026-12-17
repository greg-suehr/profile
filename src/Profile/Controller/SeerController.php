<?php

namespace App\Profile\Controller;

use App\Shared\Contact\ContactSite;
use App\Shared\Contact\ContactSubmissionHandler;
use App\Shared\Waitlist\WaitlistSubmissionHandler; # writes to katzen_waitlist; TODO: replace after UnifiedWaitlist project
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(condition: "request.getHost() matches '%gregishere_match%'")]
final class SeerController extends AbstractController
{

  public function __construct(
  ) {}

  #[Route('/', name: 'seer_home')]
  public function index(): Response { return $this->render('seer/index.html.twig', []);}

  #[Route('/consult', name: 'seer_consult')]
  public function consult(Request $request): Response { return $this->service($request, 'consult'); }

  #[Route('/create', name: 'seer_create')]
  public function create(Request $request): Response { return $this->service($request, 'create'); }

  #[Route('/own', name: 'seer_own')]
  public function own(Request $request): Response { return $this->service($request, 'own'); }

  #[Route('/build', name: 'seer_build')]
  public function build(Request $request): Response { return $this->service($request, 'build'); }

  #[Route('/fix', name: 'seer_fix')]
  public function fix(Request $request): Response { return $this->service($request, 'fix'); }

  # Service pages keep a ?from=<slug> (e.g. a lead tag like l-261216-acme) as the form's source;
  # without one, the source is the page's topic. See seer/_service.html.twig.
  private function service(Request $request, string $topic): Response
  {
    return $this->render("seer/{$topic}.html.twig", [
      'from_source' => ContactSubmissionHandler::cleanSource($request->query->all()['from'] ?? null),
    ]);
  }

  
  #[Route('/about', name: 'seer_about')]
  public function about(): Response { return $this->render('seer/about.html.twig', []);}

  # ?from=<slug> is the secret "source": which call to action sent the visitor (build, fix, own, top…).
  #[Route('/contact', name: 'seer_contact', methods: ['GET'])]
  public function contact(Request $request): Response
  {
    return $this->render('seer/contact.html.twig', [
      'source' => ContactSubmissionHandler::cleanSource($request->query->all()['from'] ?? null),
    ]);
  }

  # Same handler as gregsuehr.com/contact; email + message only. Posts with fetch (JSON back);
  # a plain POST (no JS) re-renders the contact page instead.
  #[Route('/contact', name: 'seer_contact_submit', methods: ['POST'])]
  public function contactSubmit(Request $request, ContactSubmissionHandler $handler): Response
  {
    $outcome = $handler->handle($request, ContactSite::GregIsHere);

    if ($request->isXmlHttpRequest()) {
      return new JsonResponse(['success' => $outcome->looksSuccessful(), 'message' => $outcome->error], $outcome->httpStatus);
    }

    return $this->render('seer/contact.html.twig', [
      'source' => ContactSubmissionHandler::cleanSource($request->request->all()[ContactSubmissionHandler::SOURCE_FIELD] ?? null),
      'sent' => $outcome->looksSuccessful(),
      'error' => $outcome->error,
    ], new Response(status: $outcome->httpStatus));
  }
  
  #[Route('/custom', name: 'seer_custom')]
  public function custom(): Response { return $this->render('seer/custom.html.twig', []);}

  #[Route('/work', name: 'seer_work')]
  public function work(): Response { return $this->render('seer/work.html.twig', []);}
  
  #[Route('/faq', name: 'seer_faq')]
  public function faq(): Response { return $this->render('seer/faq.html.twig', []);}


  #[Route('/contact/submit', name: 'seer_waitlist_submit', methods: ['POST'])]
  public function waitlistSubmit(Request $request, WaitlistSubmissionHandler $handler): JsonResponse
  {
    $outcome = $handler->handle($request, WaitlistSubmissionHandler::SOURCE_GREGISHERE);

    if (!$outcome->looksSuccessful()) {
      return new JsonResponse(['success' => false, 'message' => $outcome->error], $outcome->httpStatus);
    }

    return new JsonResponse([
      'success' => true,
      'message' => 'Message received!',
      # 'questionnaire_url' => $this->generateUrl('seer_questionnaire'),
      # 'questionnaire_mode' => 'overlay' // 'redirect'
    ]);
  }
}
