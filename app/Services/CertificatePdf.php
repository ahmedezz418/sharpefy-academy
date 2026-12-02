<?php

namespace App\Services;

use App\Models\Certificate;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class CertificatePdf
{
    public function render(Certificate $certificate, bool $preview = false): string
    {
        $certificate->loadMissing(['student', 'program']);
        $temp = storage_path('framework/cache/certificate-pdf');
        File::ensureDirectoryExists($temp, 0700);
        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4-L', 'tempDir' => $temp,
            'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 10, 'margin_bottom' => 10,
            'autoScriptToLang' => true, 'autoLangToFont' => true]);
        $pdf->SetDirectionality('rtl');
        $pdf->SetTitle(__('certificates.'.$certificate->kind));
        $pdf->SetAuthor('Sharpefy Academy');
        $pdf->WriteHTML(view('certificates.pdf', compact('certificate', 'preview'))->render());
        return $pdf->Output('', Destination::STRING_RETURN);
    }

    public function store(Certificate $certificate): string
    {
        $path = 'issued/'.$certificate->code.'.pdf';
        Storage::disk('certificates')->put($path, $this->render($certificate));
        $certificate->update(['pdf_path' => $path]);
        return $path;
    }
}
