<?php

declare(strict_types=1);

namespace Quoin\Docx\Map;

use Dskripchenko\PhpDocx\Style\Columns;
use Quoin\Value\ColumnSpec;

/**
 * A flow's columns as the section's Word columns: equal columns, or each column's width and the space after it when
 * the widths or the gaps differ. A rule is the separator line. Twips are rounded from points.
 *
 * @internal Engine detail, not public API. It may change in any release.
 */
final class ColumnsMapper
{
    public static function columns(ColumnSpec $spec, float $widthPt): Columns
    {
        $separator = $spec->rule !== null;
        $space = Units::tw($spec->gaps[0] ?? ColumnSpec::DEFAULT_GAP);
        if ($spec->shares === null && count(array_unique($spec->gaps)) <= 1) {
            return new Columns($spec->count, $space, $separator);
        }
        $widths = [];
        foreach ($spec->columns($widthPt) as $column) {
            $widths[] = max(1, Units::tw($column['width']));
        }
        $spaces = [];
        for ($i = 0; $i < $spec->count - 1; $i++) {
            $spaces[] = Units::tw($spec->gaps[$i]);
        }

        return new Columns($spec->count, $space, $separator, $widths, $spaces);
    }
}
