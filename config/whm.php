<?php

return [
    'timeout_seconds' => (int) env('WHM_TIMEOUT_SECONDS', 30),
    'connect_timeout_seconds' => (int) env('WHM_CONNECT_TIMEOUT_SECONDS', 10),
];

