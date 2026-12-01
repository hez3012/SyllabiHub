<?php

namespace App\Support\Documents;

use PhpOffice\PhpWord\IOFactory;

/**
 * Converts a stored DOCX template into editable HTML for a faculty workspace.
 *
 * This is a best-effort conversion: text, headings, lists and table structure
 * survive; colours and exact spacing do not.
 */
final class DocxToHtml
{
    public function convert(string $path): string
    {
        $document = IOFactory::load($path);

        $htmlPath = tempnam(sys_get_temp_dir(), 'syllabus-html-');

        if ($htmlPath === false) {
            throw new \RuntimeException('Could not create a temporary file for the conversion.');
        }

        try {
            IOFactory::createWriter($document, 'HTML')->save($htmlPath);

            $html = (string) file_get_contents($htmlPath);
        } finally {
            if (is_file($htmlPath)) {
                unlink($htmlPath);
            }
        }

        return $this->body($html);
    }

    private function body(string $html): string
    {
        if (preg_match('/<body[^>]*>(.*)<\/body>/is', $html, $matches) === 1) {
            $html = $matches[1];
        }

        // Strip anything the editor cannot use.
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html) ?? $html;
        $html = preg_replace('/<meta\b[^>]*>/is', '', $html) ?? $html;

        return trim($html);
    }
}
