<?php

namespace App\Support\Documents;

use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\VerticalJc;

/**
 * Renders the PUP course syllabus HTML into a Word document.
 *
 * PHPWord's built-in `Html::addHtml` supports only a small subset of markup and
 * loses merged cells, so this builder walks the DOM and emits Word elements
 * directly. Tables keep their spans, borders and widths, which is what makes the
 * DOCX match the PDF output.
 */
final class SyllabusDocxBuilder
{
    public const PAGE_WIDTH_INCH = 13.0;

    public const PAGE_HEIGHT_INCH = 8.5;

    public const MARGIN_INCH = 0.6;

    private const BORDER_COLOR = '7F7F7F';

    /**
     * OOXML is sequence-ordered. PHPWord writes style children in the order they
     * were set, which Word rejects with "Word experienced an error".
     *
     * @var array<string, list<string>>
     */
    private const PROPERTY_ORDER = [
        'tcPr' => [
            'cnfStyle', 'tcW', 'gridSpan', 'hMerge', 'vMerge', 'tcBorders', 'shd',
            'noWrap', 'tcMar', 'textDirection', 'tcFitText', 'vAlign', 'hideMark',
            'headers', 'cellIns', 'cellDel', 'cellMerge', 'tcPrChange',
        ],
        'tblPr' => [
            'tblStyle', 'tblpPr', 'tblOverlap', 'bidiVisual', 'tblStyleRowBandSize',
            'tblStyleColBandSize', 'tblW', 'jc', 'tblCellSpacing', 'tblInd',
            'tblBorders', 'shd', 'tblLayout', 'tblCellMar', 'tblLook', 'tblCaption',
            'tblDescription', 'tblPrChange',
        ],
        'trPr' => [
            'cnfStyle', 'divId', 'gridBefore', 'gridAfter', 'wBefore', 'wAfter',
            'cantSplit', 'trHeight', 'tblHeader', 'tblCellSpacing', 'jc', 'hidden',
            'ins', 'del', 'trPrChange',
        ],
        'pPr' => [
            'pStyle', 'keepNext', 'keepLines', 'pageBreakBefore', 'framePr',
            'widowControl', 'numPr', 'suppressLineNumbers', 'pBdr', 'shd', 'tabs',
            'suppressAutoHyphens', 'kinsoku', 'wordWrap', 'overflowPunct',
            'topLinePunct', 'autoSpaceDE', 'autoSpaceDN', 'bidi', 'adjustRightInd',
            'snapToGrid', 'spacing', 'ind', 'contextualSpacing', 'mirrorIndents',
            'suppressOverlap', 'jc', 'textDirection', 'textAlignment',
            'textboxTightWrap', 'outlineLvl', 'divId', 'cnfStyle', 'rPr', 'sectPr',
            'pPrChange',
        ],
        'rPr' => [
            'rStyle', 'rFonts', 'b', 'bCs', 'i', 'iCs', 'caps', 'smallCaps', 'strike',
            'dstrike', 'outline', 'shadow', 'emboss', 'imprint', 'noProof',
            'snapToGrid', 'vanish', 'webHidden', 'color', 'spacing', 'w', 'kern',
            'position', 'sz', 'szCs', 'highlight', 'u', 'effect', 'bdr', 'shd',
            'fitText', 'vertAlign', 'rtl', 'cs', 'em', 'lang', 'eastAsianLayout',
            'specVanish', 'oMath', 'rPrChange',
        ],
    ];

    private const HEADER_FONT = ['name' => 'Calibri', 'size' => 14, 'bold' => true];

    private const BODY_FONT = ['name' => 'Verdana', 'size' => 11];

    private int $usableWidth = 0;

