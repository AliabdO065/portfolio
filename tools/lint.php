<?php

$root = dirname(__DIR__);
$total = 0;
foreach (['app', 'bootstrap', 'config', 'database', 'routes', 'tests'] as $folder) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR)) {
            continue;
        }passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname()), $code);
        if ($code) {
            exit($code);
        }$total++;
    }
}
echo "PHP syntax checked: $total files\n";
