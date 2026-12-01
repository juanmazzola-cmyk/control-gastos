<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Control de Gastos' }}</title>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Gastos">
    <link rel="apple-touch-icon" href="/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }

        let deferredPrompt = null;
        const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;

        // El banner arranca oculto; solo se muestra si no está instalada
        document.addEventListener('DOMContentLoaded', () => {
            if (isStandalone) return; // ya instalada, no mostrar nada

            if (isIOS) {
                document.getElementById('pwa-install-text').textContent = 'Instalá: Safari → compartir → "Agregar a inicio"';
                document.getElementById('pwa-install-btn').classList.add('hidden');
                document.getElementById('pwa-install-banner').classList.remove('hidden');
            }
            // Para Android/Chrome el banner se muestra en el evento beforeinstallprompt
        });

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            document.getElementById('pwa-install-text').textContent = 'Instalá la app en tu celular';
            document.getElementById('pwa-install-btn').classList.remove('hidden');
            document.getElementById('pwa-install-btn').textContent = 'Instalar';
            document.getElementById('pwa-install-banner').classList.remove('hidden');
        });

        function installPWA() {
            if (!deferredPrompt) {
                alert('Chrome bloqueó el prompt automático.\n\nUsá el menú ⋮ → "Agregar a pantalla de inicio"');
                return;
            }
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(() => {
                deferredPrompt = null;
                document.getElementById('pwa-install-banner').classList.add('hidden');
            });
        }

        window.addEventListener('appinstalled', () => {
            document.getElementById('pwa-install-banner').classList.add('hidden');
        });
    </script>
