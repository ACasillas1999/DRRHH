@extends('layouts.app')

@section('title', 'Acceso en Red')
@section('page_title', 'Acceso en Red Local')

@push('styles')
<style>
    .net-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
        gap: 1.5rem;
        align-items: start;
    }
    @media (max-width: 960px) {
        .net-grid { grid-template-columns: 1fr; }
    }

    .net-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
    }

    .net-card h2 {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 0.35rem;
    }

    .net-subtitle {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 1.25rem;
        line-height: 1.5;
    }

    .net-field {
        margin-bottom: 1rem;
    }
    .net-field label {
        display: block;
        font-size: 0.78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted);
        margin-bottom: 0.4rem;
    }
    .net-field input {
        width: 100%;
        padding: 0.65rem 0.85rem;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        background-color: var(--bg-body);
        color: var(--text-main);
        font-size: 0.92rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    }
    .net-field input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }

    .net-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-top: 1.25rem;
    }

    .net-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 1.15rem;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        transition: opacity 0.15s ease, transform 0.1s ease;
    }
    .net-btn:hover { opacity: 0.92; }
    .net-btn-primary {
        background-color: var(--primary);
        color: #fff;
    }
    .net-btn-secondary {
        background-color: var(--bg-body);
        border-color: var(--border-color);
        color: var(--text-main);
    }

    .net-steps {
        margin-top: 1.5rem;
        padding-top: 1.25rem;
        border-top: 1px solid var(--border-color);
    }
    .net-steps h3 {
        font-size: 0.85rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
        margin-bottom: 0.75rem;
    }
    .net-steps ol {
        margin-left: 1.2rem;
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
        font-size: 0.86rem;
        color: var(--text-main);
        line-height: 1.5;
    }

    .net-code-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.75rem;
        gap: 0.75rem;
    }
    .net-filename {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--primary);
        background-color: var(--primary-light);
        padding: 0.25rem 0.65rem;
        border-radius: 9999px;
    }
    .net-pre {
        background-color: #0f172a;
        color: #e2e8f0;
        padding: 1rem 1.15rem;
        border-radius: 12px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.78rem;
        line-height: 1.55;
        overflow-x: auto;
        max-height: 460px;
        white-space: pre;
    }

    .net-error {
        border: 1px solid var(--baja);
        color: var(--baja);
        background-color: rgba(220, 38, 38, 0.06);
        border-radius: 12px;
        padding: 0.9rem 1rem;
        margin-bottom: 1.25rem;
        font-size: 0.86rem;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
    @if ($errors->any())
        <div class="net-error">
            <ul style="margin-left: 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="net-grid">
        <div class="net-card">
            <h2>Instalador de Dominio Local (.bat)</h2>
            <p class="net-subtitle">
                Descarga y ejecuta este archivo en cualquier computadora Windows de la red para registrar automáticamente
                el dominio en <code>C:\Windows\System32\drivers\etc\hosts</code> sin editar nada manualmente.
            </p>

            <form method="GET" action="{{ route('configuracion.acceso-red.descargar') }}" id="formAccesoRed">
                <div class="net-field">
                    <label for="inputIp">IP del Servidor</label>
                    <input type="text" id="inputIp" name="ip" value="{{ old('ip', $ip) }}" required placeholder="192.168.60.142">
                </div>

                <div class="net-field">
                    <label for="inputDominio">Dominio Local</label>
                    <input type="text" id="inputDominio" name="dominio" value="{{ old('dominio', $dominio) }}" required placeholder="rh.grupoascencio.local">
                </div>

                <div class="net-actions">
                    <button type="submit" class="net-btn net-btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Descargar configurar_acceso_rh.bat</span>
                    </button>

                    <button type="button" class="net-btn net-btn-secondary" id="btnCopiarBat">
                        Copiar contenido
                    </button>
                </div>
            </form>

            <div class="net-steps">
                <h3>Instrucciones por equipo</h3>
                <ol>
                    <li>Descarga <strong>configurar_acceso_rh.bat</strong> y pásalo al equipo cliente (o descárgalo desde allí entrando por IP).</li>
                    <li>Haz doble clic sobre el archivo y acepta el aviso de <strong>Administrador</strong> de Windows.</li>
                    <li>El script actualizará <code>hosts</code> sin duplicados, limpiará la caché DNS y te permitirá abrir <code>http://<span id="lblDominioUrl">{{ old('dominio', $dominio) }}</span></code> directamente.</li>
                </ol>
            </div>
        </div>

        <div class="net-card">
            <div class="net-code-header">
                <h2 style="margin: 0;">Vista previa del archivo</h2>
                <span class="net-filename">configurar_acceso_rh.bat</span>
            </div>
            <pre class="net-pre" id="previewBat">{{ $previewBat }}</pre>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const inputIp = document.getElementById('inputIp');
        const inputDominio = document.getElementById('inputDominio');
        const previewBat = document.getElementById('previewBat');
        const lblDominioUrl = document.getElementById('lblDominioUrl');
        const btnCopiar = document.getElementById('btnCopiarBat');
        const templateOriginal = previewBat.textContent;
        const ipInicial = @json($ip);
        const dominioInicial = @json($dominio);

        function actualizarVistaPrevia() {
            const ip = (inputIp.value || ipInicial).trim();
            const dominio = (inputDominio.value || dominioInicial).trim().toLowerCase();
            lblDominioUrl.textContent = dominio;
            previewBat.textContent = templateOriginal
                .replace('set "SERVER_IP=' + ipInicial + '"', 'set "SERVER_IP=' + ip + '"')
                .replace('set "DOMINIO=' + dominioInicial + '"', 'set "DOMINIO=' + dominio + '"');
        }

        inputIp.addEventListener('input', actualizarVistaPrevia);
        inputDominio.addEventListener('input', actualizarVistaPrevia);

        btnCopiar.addEventListener('click', function () {
            navigator.clipboard.writeText(previewBat.textContent).then(function () {
                const textoAnterior = btnCopiar.textContent;
                btnCopiar.textContent = '¡Copiado!';
                setTimeout(function () { btnCopiar.textContent = textoAnterior; }, 1800);
            });
        });
    })();
</script>
@endpush
