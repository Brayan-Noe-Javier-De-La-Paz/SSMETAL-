<?php

/**
 * Lista los archivos de código más grandes y marca los que pasan los límites de modularidad.
 *
 *   . .\tools\runtime.ps1; Invoke-ProjectPhp tools/file-sizes.php [cuántos]
 *
 * Sale con código 1 solo si algún archivo supera el tope absoluto.
 */

use App\Support\Dev\FileSizeAudit;

require __DIR__.'/../vendor/autoload.php';

$top = (int) ($_SERVER['argv'][1] ?? 15);
$sizes = FileSizeAudit::scan(dirname(__DIR__));

echo 'Archivos más grandes (aviso > '.FileSizeAudit::SOFT_LIMIT.', tope '.FileSizeAudit::HARD_LIMIT."):\n";
foreach (array_slice($sizes, 0, $top, true) as $file => $lines) {
    $mark = $lines > FileSizeAudit::HARD_LIMIT ? 'ERROR' : ($lines > FileSizeAudit::SOFT_LIMIT ? 'DIVIDIR' : 'ok');
    printf("%6d  %-8s %s\n", $lines, $mark, $file);
}

exit(FileSizeAudit::above($sizes, FileSizeAudit::HARD_LIMIT) === [] ? 0 : 1);
