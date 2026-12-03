<?php

declare(strict_types=1);

namespace App\Tests\Shared\Service;

use App\Shared\Service\DraftContentConverter;
use PHPUnit\Framework\TestCase;

final class DraftContentConverterTest extends TestCase
{
    private const DRAFT = "# Heading\n\nA **bold** line with a [link](https://example.com).\n\n- one\n- two";

    public function testHtmlGeneratedFromTheDraftIsRecognisedAsInSync(): void
    {
        $converter = new DraftContentConverter();

        self::assertTrue($converter->isGeneratedFrom($converter->toHtml(self::DRAFT), self::DRAFT));
    }

    public function testLineEndingAndOuterWhitespaceDifferencesDoNotCountAsEdits(): void
    {
        $converter = new DraftContentConverter();
        $html = "  \r\n" . str_replace("\n", "\r\n", $converter->toHtml(self::DRAFT)) . "\n";

        self::assertTrue($converter->isGeneratedFrom($html, self::DRAFT));
    }

    public function testHandEditedHtmlIsFlaggedAsDiverged(): void
    {
        $converter = new DraftContentConverter();
        $html = $converter->toHtml(self::DRAFT) . '<p>Added in the admin.</p>';

        self::assertFalse($converter->isGeneratedFrom($html, self::DRAFT));
    }

    public function testPostWithFormattedHtmlButPlainTextContentIsFlagged(): void
    {
        $converter = new DraftContentConverter();
        $html = $converter->toHtml(self::DRAFT);

        // Legacy posts stored the stripped plain text, not the markdown.
        self::assertFalse($converter->isGeneratedFrom($html, $converter->toPlainText(self::DRAFT)));
    }

    public function testEmptyHtmlAndEmptyDraftAreInSync(): void
    {
        self::assertTrue((new DraftContentConverter())->isGeneratedFrom('', ''));
    }
}
