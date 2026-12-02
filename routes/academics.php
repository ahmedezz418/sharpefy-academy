<?php

use App\Http\Controllers\{AcademicController, AcademicOperationsController, AcademicScheduleController, LearningPathController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','approved'])->group(function(){
    Route::get('/academics',[AcademicController::class,'index']);
    Route::get('/academics/enrollments/{enrollment}',[AcademicController::class,'show']);
    foreach(['skill','observe','plan','report','intervene'] as $action) Route::post('/academics/enrollments/{enrollment}/'.$action,[AcademicController::class,$action])->middleware('throttle:40,1');
    Route::post('/academics/reports/{report}/approve',[AcademicController::class,'approve']);
    Route::get('/academics/reports/{report}/pdf',function(\Illuminate\Http\Request $r,\App\Models\AcademicReport $report,\App\Services\AcademicAccess $access,\App\Services\AcademicReportPdf $pdf){
        abort_unless($access->read($r->user(),$report->enrollment) && $report->approved_at,403);
        return response($pdf->render($report))->withHeaders(['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="afiidah-monthly-report-'.$report->id.'.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    });
    Route::post('/academics/interventions/{intervention}',[AcademicController::class,'intervention']);
    Route::get('/academics/paths/{program}',[LearningPathController::class,'show']);
    Route::put('/academics/paths/{program}/lessons/{lesson}',[LearningPathController::class,'save']);
    Route::post('/academics/paths/{program}/lessons/{lesson}/override',[LearningPathController::class,'override']);
    Route::post('/academics/paths/{program}/lessons/{lesson}/exam',[LearningPathController::class,'linkExam']);
    Route::get('/academic-schedule',[AcademicScheduleController::class,'index']);
    Route::put('/academic-schedule/availability',[AcademicScheduleController::class,'availability']);
    Route::post('/academic-schedule/{session}/staffing',[AcademicScheduleController::class,'staffing']);
    Route::post('/academic-schedule/{session}/actual',[AcademicScheduleController::class,'actual']);
    Route::post('/academic-schedule/{session}/makeup',[AcademicScheduleController::class,'requestMakeup']);
    Route::post('/academic-schedule/makeup/{makeup}/decision',[AcademicScheduleController::class,'decide']);
    Route::post('/academic-schedule/makeup/{makeup}/replacement',[AcademicScheduleController::class,'createReplacement']);
    Route::get('/academic-operations',[AcademicOperationsController::class,'index']);
    Route::put('/academic-operations/settings',[AcademicOperationsController::class,'settings']);
    Route::post('/academic-operations/scan',[AcademicOperationsController::class,'scan'])->middleware('throttle:2,1');
    Route::post('/academic-operations/sessions/{session}/observation',[AcademicOperationsController::class,'observe']);
    Route::post('/academic-operations/rates',[AcademicOperationsController::class,'rate']);
    Route::get('/academic-certificates',[AcademicOperationsController::class,'certificates']);
    Route::put('/academic-certificates/{program}/criteria',[AcademicOperationsController::class,'criteria']);
    Route::get('/academic-providers',[AcademicOperationsController::class,'providers']);
});
