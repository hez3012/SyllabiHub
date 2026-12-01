<?php

namespace App\Http\Controllers\Poc;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

        $data = $request->validate([
            'html' => ['required', 'string', 'max:4000000'],
            'title' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $phpWord = new PhpWord;

            // Approved typography (DEC-161).
            $phpWord->setDefaultFontName('Verdana');
            $phpWord->setDefaultFontSize(11);

            $phpWord->getSettings()->setUpdateFields(true);

            // PUP syllabus paper: 13 x 8.5 inches, landscape.
            $section = $phpWord->addSection([
                'orientation' => 'landscape',
                'pageSizeW' => Converter::inchToTwip(13),
                'pageSizeH' => Converter::inchToTwip(8.5),
                'marginLeft' => Converter::inchToTwip(0.6),
                'marginRight' => Converter::inchToTwip(0.6),
                'marginTop' => Converter::inchToTwip(0.9),
                'marginBottom' => Converter::inchToTwip(0.9),
            ]);

            // Fixed header (Calibri 14) and footer (Arial 8) — DEC-157.
            $section->addHeader()->addText('PUP-TAGUIG · COURSE SYLLABUS', [
                'name' => 'Calibri',
                'size' => 14,
                'bold' => true,
            ]);

            $section->addFooter()->addPreserveText(
                'Page {PAGE} of {NUMPAGES}',
                ['name' => 'Arial', 'size' => 8],
                ['alignment' => 'right'],
            );

            Html::addHtml($section, $data['html'], false, false);

            $path = tempnam(sys_get_temp_dir(), 'umo-poc-').'.docx';
            IOFactory::createWriter($phpWord, 'Word2007')->save($path);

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
}
