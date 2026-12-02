@php
    $studentName = $certificate->student_display_name ?: $certificate->student->name;
    $courseName = $certificate->program_display_name ?: $certificate->program->title;
    $studentSize = mb_strlen($studentName) > 65 ? 22 : 32;
    $courseSize = mb_strlen($courseName) > 120 ? 16 : (mb_strlen($courseName) > 65 ? 20 : 25);
    $longFields = (int) (mb_strlen($studentName) > 65) + (int) (mb_strlen($courseName) > 65);
    $verticalPadding = [30, 22, 14][$longFields];
@endphp
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">
<style>
body{color:#0E0A2E;text-align:center;font-size:15pt;line-height:1.45}
.frame{border:2.2mm double #6C63FF;padding:{{ $verticalPadding }}mm 10mm;background-color:#fafaff}
.academy{color:#554AE8;font-size:18pt;margin:0 0 3mm;font-weight:bold}
h1{font-size:28pt;font-weight:bold;margin:0 0 4mm;color:#0E0A2E}
.intro{font-size:15pt;margin:2mm 0}.student{font-size:{{ $studentSize }}pt;font-weight:bold;margin:3mm 0;color:#0E0A2E}
.course{font-size:{{ $courseSize }}pt;font-weight:bold;color:#554AE8;margin:4mm 0}
.details{font-size:11pt;margin:3mm 0;white-space:pre-wrap}.rule{border-top:.3mm solid #c5c0f5;margin-top:5mm}
.footer{width:100%;font-size:10pt;margin-top:4mm}.code{font-size:8pt;direction:ltr}a{color:#554AE8;text-decoration:none}
</style></head><body><div class="frame">
<p class="academy">Sharpefy Learning Academy · أكاديمية شاربفاي</p>
@if($preview ?? false)<p style="color:#554AE8;font-size:11pt">نموذج توضيحي للقالب - ليست شهادة صادرة لطالب</p>@endif
<h1>{{ __('certificates.'.$certificate->kind, [], 'ar') }}</h1>
<p class="intro">تشهد أكاديمية شاربفاي بأن</p>
<p class="student">{{ $studentName }}</p>
<p class="intro">{{ $certificate->kind === 'completion' ? 'أكمل متطلبات الدورة' : 'حصل على هذه الوثيقة عن الدورة' }}</p>
<p class="course">{{ $courseName }}</p>
@if($certificate->details)<p class="details">{{ $certificate->details }}</p>@endif
<p class="intro" style="font-size:11pt">أصدرتها إدارة أكاديمية شاربفاي وفقًا لبيانات الطالب والدورة المعتمدة.</p>
<div class="rule"></div>
<table class="footer"><tr><td style="width:38%;text-align:right">تاريخ الإصدار: {{ $certificate->issued_at->format('Y-m-d') }}</td><td style="width:24%;text-align:center">@if($preview ?? false)معاينة القالب@else<a href="{{ url('/verify/'.$certificate->code) }}">التحقق من صحة الشهادة</a>@endif</td><td style="width:38%;text-align:left">رقم الشهادة<br><span class="code">{{ $certificate->code }}</span></td></tr></table>
</div></body></html>
