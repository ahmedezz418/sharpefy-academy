<?php

namespace App\Services;

use App\Models\AcademicReport;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;

class AcademicReportPdf
{
    public function render(AcademicReport $report, bool $preview = false): string
    {
        $temp=storage_path('framework/cache/academic-report-pdf');File::ensureDirectoryExists($temp,0700);
        $pdf=new Mpdf(['mode'=>'utf-8','format'=>'A4','tempDir'=>$temp,'autoScriptToLang'=>true,'autoLangToFont'=>true,
            'margin_left'=>15,'margin_right'=>15,'margin_top'=>16,'margin_bottom'=>18]);
        $pdf->SetDirectionality('rtl');$pdf->SetTitle(__('academics.monthly_report'));$pdf->SetAuthor('Afiidah');
        $pdf->SetHTMLFooter('<div dir="ltr" style="text-align:center;font-size:9pt">{PAGENO} / {nbpg}</div>');
        $pdf->WriteHTML(view('academics.report',compact('report','preview'))->render());
        return $pdf->Output('',\Mpdf\Output\Destination::STRING_RETURN);
    }
}
