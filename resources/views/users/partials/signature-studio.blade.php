@php
    $existingSigUrl = $editing->exists ? $editing->signatureUrl() : null;
@endphp

<div
    x-on:reset-signature-studio.window="
        hasSource = false;
        sourceImg = null;
        processedDataUrl = '';
        removeExisting = false;
        fileError = '';
        rotation = 0;
        if ($refs.fileInput) { $refs.fileInput.value = ''; }
    "
    x-data="{
        existingUrl: @js($existingSigUrl),
        removeExisting: false,
        hasSource: false,
        rotation: 0,
        threshold: 165,
        inkColor: 'black',
        processedDataUrl: '',
        sourceImg: null,
        dragging: false,
        dragStart: null,
        crop: { x: 0.12, y: 0.12, w: 0.76, h: 0.76 },
        fileError: '',

        onFileChange(event) {
            this.fileError = '';
            const file = event.target.files?.[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                this.fileError = 'Sube una imagen JPG, PNG o WEBP de la firma.';
                return;
            }
            if (file.size > 15 * 1024 * 1024) {
                this.fileError = 'La imagen supera los 15 MB.';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    this.sourceImg = img;
                    this.hasSource = true;
                    this.removeExisting = false;
                    this.rotation = 0;
                    this.crop = { x: 0.12, y: 0.12, w: 0.76, h: 0.76 };
                    this.$nextTick(() => {
                        this.renderAll();
                        window.dispatchEvent(new CustomEvent('signature-studio-changed'));
                    });
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        rotate(delta) {
            this.rotation = (this.rotation + delta + 360) % 360;
            this.crop = { x: 0.12, y: 0.12, w: 0.76, h: 0.76 };
            this.renderAll();
        },

        resetCrop() {
            this.crop = { x: 0.05, y: 0.05, w: 0.90, h: 0.90 };
            this.renderAll();
        },

        getRotatedCanvas() {
            const img = this.sourceImg;
            const maxDim = 900;
            const scale = Math.min(1, maxDim / Math.max(img.naturalWidth, img.naturalHeight));
            const sw = Math.max(1, Math.round(img.naturalWidth * scale));
            const sh = Math.max(1, Math.round(img.naturalHeight * scale));
            const swapped = this.rotation === 90 || this.rotation === 270;
            const c = document.createElement('canvas');
            c.width = swapped ? sh : sw;
            c.height = swapped ? sw : sh;
            const ctx = c.getContext('2d');
            ctx.translate(c.width / 2, c.height / 2);
            ctx.rotate((this.rotation * Math.PI) / 180);
            ctx.drawImage(img, -sw / 2, -sh / 2, sw, sh);
            return c;
        },

        renderAll() {
            if (!this.sourceImg || !this.$refs.cropCanvas) return;
            const rotated = this.getRotatedCanvas();
            const canvas = this.$refs.cropCanvas;
            const maxPreviewW = 420;
            const ratio = Math.min(1, maxPreviewW / rotated.width);
            canvas.width = Math.max(1, Math.round(rotated.width * ratio));
            canvas.height = Math.max(1, Math.round(rotated.height * ratio));
            const ctx = canvas.getContext('2d');
            ctx.drawImage(rotated, 0, 0, canvas.width, canvas.height);

            const cx = Math.round(this.crop.x * canvas.width);
            const cy = Math.round(this.crop.y * canvas.height);
            const cw = Math.max(12, Math.round(this.crop.w * canvas.width));
            const ch = Math.max(12, Math.round(this.crop.h * canvas.height));

            ctx.fillStyle = 'rgba(10, 12, 15, 0.58)';
            ctx.fillRect(0, 0, canvas.width, cy);
            ctx.fillRect(0, cy + ch, canvas.width, canvas.height - (cy + ch));
            ctx.fillRect(0, cy, cx, ch);
            ctx.fillRect(cx + cw, cy, canvas.width - (cx + cw), ch);

            ctx.strokeStyle = '#ff7a1a';
            ctx.lineWidth = 2;
            ctx.strokeRect(cx + 1, cy + 1, cw - 2, ch - 2);

            this.extractSignature(rotated);
        },

        extractSignature(rotated) {
            const sx = Math.max(0, Math.round(this.crop.x * rotated.width));
            const sy = Math.max(0, Math.round(this.crop.y * rotated.height));
            const sw = Math.max(8, Math.min(rotated.width - sx, Math.round(this.crop.w * rotated.width)));
            const sh = Math.max(8, Math.min(rotated.height - sy, Math.round(this.crop.h * rotated.height)));

            const work = document.createElement('canvas');
            work.width = sw;
            work.height = sh;
            const wctx = work.getContext('2d', { willReadFrequently: true });
            wctx.drawImage(rotated, sx, sy, sw, sh, 0, 0, sw, sh);

            const imgData = wctx.getImageData(0, 0, sw, sh);
            const data = imgData.data;

            // Estimar brillo de fondo del papel (percentil alto) para compensar sombras
            let sumLuma = 0;
            let count = 0;
            for (let i = 0; i < data.length; i += 16) {
                sumLuma += 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                count++;
            }
            const avgPaper = count > 0 ? sumLuma / count : 200;
            const cutoff = Math.min(245, Math.max(40, (avgPaper * (this.threshold / 200))));
            const inkRgb = this.inkColor === 'blue' ? [18, 52, 128] : [17, 24, 39];

            let minX = sw, minY = sh, maxX = 0, maxY = 0;
            let foundInk = false;

            for (let y = 0; y < sh; y++) {
                for (let x = 0; x < sw; x++) {
                    const idx = (y * sw + x) * 4;
                    const luma = 0.299 * data[idx] + 0.587 * data[idx + 1] + 0.114 * data[idx + 2];
                    if (luma < cutoff) {
                        const strength = Math.min(1, (cutoff - luma) / Math.max(25, cutoff * 0.45));
                        const alpha = Math.round(Math.pow(strength, 0.75) * 255);
                        if (alpha > 18) {
                            data[idx] = inkRgb[0];
                            data[idx + 1] = inkRgb[1];
                            data[idx + 2] = inkRgb[2];
                            data[idx + 3] = alpha;
                            foundInk = true;
                            if (x < minX) minX = x;
                            if (y < minY) minY = y;
                            if (x > maxX) maxX = x;
                            if (y > maxY) maxY = y;
                        } else {
                            data[idx + 3] = 0;
                        }
                    } else {
                        data[idx + 3] = 0;
                    }
                }
            }
            wctx.putImageData(imgData, 0, 0);

            if (!foundInk) {
                this.processedDataUrl = '';
                this.notifyFormDirty();
                return;
            }

            // Auto-recortar márgenes vacíos alrededor del trazo y normalizar altura máxima
            const pad = 10;
            const bx = Math.max(0, minX - pad);
            const by = Math.max(0, minY - pad);
            const bw = Math.min(sw - bx, (maxX - minX) + pad * 2 + 1);
            const bh = Math.min(sh - by, (maxY - minY) + pad * 2 + 1);

            const outMaxW = 600;
            const outMaxH = 220;
            const outScale = Math.min(1, outMaxW / bw, outMaxH / bh);
            const out = document.createElement('canvas');
            out.width = Math.max(1, Math.round(bw * outScale));
            out.height = Math.max(1, Math.round(bh * outScale));
            out.getContext('2d').drawImage(work, bx, by, bw, bh, 0, 0, out.width, out.height);

            this.processedDataUrl = out.toDataURL('image/png');
            this.notifyFormDirty();
        },

        startDrag(event) {
            if (!this.$refs.cropCanvas) return;
            const rect = this.$refs.cropCanvas.getBoundingClientRect();
            const pt = event.touches ? event.touches[0] : event;
            const x = Math.min(1, Math.max(0, (pt.clientX - rect.left) / rect.width));
            const y = Math.min(1, Math.max(0, (pt.clientY - rect.top) / rect.height));
            this.dragging = true;
            this.dragStart = { x, y };
        },

        moveDrag(event) {
            if (!this.dragging || !this.dragStart || !this.$refs.cropCanvas) return;
            const rect = this.$refs.cropCanvas.getBoundingClientRect();
            const pt = event.touches ? event.touches[0] : event;
            const x = Math.min(1, Math.max(0, (pt.clientX - rect.left) / rect.width));
            const y = Math.min(1, Math.max(0, (pt.clientY - rect.top) / rect.height));
            const x1 = Math.min(this.dragStart.x, x);
            const y1 = Math.min(this.dragStart.y, y);
            const w = Math.max(0.06, Math.abs(x - this.dragStart.x));
            const h = Math.max(0.06, Math.abs(y - this.dragStart.y));
            this.crop = { x: x1, y: y1, w: Math.min(1 - x1, w), h: Math.min(1 - y1, h) };
            this.renderAll();
        },

        endDrag() {
            this.dragging = false;
            this.dragStart = null;
        },

        clearNewSignature() {
            this.hasSource = false;
            this.sourceImg = null;
            this.processedDataUrl = '';
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            this.notifyFormDirty();
        },

        markRemoveExisting() {
            this.removeExisting = true;
            this.clearNewSignature();
            this.notifyFormDirty();
        },

        notifyFormDirty() {
            this.$nextTick(() => {
                if (this.$refs.hiddenSig) {
                    this.$refs.hiddenSig.dispatchEvent(new Event('input', { bubbles: true }));
                    this.$refs.hiddenSig.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }
    }"
    class="rounded-xl border border-ember-500/30 bg-ink-950/60 p-3.5 space-y-3"
>
    <input type="hidden" name="firma_procesada" x-ref="hiddenSig" x-model="processedDataUrl" />
    <input type="hidden" name="eliminar_firma" :value="removeExisting ? '1' : '0'" />

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5">
            <div class="text-xs font-bold uppercase tracking-wider text-ember-300 flex items-center gap-1.5">
                <x-ui.icon name="action.edit" size="sm" />
                <span>Firma digital oficial</span>
            </div>
            <p class="text-xs text-slate-400">Sube una foto de la firma en papel; el sistema elimina el fondo y recorta solo el trazo para los PDFs.</p>
        </div>
        @if ($existingSigUrl)
            <x-ui.badge variant="ok" x-show="!removeExisting">Firma registrada</x-ui.badge>
        @endif
    </div>

    {{-- Firma actual registrada (si existe y no se ha reemplazado ni marcado para borrar) --}}
    <template x-if="existingUrl && !removeExisting && !hasSource">
        <div class="space-y-2">
            <div class="rounded-xl bg-white p-3 flex flex-col items-center justify-center border border-white/15">
                <img :src="existingUrl" alt="Firma digital actual" class="max-h-20 object-contain" />
                <div class="w-44 border-t border-slate-400 mt-1.5 pt-1 text-center text-xs font-medium text-slate-600">
                    Firma actual en documentos
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-ember-500/40 bg-ember-500/12 px-3 text-xs font-semibold text-ember-300 hover:bg-ember-500/20 cursor-pointer transition-colors">
                    <x-ui.icon name="action.upload_file" size="sm" />
                    <span>Reemplazar foto de firma</span>
                    <input type="file" x-ref="fileInput" accept=".jpg,.jpeg,.png,.webp" x-on:change="onFileChange($event)" class="sr-only" />
                </label>
                <button
                    type="button"
                    x-on:click="markRemoveExisting()"
                    class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-bad/35 bg-bad/10 px-2.5 text-xs font-medium text-bad hover:bg-bad/20 cursor-pointer transition-colors"
                >
                    <x-ui.icon name="action.delete" size="sm" />
                    <span>Quitar firma</span>
                </button>
            </div>
        </div>
    </template>

    {{-- Botón inicial para subir foto cuando no hay firma o se quitó --}}
    <template x-if="(!existingUrl || removeExisting) && !hasSource">
        <div class="space-y-2">
            <label class="flex flex-col items-center justify-center gap-1.5 rounded-xl border border-dashed border-ember-500/45 bg-ember-500/6 hover:bg-ember-500/12 px-4 py-4 text-center cursor-pointer transition-colors">
                <x-ui.icon name="action.upload_file" size="md" class="text-ember-400" />
                <span class="text-xs font-semibold text-slate-100">Subir foto de firma (.jpg, .png, .webp)</span>
                <span class="text-xs text-slate-400">Puedes rotarla, recortar el área y limpiar el fondo de papel aquí mismo</span>
                <input type="file" x-ref="fileInput" accept=".jpg,.jpeg,.png,.webp" x-on:change="onFileChange($event)" class="sr-only" />
            </label>
            <template x-if="removeExisting">
                <div class="flex items-center justify-between text-xs text-warn">
                    <span>La firma actual se eliminará al guardar.</span>
                    <button type="button" x-on:click="removeExisting = false; notifyFormDirty()" class="underline cursor-pointer">Deshacer</button>
                </div>
            </template>
        </div>
    </template>

    <template x-if="fileError">
        <p class="text-xs text-bad" role="alert" x-text="fileError"></p>
    </template>

    {{-- Estudio interactivo de recorte, rotación y extracción de tinta --}}
    <div x-show="hasSource" x-cloak class="space-y-3 animate-panel-reveal">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-200">1. Rota y arrastra para encerrar solo la firma</span>
            <div class="flex items-center gap-1.5">
                <button type="button" x-on:click="rotate(-90)" title="Rotar 90° izquierda" class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-white/15 bg-white/6 px-2 text-xs text-slate-200 hover:bg-white/12 cursor-pointer">
                    ↺ 90°
                </button>
                <button type="button" x-on:click="rotate(90)" title="Rotar 90° derecha" class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-white/15 bg-white/6 px-2 text-xs text-slate-200 hover:bg-white/12 cursor-pointer">
                    ↻ 90°
                </button>
                <button type="button" x-on:click="resetCrop()" class="inline-flex min-h-8 items-center rounded-lg border border-white/15 bg-white/6 px-2 text-xs text-slate-300 hover:bg-white/12 cursor-pointer">
                    Todo
                </button>
                <button type="button" x-on:click="clearNewSignature()" class="inline-flex min-h-8 items-center rounded-lg border border-bad/35 bg-bad/10 px-2 text-xs text-bad hover:bg-bad/20 cursor-pointer">
                    Quitar
                </button>
            </div>
        </div>

        <div class="flex justify-center rounded-xl border border-white/10 bg-black/50 p-2 overflow-hidden">
            <canvas
                x-ref="cropCanvas"
                x-on:mousedown="startDrag($event)"
                x-on:mousemove="moveDrag($event)"
                x-on:mouseup="endDrag()"
                x-on:mouseleave="endDrag()"
                x-on:touchstart.prevent="startDrag($event)"
                x-on:touchmove.prevent="moveDrag($event)"
                x-on:touchend="endDrag()"
                class="max-w-full max-h-64 rounded-lg cursor-crosshair select-none touch-none"
            ></canvas>
        </div>

        {{-- Controles de filtro y tinta --}}
        <div class="grid gap-2.5 sm:grid-cols-2 rounded-xl border border-white/10 bg-white/3 p-2.5">
            <div class="space-y-1">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-300 font-medium">Limpieza de papel</span>
                    <span class="font-mono text-ember-300" x-text="threshold"></span>
                </div>
                <input
                    type="range"
                    min="100"
                    max="225"
                    step="5"
                    x-model.number="threshold"
                    x-on:input="renderAll()"
                    class="w-full accent-ember-500 cursor-pointer"
                />
            </div>
            <div class="space-y-1">
                <span class="text-xs text-slate-300 font-medium block">Color de tinta en PDF</span>
                <div class="grid grid-cols-2 gap-1.5">
                    <button
                        type="button"
                        x-on:click="inkColor = 'black'; renderAll()"
                        :class="inkColor === 'black' ? 'border-ember-400 bg-ember-500/20 text-ember-200' : 'border-white/10 bg-white/5 text-slate-300'"
                        class="min-h-8 rounded-lg border text-xs font-semibold cursor-pointer"
                    >
                        Negro
                    </button>
                    <button
                        type="button"
                        x-on:click="inkColor = 'blue'; renderAll()"
                        :class="inkColor === 'blue' ? 'border-info bg-info/20 text-info' : 'border-white/10 bg-white/5 text-slate-300'"
                        class="min-h-8 rounded-lg border text-xs font-semibold cursor-pointer"
                    >
                        Azul pluma
                    </button>
                </div>
            </div>
        </div>

        {{-- Vista previa final en papel blanco --}}
        <div class="space-y-1">
            <span class="text-xs font-semibold text-ok">2. Vista previa limpia (así saldrá en los PDFs)</span>
            <div class="rounded-xl bg-white p-3 min-h-24 flex flex-col items-center justify-center border border-ok/40">
                <template x-if="processedDataUrl">
                    <img :src="processedDataUrl" alt="Vista previa de firma extraída" class="max-h-20 object-contain" />
                </template>
                <template x-if="!processedDataUrl">
                    <span class="text-xs text-slate-500">Ajusta el recorte o sube la limpieza para detectar el trazo…</span>
                </template>
                <div class="w-48 border-t border-slate-400 mt-1.5 pt-1 text-center text-xs font-medium text-slate-600">
                    Firma del usuario
                </div>
            </div>
        </div>
    </div>

    @error('firma_procesada')
        <p class="text-xs text-bad" role="alert">{{ $message }}</p>
    @enderror
</div>

