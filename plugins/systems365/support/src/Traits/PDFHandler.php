<?php

namespace Systems365\Support\Traits;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Support\SupportServiceProvider;

trait PDFHandler
{
    /**
     * Generate a PDF from HTML content.
     *
     * @param  string  $html  HTML content to convert to PDF.
     * @param  string  $orientation  'portrait' (documents) or 'landscape' (reports, plan #9 R-2).
     * @return Pdf Returns the generated PDF instance.
     */
    protected function generatePDF(string $html, string $orientation = 'portrait')
    {
        $html = mb_convert_encoding($html, 'UTF-8', 'UTF-8');

        if (SupportServiceProvider::isRtl()) {
            $html = prepare_rtl_html($html);
        }

        return Pdf::loadHTML($html)
            ->setPaper('A4', $orientation === 'landscape' ? 'landscape' : 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);
    }

    /**
     * Save the generated PDF to storage and return its path.
     *
     * @param  string  $html  HTML content to convert to PDF.
     * @param  string|null  $fileName  Optional filename (without extension).
     * @return string Returns the file path relative to the storage disk.
     */
    protected function savePDF(string $html, ?string $fileName = null): string
    {
        $fileName = $fileName ? Str::slug($fileName).'.pdf' : Str::uuid().'.pdf';
        $filePath = "pdfs/{$fileName}";

        $pdf = $this->generatePDF($html);
        Storage::disk('public')->put($filePath, $pdf->output());

        return $filePath;
    }

    /**
     * Generate and return a downloadable PDF response.
     *
     * A streamed download, not dompdf's own Response: a Filament action hands
     * its return value to Livewire, which JSON-encodes a plain Response body,
     * and raw PDF bytes fail as "Malformed UTF-8 characters" (Sentry
     * DEKAERP-H, again on 2026-11-23 when v1.16.9's Print used ->download()).
     * Livewire turns a StreamedResponse into a browser download.
     *
     * @param  string  $html  HTML content to convert to PDF.
     * @param  string|null  $fileName  Optional filename (without extension).
     * @param  string  $orientation  'portrait' or 'landscape' (reports, plan #9 R-2).
     */
    protected function downloadPDF(string $html, ?string $fileName = null, string $orientation = 'portrait'): StreamedResponse
    {
        $fileName = $fileName ? Str::slug($fileName).'.pdf' : 'document-'.date('Y-m-d').'.pdf';

        $output = $this->generatePDF($html, $orientation)->output();

        return response()->streamDownload(function () use ($output): void {
            echo $output;
        }, $fileName, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Generate a PDF, save it, and return both the file path and download response.
     *
     * @param  string  $html  HTML content to convert to PDF.
     * @param  string|null  $fileName  Optional filename (without extension).
     * @return array Returns an array with the file path and download response.
     */
    protected function saveAndDownloadPDF(string $html, ?string $fileName = null): array
    {
        $filePath = $this->savePDF($html, $fileName);
        $downloadResponse = $this->downloadPDF($html, $fileName);

        return ['path' => $filePath, 'download' => $downloadResponse];
    }
}
