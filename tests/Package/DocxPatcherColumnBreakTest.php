<?php

declare(strict_types=1);

namespace Quoin\Docx\Tests\Package;

use Dskripchenko\PhpDocx\{Document as DocxDocument, Section};
use Dskripchenko\PhpDocx\Element\{Paragraph, Run};
use Dskripchenko\PhpDocx\Style\{RunStyle, StyleRegistry};
use Dskripchenko\PhpDocx\Writer\Word2007Writer;
use Quoin\Docx\Package\{DocxPatcher, PatchSpec};
use Quoin\Docx\Tests\Support\DocxInspector;
use PHPUnit\Framework\TestCase;

final class DocxPatcherColumnBreakTest extends TestCase
{
    public function test_column_break_sentinel_becomes_a_column_break(): void
    {
        $one = new Section([
            new Paragraph([new Run('a')]),
            new Paragraph([new Run(DocxPatcher::COLUMN_BREAK, new RunStyle(sizeHalfPoints: 2))]),
            new Paragraph([new Run('b')]),
        ]);
        $bytes = (new Word2007Writer(new StyleRegistry()))->write(new DocxDocument($one));
        $d = DocxInspector::of(DocxPatcher::patch($bytes, new PatchSpec('Inter', 20, null, new \DateTimeImmutable('2000-01-01'), columnBreaks: 1)));
        self::assertSame(1, $d->count("//w:p/w:r/w:br[@w:type='column']"));
        self::assertSame(0, $d->count("//w:t[contains(., 'quoin')]"));
        self::assertSame(['a', 'b'], $d->values('//w:t'));
    }

    public function test_column_break_in_unexpected_markup_throws(): void
    {
        // A sentinel inside a paragraph that also holds other text isn't a run php-docx writes alone.
        $one = new Section([new Paragraph([new Run('a' . DocxPatcher::COLUMN_BREAK)])]);
        $bytes = (new Word2007Writer(new StyleRegistry()))->write(new DocxDocument($one));
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('php-docx output changed: ');
        DocxPatcher::patch($bytes, new PatchSpec('Inter', 20, null, new \DateTimeImmutable('2000-01-01'), columnBreaks: 1));
    }

    /** @return array<string, array{int}> */
    public static function counts(): array
    {
        return ['without real breaks' => [0], 'with a real break' => [1]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('counts')]
    public function test_body_text_holding_the_sentinel_is_left_alone(int $breaks): void
    {
        $paragraphs = [
            new Paragraph([new Run(DocxPatcher::COLUMN_BREAK)]),
            new Paragraph([new Run('the marker ' . DocxPatcher::COLUMN_BREAK . ' here')]),
        ];
        if ($breaks > 0) {
            $paragraphs[] = new Paragraph([new Run(DocxPatcher::COLUMN_BREAK, new RunStyle(sizeHalfPoints: 2))]);
        }
        $bytes = (new Word2007Writer(new StyleRegistry()))->write(new DocxDocument(new Section($paragraphs)));
        $d = DocxInspector::of(DocxPatcher::patch($bytes, new PatchSpec('Inter', 20, null, new \DateTimeImmutable('2000-01-01'), columnBreaks: $breaks)));
        self::assertSame($breaks, $d->count("//w:br[@w:type='column']"));
        $texts = $d->values('//w:t');
        self::assertSame([DocxPatcher::COLUMN_BREAK, 'the marker ' . DocxPatcher::COLUMN_BREAK . ' here'], array_slice($texts, 0, 2));
    }

    public function test_fewer_runs_than_counted_fails_loudly(): void
    {
        $bytes = (new Word2007Writer(new StyleRegistry()))->write(new DocxDocument(new Section([new Paragraph([new Run('x')])])));
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('column break run not found');
        DocxPatcher::patch($bytes, new PatchSpec('Inter', 20, null, new \DateTimeImmutable('2000-01-01'), columnBreaks: 1));
    }

}
