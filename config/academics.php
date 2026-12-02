<?php

return ['absence_threshold' => (int) env('ACADEMIC_ABSENCE_THRESHOLD', 3),
    'overdue_threshold' => (int) env('ACADEMIC_OVERDUE_THRESHOLD', 3),
    'decline_threshold' => (int) env('ACADEMIC_DECLINE_THRESHOLD', 2),
    'alert_window_days' => (int) env('ACADEMIC_ALERT_WINDOW_DAYS', 30)];
