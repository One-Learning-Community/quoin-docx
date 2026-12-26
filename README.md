<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/One-Learning-Community/quoin/main/art/quoin-logo-dark.svg">
  <img alt="Quoin" src="https://raw.githubusercontent.com/One-Learning-Community/quoin/main/art/quoin-logo.svg" width="177">
</picture>

# quoin/docx

This package exports a [Quoin](../../README.md) document as a Word (.docx) file. It's the same document you render as a PDF, as a file people can open and edit in Word, LibreOffice or Google Docs.

The Word file is written by [`dskripchenko/php-docx`](https://github.com/dskripchenko/php-docx), by Denis Skripchenko. The exporter maps the layout onto Word's paragraphs and tables, and php-docx writes the file. Thank you.

**Documentation:** [Word export](https://one-learning-community.github.io/quoin/guide/word-export.html)

> Word, LibreOffice and Google Docs lay out the file themselves, so spacing and page breaks can differ slightly from the PDF.

## Install

```
composer require quoin/docx
```

You need PHP 8.4+ with `ext-zip`, and `quoin/core`.

## Use

```php
use Quoin\Docx\DocxExporter;

$document->export(new DocxExporter())->save('invoice.docx');
```

If you also have `quoin/laravel` installed, you can write `Quoin::view('invoice', $data)->docx()->download('invoice.docx')`, and add `?format=docx` to a preview route.

## What readers see

Word, LibreOffice and Google Docs lay out the pages themselves, so a page break can land a line or two away from where the PDF has it. The exporter writes your layout with Word's own building blocks:

- A column flows as paragraphs.
- A row becomes a borderless table, with the widths the PDF uses.
- A box with padding, a border or a background becomes a one-cell table.
- A run of pages with the same size, margins, header, footer and layers becomes one Word section. That's how pages keep their own setup and headers.
- Fonts are named, not embedded. The reader's machine supplies them.
- Opacity is drawn by blending each faded color onto what's beneath it. Text backgrounds keep their exact color.

**Pictures in layers.** An image, QR code or SVG becomes a floating picture when it's in a background (before anything else in it) or alone in an overlay place. It sits where the PDF draws it, on every page. Word draws it with the header, so an overlay ends up behind the body's text.

**Pictures Word can't take as they are.** These are drawn as images at the size the PDF gives them, and each kind needs something installed:

| Picture | What it needs |
| --- | --- |
| WebP and AVIF images, image `cover` and opacity, and plain QR codes | `ext-gd` |
| Styled QR codes | `ext-imagick` and `bacon/bacon-qr-code` |
| SVG | librsvg's `rsvg-convert` (set `DocxOptions(rsvgConvert:)`, or `QUOIN_RSVG_CONVERT` in Laravel), or an `ext-imagick` that reads SVG |

Without them, the picture is left out and reported.

**What's left out.** These have no Word equivalent, so they're left out and reported, and strict mode throws on them:

- Corner radius on boxes.
- Other content in background and overlay layers.
- A border or background on a layer picture.
- PDF page templates and embedded PDF pages.

Anything approximated or left out is reported through `ExportOptions::onWarning` with the node's path, the same way HTML export does it. The way the layout itself is written (rows as tables, boxes as one-cell tables, colors with transparency blended onto white, fonts by name) applies to every document, so it isn't reported each time.
