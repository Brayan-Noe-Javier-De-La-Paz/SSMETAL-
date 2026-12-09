/**
 * Controlador Alpine para autocompletado de direcciones mexicanas por Código Postal (3 capas).
 * Soporta formularios Livewire (`wirePrefix`) y formularios HTML clásicos.
 */
export function registerPostalLookup() {
    window.ssmfPostalLookup = (config = {}) => ({
        endpointBase: config.endpointBase || '/codigos-postales',
        wirePrefix: config.wirePrefix || null,
        cp: String(config.initialCp || ''),
        colonia: String(config.initialColonia || ''),
        ciudad: String(config.initialCiudad || ''),
        estado: String(config.initialEstado || ''),
        colonias: [],
        customColonia: false,
        loading: false,
        source: '',
        hint: '',
        lastQueriedCp: '',

        init() {
            const trimmed = this.cp.trim();
            if (/^\d{5}$/.test(trimmed)) {
                this.lookup(true);
            }
        },

        syncField(field, value) {
            if (this.wirePrefix && this.$wire) {
                this.$wire.set(`${this.wirePrefix}.${field}`, value, false);
            }
        },

        onCpInput() {
            const trimmed = String(this.cp || '').trim();
            this.syncField('codigo_postal', trimmed);

            if (/^\d{5}$/.test(trimmed)) {
                this.lookup(false);
            } else {
                this.colonias = [];
                this.customColonia = false;
                this.source = '';
                this.hint = '';
                this.lastQueriedCp = '';
            }
        },

        async lookup(preserveExisting = false) {
            const code = String(this.cp || '').trim();
            if (!/^\d{5}$/.test(code) || code === this.lastQueriedCp) {
                return;
            }

            this.lastQueriedCp = code;
            this.loading = true;
            this.hint = '';

            try {
                const response = await fetch(`${this.endpointBase}/${code}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();
                if (data && data.found) {
                    const list = Array.isArray(data.colonias) ? data.colonias : [];
                    this.colonias = list;
                    this.source = data.source || 'local';

                    if (!preserveExisting || !this.estado.trim()) {
                        this.estado = data.estado || '';
                        this.syncField('estado', this.estado);
                    }
                    if (!preserveExisting || !this.ciudad.trim()) {
                        this.ciudad = data.ciudad || data.municipio || '';
                        this.syncField('ciudad', this.ciudad);
                    }

                    if (list.length > 0) {
                        if (this.colonia && list.includes(this.colonia)) {
                            this.customColonia = false;
                        } else if (!preserveExisting) {
                            this.colonia = list[0];
                            this.customColonia = false;
                            this.syncField('colonia', this.colonia);
                        } else {
                            this.customColonia = true;
                        }

                        const unit = list.length === 1 ? 'colonia' : 'colonias';
                        const originLabel =
                            this.source === 'remoto'
                                ? 'Consultado en línea y guardado'
                                : 'Catálogo local';
                        this.hint = `${originLabel} · ${list.length} ${unit}`;
                    } else {
                        this.customColonia = true;
                        this.hint = 'CP encontrado; captura la colonia manualmente.';
                    }
                } else {
                    this.colonias = [];
                    this.customColonia = true;
                    this.source = 'ninguno';
                    this.hint = 'Sin coincidencias para este CP; puedes escribir los datos manualmente.';
                }
            } catch {
                this.colonias = [];
                this.customColonia = true;
                this.source = 'ninguno';
                this.hint = 'Sin conexión o catálogo no disponible; captura los datos manualmente.';
            } finally {
                this.loading = false;
            }
        },

        onColoniaSelect(value) {
            if (value === '__otra__') {
                this.customColonia = true;
                this.colonia = '';
                this.syncField('colonia', '');
                return;
            }

            this.customColonia = false;
            this.colonia = value;
            this.syncField('colonia', value);
        },

        useSuggestedColonias() {
            this.customColonia = false;
            if (this.colonias.length > 0 && !this.colonias.includes(this.colonia)) {
                this.colonia = this.colonias[0];
                this.syncField('colonia', this.colonia);
            }
        },
    });
}

