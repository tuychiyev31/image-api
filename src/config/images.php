<?php

return [
    'max_size_kb' => (int) env('IMAGE_MAX_SIZE_KB', 5120), // 5MB default
    'quality' => (int) env('IMAGE_QUALITY', 80),
    'convert_to_webp' => (bool) env('IMAGE_CONVERT_TO_WEBP', true),
];
