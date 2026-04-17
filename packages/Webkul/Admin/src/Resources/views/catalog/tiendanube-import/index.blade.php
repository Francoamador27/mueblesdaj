<x-admin::layouts>
    <x-slot:title>
        Importar productos de TiendaNube
        </x-slot>

        @push('styles')
            <style>
                .tn-card {
                    background: #fff;
                    border-radius: 12px;
                    box-shadow: 0 1px 4px rgba(0, 0, 0, .08), 0 0 0 1px rgba(0, 0, 0, .04);
                    padding: 28px 32px;
                    margin-bottom: 20px;
                }

                .tn-step-badge {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 30px;
                    height: 30px;
                    border-radius: 50%;
                    background: #5851d8;
                    color: #fff;
                    font-size: .75rem;
                    font-weight: 700;
                    flex-shrink: 0;
                }

                .tn-step-badge.done {
                    background: #22c55e;
                }

                .tn-step-title {
                    font-size: 1rem;
                    font-weight: 600;
                    color: #1a1a2e;
                }

                .tn-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 10px 24px;
                    border-radius: 8px;
                    font-weight: 600;
                    font-size: .875rem;
                    cursor: pointer;
                    border: none;
                    transition: all .2s;
                }

                .tn-btn-primary {
                    background: #5851d8;
                    color: #fff;
                }

                .tn-btn-primary:hover {
                    background: #4338ca;
                }

                .tn-btn-success {
                    background: #22c55e;
                    color: #fff;
                }

                .tn-btn-success:hover {
                    background: #16a34a;
                }

                .tn-btn:disabled {
                    opacity: .45;
                    cursor: not-allowed;
                }

                .tn-stats {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
                    gap: 12px;
                    margin-bottom: 20px;
                }

                .tn-stat {
                    background: #f1f5f9;
                    border-radius: 10px;
                    padding: 14px 16px;
                    text-align: center;
                }

                .tn-stat-num {
                    font-size: 1.6rem;
                    font-weight: 800;
                    color: #1a1a2e;
                }

                .tn-stat-lbl {
                    font-size: .75rem;
                    color: #64748b;
                    margin-top: 2px;
                }

                .tn-stat.new .tn-stat-num {
                    color: #5851d8;
                }

                .tn-stat.upd .tn-stat-num {
                    color: #f59e0b;
                }

                .tn-stat.cat .tn-stat-num {
                    color: #06b6d4;
                }

                .tn-stat.ok .tn-stat-num {
                    color: #22c55e;
                }

                .tn-stat.err .tn-stat-num {
                    color: #ef4444;
                }

                .tn-pill-list {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 6px;
                }

                .tn-pill {
                    background: #e0e7ff;
                    color: #4338ca;
                    border-radius: 20px;
                    padding: 3px 12px;
                    font-size: .75rem;
                    font-weight: 600;
                }

                .tn-progress {
                    background: #e2e8f0;
                    height: 10px;
                    border-radius: 5px;
                    overflow: hidden;
                }

                .tn-progress-bar {
                    height: 100%;
                    background: linear-gradient(90deg, #5851d8, #818cf8);
                    border-radius: 5px;
                    width: 100%;
                }

                .tn-error-list {
                    max-height: 200px;
                    overflow-y: auto;
                }

                .tn-error-item {
                    background: #fef2f2;
                    border-left: 3px solid #ef4444;
                    border-radius: 4px;
                    padding: 8px 12px;
                    font-size: .8rem;
                    margin-bottom: 6px;
                    color: #991b1b;
                }

                /* Category tree */
                .tn-cat-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
                    gap: 10px;
                }

                .tn-cat-group {
                    background: #f8faff;
                    border: 1px solid #e0e7ff;
                    border-radius: 10px;
                    padding: 10px 12px;
                }

                .tn-cat-parent-row {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    margin-bottom: 7px;
                }

                .tn-cat-parent-name {
                    font-size: .8125rem;
                    font-weight: 700;
                    color: #1a1a2e;
                }

                .tn-cat-parent-name.existing {
                    color: #64748b;
                }

                .tn-badge-new {
                    background: #dcfce7;
                    color: #15803d;
                    border-radius: 4px;
                    padding: 1px 6px;
                    font-size: .65rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    white-space: nowrap;
                }

                .tn-badge-exists {
                    background: #f1f5f9;
                    color: #94a3b8;
                    border-radius: 4px;
                    padding: 1px 6px;
                    font-size: .65rem;
                    white-space: nowrap;
                }

                .tn-cat-children {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 4px;
                    padding-left: 14px;
                    border-left: 2px solid #c7d2fe;
                    margin-left: 4px;
                }

                .tn-cat-child-pill {
                    background: #ede9fe;
                    color: #5851d8;
                    border-radius: 20px;
                    padding: 2px 9px;
                    font-size: .72rem;
                    font-weight: 600;
                    display: inline-flex;
                    align-items: center;
                    gap: 4px;
                }

                .tn-cat-child-pill.existing {
                    background: #f1f5f9;
                    color: #94a3b8;
                }

                .hidden {
                    display: none !important;
                }
            </style>
        @endpush

        <div class="flex gap-4 justify-between items-center mb-6 max-lg:flex-wrap">
            <div class="grid gap-1.5">
                <p class="text-xl text-gray-800 font-bold">Importar productos de TiendaNube</p>
                <p class="text-sm text-gray-500">Subí el CSV exportado desde TiendaNube para crear o actualizar
                    productos y categorías automáticamente.</p>
            </div>
        </div>

        {{-- Paso 1 --}}
        <div class="tn-card" id="step1-card">
            <div class="flex items-center gap-3 mb-5">
                <span class="tn-step-badge" id="badge1">1</span>
                <span class="tn-step-title">Seleccionar archivo CSV</span>
            </div>

            <input type="hidden" id="tn-csrf-token" value="{{ csrf_token() }}">

            <div class="flex items-center gap-4">
                <input type="file" id="csv-file-input" accept=".csv,text/csv" style="font-size:.875rem;">
                <span class="text-sm text-gray-400" id="upload-status"></span>
            </div>

            <div class="mt-4">
                <button class="tn-btn tn-btn-primary" id="btn-preview" type="button">
                    <span>➡️</span> Continuar
                </button>
            </div>
        </div>

        {{-- Paso 2 --}}
        <div class="tn-card hidden" id="step2-card">
            <div class="flex items-center gap-3 mb-5">
                <span class="tn-step-badge" id="badge2">2</span>
                <span class="tn-step-title">Previsualización</span>
            </div>

            <div class="tn-stats" id="preview-stats"></div>

            <div id="new-cats-section" class="hidden mb-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">
                    Árbol de categorías
                    <span class="text-xs text-gray-400 font-normal ml-1">— <span class="tn-badge-new">nueva</span> se creará &nbsp; <span class="tn-badge-exists">existe</span> ya existe en el sistema</span>
                </p>
                <div class="tn-cat-grid" id="new-cats-list"></div>
            </div>

            <div id="preview-errors-section" class="hidden mb-4">
                <p class="text-sm font-semibold text-red-700 mb-2">Advertencias detectadas:</p>
                <div class="tn-error-list" id="preview-error-list"></div>
            </div>

            <button class="tn-btn tn-btn-success" id="btn-run">
                <span>🚀</span> Ejecutar importación
            </button>
        </div>

        {{-- Paso 3 --}}
        <div class="tn-card hidden" id="step3-card">
            <div class="flex items-center gap-3 mb-5">
                <span class="tn-step-badge done" id="badge3">✓</span>
                <span class="tn-step-title">Resultado de la importación</span>
            </div>

            <div id="progress-section" class="mb-4 hidden">
                <p class="text-sm text-gray-600 mb-2">Importando productos…</p>
                <div class="tn-progress">
                    <div class="tn-progress-bar"></div>
                </div>
            </div>

            <div class="tn-stats" id="result-stats"></div>

            <div id="result-errors-section" class="hidden mt-4">
                <p class="text-sm font-semibold text-red-700 mb-2">Errores durante la importación:</p>
                <div class="tn-error-list" id="result-error-list"></div>
            </div>

            <div class="mt-4 flex gap-3">
                <a href="{{ route('admin.catalog.products.index') }}" class="tn-btn tn-btn-primary">
                    📦 Ver productos
                </a>
                <button class="tn-btn" style="background:#f1f5f9;color:#1a1a2e" onclick="location.reload()">
                    🔄 Nueva importación
                </button>
            </div>
        </div>

        @push('scripts')
            <script>
                (function () {
                    const previewUrl = "{{ route('admin.catalog.tiendanube_import.preview') }}";
                    const runUrl = "{{ route('admin.catalog.tiendanube_import.run') }}";

                    let storedPath = null;

                    // Mostrar nombre al elegir archivo - Event Delegation
                    document.addEventListener('change', function (e) {
                        if (e.target && e.target.id === 'csv-file-input') {
                            const statusEl = document.getElementById('upload-status');
                            if (e.target.files.length > 0) {
                                statusEl.textContent = '📄 ' + e.target.files[0].name;
                            } else {
                                statusEl.textContent = '';
                            }
                        }
                    });

                    // Botones Continuar y Ejecutar - Event Delegation
                    document.addEventListener('click', async function (e) {
                        
                        // Handler para Continuar (Preview)
                        const btnPreview = e.target.closest('#btn-preview');
                        if (btnPreview) {
                            const fileInput = document.getElementById('csv-file-input');
                            const statusEl = document.getElementById('upload-status');
                            const csrfToken = document.getElementById('tn-csrf-token').value;
                            
                            const file = fileInput ? fileInput.files[0] : null;
                            if (!file) {
                                alert("Por favor, selecciona un archivo CSV primero.");
                                return;
                            }

                            btnPreview.disabled = true;
                            statusEl.textContent = 'Procesando…';

                            const fd = new FormData();
                            fd.append('csv_file', file);
                            fd.append('_token', csrfToken);

                            try {
                                const res = await fetch(previewUrl, {
                                    method: 'POST',
                                    body: fd,
                                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                });

                                const contentType = res.headers.get('content-type') || '';
                                if (!contentType.includes('application/json')) {
                                    const txt = await res.text();
                                    console.error('[TN] Respuesta no es JSON:', txt.substring(0, 800));
                                    statusEl.textContent = '❌ Error del servidor (ver consola)';
                                    btnPreview.disabled = false;
                                    return;
                                }

                                const data = await res.json();

                                if (!res.ok) {
                                    statusEl.textContent = '❌ ' + (data.message ?? data.error ?? 'Error desconocido');
                                    btnPreview.disabled = false;
                                    return;
                                }

                                storedPath = data.path;
                                statusEl.textContent = '';
                                renderPreview(data.preview);
                                document.getElementById('badge1').className = 'tn-step-badge done';
                                document.getElementById('badge1').textContent = '✓';
                                show('step2-card');

                            } catch (err) {
                                console.error('[TN] fetch error:', err);
                                statusEl.textContent = '❌ Error de red: ' + err.message;
                                btnPreview.disabled = false;
                            }
                            return;
                        }

                        // Handler para Ejecutar importación (Run)
                        const btnRun = e.target.closest('#btn-run');
                        if (btnRun) {
                            if (!storedPath) return;

                            hide('step2-card');
                            show('step3-card');
                            show('progress-section');

                            const csrfToken = document.getElementById('tn-csrf-token').value;
                            const fd = new FormData();
                            fd.append('path', storedPath);
                            fd.append('_token', csrfToken);

                            try {
                                const res = await fetch(runUrl, {
                                    method: 'POST',
                                    body: fd,
                                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                });
                                const data = await res.json();
                                hide('progress-section');

                                if (!res.ok) {
                                    document.getElementById('result-stats').innerHTML =
                                        `<div class="tn-error-item">❌ ${data.error ?? data.message ?? 'Error desconocido'}</div>`;
                                    return;
                                }

                                renderResult(data);

                            } catch (err) {
                                hide('progress-section');
                                console.error('[TN] run error:', err);
                                document.getElementById('result-stats').innerHTML =
                                    `<div class="tn-error-item">❌ Error de red: ${err.message}</div>`;
                            }
                        }
                    });

                    function renderPreview(p) {
                        document.getElementById('preview-stats').innerHTML = `
                    <div class="tn-stat">
                        <div class="tn-stat-num">${p.total_groups}</div>
                        <div class="tn-stat-lbl">Total productos</div>
                    </div>
                    <div class="tn-stat new">
                        <div class="tn-stat-num">${p.new_products}</div>
                        <div class="tn-stat-lbl">Nuevos</div>
                    </div>
                    <div class="tn-stat upd">
                        <div class="tn-stat-num">${p.update_products}</div>
                        <div class="tn-stat-lbl">A actualizar</div>
                    </div>
                    <div class="tn-stat cat">
                        <div class="tn-stat-num">${p.new_cat_count ?? 0}</div>
                        <div class="tn-stat-lbl">Cat. nuevas</div>
                    </div>
                `;

                        if (p.new_categories && p.new_categories.length > 0) {
                            document.getElementById('new-cats-list').innerHTML =
                                p.new_categories.map(cat => {
                                    const parentClass = cat.is_new ? '' : 'existing';
                                    const parentBadge = cat.is_new
                                        ? `<span class="tn-badge-new">nueva</span>`
                                        : `<span class="tn-badge-exists">existe</span>`;

                                    const childrenHtml = cat.children.length > 0
                                        ? `<div class="tn-cat-children">
                                            ${cat.children.map(child => {
                                                const childClass = child.is_new ? '' : 'existing';
                                                const childBadge = child.is_new
                                                    ? ''
                                                    : ` <span class="tn-badge-exists" style="font-size:.6rem;padding:0 4px">existe</span>`;
                                                return `<span class="tn-cat-child-pill ${childClass}">${child.name}${childBadge}</span>`;
                                            }).join('')}
                                           </div>`
                                        : '';

                                    return `<div class="tn-cat-group">
                                        <div class="tn-cat-parent-row">
                                            <span style="font-size:.9rem">📁</span>
                                            <span class="tn-cat-parent-name ${parentClass}">${cat.name}</span>
                                            ${parentBadge}
                                        </div>
                                        ${childrenHtml}
                                    </div>`;
                                }).join('');
                            show('new-cats-section');
                        }

                        if (p.errors && p.errors.length > 0) {
                            document.getElementById('preview-error-list').innerHTML =
                                p.errors.map(e => `<div class="tn-error-item">${e}</div>`).join('');
                            show('preview-errors-section');
                        }
                    }

                    function renderResult(r) {
                        document.getElementById('result-stats').innerHTML = `
                    <div class="tn-stat ok">
                        <div class="tn-stat-num">${r.created}</div>
                        <div class="tn-stat-lbl">Creados</div>
                    </div>
                    <div class="tn-stat upd">
                        <div class="tn-stat-num">${r.updated}</div>
                        <div class="tn-stat-lbl">Actualizados</div>
                    </div>
                    <div class="tn-stat">
                        <div class="tn-stat-num">${r.skipped ?? 0}</div>
                        <div class="tn-stat-lbl">Omitidos</div>
                    </div>
                    <div class="tn-stat err">
                        <div class="tn-stat-num">${r.errors?.length ?? 0}</div>
                        <div class="tn-stat-lbl">Errores</div>
                    </div>
                `;

                        if (r.errors && r.errors.length > 0) {
                            document.getElementById('result-error-list').innerHTML =
                                r.errors.map(e => `<div class="tn-error-item"><strong>${e.row}</strong>: ${e.error}</div>`).join('');
                            show('result-errors-section');
                        }
                    }

                    function show(id) { document.getElementById(id).classList.remove('hidden'); }
                    function hide(id) { document.getElementById(id).classList.add('hidden'); }

                })();
            </script>
        @endpush
</x-admin::layouts>