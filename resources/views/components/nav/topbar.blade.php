@props(['title' => null, 'icon' => null])
@php
    $user = auth()->user();
    $resolvedTitle = $title ?: (View::hasSection('topbar_title') ? trim((string) View::yieldContent('topbar_title')) : \App\Support\Ui\ViewMeta::title());
    $resolvedIcon = $icon ?: (View::hasSection('topbar_icon') ? trim((string) View::yieldContent('topbar_icon')) : \App\Support\Ui\ViewMeta::icon());
@endphp
<header class="sticky top-0 z-30 glass-3 border-0! border-b! border-white/10! @container/topbar min-w-0 w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3 shrink-0 no-print">
    <div class="flex items-center gap-3 min-w-0">
        <button
            type="button"
            x-on:click="mobileMenu = true"
            aria-label="Abrir menú de navegación"
            class="lg:hidden inline-flex items-center justify-center rounded-xl min-h-11 min-w-11 floor:min-h-12 floor:min-w-12 text-slate-200 hover:bg-white/5 border border-white/10 cursor-pointer shrink-0"
        >
            <x-ui.icon name="nav.menu" size="md" />
        </button>

        <div class="flex items-center gap-2.5 min-w-0">
            <x-ui.icon :name="$resolvedIcon" size="md" class="text-ember-400" />
            <div class="text-sm font-semibold text-slate-100 truncate" title="{{ $resolvedTitle }}">
                {{ $resolvedTitle }}
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2 @2xl/topbar:gap-3 shrink-0">
        <x-nav.fiscal-alerts :fiscal-alerts="$fiscalAlerts ?? []" />

        <button
            type="button"
            x-on:click="$dispatch('open-global-search')"
            aria-label="Abrir búsqueda global"
            class="inline-flex items-center gap-2 rounded-xl min-h-11 floor:min-h-12 px-3 bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-slate-300 hover:text-slate-50 cursor-pointer"
        >
            <x-ui.icon name="nav.search" size="sm" class="text-slate-400" />
            <span class="hidden @2xl/topbar:inline">Buscar…</span>
            <kbd class="hidden @2xl/topbar:inline-flex items-center rounded-md bg-ink-900/90 border border-white/10 px-1.5 py-0.5 text-xs font-medium text-slate-400">Ctrl K</kbd>
        </button>

        <div
            x-data="{
                floor: document.documentElement.dataset.density === 'floor',
                busy: false,
                async toggle() {
                    if (this.busy) return;
                    const next = !this.floor;
                    this.floor = next;
                    if (next) {
                        document.documentElement.dataset.density = 'floor';
                    } else {
                        delete document.documentElement.dataset.density;
                    }
                    this.busy = true;
                    try {
                        if (window.axios) {
                            await window.axios.post('{{ route('preferences.floor-mode') }}', { modo_piso: next });
                        }
                        if (window.ssmfToast) {
                            window.ssmfToast(next ? 'Modo piso activado.' : 'Modo estándar activado.', 'info');
                        }
                    } catch (e) {
                        this.floor = !next;
                        if (!next) {
                            document.documentElement.dataset.density = 'floor';
                        } else {
                            delete document.documentElement.dataset.density;
                        }
                        if (window.ssmfToast) {
                            window.ssmfToast('No se pudo guardar la densidad.', 'error');
                        }
                    } finally {
                        this.busy = false;
                    }
                }
            }"
        >
            <button
                type="button"
                x-on:click="toggle()"
                :aria-pressed="floor.toString()"
                title="Alternar modo piso para tabletas"
                class="inline-flex items-center gap-2 rounded-xl min-h-11 floor:min-h-12 px-3 border text-sm font-medium cursor-pointer transition-colors"
                :class="floor ? 'badge-ember' : 'bg-white/5 hover:bg-white/10 border-white/10 text-slate-300'"
            >
                <x-ui.icon name="action.density" size="sm" />
                <span class="hidden @4xl/topbar:inline" x-text="floor ? 'Modo piso' : 'Estándar'">Estándar</span>
            </button>
        </div>

        <time id="clock" class="num hidden @5xl/topbar:inline text-meta px-2">{{ now()->format('d/m/Y H:i') }}</time>

        @if ($user)
            <div class="hidden @3xl/topbar:flex items-center gap-2 pl-2.5 border-l border-white/10 min-w-0">
                <span class="text-sm font-medium text-slate-100 max-w-36 truncate">{{ $user->nombre }}</span>
                <x-ui.badge class="hidden @4xl/topbar:inline-flex">{{ \App\Support\Labels::get('profile', $user->perfil) }}</x-ui.badge>
            </div>

            <form method="post" action="{{ route('logout') }}" class="m-0">
                @csrf
                <x-ui.btn type="submit" variant="ghost" size="sm" icon="nav.logout" aria-label="Cerrar sesión">
                    <span class="hidden @lg/topbar:inline">Salir</span>
                </x-ui.btn>
            </form>
        @endif
    </div>
</header>

