<?php

namespace App\Livewire\Shared;

use App\Models\Order;
use App\Models\User;
use App\Models\ValidationForm;
use App\Services\Quality\DimensionalEvaluator;
use App\Services\Quality\QualityGateService;
use App\Services\Quality\ValidationFormService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class DimensionalReportModal extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    #[Locked]
    public string $formType = ValidationForm::TYPE_ING_RDM;

    #[Locked]
    public ?int $formId = null;

    #[Locked]
    public bool $lockedByEngineering = false;

    #[Locked]
    public ?string $engineeringFolio = null;

    #[Locked]
    public string $engineeringNoColada = '';

    #[Locked]
    public string $focusSection = 'form';

    #[Locked]
    public string $descripcion = '';

    public string $codigo = '';

    public string $revDibujo = '';

    #[Locked]
    public bool $prototipo = false;

    public string $noColada = '';

    public string $fechaInspeccion = '';

    public string $toleranciaDefault = '';

    #[Locked]
    public string $operador = '';

    public string $linea = '';

    #[Locked]
    public string $inspecciono = '';

    public string $observaciones = '';

    #[Locked]
    public string $originalSnapshot = '';

    public bool $masterEditUnlocked = false;

    /** @var array<int, array{codigo: string, descripcion: string, nominal: string, tol_mas: string, tol_menos: string, ref_ingenieria: string, medido: string}> */
    public array $cotas = [];

    /** @var UploadedFile|null */
    public mixed $signedFile = null;

    public string $signedNotes = '';

    public string $engineeringApprovalNotes = '';

    public function mount(
        int $orderId,
        string $formType = ValidationForm::TYPE_ING_RDM,
        string $focusSection = 'form',
        ?ValidationFormService $service = null,
    ): void {
        $this->orderId = $orderId;
        $this->formType = in_array($formType, [ValidationForm::TYPE_ING_RDM, ValidationForm::TYPE_CCL_RDM], true)
            ? $formType
            : ValidationForm::TYPE_ING_RDM;
        $this->focusSection = in_array($focusSection, ['form', 'signed'], true) ? $focusSection : 'form';

        $this->authorizeRole();

        $forms = $service ?? app(ValidationFormService::class);
        $existing = $forms->latestFor($orderId, $this->formType);

        $this->loadFromForm($existing, $forms);
    }

    public function selectForm(int $formId, ValidationFormService $service): void
    {
        $this->authorizeRole();
        $form = ValidationForm::query()
            ->where('pedido_id', $this->orderId)
            ->where('tipo_formato', $this->formType)
            ->findOrFail($formId);

        $this->reset(['signedFile', 'signedNotes', 'masterEditUnlocked']);
        $this->resetErrorBag();
        $this->loadFromForm($form, $service);
    }

    public function toggleMasterEdit(): void
    {
        $user = $this->authorizeRole();
        abort_unless($user->isMaster(), 403);

        $this->masterEditUnlocked = ! $this->masterEditUnlocked;
        $this->resetErrorBag();
        $this->dispatch(
            'toast',
            type: $this->masterEditUnlocked ? 'warning' : 'info',
            message: $this->masterEditUnlocked
                ? 'Modo edición Master habilitado. Los cambios en este formato firmado quedarán en bitácora.'
                : 'Formato bloqueado nuevamente en solo lectura.',
        );
    }

    public function startNewForm(ValidationFormService $service): void
    {
        $this->authorizeRole();
        $this->reset(['formId', 'signedFile', 'signedNotes', 'noColada', 'observaciones']);
        $this->resetErrorBag();
        $this->loadFromForm(null, $service);
        $this->dispatch('toast', type: 'info', message: "Nuevo formato {$this->formType} listo para capturar.");
    }

    public function clearForm(ValidationFormService $service): void
    {
        $user = $this->authorizeRole();
        if ($this->isReadOnlyForCurrentUser()) {
            return;
        }

        if ($this->formId !== null) {
            $service->deleteForm($this->formId, $user);
            $this->formId = null;
        }

        $this->reset(['signedFile', 'signedNotes', 'observaciones']);
        $this->originalSnapshot = '';

        if ($this->lockedByEngineering) {
            $this->inspecciono = (string) $user->nombre;
            $this->fechaInspeccion = '';
            foreach ($this->cotas as $idx => $row) {
                $this->cotas[$idx]['medido'] = '';
            }
            $this->resetErrorBag();
            $this->dispatch('validation-form-updated');
            $this->dispatch('dimensional-form-saved');
            $this->dispatch('toast', type: 'info', message: 'Formato vaciado. El proceso quedó listo para iniciar de nuevo.');

            return;
        }

        $this->revDibujo = '';
        $this->noColada = '';
        $this->linea = '';
        $this->fechaInspeccion = '';
        $this->toleranciaDefault = '';
        $this->operador = (string) $user->nombre;
        $this->cotas = $this->emptyShellCotas();
        $this->resetErrorBag();
        $this->dispatch('validation-form-updated');
        $this->dispatch('dimensional-form-saved');
        $this->dispatch('toast', type: 'info', message: 'Formato vaciado. Al volver al tablero aparecerá como pendiente para iniciar de nuevo.');
    }

    public function addCota(): void
    {
        $this->authorizeRole();
        if ($this->lockedByEngineering || $this->isReadOnlyForCurrentUser()) {
            return;
        }

        $this->cotas[] = [
            'codigo' => '',
            'descripcion' => '',
            'nominal' => '',
            'tol_mas' => '',
            'tol_menos' => '',
            'ref_ingenieria' => '',
            'medido' => '',
        ];
    }

    public function addMultipleCotas(int $count = 5): void
    {
        $this->authorizeRole();
        if ($this->lockedByEngineering) {
            return;
        }

        $limit = min(max($count, 1), 15);
        for ($i = 0; $i < $limit; $i++) {
            $this->addCota();
        }
    }

    public function removeCota(int $index): void
    {
        $this->authorizeRole();
        if ($this->lockedByEngineering || $this->isReadOnlyForCurrentUser() || count($this->cotas) <= 1) {
            return;
        }
        unset($this->cotas[$index]);
        $this->cotas = array_values($this->cotas);
    }

    public function saveForm(ValidationFormService $service): void
    {
        $user = $this->authorizeRole();
        $this->resetErrorBag();
        if ($this->isReadOnlyForCurrentUser()) {
            $this->addError('formato', 'Este formato ya fue firmado y cargado; no admite correcciones.');

            return;
        }

        if (trim($this->fechaInspeccion) === '' || strtotime($this->fechaInspeccion) === false) {
            $this->addError('fechaInspeccion', 'Captura la fecha antes de guardar el formato.');

            return;
        }

        // Los campos heredados del pedido y el responsable actual se fuerzan siempre en servidor
        $order = Order::query()
            ->with(['product:id,nombre,codigo_interno', 'warehouseModel:id,codigo_interno'])
            ->findOrFail($this->orderId);
        $this->descripcion = (string) ($order->product?->nombre ?? '');
        $this->prototipo = (bool) $order->es_proyecto_nuevo;
        if ($this->formType === ValidationForm::TYPE_ING_RDM) {
            $this->operador = (string) $user->nombre;
        } else {
            $this->inspecciono = (string) $user->nombre;
        }

        // Si es Control de Calidad y existe F-ING-RDM, forzamos en servidor cabecera y cotas oficiales de Ingeniería
        $cotasToSave = $this->cotas;
        if ($this->formType === ValidationForm::TYPE_CCL_RDM) {
            $engForm = $service->latestFor($this->orderId, ValidationForm::TYPE_ING_RDM);
            if ($engForm && is_array($engForm->datos_json)) {
                $this->codigo = (string) ($engForm->datos_json['codigo'] ?? $this->codigo);
                $this->revDibujo = (string) ($engForm->datos_json['rev_dibujo'] ?? $this->revDibujo);
                $this->linea = trim((string) ($engForm->datos_json['linea'] ?? ''));
                $this->toleranciaDefault = number_format((float) ($engForm->datos_json['tolerancia_default'] ?? DimensionalEvaluator::DEFAULT_TOLERANCE), 3, '.', '');
                $this->noColada = trim((string) ($engForm->datos_json['no_colada'] ?? ''));
                $engList = $this->extractEngineeringSpec($engForm->datos_json);
                if ($engList !== []) {
                    $measuredByIndex = [];
                    foreach ($this->cotas as $i => $row) {
                        $measuredByIndex[$i] = (string) ($row['medido'] ?? '');
                    }
                    $cotasToSave = [];
                    foreach ($engList as $i => $spec) {
                        $spec['medido'] = $measuredByIndex[$i] ?? '';
                        $cotasToSave[] = $spec;
                    }
                    $this->cotas = $cotasToSave;
                }
            }
        }

        try {
            $form = $service->saveDimensional($this->orderId, $this->formType, [
                'descripcion' => $this->descripcion,
                'codigo' => $this->codigo,
                'rev_dibujo' => $this->revDibujo,
                'prototipo' => $this->prototipo,
                'no_colada' => $this->noColada,
                'fecha_inspeccion' => $this->fechaInspeccion,
                'tolerancia_default' => $this->toleranciaDefault,
                'operador' => $this->operador,
                'linea' => $this->linea,
                'inspecciono' => $this->inspecciono,
                'observaciones' => $this->observaciones,
                'cotas_lista' => $cotasToSave,
            ], $user, $this->formId);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->formId = $form->id;
        $this->originalSnapshot = $this->buildSnapshot();
        $this->dispatch('validation-form-updated');
        $this->dispatch('dimensional-form-saved');
        $this->dispatch('ssmf-download-pdf', url: route('exports.pdf.validation-form', $form));
        $msg = $form->fuera_de_tolerancia
            ? "Formato {$form->tipo_formato} ({$form->folio}) guardado con aviso de cotas fuera de tolerancia. Descargando PDF para firmas…"
            : "Formato {$form->tipo_formato} ({$form->folio}) guardado. Descargando PDF para recabar firmas…";
        $this->dispatch('toast', type: $form->fuera_de_tolerancia ? 'warning' : 'success', message: $msg);
    }

    public function approveAndSendToQuality(QualityGateService $quality): void
    {
        $user = $this->authorizeRole();
        abort_unless($this->formType === ValidationForm::TYPE_ING_RDM && $user->canValidateEngineering(), 403);
        $this->resetErrorBag('liberacion_ingenieria');

        try {
            $order = $quality->releaseModelByEngineering(
                $this->orderId,
                $user,
                trim($this->engineeringApprovalNotes) !== '' ? trim($this->engineeringApprovalNotes) : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->engineeringApprovalNotes = '';
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: 'success', message: "1ª validación aprobada para {$order->codigo}. El pedido ya pasó a Control de calidad.");
    }

    public function appendOutToObservations(DimensionalEvaluator $evaluator): void
    {
        $eval = $evaluator->evaluateDynamic($this->cotas, is_numeric($this->toleranciaDefault) ? (float) $this->toleranciaDefault : DimensionalEvaluator::DEFAULT_TOLERANCE);
        if ($eval['summary'] === '') {
            return;
        }
        $current = trim($this->observaciones);
        if (! str_contains($current, $eval['summary'])) {
            $this->observaciones = $current !== '' ? $current."\n".$eval['summary'] : $eval['summary'];
        }
    }

    public function uploadSigned(ValidationFormService $service): void
    {
        $user = $this->authorizeRole();
        $this->resetErrorBag('signedFile');

        if ($this->formId === null) {
            $this->addError('signedFile', 'Guarda primero el formato antes de subir el documento firmado.');

            return;
        }

        if (! $this->signedFile instanceof UploadedFile) {
            $this->addError('signedFile', 'Selecciona el archivo PDF o imagen del formato firmado.');

            return;
        }

        try {
            $service->attachSignedFile(
                $this->formId,
                $this->signedFile,
                $user,
                trim($this->signedNotes) !== '' ? $this->signedNotes : null,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->reset(['signedFile', 'signedNotes']);
        $this->dispatch('validation-form-updated');
        $this->dispatch('toast', type: 'success', message: "Formato {$this->formType} firmado cargado correctamente. Ya puedes continuar el proceso.");
    }

    /**
     * Restaura un borrador local guardado en el navegador tras recarga o salida previa.
     *
     * @param  array<string, mixed>  $draft
     */
    public function restoreDraft(array $draft): void
    {
        $this->authorizeRole();
        if ($this->isReadOnlyForCurrentUser()) {
            return;
        }

        $restorableFields = $this->formType === ValidationForm::TYPE_ING_RDM
            ? ['codigo', 'revDibujo', 'linea', 'noColada', 'fechaInspeccion', 'toleranciaDefault', 'observaciones']
            : ['fechaInspeccion', 'observaciones'];

        foreach ($restorableFields as $field) {
            if (isset($draft[$field]) && is_string($draft[$field])) {
                $this->{$field} = $draft[$field];
            }
        }

        if (is_array($draft['cotas'] ?? null) && $draft['cotas'] !== []) {
            if ($this->lockedByEngineering) {
                foreach ($this->cotas as $idx => $row) {
                    if (isset($draft['cotas'][$idx]['medido'])) {
                        $this->cotas[$idx]['medido'] = (string) $draft['cotas'][$idx]['medido'];
                    }
                }
            } else {
                $restored = [];
                foreach ($draft['cotas'] as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $restored[] = [
                        'codigo' => (string) ($row['codigo'] ?? ''),
                        'descripcion' => (string) ($row['descripcion'] ?? ''),
                        'nominal' => (string) ($row['nominal'] ?? ''),
                        'tol_mas' => (string) ($row['tol_mas'] ?? ''),
                        'tol_menos' => (string) ($row['tol_menos'] ?? ''),
                        'ref_ingenieria' => '',
                        'medido' => (string) ($row['medido'] ?? ''),
                    ];
                }
                if ($restored !== []) {
                    $this->cotas = $restored;
                }
            }
        }

        $this->dispatch('toast', type: 'info', message: 'Borrador restaurado. Recuerda guardar el formato cuando termines.');
    }

    public function close(): void
    {
        $this->dispatch('close-validation-form-modal');
    }

    public function render(DimensionalEvaluator $evaluator): View
    {
        $form = $this->formId ? ValidationForm::query()->with('signedAttachment')->find($this->formId) : null;
        $order = Order::query()->with(['product:id,nombre', 'purchaseOrder.client:id,nombre'])->find($this->orderId);
        $history = ValidationForm::query()
            ->where('pedido_id', $this->orderId)
            ->where('tipo_formato', $this->formType)
            ->orderByDesc('id')
            ->get();

        $eval = $evaluator->evaluateDynamic(
            $this->cotas,
            is_numeric($this->toleranciaDefault) ? (float) $this->toleranciaDefault : DimensionalEvaluator::DEFAULT_TOLERANCE,
        );

        $blocks = array_chunk(array_keys($this->cotas), 9);
        $isEngineering = $this->formType === ValidationForm::TYPE_ING_RDM;

        $viewName = $isEngineering
            ? 'livewire.engineering.dimensional-engineering-form'
            : 'livewire.quality.dimensional-quality-form';

        $isSigned = (bool) $form?->isSigned();
        $isMaster = (bool) $this->currentUser()?->isMaster();
        $isReadOnly = $isSigned && ! ($isMaster && $this->masterEditUnlocked);

        return view($viewName, [
            'form' => $form,
            'isSigned' => $isSigned,
            'isMaster' => $isMaster,
            'isReadOnly' => $isReadOnly,
            'order' => $order,
            'history' => $history,
            'eval' => $eval,
            'isEngineering' => $isEngineering,
            'blocks' => $blocks,
        ]);
    }

    private function isReadOnlyForCurrentUser(): bool
    {
        if (! $this->isCurrentFormSigned()) {
            return false;
        }

        return ! ($this->currentUser()?->isMaster() && $this->masterEditUnlocked);
    }

    private function isCurrentFormSigned(): bool
    {
        if ($this->formId === null) {
            return false;
        }

        return ValidationForm::query()
            ->whereKey($this->formId)
            ->where('estatus', ValidationForm::STATUS_SIGNED)
            ->whereNotNull('adjunto_firmado_id')
            ->exists();
    }

    private function loadFromForm(?ValidationForm $existing, ValidationFormService $forms): void
    {
        $user = $this->currentUser();
        $order = Order::query()
            ->with(['product:id,nombre,codigo_interno', 'warehouseModel:id,codigo_interno'])
            ->findOrFail($this->orderId);

        $engForm = $this->formType === ValidationForm::TYPE_CCL_RDM
            ? $forms->latestFor($this->orderId, ValidationForm::TYPE_ING_RDM)
            : null;

        $this->engineeringFolio = $engForm?->folio;
        $this->engineeringNoColada = trim((string) ($engForm?->datos_json['no_colada'] ?? ''));
        $engSpec = ($engForm && is_array($engForm->datos_json))
            ? $this->extractEngineeringSpec($engForm->datos_json)
            : [];

        $this->lockedByEngineering = $this->formType === ValidationForm::TYPE_CCL_RDM && $engSpec !== [];

        $source = $existing ?? $engForm;
        $datos = is_array($source?->datos_json) ? $source->datos_json : [];

        $defaultPartCode = (string) ($order->warehouseModel?->codigo_interno ?: ($order->product?->codigo_interno ?: ''));
        $storedCode = trim((string) ($datos['codigo'] ?? ''));

        $this->formId = $existing?->id;
        $this->descripcion = (string) ($order->product?->nombre ?? '');
        $this->codigo = ($storedCode !== '' && $storedCode !== $order->codigo) ? $storedCode : $defaultPartCode;
        $this->prototipo = (bool) $order->es_proyecto_nuevo;

        if ($existing) {
            $this->revDibujo = (string) ($datos['rev_dibujo'] ?? '');
            $this->noColada = $this->engineeringNoColada !== ''
                ? $this->engineeringNoColada
                : (string) ($datos['no_colada'] ?? '');
            $this->fechaInspeccion = $existing->fecha_inspeccion?->toDateString() ?? '';
            $this->toleranciaDefault = isset($datos['tolerancia_default'])
                ? number_format((float) $datos['tolerancia_default'], 3, '.', '')
                : '';
            $this->operador = $this->formType === ValidationForm::TYPE_ING_RDM
                ? (string) ($user?->nombre ?? $datos['operador'] ?? '')
                : (string) ($datos['operador'] ?? '');
            $this->linea = $this->lockedByEngineering
                ? trim((string) ($engForm?->datos_json['linea'] ?? ''))
                : (string) ($datos['linea'] ?? '');
            $this->inspecciono = $this->formType === ValidationForm::TYPE_CCL_RDM
                ? (string) ($user?->nombre ?? $datos['inspecciono'] ?? '')
                : (string) ($datos['inspecciono'] ?? '');
            $this->observaciones = (string) ($existing->observaciones ?? '');
        } else {
            $this->revDibujo = $this->lockedByEngineering ? (string) ($datos['rev_dibujo'] ?? '') : '';
            $this->noColada = $this->engineeringNoColada;
            $this->fechaInspeccion = '';
            $this->toleranciaDefault = $this->lockedByEngineering && isset($datos['tolerancia_default'])
                ? number_format((float) $datos['tolerancia_default'], 3, '.', '')
                : '';
            $this->operador = $this->formType === ValidationForm::TYPE_ING_RDM ? (string) ($user?->nombre ?? '') : '';
            $this->linea = $this->lockedByEngineering ? (string) ($datos['linea'] ?? '') : '';
            $this->inspecciono = $this->formType === ValidationForm::TYPE_CCL_RDM ? (string) ($user?->nombre ?? '') : '';
            $this->observaciones = '';
        }

        if ($this->lockedByEngineering) {
            $existingMeasured = [];
            if ($existing && is_array($existing->datos_json)) {
                $existingList = $existing->datos_json['cotas_lista'] ?? [];
                foreach ($existingList as $idx => $item) {
                    $code = (string) ($item['codigo'] ?? $idx);
                    $existingMeasured[$code] = isset($item['medido']) && $item['medido'] !== null ? (string) $item['medido'] : '';
                }
            }
            $this->cotas = array_map(static function (array $spec) use ($existingMeasured): array {
                $spec['medido'] = $existingMeasured[$spec['codigo']] ?? '';

                return $spec;
            }, $engSpec);

            $this->originalSnapshot = $existing ? $this->buildSnapshot() : '';

            return;
        }

        $this->cotas = $this->extractDynamicCotas($datos, $existing !== null);
        $this->originalSnapshot = $existing ? $this->buildSnapshot() : '';
    }

    private function buildSnapshot(): string
    {
        return (string) json_encode([
            'descripcion' => trim($this->descripcion),
            'codigo' => trim($this->codigo),
            'prototipo' => $this->prototipo,
            'revDibujo' => trim($this->revDibujo),
            'noColada' => trim($this->noColada),
            'fechaInspeccion' => trim($this->fechaInspeccion),
            'toleranciaDefault' => trim($this->toleranciaDefault),
            'operador' => trim($this->operador),
            'linea' => trim($this->linea),
            'inspecciono' => trim($this->inspecciono),
            'observaciones' => trim($this->observaciones),
            'cotas' => array_map(static fn (array $c): array => [
                'codigo' => trim((string) ($c['codigo'] ?? '')),
                'nominal' => trim((string) ($c['nominal'] ?? '')),
                'tol_mas' => trim((string) ($c['tol_mas'] ?? '')),
                'tol_menos' => trim((string) ($c['tol_menos'] ?? '')),
                'medido' => trim((string) ($c['medido'] ?? '')),
            ], $this->cotas),
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Extrae la especificación definida por Ingeniería (incluyendo la medición de referencia de Ingeniería).
     *
     * @param  array<string, mixed>  $engDatos
     * @return array<int, array{codigo: string, descripcion: string, nominal: string, tol_mas: string, tol_menos: string, ref_ingenieria: string, medido: string}>
     */
    private function extractEngineeringSpec(array $engDatos): array
    {
        $rows = $this->extractDynamicCotas($engDatos, true);

        return array_map(static function (array $row): array {
            $row['ref_ingenieria'] = $row['medido'];
            $row['medido'] = '';

            return $row;
        }, $rows);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<int, array{codigo: string, descripcion: string, nominal: string, tol_mas: string, tol_menos: string, ref_ingenieria: string, medido: string}>
     */
    private function extractDynamicCotas(array $datos, bool $keepMeasured): array
    {
        $list = [];

        if (is_array($datos['cotas_lista'] ?? null) && $datos['cotas_lista'] !== []) {
            foreach ($datos['cotas_lista'] as $idx => $c) {
                $list[] = [
                    'codigo' => (string) ($c['codigo'] ?? DimensionalEvaluator::LETTERS[$idx] ?? 'C'.($idx + 1)),
                    'descripcion' => (string) ($c['descripcion'] ?? ''),
                    'nominal' => isset($c['nominal']) && $c['nominal'] !== null ? (string) $c['nominal'] : '',
                    'tol_mas' => isset($c['tol_mas']) && $c['tol_mas'] !== null ? (string) $c['tol_mas'] : '',
                    'tol_menos' => isset($c['tol_menos']) && $c['tol_menos'] !== null ? (string) $c['tol_menos'] : '',
                    'ref_ingenieria' => '',
                    'medido' => ($keepMeasured && isset($c['medido']) && $c['medido'] !== null) ? (string) $c['medido'] : '',
                ];
            }

            return $list;
        }

        if (is_array($datos['cotas'] ?? null)) {
            foreach ($datos['cotas'] as $letter => $c) {
                if (($c['estado'] ?? 'vacio') === 'vacio') {
                    continue;
                }
                $list[] = [
                    'codigo' => (string) $letter,
                    'descripcion' => (string) ($c['descripcion'] ?? ''),
                    'nominal' => isset($c['nominal']) && $c['nominal'] !== null ? (string) $c['nominal'] : '',
                    'tol_mas' => isset($c['tol_mas']) && $c['tol_mas'] !== null ? (string) $c['tol_mas'] : '',
                    'tol_menos' => isset($c['tol_menos']) && $c['tol_menos'] !== null ? (string) $c['tol_menos'] : '',
                    'ref_ingenieria' => '',
                    'medido' => ($keepMeasured && isset($c['medido']) && $c['medido'] !== null) ? (string) $c['medido'] : '',
                ];
            }
        }

        if ($list === [] && $this->formType === ValidationForm::TYPE_ING_RDM) {
            return $this->emptyShellCotas();
        }

        return $list;
    }

    /** @return list<array{codigo: string, descripcion: string, nominal: string, tol_mas: string, tol_menos: string, ref_ingenieria: string, medido: string}> */
    private function emptyShellCotas(): array
    {
        return array_fill(0, 5, [
            'codigo' => '',
            'descripcion' => '',
            'nominal' => '',
            'tol_mas' => '',
            'tol_menos' => '',
            'ref_ingenieria' => '',
            'medido' => '',
        ]);
    }

    private function authorizeRole(): User
    {
        $user = $this->currentUser();
        abort_unless($user && $user->activo, 403);

        if ($this->formType === ValidationForm::TYPE_ING_RDM) {
            abort_unless($user->canValidateEngineering(), 403);
        } else {
            abort_unless($user->canInspect(), 403);
        }

        return $user;
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
