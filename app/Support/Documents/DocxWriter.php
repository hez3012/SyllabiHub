<?php

namespace App\Support\Documents;

use DOMDocument;
use DOMElement;
use ZipArchive;

/**
 * Minimal OOXML (.docx) writer used by the local SyllabiHub build.
 *
 * PHPWord remains the approved primary DOCX library but is not installed in
 * this offline environment and adding it requires an authorized dependency
 * installation. This writer emits a standards-compliant WordprocessingML
 * package (a ZIP of XML parts) from the sanitized HTML, so the local
 * generate/download workflow is real rather than a mock. See
 * 05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md and the
 * implementation report for the documented limitation.
 */
final class DocxWriter
{
    /**
     * @return array{path:string,size:int,checksum:string,paragraphs:int}
     */
    public static function write(string $html, string $title, string $directory): array
    {
        $paragraphs = self::extractParagraphs($html);

        if ($paragraphs === []) {
            $paragraphs = [['text' => '(empty syllabus)', 'heading' => false]];
        }

        $body = '';

        foreach ($paragraphs as $paragraph) {
            $style = $paragraph['heading']
                ? '<w:pPr><w:pStyle w:val="Heading1"/></w:pPr>'
                : '';

            $text = htmlspecialchars($paragraph['text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $body .= '<w:p>'.$style.'<w:r><w:t xml:space="preserve">'.$text.'</w:t></w:r></w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$body
            .'<w:sectPr><w:pgSz w:w="12240" w:h="15840"/>'
            .'<w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr>'
            .'</w:body></w:document>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'</Relationships>';

        $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            .'xmlns:dc="http://purl.org/dc/elements/1.1/">'
            .'<dc:title>'.htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</dc:title>'
            .'<dc:creator>SyllabiHub</dc:creator>'
            .'</cp:coreProperties>';

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException('DOCX storage directory is not writable.');
        }

        $path = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.bin2hex(random_bytes(16)).'.docx';

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the DOCX package.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('docProps/core.xml', $core);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        clearstatcache(true, $path);

        return [
            'path' => $path,
            'size' => (int) filesize($path),
            'checksum' => hash_file('sha256', $path) ?: '',
            'paragraphs' => count($paragraphs),
        ];
    }

    /**
     * @return array<int, array{text:string,heading:bool}>
     */
    private static function extractParagraphs(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8"?><div id="docx-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('docx-root');

        if ($root === null) {
            return [];
        }

        $paragraphs = [];

        foreach ($root->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if ($tag === 'table') {
                foreach ($node->getElementsByTagName('tr') as $row) {
                    $cells = [];

                    foreach ($row->childNodes as $cell) {
                        if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                            $cells[] = trim(preg_replace('/\s+/', ' ', $cell->textContent) ?? '');
                        }
                    }

                    if ($cells !== []) {
                        $paragraphs[] = ['text' => implode(' | ', $cells), 'heading' => false];
                    }
                }

                continue;
            }

            if (in_array($tag, ['ul', 'ol'], true)) {
                foreach ($node->getElementsByTagName('li') as $item) {
                    $text = trim(preg_replace('/\s+/', ' ', $item->textContent) ?? '');

                    if ($text !== '') {
                        $paragraphs[] = ['text' => '• '.$text, 'heading' => false];
                    }
                }

                continue;
            }

            $text = trim(preg_replace('/\s+/', ' ', $node->textContent) ?? '');

            if ($text === '') {
                continue;
            }

            $paragraphs[] = [
                'text' => $text,
                'heading' => in_array($tag, ['h1', 'h2', 'h3', 'h4'], true),
            ];
        }

        return $paragraphs;
    }
}
