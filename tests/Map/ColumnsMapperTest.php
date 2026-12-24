<?php

declare(strict_types=1);

namespace Quoin\Docx\Tests\Map;

use Dskripchenko\PhpDocx\Document as DocxDocument;
use Dskripchenko\PhpDocx\Element\{ColumnBreak, Paragraph, Run};
use Dskripchenko\PhpDocx\Section;
use Dskripchenko\PhpDocx\Style\{SectionStart, StyleRegistry};
use Dskripchenko\PhpDocx\Writer\Word2007Writer;
use PHPUnit\Framework\TestCase;
use Quoin\Docx\Map\ColumnsMapper;
use Quoin\Docx\Tests\Support\DocxInspector;
use Quoin\Value\{Color, ColumnRule, ColumnSpec};

final class ColumnsMapperTest extends TestCase
{
    public function test_equal_columns(): void
    {
        $c = ColumnsMapper::columns(ColumnSpec::equal(2), 468.0);
        self::assertSame([2, 720, false, null, null], [$c->count, $c->spaceTwips, $c->separator, $c->widthsTwips, $c->spacesTwips]);

        $rule = new ColumnSpec(3, null, [18.0, 18.0], new ColumnRule(0.5, Color::hex('#000000')));
        $c = ColumnsMapper::columns($rule, 468.0);
        self::assertSame([3, 360, true, null], [$c->count, $c->spaceTwips, $c->separator, $c->widthsTwips]);
    }

    public function test_shares_give_each_column_its_width(): void
    {
        $spec = new ColumnSpec(2, [1.0, 2.0], [36.0], new ColumnRule(0.5, Color::hex('#000000')));
        // 468 - 36 = 432 pt to share: 144 and 288 pt.
        $c = ColumnsMapper::columns($spec, 468.0);
        self::assertSame([[2880, 5760], [720], true], [$c->widthsTwips, $c->spacesTwips, $c->separator]);
    }

    public function test_equal_widths_with_unequal_gaps_need_the_explicit_form(): void
    {
        $c = ColumnsMapper::columns(new ColumnSpec(3, null, [10.0, 20.0]), 468.0);
        self::assertSame([[2920, 2920, 2920], [200, 400]], [$c->widthsTwips, $c->spacesTwips]);
    }

    public function test_gaps_are_clamped(): void
    {
        self::assertSame(31680, ColumnsMapper::columns(new ColumnSpec(2, null, [1900.0]), 468.0)->spaceTwips);
        $c = ColumnsMapper::columns(new ColumnSpec(2, [1.0, 1.0], [1900.0]), 5000.0);
        self::assertNotNull($c->widthsTwips);
        self::assertNotNull($c->spacesTwips);
        foreach ([...$c->widthsTwips, ...$c->spacesTwips] as $twips) {
            self::assertLessThanOrEqual(31680, $twips);
        }
    }

    public function test_written_as_the_sections_columns_and_a_column_break(): void
    {
        $columns = ColumnsMapper::columns(new ColumnSpec(2, null, [18.0]), 468.0);
        $docx = new DocxDocument(
            new Section([new Paragraph([new Run('one')])]),
            followingSections: [new Section([new Paragraph([new Run('a')]), new ColumnBreak(), new Paragraph([new Run('b')])], start: SectionStart::Continuous, columns: $columns)],
        );
        $d = DocxInspector::of((new Word2007Writer(new StyleRegistry()))->write($docx));
        self::assertSame(1, $d->count('//w:cols[@w:num="2"][@w:space="360"]'));
        self::assertSame(1, $d->count("//w:p/w:r/w:br[@w:type='column']"));
    }
}
