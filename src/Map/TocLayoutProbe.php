<?php

declare(strict_types=1);

namespace Quoin\Docx\Map;

/** @internal Engine detail, not public API. It may change in any release. */
final class TocLayoutProbe
{
    /** How many times the hidden page layout for a table of contents has started; tests read it. */
    public static int $layoutPasses = 0;
    /** How many pages the last of those layouts laid out before it had every heading's page; tests read it. */
    public static int $pagesLaidOut = 0;
}
