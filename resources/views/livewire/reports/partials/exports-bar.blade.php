<x-ui.card title="Centro de descargas (Excel y PDF)" icon="action.download_pdf" variant="raised" class="space-y-3">
    <div class="flex flex-wrap gap-2.5">
        <x-ui.btn size="sm" variant="ghost" icon="action.download_excel" :href="route('exports.excel.weekly-kilos', array_filter(['empresa_id' => $companyId]))">
            Excel Kilos Semanales (.xlsx)
        </x-ui.btn>
        <x-ui.btn size="sm" variant="ghost" icon="action.download_excel" :href="route('exports.excel.melts', ['semana' => $weekStart])">
            Excel Fusiones Semana (.xlsx)
        </x-ui.btn>
        <x-ui.btn size="sm" variant="ghost" icon="action.download_pdf" :href="route('exports.pdf.weekly-melts', ['semana' => $weekStart])">
            PDF Programa de Fusiones
        </x-ui.btn>
        <x-ui.btn size="sm" variant="ghost" icon="action.download_csv" :href="route('reports.csv', array_filter(['empresa_id' => $companyId, 'from' => $from, 'to' => $to]))">
            Descargar CSV legado
        </x-ui.btn>
    </div>
</x-ui.card>

