$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
Set-Location -LiteralPath $projectRoot
# Busca el primer PHP >= 8.4.1 entre todos los php.exe del PATH y rutas comunes.
$phpCandidates = @()
$phpCandidates += @(Get-Command php -All -ErrorAction SilentlyContinue | ForEach-Object { $_.Source })
$phpCandidates += 'C:\php84\php.exe', 'C:\php85\php.exe', 'C:\xampp\php\php.exe'
$phpExecutable = $null
$phpFirstFound = $null
foreach ($candidate in ($phpCandidates | Where-Object { $_ -and (Test-Path -LiteralPath $_) } | Select-Object -Unique)) {
    if (-not $phpFirstFound) { $phpFirstFound = $candidate }
    $candidateId = & $candidate -r 'echo PHP_VERSION_ID;' 2>$null
    if ($candidateId -and [int]$candidateId -ge 80401) { $phpExecutable = $candidate; break }
}
if (-not $phpExecutable) {
    if (-not $phpFirstFound) { throw 'PHP 8.4+ no encontrado en PATH.' }
    $phpExecutable = $phpFirstFound
}
$env:Path = (Split-Path $phpExecutable -Parent) + ';' + $env:Path
$runtimeInfo = (& $phpExecutable tools/runtime-info.php) | ConvertFrom-Json
if ($LASTEXITCODE -ne 0) { throw 'No fue posible ejecutar PHP.' }
# Requisitos de composer.json: PHP 8.4.1+ (composer.lock usa Symfony 8) y extensiones que exige Laravel.
if ($runtimeInfo.version_id -lt 80401) {
    throw "Se requiere PHP 8.4.1 o superior (composer.lock usa Symfony 8). PHP encontrado: $($runtimeInfo.version) en $phpExecutable. Instala PHP 8.4+ y colocalo primero en el PATH."
}
$requiredExtensions = 'ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pcre','pdo','session','tokenizer','xml'
$missingExtensions = $requiredExtensions | Where-Object { $runtimeInfo.extensions -notcontains $_ }
if ($missingExtensions) { throw "Faltan extensiones de PHP: $($missingExtensions -join ', '). Habilitalas en php.ini." }
$extensionDir = $runtimeInfo.extension_dir
if (-not [IO.Path]::IsPathRooted($extensionDir)) { $extensionDir = Join-Path (Split-Path $phpExecutable -Parent) $extensionDir }
$extraIniLines = @()
if ($runtimeInfo.drivers -notcontains 'mysql') {
    $mysqlExtension = Join-Path $extensionDir 'php_pdo_mysql.dll'
    if (-not (Test-Path -LiteralPath $mysqlExtension)) { throw 'Falta la extension pdo_mysql de PHP.' }
    $extraIniLines += 'extension="' + $mysqlExtension.Replace('\', '/') + '"'
}
if ($runtimeInfo.drivers -notcontains 'pgsql') {
    $pdoPgsqlExtension = Join-Path $extensionDir 'php_pdo_pgsql.dll'
    if (Test-Path -LiteralPath $pdoPgsqlExtension) {
        $extraIniLines += 'extension="' + $pdoPgsqlExtension.Replace('\', '/') + '"'
    }
}
if ($runtimeInfo.extensions -notcontains 'pgsql') {
    $pgsqlExtension = Join-Path $extensionDir 'php_pgsql.dll'
    if (Test-Path -LiteralPath $pgsqlExtension) {
        $extraIniLines += 'extension="' + $pgsqlExtension.Replace('\', '/') + '"'
    }
}
if ($extraIniLines.Count -gt 0) {
    $pgBin = Get-ChildItem 'C:\Program Files\PostgreSQL\*\bin' -Directory -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1 -ExpandProperty FullName
    if ($pgBin -and ($env:Path -notlike "*$pgBin*")) { $env:Path = $pgBin + ';' + $env:Path }
    $localIni = Join-Path $projectRoot 'storage/app/php-conf'
    New-Item -ItemType Directory -Force -Path $localIni | Out-Null
    Remove-Item (Join-Path $localIni 'mysql.ini') -Force -ErrorAction SilentlyContinue
    [IO.File]::WriteAllLines((Join-Path $localIni 'db-drivers.ini'), $extraIniLines, [Text.UTF8Encoding]::new($false))
    $env:PHP_INI_SCAN_DIR = $localIni
}
function Invoke-ProjectPhp {
    & $phpExecutable -d upload_max_filesize=25M -d post_max_size=30M @args
    if ($LASTEXITCODE -ne 0) { throw "PHP termino con codigo $LASTEXITCODE." }
}

