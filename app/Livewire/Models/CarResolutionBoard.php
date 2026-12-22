<?php

namespace App\Livewire\Models;

use App\Models\CarRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\Engineering\AttachmentService;
use App\Services\Models\ModelWorkflowService;
use App\Services\Reports\CarPdfService;
use App\Support\DbSearch;
use App\Support\Ui\NavBadges;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.glass')]
#[Title('Incidencias CAR y SCAR')]
class CarResolutionBoard extends Component
{
    use WithFileUploads;

    /** @var list<string> */
    public const CORRECTION_TYPES = [
        'Ajuste dimensional',
        'Reparación de acabado',
        'Ángulos de salida',
        'Cajas de corazones',
        'Refabricación parcial',
        'Refabricación total',
    ];

    #[Url(as: 'estado', except: 'abierto')]
    public string $statusFilter = 'abierto';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'car', except: null)]
    public ?int $selectedCarId = null;

    public string $executionOrigin = '';

    public string $externalSupplier = '';

    /** @var list<string> */
    public array $selectedCorrectionTypes = [];

    /** @var list<string> */
    public array $customCorrectionTypes = [];

    public string $newCorrectionType = '';

    #[Locked]
    public string $responsibleName = '';

    public string $correctionDate = '';

    public string $carSolution = '';

    public string $notes = '';

    /** @var array<int, UploadedFile> */
    public array $evidenceFiles = [];

    /** @var UploadedFile|null */
    public mixed $signedCarFile = null;

    public string $signedCarNotes = '';

    public bool $replacingSignedCar = false;

    public ?int $replacingEvidenceId = null;

    /** @var UploadedFile|null */
    public mixed $replacementEvidenceFile = null;

    public function mount(): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        if (!in_array($this->statusFilter, ['abierto', 'atendido', 'cerrado', 'all'], true)) {
            $this->statusFilter = 'abierto';
        }

        $this->responsibleName = (string) $user->nombre;
        $this->correctionDate = today()->toDateString();

        if ($this->selectedCarId !== null) {
            $car = CarRequest::query()->find($this->selectedCarId);
            if ($car && $this->statusFilter !== 'all' && $car->estado !== $this->statusFilter) {
                $this->statusFilter = $car->estado;
            }
            $this->prefillFromCar($car);
        }
    }

    public function toggleCorrectionType(string $type): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $label = trim($type);
        if ($label === '') {
            return;
        }
        if (in_array($label, $this->selectedCorrectionTypes, true)) {
            $this->selectedCorrectionTypes = array_values(array_filter(
                $this->selectedCorrectionTypes,
                static fn (string $t): bool => $t !== $label,
            ));

            return;
        }
        $this->selectedCorrectionTypes[] = $label;
    }

    public function addCustomCorrectionType(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $label = trim($this->newCorrectionType);
        if ($label === '') {
            return;
        }
        if (mb_strlen($label) > 60) {
            $this->addError('newCorrectionType', 'Máximo 60 caracteres por tipo de corrección.');

            return;
        }
        $this->resetErrorBag('newCorrectionType');
        if (! in_array($label, self::CORRECTION_TYPES, true) && ! in_array($label, $this->customCorrectionTypes, true)) {
            $this->customCorrectionTypes[] = $label;
        }
        if (! in_array($label, $this->selectedCorrectionTypes, true)) {
            $this->selectedCorrectionTypes[] = $label;
        }
        $this->newCorrectionType = '';
    }

    public function removeCustomCorrectionType(string $type): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->customCorrectionTypes = array_values(array_filter(
            $this->customCorrectionTypes,
            static fn (string $t): bool => $t !== $type,
        ));
        $this->selectedCorrectionTypes = array_values(array_filter(
            $this->selectedCorrectionTypes,
            static fn (string $t): bool => $t !== $type,
        ));
    }

    public function selectCar(int $carId): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->selectedCarId = $carId;
        $this->reset(['carSolution', 'notes', 'evidenceFiles', 'signedCarFile', 'signedCarNotes', 'replacingEvidenceId', 'replacementEvidenceFile']);
        $this->resetErrorBag();
        $this->prefillFromCar(CarRequest::query()->select(['id', 'proveedor_externo', 'solucion_aplicada'])->find($carId));
    }

    public function startReplaceEvidence(int $attachmentId): void
    {
        abort_unless($this->currentUser()?->canFabricateModel(), 403);
        if ($this->replacingEvidenceId === $attachmentId) {
            $this->reset(['replacingEvidenceId', 'replacementEvidenceFile']);
            $this->resetErrorBag('replacementEvidenceFile');

            return;
        }
        $this->reset(['replacementEvidenceFile']);
        $this->resetErrorBag('replacementEvidenceFile');
        $this->replacingEvidenceId = $attachmentId;
    }

    public function replaceEvidence(AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag('replacementEvidenceFile');

        if ($this->replacingEvidenceId === null || $this->selectedCarId === null) {
            return;
        }

        if (! $this->replacementEvidenceFile instanceof UploadedFile) {
            $this->addError('replacementEvidenceFile', 'Selecciona el archivo de reemplazo (JPG, PNG, WEBP o PDF).');

            return;
        }

        $car = CarRequest::query()->findOrFail($this->selectedCarId);
        $attachment = \App\Models\Attachment::query()
            ->where('id', $this->replacingEvidenceId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', 'evidencia_car')
            ->firstOrFail();

        try {
            $attachments->replace($attachment, $this->replacementEvidenceFile, $user, null, ['evidencia_car']);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['replacingEvidenceId', 'replacementEvidenceFile']);
        $this->dispatch('toast', type: 'success', message: 'Evidencia de reparación reemplazada.');
    }

    public function deleteEvidence(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);

        if ($this->selectedCarId === null) {
            return;
        }

        $car = CarRequest::query()->findOrFail($this->selectedCarId);
        $attachment = \App\Models\Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', 'evidencia_car')
            ->firstOrFail();

        try {
            $attachments->delete($attachment, $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        if ($this->replacingEvidenceId === $attachmentId) {
            $this->reset(['replacingEvidenceId', 'replacementEvidenceFile']);
        }
        $this->dispatch('toast', type: 'info', message: 'Evidencia de reparación eliminada.');
    }

    public function setStatusFilter(string $status): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($status, ['abierto', 'atendido', 'cerrado', 'all'], true)) {
            $this->statusFilter = $status;
            $this->selectedCarId = null;
            $this->reset(['carSolution', 'notes', 'evidenceFiles', 'signedCarFile', 'signedCarNotes']);
            $this->resetErrorBag();
        }
    }

    public function saveCorrectionDraft(CarPdfService $carPdf, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag(['executionOrigin', 'carSolution', 'externalSupplier', 'correctionDate']);

        if ($this->selectedCarId === null) {
            return;
        }

        if (trim($this->correctionDate) === '' || strtotime($this->correctionDate) === false) {
            $this->addError('correctionDate', 'Indica la fecha de corrección (obligatoria para auditoría).');

            return;
        }

        $car = CarRequest::query()->with('order')->findOrFail($this->selectedCarId);
        if ($car->estado !== 'abierto' || ! $car->order) {
            $this->addError('carSolution', 'Esta incidencia ya fue atendida o cerrada.');

            return;
        }

        if (! in_array($this->executionOrigin, ['fabricacion_interna', 'proveedor_externo', 'cliente'], true)) {
            $this->addError('executionOrigin', 'Selecciona cómo se ejecutó la corrección.');

            return;
        }

        $trimmedSolution = trim($this->carSolution);
        if (mb_strlen($trimmedSolution) < 5) {
            $this->addError('carSolution', 'Describe la corrección aplicada (mínimo 5 caracteres) para generar el PDF.');

            return;
        }

        if ($this->executionOrigin === 'proveedor_externo' && trim($this->externalSupplier) === '') {
            $this->addError('externalSupplier', 'Indica el nombre del proveedor externo que realizó la reparación.');

            return;
        }

        $files = array_values(array_filter($this->evidenceFiles, static fn ($f): bool => $f instanceof UploadedFile));
        foreach ($files as $evFile) {
            $attachments->store(
                $evFile,
                Order::class,
                $car->pedido_id,
                'evidencia_car',
                $user,
                trim($this->notes) !== '' ? trim($this->notes) : "Evidencia de {$car->tipo} {$car->codigo}",
            );
        }
        if ($files !== []) {
            $this->reset('evidenceFiles');
        }

        $car->update([
            'solucion_aplicada' => $this->buildStructuredSolution($trimmedSolution),
        ]);

        $carPdf->syncGeneratedAttachment($car->refresh(), $user, (string) $user->nombre);
        $this->dispatch('car-draft-saved');
        $this->dispatch('ssmf-download-pdf', url: route('exports.pdf.car', $car));
        $this->dispatch('toast', type: 'success', message: "PDF oficial {$car->tipo} {$car->codigo} guardado. Descargando archivo para recabar firmas…");
    }

    public function uploadSignedCar(CarPdfService $carPdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag('signedCarFile');

        if ($this->selectedCarId === null) {
            return;
        }

        if (! $this->signedCarFile instanceof UploadedFile) {
            $this->addError('signedCarFile', 'Selecciona el archivo PDF o imagen del formato CAR / SCAR firmado.');

            return;
        }

        $car = CarRequest::query()->with('order')->findOrFail($this->selectedCarId);
        if (! $carPdf->hasGeneratedAttachment($car)) {
            $carPdf->syncGeneratedAttachment($car, $user, (string) $user->nombre);
        }

        $carPdf->attachSignedFile(
            $car,
            $this->signedCarFile,
            $user,
            trim($this->signedCarNotes) !== '' ? trim($this->signedCarNotes) : null,
        );

        $this->reset(['signedCarFile', 'signedCarNotes', 'replacingSignedCar']);
        $this->dispatch('toast', type: 'success', message: "Formato {$car->tipo} {$car->codigo} firmado cargado correctamente.");
    }

    public function deleteSignedCar(int $attachmentId, AttachmentService $attachments): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);

        if ($this->selectedCarId === null) {
            return;
        }

        $car = CarRequest::query()->findOrFail($this->selectedCarId);
        $attachment = \App\Models\Attachment::query()
            ->where('id', $attachmentId)
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', CarPdfService::CATEGORY_SIGNED)
            ->firstOrFail();

        $attachments->delete($attachment, $user);
        $this->replacingSignedCar = false;
        $this->dispatch('toast', type: 'info', message: "Formato {$car->tipo} firmado eliminado.");
    }

    public function submitCorrection(ModelWorkflowService $workflow, AttachmentService $attachments, CarPdfService $carPdf): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canFabricateModel(), 403);
        $this->resetErrorBag();

        if ($this->selectedCarId === null) {
            return;
        }

        $car = CarRequest::query()->with('order')->findOrFail($this->selectedCarId);
        if ($car->estado !== 'abierto' || !$car->order) {
            $this->addError('carSolution', 'Esta incidencia ya fue atendida o cerrada.');

            return;
        }

        $trimmedSolution = trim($this->carSolution);
        if (! in_array($this->executionOrigin, ['fabricacion_interna', 'proveedor_externo', 'cliente'], true)) {
            $this->addError('executionOrigin', 'Selecciona cómo se ejecutó la corrección.');

            return;
        }
        if (mb_strlen($trimmedSolution) < 5) {
            $this->addError('carSolution', 'Describe la corrección aplicada (mínimo 5 caracteres).');

            return;
        }

        if ($this->executionOrigin === 'proveedor_externo' && trim($this->externalSupplier) === '') {
            $this->addError('externalSupplier', 'Indica el nombre del proveedor externo que realizó la reparación.');

            return;
        }

        $files = array_values(array_filter($this->evidenceFiles, static fn($f): bool => $f instanceof UploadedFile));
        $hasSavedEvidence = \App\Models\Attachment::query()
            ->where('entidad_tipo', Order::class)
            ->where('entidad_id', $car->pedido_id)
            ->where('categoria', 'evidencia_car')
            ->exists();
        if ($files === [] && ! $hasSavedEvidence) {
            $this->addError('evidenceFiles', 'Adjunta al menos una fotografía o ficha PDF como evidencia de la corrección.');

            return;
        }

        if (! $carPdf->hasGeneratedAttachment($car)) {
            $this->addError('signedCarFile', 'Primero guarda la corrección para generar el PDF oficial del CAR / SCAR.');

            return;
        }

        if (! $carPdf->hasSignedAttachment($car)) {
            $this->addError('signedCarFile', 'Debes subir el formato CAR / SCAR firmado antes de reiniciar el ciclo hacia Ingeniería.');

            return;
        }

        $structuredSolution = $this->buildStructuredSolution($trimmedSolution);

        try {
            $primaryPhoto = array_shift($files);
            $workflow->completeFabrication(
                $car->pedido_id,
                $this->executionOrigin,
                $structuredSolution,
                $user,
                trim($this->notes) !== '' ? trim($this->notes) : null,
                $primaryPhoto,
                true,
            );
            $carPdf->syncGeneratedAttachment($car->refresh(), $user, (string) $user->nombre);

            foreach ($files as $extraFile) {
                $attachments->store(
                    $extraFile,
                    Order::class,
                    $car->pedido_id,
                    'evidencia_car',
                    $user,
                    trim($this->notes) !== '' ? trim($this->notes) : "Evidencia adicional de {$car->tipo} {$car->codigo}",
                );
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        NavBadges::flush();
        $this->reset(['carSolution', 'notes', 'evidenceFiles']);
        $this->dispatch('order-360-updated');
        $this->dispatch('toast', type: 'success', message: "{$car->tipo} {$car->codigo} corregido. El modelo se reenvió a 1ª validación de Ingeniería.");
    }

    public function render(): View
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        $term = trim($this->search);

        $rawCounts = CarRequest::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $counts = [
            'abierto' => (int) ($rawCounts['abierto'] ?? 0),
            'atendido' => (int) ($rawCounts['atendido'] ?? 0),
            'cerrado' => (int) ($rawCounts['cerrado'] ?? 0),
            'all' => (int) $rawCounts->sum(),
        ];

        $cars = CarRequest::query()
            ->with([
                'order.purchaseOrder.company:id,codigo',
                'order.purchaseOrder.client:id,nombre',
                'order.product:id,nombre',
                'order.material:id,nombre',
                'creator:id,nombre',
                'handler:id,nombre',
                'closer:id,nombre',
            ])
            ->when($this->statusFilter !== 'all', fn($q) => $q->where('estado', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    DbSearch::whereCode($sub, 'codigo', $term);
                    DbSearch::orWhereText($sub, 'motivo', $term);
                    $sub->orWhereHas('order', fn ($o) => DbSearch::applyOrderSearch($o, $term));
                });
            })
            ->orderByRaw("CASE estado WHEN 'abierto' THEN 1 WHEN 'atendido' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $selectedCar = $this->selectedCarId !== null
            ? $cars->firstWhere('id', $this->selectedCarId)
            : null;

        if ($selectedCar === null && $this->selectedCarId !== null) {
            $this->selectedCarId = null;
        }

        $orderHistory = $selectedCar
            ? CarRequest::query()
                ->with(['creator:id,nombre', 'handler:id,nombre'])
                ->where('pedido_id', $selectedCar->pedido_id)
                ->where('id', '!=', $selectedCar->id)
                ->orderByDesc('numero_ciclo')
                ->get()
            : collect();

        $generatedCarAttachment = null;
        $signedCarAttachment = null;
        $savedEvidenceAttachments = collect();
        if ($selectedCar) {
            $carAttachments = \App\Models\Attachment::query()
                ->where('entidad_tipo', Order::class)
                ->where('entidad_id', $selectedCar->pedido_id)
                ->whereIn('categoria', [CarPdfService::CATEGORY_GENERATED, CarPdfService::CATEGORY_SIGNED, 'evidencia_car'])
                ->orderByDesc('id')
                ->get();

            $generatedCarAttachment = $carAttachments->first(
                static fn ($a): bool => $a->categoria === CarPdfService::CATEGORY_GENERATED
                    && str_contains((string) $a->nombre_original, (string) $selectedCar->codigo),
            );
            $signedCarAttachment = $carAttachments->first(
                static fn ($a): bool => $a->categoria === CarPdfService::CATEGORY_SIGNED
                    && str_contains((string) $a->nombre_original, (string) $selectedCar->codigo),
            );
            $savedEvidenceAttachments = $carAttachments
                ->filter(static fn ($a): bool => $a->categoria === 'evidencia_car')
                ->values();
        }

        return view('livewire.models.car-resolution-board', [
            'cars' => $cars,
            'counts' => $counts,
            'selectedCar' => $selectedCar,
            'orderHistory' => $orderHistory,
            'generatedCarAttachment' => $generatedCarAttachment,
            'signedCarAttachment' => $signedCarAttachment,
            'savedEvidenceAttachments' => $savedEvidenceAttachments,
            'canFabricateModel' => $user->canFabricateModel(),
            'correctionTypes' => self::CORRECTION_TYPES,
        ]);
    }

    private function prefillFromCar(?CarRequest $car): void
    {
        if (! $car) {
            return;
        }
        $this->executionOrigin = '';
        $this->externalSupplier = (string) ($car->proveedor_externo ?? '');
        $this->selectedCorrectionTypes = [];
        $this->customCorrectionTypes = [];
        $this->newCorrectionType = '';
        $this->carSolution = '';
        $this->correctionDate = today()->toDateString();
        $this->responsibleName = (string) ($this->currentUser()?->nombre ?? '');

        $saved = trim((string) ($car->solucion_aplicada ?? ''));
        if ($saved === '') {
            return;
        }

        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $saved, $m) === 1) {
            $metaParts = array_map('trim', explode('·', $m[1]));
            $this->carSolution = trim($m[2]);

            foreach ($metaParts as $part) {
                if (str_starts_with($part, 'Ejecución:')) {
                    $execLabel = trim(substr($part, strlen('Ejecución:')));
                    $this->executionOrigin = match ($execLabel) {
                        'Proveedor externo' => 'proveedor_externo',
                        'Modelo del cliente reparado' => 'cliente',
                        default => 'fabricacion_interna',
                    };
                } elseif (str_starts_with($part, 'Tipo:')) {
                    $rawTypes = array_values(array_filter(array_map('trim', explode(',', substr($part, strlen('Tipo:'))))));
                    $this->selectedCorrectionTypes = $rawTypes;
                    $this->customCorrectionTypes = array_values(array_filter(
                        $rawTypes,
                        static fn (string $t): bool => ! in_array($t, self::CORRECTION_TYPES, true),
                    ));
                } elseif (str_starts_with($part, 'Proveedor:')) {
                    $this->externalSupplier = trim(substr($part, strlen('Proveedor:')));
                    if ($this->executionOrigin === '') {
                        $this->executionOrigin = 'proveedor_externo';
                    }
                } elseif (str_starts_with($part, 'Fecha:')) {
                    try {
                        $this->correctionDate = Carbon::createFromFormat('d/m/Y', trim(substr($part, strlen('Fecha:'))))->toDateString();
                    } catch (\Throwable) {
                    }
                }
            }

            if ($this->executionOrigin === '') {
                $this->executionOrigin = 'fabricacion_interna';
            }

            return;
        }

        $this->carSolution = $saved;
        $this->executionOrigin = 'fabricacion_interna';
    }

    private function buildStructuredSolution(string $base): string
    {
        $types = array_values(array_filter(array_map('trim', $this->selectedCorrectionTypes)));
        if (trim($this->newCorrectionType) !== '' && ! in_array(trim($this->newCorrectionType), $types, true)) {
            $types[] = trim($this->newCorrectionType);
        }

        $execLabel = match ($this->executionOrigin) {
            'proveedor_externo' => 'Proveedor externo',
            'cliente' => 'Modelo del cliente reparado',
            default => 'Reparación interna',
        };
        $meta = ["Ejecución: {$execLabel}"];
        if ($types !== []) {
            $meta[] = 'Tipo: '.implode(', ', $types);
        }
        $actorName = trim((string) ($this->currentUser()?->nombre ?? $this->responsibleName));
        if ($actorName !== '') {
            $meta[] = "Responsable: {$actorName}";
        }
        if ($this->executionOrigin === 'proveedor_externo' && trim($this->externalSupplier) !== '') {
            $meta[] = 'Proveedor: ' . trim($this->externalSupplier);
        }
        if (trim($this->correctionDate) !== '') {
            try {
                $meta[] = 'Fecha: ' . Carbon::parse($this->correctionDate)->format('d/m/Y');
            } catch (\Throwable) {
            }
        }

        return '[' . implode(' · ', $meta) . '] ' . $base;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

