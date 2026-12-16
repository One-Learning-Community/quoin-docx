<?php

declare(strict_types=1);

namespace Quoin\Docx\Tests;

use PHPUnit\Framework\TestCase;
use Quoin\Docx\DocxOptions;

final class DocxOptionsTest extends TestCase
{
    public function test_getters(): void
    {
        $o = new DocxOptions(tocPageNumbers: false, rsvgConvert: '/usr/bin/rsvg-convert');
        self::assertFalse($o->tocPageNumbers());
        self::assertSame('/usr/bin/rsvg-convert', $o->rsvgConvert());
    }

    public function test_defaults(): void
    {
        $o = new DocxOptions();
        self::assertTrue($o->tocPageNumbers());
        self::assertNull($o->rsvgConvert());
    }
}