    public function build(string $html, string $header): string
    {
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Verdana');
        $phpWord->setDefaultFontSize(11);
        $phpWord->getSettings()->setUpdateFields(true);

        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'pageSizeW' => Converter::inchToTwip(self::PAGE_WIDTH_INCH),
            'pageSizeH' => Converter::inchToTwip(self::PAGE_HEIGHT_INCH),
            'marginLeft' => Converter::inchToTwip(self::MARGIN_INCH),
            'marginRight' => Converter::inchToTwip(self::MARGIN_INCH),
            'marginTop' => Converter::inchToTwip(1.0),
            'marginBottom' => Converter::inchToTwip(0.9),
        ]);

        $section->addHeader()->addText($header, self::HEADER_FONT);
        $section->addFooter()->addPreserveText(
            'Page {PAGE} of {NUMPAGES}',
            ['name' => 'Arial', 'size' => 8],
            ['alignment' => 'right'],
        );

        $this->usableWidth = Converter::inchToTwip(
            self::PAGE_WIDTH_INCH - (2 * self::MARGIN_INCH)
        );

        $body = $this->parse($html);

        foreach ($body->childNodes as $node) {
            $this->renderNode($node, $section, $this->usableWidth);
        }

        $path = tempnam(sys_get_temp_dir(), 'syllabus-docx-').'.docx';

        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        $this->normalize($path);

        return $path;
    }

    /**
     * Reorder the generated package so it follows the OOXML sequence Word
     * enforces, and move `w:tblPr` before `w:tblGrid`.
     */
    private function normalize(string $path): void
    {
        $zip = new \ZipArchive;

        if ($zip->open($path) !== true) {
            return;
        }

        $xml = $zip->getFromName('word/document.xml');

        if ($xml === false) {
            $zip->close();

            return;
        }

        $dom = new \DOMDocument;

        if (! @$dom->loadXML($xml)) {
            $zip->close();

            return;
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        // 1. Every table must be tblPr, tblGrid, then rows.
        foreach ($xpath->query('//w:tbl') as $table) {
            $properties = null;
            $grid = null;
            $rows = [];

            foreach ($table->childNodes as $child) {
                if ($child->nodeName === 'w:tblPr') {
                    $properties = $child;
                } elseif ($child->nodeName === 'w:tblGrid') {
                    $grid = $child;
                } elseif ($child->nodeName === 'w:tr') {
                    $rows[] = $child;
                }
            }

            $ordered = array_values(array_filter([$properties, $grid]));

            foreach (array_merge($ordered, $rows) as $child) {
                $table->appendChild($child);
            }
        }

        // 2. Property containers are sequence-ordered.
        foreach (self::PROPERTY_ORDER as $name => $sequence) {
            $prefixed = array_map(static fn (string $tag): string => 'w:'.$tag, $sequence);

            foreach ($xpath->query('//w:'.$name) as $element) {
                $children = iterator_to_array($element->childNodes);

                usort($children, static function (\DOMNode $a, \DOMNode $b) use ($prefixed): int {
                    $left = array_search($a->nodeName, $prefixed, true);
                    $right = array_search($b->nodeName, $prefixed, true);

                    return ($left === false ? 999 : $left) <=> ($right === false ? 999 : $right);
                });

                foreach ($children as $child) {
                    $element->appendChild($child);
                }
            }
        }

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
    }

    private function parse(string $html): \DOMElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML(
                '<?xml encoding="UTF-8"><body>'.$html.'</body>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            return $dom->getElementsByTagName('body')->item(0);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function renderNode(\DOMNode $node, AbstractContainer $container, int $width): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = $this->text($node);

            if ($text !== '') {
                $container->addText($text, self::BODY_FONT);
            }

            return;
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }

        switch ($node->nodeName) {
            case 'h1':
            case 'h2':
            case 'h3':
            case 'h4':
                $container->addText($this->text($node), [
                    'name' => 'Tahoma',
                    'size' => $node->nodeName === 'h1' ? 16 : 13,
                    'bold' => true,
                ], [
                    'alignment' => $node->nodeName === 'h1' ? 'center' : 'left',
                    'spaceBefore' => 240,
                    'spaceAfter' => 120,
                ]);

                return;

            case 'p':
                // Some editors nest a table inside a paragraph; render block-level
                // children separately so the table is not swallowed by the run.
                if ($node->getElementsByTagName('table')->length > 0) {
                    foreach ($node->childNodes as $child) {
                        $this->renderNode($child, $container, $width);
                    }

                    return;
                }

                $this->renderParagraph($node, $container);

                return;

            case 'ul':
            case 'ol':
                $this->renderList($node, $container);

                return;

            case 'table':
                $this->renderTable($node, $container, $width);

                return;

            case 'br':
                $container->addTextBreak();

                return;

            case 'div':
            case 'section':
            case 'blockquote':
                foreach ($node->childNodes as $child) {
                    $this->renderNode($child, $container, $width);
                }

                return;
        }

        $text = $this->text($node);

        if ($text !== '') {
            $container->addText($text, self::BODY_FONT);
        }
    }

    private function renderParagraph(\DOMNode $paragraph, AbstractContainer $container): void
    {
        $run = $container->addTextRun([
            'spaceBefore' => 40,
            'spaceAfter' => 40,
        ]);

        $this->renderRuns($paragraph, $run);

        if ($run->getElements() === []) {
            $run->addText(' ', self::BODY_FONT);
        }
    }

    private function renderRuns(\DOMNode $node, TextRun $run): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = $this->text($child);

                if ($text !== '') {
                    $run->addText($text, self::BODY_FONT);
                }

                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            if ($child->nodeName === 'br') {
                $run->addTextBreak();

                continue;
            }

            $font = self::BODY_FONT;

            if (in_array($child->nodeName, ['strong', 'b'], true)) {
                $font['bold'] = true;
            }

            if (in_array($child->nodeName, ['em', 'i'], true)) {
                $font['italic'] = true;
            }

            if ($child->nodeName === 'u') {
                $font['underline'] = 'single';
            }

            if ($child->nodeName === 'span') {
                $colour = $this->styleValue($child, 'color');

                if ($colour !== null) {
                    $font['color'] = $this->normaliseColour($colour);
                }
            }

            $this->renderRuns($child, $run);
        }
    }

    private function renderList(\DOMNode $list, AbstractContainer $container): void
    {
        $ordered = $list->nodeName === 'ol';
        $index = 1;

        foreach ($list->childNodes as $item) {
            if ($item->nodeType !== XML_ELEMENT_NODE || $item->nodeName !== 'li') {
                continue;
            }

            $prefix = $ordered ? $index.'. ' : '• ';
            $container->addText($prefix.$this->text($item), self::BODY_FONT, [
                'indentation' => ['left' => 360],
                'spaceAfter' => 40,
            ]);

            $index++;
        }
    }

    private function renderTable(\DOMNode $table, AbstractContainer $container, int $width): void
    {
        $rows = [];

        foreach ($table->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            if ($child->nodeName === 'tr') {
                $rows[] = $this->cells($child);

                continue;
            }

            // Editors wrap rows in thead/tbody/tfoot.
            if (in_array($child->nodeName, ['thead', 'tbody', 'tfoot'], true)) {
                foreach ($child->childNodes as $rowNode) {
                    if ($rowNode->nodeType === XML_ELEMENT_NODE && $rowNode->nodeName === 'tr') {
                        $rows[] = $this->cells($rowNode);
                    }
                }
            }
        }

        if ($rows === []) {
            return;
        }

        [$grid, $columns] = $this->layout($rows);

        if ($columns === 0) {
            return;
        }

        $cellWidth = (int) floor($width / $columns);

        $wordTable = $container->addTable([
            'borderSize' => 6,
            'borderColor' => self::BORDER_COLOR,
            'cellMargin' => 60,
            'layout' => 'fixed',
            'width' => $width,
            'unit' => 'dxa',
        ]);

        foreach ($grid as $rowIndex => $slots) {
            $wordTable->addRow();

            for ($column = 0; $column < $columns; $column++) {
                $slot = $slots[$column] ?? null;

                if ($slot === null) {
                    $wordTable->addCell($cellWidth, $this->cellStyle());

                    continue;
                }

                if (($slot['skip'] ?? false) === true) {
                    continue;
                }

                $style = $this->cellStyle();

                if ($slot['colspan'] > 1) {
                    $style['gridSpan'] = $slot['colspan'];
                }

                if ($slot['rowspan'] > 1) {
                    $style['vMerge'] = 'restart';
                }

                if (($slot['continue'] ?? false) === true) {
                    $style['vMerge'] = 'continue';
                }

                $cell = $wordTable->addCell($cellWidth * $slot['colspan'], $style);

                if (($slot['continue'] ?? false) === true || $slot['node'] === null) {
                    continue;
                }

                $this->renderCellContent($slot['node'], $cell, $cellWidth * $slot['colspan']);
            }
        }
    }

    /**
     * Build an occupancy grid so row and column spans stay aligned.
     *
     * @param  array<int, array<int, \DOMNode>>  $rows
     * @return array{0: array<int, array<int, array<string, mixed>>>, 1: int}
     */
    private function layout(array $rows): array
    {
        $grid = [];
        $columns = 0;

        foreach ($rows as $rowIndex => $cells) {
            $column = 0;

            foreach ($cells as $cell) {
                while (isset($grid[$rowIndex][$column])) {
                    $column++;
                }

                $colspan = max(1, (int) ($cell->getAttribute('colspan') ?: 1));
                $rowspan = max(1, (int) ($cell->getAttribute('rowspan') ?: 1));

                for ($dr = 0; $dr < $rowspan; $dr++) {
                    for ($dc = 0; $dc < $colspan; $dc++) {
                        $isOrigin = $dr === 0 && $dc === 0;

                        $grid[$rowIndex + $dr][$column + $dc] = $isOrigin
                            ? [
                                'node' => $cell,
                                'colspan' => $colspan,
                                'rowspan' => $rowspan,
                                'continue' => false,
                                'skip' => false,
                            ]
                            : [
                                'node' => null,
                                'colspan' => 1,
                                'rowspan' => 1,
                                'continue' => $dc === 0,
                                'skip' => $dc > 0,
                            ];
                    }
                }

                $column += $colspan;
                $columns = max($columns, $column);
            }
        }

        return [$grid, $columns];
    }

    /**
     * @return array<int, \DOMNode>
     */
    private function cells(\DOMNode $row): array
    {
        $cells = [];

        foreach ($row->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            if ($child->nodeName === 'td' || $child->nodeName === 'th') {
                $cells[] = $child;
            }
        }

        return $cells;
    }

    private function renderCellContent(\DOMNode $cellNode, Cell $cell, int $width): void
    {
        $rendered = false;

        foreach ($cellNode->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE && $this->text($child) === '') {
                continue;
            }

            if ($child->nodeType === XML_ELEMENT_NODE && $child->nodeName === 'table') {
                $this->renderTable($child, $cell, $width);
                $rendered = true;

                continue;
            }

            $this->renderNode($child, $cell, $width);
            $rendered = true;
        }

        if (! $rendered) {
            $cell->addText(' ', self::BODY_FONT);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function cellStyle(): array
    {
        return [
            'borderSize' => 6,
            'borderColor' => self::BORDER_COLOR,
            'valign' => VerticalJc::TOP,
        ];
    }

    private function text(\DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? '');
    }

    private function styleValue(\DOMElement $element, string $property): ?string
    {
        $style = $element->getAttribute('style');

        if ($style === '') {
            return null;
        }

        foreach (explode(';', $style) as $declaration) {
            [$name, $value] = array_pad(explode(':', $declaration, 2), 2, '');

            if (trim($name) === $property) {
                return trim($value);
            }
        }

        return null;
    }

    private function normaliseColour(string $value): string
    {
        $value = strtolower(trim($value));

        if (preg_match('/^#?([0-9a-f]{6})$/', $value, $matches)) {
            return strtoupper($matches[1]);
        }

        if (preg_match('/^#?([0-9a-f]{3})$/', $value, $matches)) {
            $hex = $matches[1];

            return strtoupper($hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]);
        }

        return '000000';
    }
}
