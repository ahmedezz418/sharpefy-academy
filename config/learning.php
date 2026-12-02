<?php

return [
    'file_max_kb' => (int) env('LEARNING_FILE_MAX_KB', 10240),
    'video_max_kb' => (int) env('LEARNING_VIDEO_MAX_KB', 51200),
    'audio_max_seconds' => (int) env('LEARNING_AUDIO_MAX_SECONDS', 120),
];
