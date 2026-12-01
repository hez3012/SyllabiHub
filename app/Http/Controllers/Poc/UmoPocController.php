<?php

namespace App\Http\Controllers\Poc;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Shared\Html;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Umo editor proof of concept (Stage 5B.0, DEC-095).
 *
 * Local-only, authenticated, and intentionally isolated from the application
 * shell. It exists to measure import/edit/export fidelity before any real
 * authoring module is built.
 */
final class UmoPocController extends Controller
{
    private const PAPER_WIDTH_INCH = 13;

    private const PAPER_HEIGHT_INCH = 8.5;

    private const MM_PER_INCH = 25.4;

    public function page(Request $request): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        return view('poc.umo', [
            'csrfToken' => csrf_token(),
        ]);
    }

    public function docx(Request $request): BinaryFileResponse|JsonResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $data = $this->validatedHtml($request);
        $header = ($data['header'] ?? null) ?: 'PUP-TAGUIG - COURSE SYLLABUS';

        try {
            $phpWord = new PhpWord;

            $phpWord->setDefaultFontName('Verdana');
            $phpWord->setDefaultFontSize(11);
            $phpWord->getSettings()->setUpdateFields(true);

            $section = $phpWord->addSection([
                'orientation' => 'landscape',
                'pageSizeW' => Converter::inchToTwip(self::PAPER_WIDTH_INCH),
                'pageSizeH' => Converter::inchToTwip(self::PAPER_HEIGHT_INCH),
                'marginLeft' => Converter::inchToTwip(0.6),
                'marginRight' => Converter::inchToTwip(0.6),
                'marginTop' => Converter::inchToTwip(1.0),
                'marginBottom' => Converter::inchToTwip(0.9),
            ]);

            $section->addHeader()->addText($header, [
                'name' => 'Calibri',
                'size' => 14,
                'bold' => true,
            ]);

            $section->addFooter()->addPreserveText(
                'Page {PAGE} of {NUMPAGES}',
                ['name' => 'Arial', 'size' => 8],
                ['alignment' => 'right'],
            );

            Html::addHtml($section, $this->cleanHtml($data['html']), false, false);

            $path = tempnam(sys_get_temp_dir(), 'umo-poc-').'.docx';
            IOFactory::createWriter($phpWord, 'Word2007')->save($path);

            $this->normalizeDocumentXml($path);

            return response()
                ->download($path, 'umo-export.docx', [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'X-Content-Type-Options' => 'nosniff',
                ])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            return response()->json([
                'error' => 'docx_generation_failed',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function pdf(Request $request): BinaryFileResponse|JsonResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $data = $this->validatedHtml($request);
        $header = ($data['header'] ?? null) ?: 'PUP-TAGUIG - COURSE SYLLABUS';

        try {
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => [
                    self::PAPER_HEIGHT_INCH * self::MM_PER_INCH,
                    self::PAPER_WIDTH_INCH * self::MM_PER_INCH,
                ],
                'orientation' => 'L',
                'margin_top' => 26,
                'margin_bottom' => 20,
                'margin_left' => 12,
                'margin_right' => 12,
                'default_font' => 'verdana',
                'default_font_size' => 11,
            ]);

            $mpdf->SetHTMLHeader(
                '<div style="font-family: calibri, sans-serif; font-size: 14pt; font-weight: bold;'
                .' border-bottom: 0.5pt solid #999; padding-bottom: 3mm;">'
                .htmlspecialchars($header, ENT_QUOTES).'</div>'
            );

            $mpdf->SetHTMLFooter(
                '<div style="font-family: arial, sans-serif; font-size: 8pt; color: #333;'
                .' border-top: 0.5pt solid #999; padding-top: 2mm; text-align: right;">'
                .'Page {PAGENO} of {nbpg}</div>'
            );

            $mpdf->WriteHTML(
                '<style>body{font-family:verdana,sans-serif;font-size:11pt;}'
                .'table{border-collapse:collapse;width:100%;}'
                .'td,th{border:0.5pt solid #666;padding:2mm;vertical-align:top;font-size:10pt;}</style>'
                .$this->cleanHtml($data['html'])
            );

            $path = tempnam(sys_get_temp_dir(), 'umo-poc-').'.pdf';
            $mpdf->Output($path, Destination::FILE);

            return response()
                ->download($path, 'umo-export.pdf', [
                    'Content-Type' => 'application/pdf',
                    'X-Content-Type-Options' => 'nosniff',
                ])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            return response()->json([
                'error' => 'pdf_generation_failed',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * @return array{html: string, title: string|null, header: string|null}
     */
    private function validatedHtml(Request $request): array
    {
        return $request->validate([
            'html' => ['required', 'string', 'max:4000000'],
            'title' => ['nullable', 'string', 'max:200'],
            'header' => ['nullable', 'string', 'max:200'],
        ]);
    }

    /**
     * Move `w:tblPr` before `w:tblGrid` so the package follows the OOXML
     * sequence. PHPWord's HTML parser emits them the other way round, which
     * makes Microsoft Word refuse to open the file.
     */
    private function normalizeDocumentXml(string $path): void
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

        foreach ($xpath->query('//w:tbl') as $table) {
            $properties = null;
            $grid = null;
            $propertiesIndex = null;
            $gridIndex = null;

            foreach ($table->childNodes as $index => $child) {
                if ($child->nodeName === 'w:tblPr') {
                    $properties = $child;
                    $propertiesIndex = $index;
                }

                if ($child->nodeName === 'w:tblGrid') {
                    $grid = $child;
                    $gridIndex = $index;
                }
            }

            if ($properties === null || $grid === null || $propertiesIndex < $gridIndex) {
                continue;
            }

            $table->removeChild($properties);
            $table->insertBefore($properties, $grid);
        }

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
    }

    /**
     * Normalise editor HTML into well-formed markup.
     *
     * Umo emits HTML5 constructs such as unclosed <br> and custom attributes
     * that PHPWord's XML parser rejects. Parsing leniently and re-serialising as
     * XML fixes the "tag mismatch" failures.
     */
    private function cleanHtml(string $html): string
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML(
                '<?xml encoding="UTF-8"><div id="umo-poc-root">'.$html.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            $root = $dom->getElementById('umo-poc-root');

            if ($root === null) {
                return $html;
            }

            $clean = '';

            foreach ($root->childNodes as $child) {
                $clean .= $dom->saveXML($child);
            }

            return $clean !== '' ? $clean : $html;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
