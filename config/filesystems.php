<?php

return ['default' => env('FILESYSTEM_DISK', 'local'), 'disks' => [
    'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => true],
    'uploads' => ['driver' => 'local', 'root' => public_path('uploads'), 'url' => rtrim(env('APP_URL', 'http://127.0.0.1:8000'), '/').'/uploads', 'visibility' => 'public', 'throw' => true],
], 'links' => []];
