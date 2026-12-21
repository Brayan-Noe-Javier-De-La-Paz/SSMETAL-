<table class="hdr-table">
    <tr>
        <td class="hdr-logo-cell" style="width: 22%;">
            @if ($ssmfLogo)
                <img src="{{ $ssmfLogo }}" alt="SS Metal Foundry" class="hdr-logo">
            @else
                <strong>SSMF</strong>
            @endif
        </td>
        <td class="hdr-title-cell" style="width: 56%;">
            <div class="hdr-title">{{ $meta['title'] }}</div>
            <div class="hdr-sub">{{ $meta['subtitle'] }}</div>
        </td>
        <td class="hdr-logo-cell" style="width: 22%;">
            @if ($sfsLogo)
                <img src="{{ $sfsLogo }}" alt="Steel Fused Solution" class="hdr-logo">
            @else
                <strong>SFS</strong>
            @endif
        </td>
    </tr>
</table>
<table class="meta-bar">
    <tr>
        <td style="width: 24%;"><strong>Código:</strong> {{ $form->tipo_formato }}</td>
        <td style="width: 14%;"><strong>Versión:</strong> {{ $form->version_formato }}</td>
        <td style="width: 34%;"><strong>Fecha de Última Revisión:</strong> {{ $form->fecha_revision ?: $meta['revision'] }}</td>
        <td style="width: 28%;"><strong>Folio:</strong> {{ $form->folio }}</td>
    </tr>
</table>

