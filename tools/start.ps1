. "$PSScriptRoot/runtime.ps1"
if (-not (Test-Path -LiteralPath 'vendor/autoload.php')) { throw 'Ejecuta instalar_dependencias.bat primero.' }
if (-not (Test-Path -LiteralPath '.env')) { throw 'Falta .env. Ejecuta instalar_dependencias.bat.' }
if ((Test-Path -LiteralPath 'package.json') -and -not (Test-Path -LiteralPath 'public/build/manifest.json')) {
    $npmCommand = Get-Command npm -ErrorAction SilentlyContinue
    if (-not $npmCommand) { throw 'Falta public/build/manifest.json. Ejecuta npm run build o descarga los assets compilados.' }
    & $npmCommand.Source run build
    if ($LASTEXITCODE -ne 0) { throw 'Fallo la compilacion de assets (npm run build).' }
}
Invoke-ProjectPhp artisan migrate:status
Write-Host 'Sistema en http://127.0.0.1:8002  Ctrl+C para detener.' -ForegroundColor Green
Invoke-ProjectPhp artisan serve --host=127.0.0.1 --port=8002 --no-reload
