<?php

namespace Tests\Feature;

use App\Support\Ui\Icons;
use Barryvdh\DomPDF\Facade\Pdf;
use Doctrine\DBAL\DriverManager;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Blade;
use Laravel\Sanctum\Sanctum;
use Livewire\Component;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class StackSmokeTest extends TestCase
{
    public function test_livewire_4_renders_and_handles_actions(): void
    {
        Livewire::test(new class extends Component
        {
            public int $count = 1;

            public function increment(): void
            {
                $this->count++;
            }

            public function render(): string
            {
                return '<div><span>Conteo: {{ $count }}</span></div>';
            }
        })
            ->assertSee('Conteo: 1')
            ->call('increment')
            ->assertSet('count', 2)
            ->assertSee('Conteo: 2');
    }

    public function test_vite_manifest_contains_app_css_and_js(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);
    }

    public function test_dompdf_generates_a_valid_pdf_document(): void
    {
        $pdf = Pdf::loadHTML('<p>SSMF</p>')->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_openspout_writes_and_reads_xlsx(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ssmf_smoke_').'.xlsx';

        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(['Pedido', 'Kg']));
            $writer->addRow(Row::fromValues(['SSMF-PF-2026-00001', 1500]));
            $writer->close();

            $reader = new Reader;
            $reader->open($path);
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
            }
            $reader->close();

            $this->assertSame([['Pedido', 'Kg'], ['SSMF-PF-2026-00001', 1500]], $rows);
        } finally {
            @unlink($path);
        }
    }

    public function test_blade_lucide_icons_are_available_and_rendered_in_buttons(): void
    {
        $this->assertTrue(Icons::available());

        $html = Blade::render('<x-ui.btn href="/ots/nueva" icon="action.add">Alta</x-ui.btn>');
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('data-icon="action.add"', $html);
    }

    public function test_optional_backend_and_frontend_packages_match_stack(): void
    {
        $this->assertTrue(class_exists(Sanctum::class));
        $this->assertTrue(class_exists(DriverManager::class));
        $this->assertTrue(class_exists(HttpClient::class));

        $pkg = json_decode((string) file_get_contents(base_path('package.json')), true, 512, JSON_THROW_ON_ERROR);
        $deps = array_merge($pkg['dependencies'] ?? [], $pkg['devDependencies'] ?? []);

        foreach (['sweetalert2', 'axios', 'jspdf', 'html2canvas', 'xlsx', 'prettier'] as $required) {
            $this->assertArrayHasKey($required, $deps);
        }
        $this->assertArrayNotHasKey('html5-qrcode', $deps);
        $this->assertArrayNotHasKey('bootstrap', $deps);
    }
}
