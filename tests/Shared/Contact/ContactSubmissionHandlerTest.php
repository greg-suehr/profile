<?php

declare(strict_types=1);

namespace App\Tests\Shared\Contact;

use App\Shared\Contact\ContactNotifier;
use App\Shared\Contact\ContactSite;
use App\Shared\Contact\ContactSubmissionHandler;
use App\Shared\Entity\ContactMessage;
use App\Shared\Entity\WaitlistRejection;
use App\Shared\Waitlist\TurnstileVerifier;
use App\Shared\Waitlist\WaitlistFormFields;
use App\Shared\Waitlist\WaitlistGuard;
use App\Shared\Waitlist\WaitlistRejectionRecorder;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class ContactSubmissionHandlerTest extends TestCase
{
    private const TO = 'greg@seertechne.com';
    private const FROM = 'gregsuehr.com <contact@gregsuehr.com>';

    private MockClock $clock;
    private Session $session;
    private WaitlistFormFields $fields;
    /** @var list<object> */
    private array $persisted = [];
    /** @var list<RawMessage> */
    private array $sent = [];
    private bool $mailFails = false;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-10 12:00:00');
        $this->session = new Session(new MockArraySessionStorage());
        $this->fields = (new WaitlistGuard($this->clock))->issue($this->session);
        $this->clock->sleep(20);
    }

    public function testMessageIsSavedAndEmailedToGregWithReplyToTheSender(): void
    {
        $outcome = $this->handler()->handle($this->post($this->payload()));

        self::assertTrue($outcome->looksSuccessful());
        $contact = $this->savedContact();
        self::assertSame('Ada Lovelace', $contact->getName());
        self::assertSame('ada@example.org', $contact->getEmail());
        self::assertSame("Hello Greg,\n\nI liked the plays.", $contact->getMessage());
        self::assertSame('music', $contact->getSource());
        self::assertSame('gregsuehr.com', $contact->getSite());
        self::assertNotNull($contact->getNotifiedAt());

        self::assertCount(1, $this->sent);
        $email = $this->sent[0];
        self::assertInstanceOf(Email::class, $email);
        self::assertSame(self::TO, $email->getTo()[0]->getAddress());
        self::assertSame('contact@gregsuehr.com', $email->getFrom()[0]->getAddress());
        self::assertSame('ada@example.org', $email->getReplyTo()[0]->getAddress());
        self::assertStringContainsString('I liked the plays.', (string) $email->getTextBody());
        self::assertStringContainsString('Came from: music', (string) $email->getTextBody());
        self::assertSame('Message from Ada Lovelace via gregsuehr.com', $email->getSubject());
    }

    public function testGregIsHereMessageNeedsNoNameAndSaysWhichSiteItCameFrom(): void
    {
        $payload = $this->payload();
        unset($payload['name']);
        $payload['source'] = 'build';

        $outcome = $this->handler()->handle($this->post($payload, 'gregishere.com'), ContactSite::GregIsHere);

        self::assertTrue($outcome->looksSuccessful());
        $contact = $this->savedContact();
        self::assertSame('', $contact->getName());
        self::assertSame('gregishere.com', $contact->getSite());
        self::assertSame('build', $contact->getSource());

        $email = $this->sent[0];
        self::assertInstanceOf(Email::class, $email);
        self::assertSame('Message from ada@example.org via gregishere.com', $email->getSubject());
        self::assertSame(self::TO, $email->getTo()[0]->getAddress());
        self::assertSame('ada@example.org', $email->getReplyTo()[0]->getAddress());
        self::assertStringContainsString('From: ada@example.org', (string) $email->getTextBody());
        self::assertStringContainsString('Came from: build', (string) $email->getTextBody());
    }

    public function testGregIsHereStillNeedsAnEmailAndAMessageAndLogsUnderItsOwnSource(): void
    {
        $payload = array_replace($this->payload(), ['message' => ' ']);
        unset($payload['name']);

        $outcome = $this->handler()->handle($this->post($payload, 'gregishere.com'), ContactSite::GregIsHere);

        self::assertSame(400, $outcome->httpStatus);
        self::assertSame([], $this->contacts());
        self::assertSame('missing_message', $this->rejections()[0]->getReason());
        self::assertSame('gregishere_contact', $this->rejections()[0]->getSource());
    }

    public function testMessageIsKeptWhenTheEmailFails(): void
    {
        $this->mailFails = true;

        $outcome = $this->handler()->handle($this->post($this->payload()));

        self::assertTrue($outcome->looksSuccessful(), 'the visitor still sees "Thanks."');
        $contact = $this->savedContact();
        self::assertNull($contact->getNotifiedAt());
        self::assertStringContainsString('relay down', (string) $contact->getNotifyError());
    }

    public function testMessageIsKeptButNotEmailedWhenNoRecipientIsConfigured(): void
    {
        $outcome = $this->handler(to: '')->handle($this->post($this->payload()));

        self::assertTrue($outcome->looksSuccessful());
        self::assertSame('CONTACT_TO is not set', $this->savedContact()->getNotifyError());
        self::assertSame([], $this->sent);
    }

    public function testBotThatFillsTheTrapIsToldThanksButNothingIsSavedOrSent(): void
    {
        $payload = $this->payload();
        $payload[$this->fields->trapField] = 'https://spam.example';

        $outcome = $this->handler()->handle($this->post($payload));

        self::assertTrue($outcome->looksSuccessful(), 'bots must not learn they were caught');
        self::assertNull($outcome->message);
        self::assertSame([], $this->contacts());
        self::assertSame([], $this->sent);
        self::assertSame('trap_disturbed', $this->rejections()[0]->getReason());
    }

    /**
     * @dataProvider invalidInput
     */
    public function testInvalidInputIsRejectedWithoutSavingOrSending(array $changes, string $reason): void
    {
        $outcome = $this->handler()->handle($this->post(array_replace($this->payload(), $changes)));

        self::assertFalse($outcome->looksSuccessful());
        self::assertSame(400, $outcome->httpStatus);
        self::assertSame([], $this->contacts());
        self::assertSame([], $this->sent);
        self::assertSame($reason, $this->rejections()[0]->getReason());
    }

    public static function invalidInput(): iterable
    {
        yield 'blank name' => [['name' => "  \n "], 'missing_name'];
        yield 'name too long' => [['name' => str_repeat('a', ContactSubmissionHandler::NAME_MAX + 1)], 'long_name'];
        yield 'not an email' => [['@email' => 'not-an-email'], 'invalid_email'];
        yield 'blank message' => [['message' => "\n\t "], 'missing_message'];
        yield 'message too long' => [['message' => str_repeat('a', ContactSubmissionHandler::MESSAGE_MAX + 1)], 'long_message'];
        yield 'name is an array' => [['name' => ['x']], 'missing_name'];
    }

    public function testLineBreaksInTheNameCannotReachTheEmailHeaders(): void
    {
        $this->handler()->handle($this->post(array_replace($this->payload(), ['name' => "Ada\r\nBcc: victim@example.org"])));

        self::assertSame('Ada Bcc: victim@example.org', $this->savedContact()->getName());
        self::assertCount(1, $this->sent[0]->getTo());
        self::assertSame([], $this->sent[0]->getBcc());
    }

    public function testUnrecognisedSourceIsDropped(): void
    {
        $this->handler()->handle($this->post(array_replace($this->payload(), ['source' => '<script>alert(1)</script>'])));

        self::assertNull($this->savedContact()->getSource());
    }

    public function testFourthMessageInQuickSuccessionIsRateLimited(): void
    {
        $handler = $this->handler();
        for ($i = 0; $i < 3; ++$i) {
            self::assertTrue($handler->handle($this->post($this->payload()))->looksSuccessful());
        }

        $outcome = $handler->handle($this->post($this->payload()));

        self::assertSame(429, $outcome->httpStatus);
        self::assertCount(3, $this->contacts());
    }

    private function handler(string $to = self::TO): ContactSubmissionHandler
    {
        $connection = $this->createMock(Connection::class);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('persist')->willReturnCallback(function (object $entity): void { $this->persisted[] = $entity; });
        $em->method('getConnection')->willReturn($connection);

        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(true);

        $turnstile = new TurnstileVerifier(
            new MockHttpClient(static fn () => new MockResponse('{"success": true}')),
            new NullLogger(),
            '1x00000000000000000000AA',
            '1x0000000000000000000000000000000AA',
        );

        $storage = new InMemoryStorage();

        return new ContactSubmissionHandler(
            guard: new WaitlistGuard($this->clock),
            turnstile: $turnstile,
            contactBurstLimiter: new RateLimiterFactory(['id' => 'contact_burst', 'policy' => 'sliding_window', 'limit' => 3, 'interval' => '15 minutes'], $storage),
            contactDailyLimiter: new RateLimiterFactory(['id' => 'contact_daily', 'policy' => 'fixed_window', 'limit' => 10, 'interval' => '1 day'], $storage),
            csrfTokenManager: $csrf,
            entityManager: $em,
            rejections: new WaitlistRejectionRecorder($em),
            notifier: new ContactNotifier($this->transport(), new NullLogger(), $this->clock, $to, self::FROM),
            clock: $this->clock,
        );
    }

    private function transport(): TransportInterface
    {
        return new class($this) implements TransportInterface {
            public function __construct(private readonly ContactSubmissionHandlerTest $test)
            {
            }

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                return $this->test->deliver($message);
            }

            public function __toString(): string
            {
                return 'test://';
            }
        };
    }

    /** @internal called by the fake transport */
    public function deliver(RawMessage $message): ?SentMessage
    {
        if ($this->mailFails) {
            throw new TransportException('relay down');
        }
        $this->sent[] = $message;

        return null;
    }

    private function payload(): array
    {
        $fields = $this->fields;
        $payload = [
            'name' => 'Ada Lovelace',
            $fields->emailField => 'ada@example.org',
            'message' => "Hello Greg,\r\n\r\nI liked the plays.\x07",
            'source' => 'music',
            '_token' => 'token',
            $fields->canaryField => $fields->canaryValue,
            $fields->trapField => '',
            TurnstileVerifier::TOKEN_FIELD => 'XXXX.DUMMY.TOKEN.XXXX',
        ];

        return $payload;
    }

    private function post(array $payload, string $host = 'gregsuehr.com'): Request
    {
        // '@email' in a data provider stands for the guard's per-session email field name.
        if (\array_key_exists('@email', $payload)) {
            $payload[$this->fields->emailField] = $payload['@email'];
            unset($payload['@email']);
        }

        $request = Request::create('https://'.$host.'/contact', 'POST', $payload, server: ['REMOTE_ADDR' => '203.0.113.7']);
        $request->setSession($this->session);

        return $request;
    }

    /** @return list<ContactMessage> */
    private function contacts(): array
    {
        return array_values(array_filter($this->persisted, static fn (object $e) => $e instanceof ContactMessage));
    }

    /** @return list<WaitlistRejection> */
    private function rejections(): array
    {
        return array_values(array_filter($this->persisted, static fn (object $e) => $e instanceof WaitlistRejection));
    }

    private function savedContact(): ContactMessage
    {
        $contacts = $this->contacts();
        self::assertCount(1, $contacts);

        return $contacts[0];
    }
}
