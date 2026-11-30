<?php

namespace Tests\Unit;

use App\Support\Dev\FileSizeAudit;
use PHPUnit\Framework\TestCase;

/**
 * Regla de modularidad (skill ssmf-modularity-and-standards): ningún archivo de código pasa del tope.
 * Si falla: divide el archivo (un archivo = una responsabilidad). No subas el límite.
 */
class FileSizeLimitTest extends TestCase
{
    public function test_no_code_file_exceeds_the_hard_limit(): void
    {
        $sizes = FileSizeAudit::scan(dirname(__DIR__, 2));
        $offenders = FileSizeAudit::above($sizes, FileSizeAudit::HARD_LIMIT);

        $this->assertNotEmpty($sizes, 'La auditoría no encontró archivos: revisa las rutas de FileSizeAudit.');
        $this->assertSame([], $offenders, 'Archivos sobre '.FileSizeAudit::HARD_LIMIT.' líneas: '.json_encode($offenders));
    }

    public function test_audit_flags_files_above_a_limit(): void
    {
        $sizes = ['a.php' => 10, 'b.php' => 600, 'c.php' => 2500];

        $this->assertSame(['b.php' => 600, 'c.php' => 2500], FileSizeAudit::above($sizes, FileSizeAudit::SOFT_LIMIT));
        $this->assertSame(['c.php' => 2500], FileSizeAudit::above($sizes, FileSizeAudit::HARD_LIMIT));
    }
}
