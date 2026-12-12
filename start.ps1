param([int]$Port=8000,[string]$Php='D:\xampp\php\php.exe')
$ErrorActionPreference='Stop'
Set-Location -LiteralPath $PSScriptRoot
if(-not(Test-Path -LiteralPath $Php)){throw 'PHP 8.2+ is required.'}
& $Php artisan serve --host=127.0.0.1 --port=$Port
