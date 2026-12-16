@props([
    'attachment',
    'showCategory' => true,
    'canReplace' => false,
    'replaceAction' => null,
    'canDelete' => false,
    'deleteAction' => null,
])
@php
    use App\Services\Engineering\AttachmentService;
    use App\Support\Labels;

    $ext = strtolower((string) $attachment->extension);
    $canPreview = in_array($ext, array_merge(AttachmentService::IMAGE_EXTENSIONS, ['pdf']), true);
@endphp

<div {{ $attributes->twMerge('flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-white/10 bg-white/4 px-3 py-2 text-xs') }}>
    <div class="min-w-0 flex items-center gap-2 flex-1">
        <x-ui.badge variant="info">{{ strtoupper($ext ?: 'DOC') }}</x-ui.badge>
        <div class="min-w-0 truncate text-slate-100" title="{{ $attachment->nombre_original }}">
            @if ($showCategory)
                <span class="font-medium text-slate-300">{{ Labels::get('attachment_category', $attachment->categoria) }}</span>
                <span class="text-slate-500">·</span>
            @endif
            <span class="font-medium">{{ $attachment->nombre_original }}</span>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        @if ($canPreview)
            <x-ui.btn
                size="sm"
                variant="secondary"
                icon="action.view"
                :href="route('attachments.preview', $attachment)"
                target="_blank"
                class="min-h-9 px-3 text-xs"
            >
                Ver
            </x-ui.btn>
        @endif

        <x-ui.btn
            size="sm"
            variant="ghost"
            icon="action.download"
            :href="route('attachments.download', $attachment)"
            class="min-h-9 px-3 text-xs border-white/20 bg-white/8 hover:bg-white/15"
        >
            Descargar
        </x-ui.btn>

        @if ($canReplace && $replaceAction)
            <x-ui.btn
                size="sm"
                variant="ghost"
                icon="action.upload_file"
                wire:click="{{ $replaceAction }}"
                class="min-h-9 px-3 text-xs border-ember-500/35 bg-ember-500/10 text-ember-300 hover:bg-ember-500/20"
            >
                Reemplazar
            </x-ui.btn>
        @endif

        @if ($canDelete && $deleteAction)
            <x-ui.btn
                size="sm"
                variant="danger"
                icon="action.delete"
                wire:click="{{ $deleteAction }}"
                class="min-h-9 px-2.5 text-xs"
            >
                Eliminar
            </x-ui.btn>
        @endif
    </div>
</div>

