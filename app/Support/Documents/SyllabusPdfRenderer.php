<?php

namespace App\Support\Documents;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Renders syllabus HTML into a PDF that matches the DOCX layout: 13 x 8.5 inch
 * landscape, Calibri 14 header, Arial 8 footer with real page numbers.
 */
final class SyllabusPdfRenderer
{
    private const PAGE_WIDTH_INCH = 13.0;

    private const PAGE_HEIGHT_INCH = 8.5;

    private const MM_PER_INCH = 25.4;

    public function render(string $html, string $header): string
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [
                self::PAGE_HEIGHT_INCH * self::MM_PER_INCH,
                self::PAGE_WIDTH_INCH * self::MM_PER_INCH,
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
            .$html
        );

        $path = tempnam(sys_get_temp_dir(), 'syllabus-pdf-').'.pdf';
        $mpdf->Output($path, Destination::FILE);

        return $path;
    }
}
