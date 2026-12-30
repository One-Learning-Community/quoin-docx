<?php

declare(strict_types=1);

namespace Quoin\Docx\Tests;

use PHPUnit\Framework\TestCase;
use Quoin\{Column, Document, Page, Text};
use Quoin\Docx\{DocxExporter, DocxOptions};
use Quoin\Export\HtmlOptions;

use function Quoin\pt;

final class FitContentTest extends TestCase
{
    public function test_word_keeps_the_full_size_and_says_so(): void
    {
        $warnings = [];
        $output = Document::make(Page::a4()->body('a'), Page::a4()->fitContent()->body('b'))
            ->export(new DocxExporter(), new DocxOptions(onWarning: function (string $m) use (&$warnings): void { $warnings[] = $m; }));

        self::assertSame(['docx: approximated content to fit on one page, kept at full size (Word breaks the pages itself) at page[1]'], $warnings);
        self::assertSame([], $output->pages());
    }

    public function test_texts_and_boxes_keep_their_size_in_word_and_html(): void
    {
        $warnings = [];
        $note = function (string $m) use (&$warnings): void { $warnings[] = $m; };
        $doc = Document::make(Page::a4()->body(Text::make('a')->fitContent(), Column::make('b')->height(pt(50))->fitContent()));
        $doc->export(new DocxExporter(), new DocxOptions(onWarning: $note));
        $doc->toHtml(new HtmlOptions(onWarning: $note));
        $fits = array_values(array_filter($warnings, static fn (string $m): bool => str_contains($m, 'fitContent()')));
        self::assertSame([
            'docx: approximated fitContent(), content kept at its full size at page > body > text[0]',
            'docx: approximated fitContent(), content kept at its full size at page > body > column[1]',
            'html: approximated fitContent(), content kept at its full size at page > body > text[0]',
            'html: approximated fitContent(), content kept at its full size at page > body > column[1]',
        ], $fits);
    }
}
