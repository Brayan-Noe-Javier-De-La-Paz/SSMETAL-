. "$PSScriptRoot/runtime.ps1"
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
$composerCommand = Get-Command composer -ErrorAction SilentlyContinue
if (-not $composerCommand) { throw 'Instala Composer antes de continuar.' }
& $composerCommand.Source install --prefer-dist --no-interaction --optimize-autoloader
if ($LASTEXITCODE -ne 0) { throw 'Fallo Composer.' }
if (Test-Path -LiteralPath 'package.json') {
    $npmCommand = Get-Command npm -ErrorAction SilentlyContinue
    if ($npmCommand) {
        if (Test-Path -LiteralPath 'package-lock.json') {
            & $npmCommand.Source ci
        } else {
            & $npmCommand.Source install
        }
        if ($LASTEXITCODE -ne 0) { throw 'Fallo la instalacion de paquetes npm.' }
        & $npmCommand.Source run build
        if ($LASTEXITCODE -ne 0) { throw 'Fallo la compilacion de assets (npm run build).' }
    } elseif (-not (Test-Path -LiteralPath 'public/build/manifest.json')) {
        throw 'Faltan los assets compilados (public/build/manifest.json) y no se encontro npm.'
    }
}
$envText = Get-Content -LiteralPath '.env' -Raw
if ($envText -match '(?m)^APP_KEY=\s*$') { Invoke-ProjectPhp artisan key:generate --force }
Invoke-ProjectPhp tools/setup-database.php
Invoke-ProjectPhp artisan migrate --force
Invoke-ProjectPhp artisan db:seed --force
Invoke-ProjectPhp artisan foundry:import-backlog
Invoke-ProjectPhp tools/bootstrap-admin.php
Invoke-ProjectPhp artisan view:cache
Write-Host 'Instalacion terminada. Ejecuta iniciar_sistema.bat. MySQL debe permanecer iniciado.' -ForegroundColor Green