</head>
<body class="bg-gray-50 min-h-screen">

    <header class="bg-white border-b border-gray-200 sticky top-0 z-10 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h1 class="text-lg font-semibold text-gray-900">Control de Gastos</h1>
            </div>
            <span class="text-sm text-gray-400">{{ now()->locale('es')->isoFormat('D [de] MMMM YYYY') }}</span>
        </div>
    </header>

    <div id="pwa-install-banner" class="hidden bg-indigo-600 text-white px-4 py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span id="pwa-install-text">Instalá la app en tu celular</span>
        </div>
        <button id="pwa-install-btn" onclick="installPWA()" class="bg-white text-indigo-600 text-sm font-semibold px-3 py-1 rounded-lg shrink-0">
            Instalar
        </button>
    </div>

    <main class="max-w-2xl mx-auto px-4 py-5 pb-24">
        {{ $slot }}
    </main>

    @livewireScripts

    {{-- ═══════════════════════════════════════════════════════════
         LISTA DE COMPRAS — FAB + panel lateral (fetch/JSON)
    ═══════════════════════════════════════════════════════════ --}}
    <style>
        #lc-root {
            --lc-bg2: var(--bg2, #1f2937);
            --lc-bg3: var(--bg3, #374151);
            --lc-border: var(--border, #4b5563);
            --lc-text: var(--text, #f3f4f6);
            --lc-muted: var(--muted, #9ca3af);
            --lc-green: var(--green, #34d399);
            --lc-red: var(--red, #f87171);
            font-family: inherit;
        }
        #lc-fab {
            position: fixed; right: 16px;
            bottom: calc(80px + env(safe-area-inset-bottom));
            width: 56px; height: 56px; border-radius: 9999px;
            background: #34d399; color: #fff; border: none; cursor: pointer;
            font-size: 26px; line-height: 1; display: flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 16px rgba(0,0,0,.25); z-index: 60;
            transition: transform .15s ease;
        }
        #lc-fab:active { transform: scale(.94); }
        #lc-badge {
            position: absolute; top: -4px; right: -4px;
            min-width: 22px; height: 22px; padding: 0 6px; border-radius: 9999px;
            background: var(--lc-red); color: #fff; font-size: 12px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid #fff;
        }
        #lc-badge.lc-hidden { display: none; }
        #lc-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,.55); z-index: 70;
            opacity: 0; pointer-events: none; transition: opacity .25s ease;
        }
        #lc-overlay.lc-open { opacity: 1; pointer-events: auto; }
        #lc-panel {
            position: fixed; top: 0; right: 0; bottom: 0;
            width: 100%; max-width: 380px; z-index: 80;
            background: var(--lc-bg2); color: var(--lc-text);
            border-left: 1px solid var(--lc-border);
            display: flex; flex-direction: column;
            transform: translateX(100%); transition: transform .28s ease;
            padding-bottom: env(safe-area-inset-bottom);
        }
        #lc-panel.lc-open { transform: translateX(0); }
        .lc-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px; border-bottom: 1px solid var(--lc-border);
        }
        .lc-header h2 { font-size: 17px; font-weight: 600; margin: 0; }
        .lc-icon-btn {
            background: transparent; border: none; color: var(--lc-muted);
            cursor: pointer; font-size: 18px; line-height: 1; padding: 6px; border-radius: 8px;
        }
        .lc-icon-btn:hover { color: var(--lc-text); background: var(--lc-bg3); }
        .lc-add { display: flex; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--lc-border); }
        .lc-add input {
            flex: 1; min-width: 0; background: var(--lc-bg3); color: var(--lc-text);
            border: 1px solid var(--lc-border); border-radius: 10px; padding: 10px 12px; font-size: 15px; outline: none;
        }
        .lc-add input::placeholder { color: var(--lc-muted); }
        .lc-add input:focus { border-color: var(--lc-green); }
        .lc-add button {
            width: 44px; border: none; border-radius: 10px; cursor: pointer;
            background: var(--lc-green); color: #064e3b; font-size: 22px; font-weight: 700;
        }
        .lc-add button:disabled { opacity: .5; cursor: default; }
        #lc-list { flex: 1; overflow-y: auto; list-style: none; margin: 0; padding: 4px 0; }
        .lc-item { display: flex; align-items: center; gap: 12px; padding: 10px 16px; }
        .lc-item + .lc-item { border-top: 1px solid var(--lc-border); }
        .lc-check {
            width: 22px; height: 22px; border-radius: 9999px; flex-shrink: 0; cursor: pointer;
            border: 2px solid var(--lc-muted); background: transparent; color: #064e3b;
            display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; padding: 0;
        }
        .lc-item.lc-done .lc-check { background: var(--lc-green); border-color: var(--lc-green); }
        .lc-name { flex: 1; min-width: 0; font-size: 15px; word-break: break-word; cursor: pointer; }
        .lc-item.lc-done .lc-name { text-decoration: line-through; color: var(--lc-muted); }
        .lc-del:hover { color: var(--lc-red); }
        .lc-empty { text-align: center; color: var(--lc-muted); padding: 32px 16px; font-size: 14px; }
        .lc-error { color: var(--lc-red); font-size: 13px; padding: 0 16px 8px; }
        .lc-footer {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 12px 16px; border-top: 1px solid var(--lc-border); font-size: 13px; color: var(--lc-muted);
        }
        .lc-footer button {
            background: var(--lc-bg3); color: var(--lc-text); border: 1px solid var(--lc-border);
            border-radius: 8px; padding: 8px 10px; font-size: 13px; cursor: pointer;
        }
        .lc-footer button:disabled { opacity: .4; cursor: default; }
    </style>

    <div id="lc-root">
        <button id="lc-fab" type="button" aria-label="Abrir lista de compras">
            🛒
            <span id="lc-badge" class="lc-hidden">0</span>
        </button>

        <div id="lc-overlay"></div>

        <aside id="lc-panel" aria-hidden="true" aria-label="Lista de compras">
            <div class="lc-header">
                <h2>🛒 Lista de compras</h2>
                <button type="button" class="lc-icon-btn" id="lc-close" aria-label="Cerrar">Cerrar</button>
            </div>

            <form class="lc-add" id="lc-form" autocomplete="off">
                <input type="text" id="lc-input" placeholder="Agregar ítem…" maxlength="255">
                <button type="submit" id="lc-add-btn" aria-label="Agregar">+</button>
            </form>
            <div class="lc-error" id="lc-error" hidden></div>

            <ul id="lc-list"></ul>

            <div class="lc-footer">
                <span id="lc-counter">0 de 0 comprados</span>
                <button type="button" id="lc-clear" disabled>🗑 Limpiar lo tachado</button>
            </div>
        </aside>
    </div>

    <script>
        (() => {
            const CSRF = @json(csrf_token());
            const BASE = '{{ url("/api/compras") }}';
            const $ = (id) => document.getElementById(id);
            const fab = $('lc-fab'), badge = $('lc-badge'), overlay = $('lc-overlay'), panel = $('lc-panel');
            const form = $('lc-form'), input = $('lc-input'), addBtn = $('lc-add-btn');
            const list = $('lc-list'), counter = $('lc-counter'), clearBtn = $('lc-clear'), errorBox = $('lc-error');

            let items = [];

            async function api(method, url, body) {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body ? JSON.stringify(body) : undefined,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Error ' + res.status);
                return data;
            }

            function showError(msg) {
                errorBox.textContent = msg || '';
                errorBox.hidden = !msg;
            }

            function sortItems() {
                items.sort((a, b) => (a.comprado - b.comprado) || (a.id - b.id));
            }

            function render() {
                sortItems();
                const total = items.length;
                const comprados = items.filter(i => i.comprado).length;
                const pendientes = total - comprados;

                badge.textContent = pendientes > 99 ? '99+' : pendientes;
                badge.classList.toggle('lc-hidden', pendientes === 0);
                counter.textContent = `${comprados} de ${total} comprados`;
                clearBtn.disabled = comprados === 0;

                list.innerHTML = '';
                if (total === 0) {
                    const li = document.createElement('li');
                    li.className = 'lc-empty';
                    li.textContent = 'La lista está vacía';
                    list.appendChild(li);
                    return;
                }

                for (const item of items) {
                    const li = document.createElement('li');
                    li.className = 'lc-item' + (item.comprado ? ' lc-done' : '');

                    const check = document.createElement('button');
                    check.type = 'button';
                    check.className = 'lc-check';
                    check.textContent = item.comprado ? '✓' : '';
                    check.setAttribute('aria-label', item.comprado ? 'Desmarcar' : 'Marcar como comprado');
                    check.addEventListener('click', () => toggleItem(item));

                    const name = document.createElement('span');
                    name.className = 'lc-name';
                    name.textContent = item.nombre;
                    name.addEventListener('click', () => toggleItem(item));

                    const del = document.createElement('button');
                    del.type = 'button';
                    del.className = 'lc-icon-btn lc-del';
                    del.textContent = '✕';
                    del.setAttribute('aria-label', 'Eliminar');
                    del.addEventListener('click', () => deleteItem(item));

                    li.append(check, name, del);
                    list.appendChild(li);
                }
            }

            async function load() {
                try {
                    items = await api('GET', BASE);
                    showError('');
                } catch (e) {
                    showError('No se pudo cargar la lista.');
                }
                render();
            }

            async function addItem() {
                const nombre = input.value.trim();
                if (!nombre) { input.focus(); return; }
                addBtn.disabled = true;
                try {
                    const item = await api('POST', BASE, { nombre });
                    items.push(item);
                    input.value = '';
                    showError('');
                    render();
                } catch (e) {
                    showError(e.message || 'No se pudo agregar.');
                } finally {
                    addBtn.disabled = false;
                    input.focus();
                }
            }

            async function toggleItem(item) {
                try {
                    const updated = await api('PATCH', `${BASE}/${item.id}/toggle`);
                    Object.assign(item, updated);
                    showError('');
                    render();
                } catch (e) {
                    showError('No se pudo actualizar el ítem.');
                }
            }

            async function deleteItem(item) {
                try {
                    await api('DELETE', `${BASE}/${item.id}`);
                    items = items.filter(i => i.id !== item.id);
                    showError('');
                    render();
                } catch (e) {
                    showError('No se pudo eliminar el ítem.');
                }
            }

            async function clearDone() {
                clearBtn.disabled = true;
                try {
                    await api('DELETE', `${BASE}/limpiar-comprados`);
                    items = items.filter(i => !i.comprado);
                    showError('');
                } catch (e) {
                    showError('No se pudieron limpiar los tachados.');
                }
                render();
            }

            function openPanel() {
                panel.classList.add('lc-open');
                overlay.classList.add('lc-open');
                panel.setAttribute('aria-hidden', 'false');
                load();
                setTimeout(() => input.focus(), 280);
            }

            function closePanel() {
                panel.classList.remove('lc-open');
                overlay.classList.remove('lc-open');
                panel.setAttribute('aria-hidden', 'true');
            }

            fab.addEventListener('click', openPanel);
            overlay.addEventListener('click', closePanel);
            $('lc-close').addEventListener('click', closePanel);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && panel.classList.contains('lc-open')) closePanel();
            });
            form.addEventListener('submit', (e) => { e.preventDefault(); addItem(); });
            clearBtn.addEventListener('click', clearDone);

            load(); // badge inicial
        })();
    </script>
</body>
</html>
