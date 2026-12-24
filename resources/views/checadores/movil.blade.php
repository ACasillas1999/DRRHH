@extends('layouts.app')

@section('title', 'Checadas Móviles')
@section('page_title', 'Checadas Móviles (Selfie + GPS)')

@push('styles')
<style>
    .cm-status { border-radius: 12px; padding: 0.9rem 1rem; margin-bottom: 1.25rem; font-weight: 600; font-size: 0.88rem; }
    .cm-ok { border: 1px solid var(--activo); color: var(--activo); background: rgba(22, 163, 74, 0.06); }
    .cm-err { border: 1px solid var(--baja); color: var(--baja); background: rgba(220, 38, 38, 0.06); }

    .cm-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.9rem;
        margin-bottom: 1.25rem;
    }
    .cm-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        align-items: center;
    }
    .cm-input, .cm-select {
        padding: 0.55rem 0.8rem;
        border-radius: 10px;
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.86rem;
    }
    .cm-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.58rem 1rem;
        border-radius: 10px;
        border: 1px solid transparent;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .cm-btn-primary { background: var(--primary); color: #fff; }
    .cm-btn-secondary { background: var(--bg-card); border-color: var(--border-color); color: var(--text-main); }

    .cm-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 18px;
        box-shadow: var(--shadow-sm);
        overflow-x: auto;
        margin-bottom: 1.5rem;
    }
    .cm-table { width: 100%; border-collapse: collapse; }
    .cm-table thead th {
        text-align: left;
        font-size: 0.7rem;
        text-transform: uppercase;
        color: var(--text-muted);
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
    }
    .cm-table tbody td {
        padding: 0.65rem 1rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.85rem;
        vertical-align: middle;
    }
    .cm-table tbody tr:last-child td { border-bottom: none; }

    .cm-thumb {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        object-fit: cover;
        cursor: pointer;
        border: 1px solid var(--border-color);
    }
    .cm-pill {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .cm-in { background: rgba(22, 163, 74, 0.14); color: #15803d; }
    .cm-out { background: var(--primary-light); color: var(--primary); }
    .cm-link { color: var(--primary); font-weight: 600; text-decoration: none; }
    .cm-link:hover { text-decoration: underline; }

    .cm-pin-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 18px;
        padding: 1.25rem 1.4rem;
        box-shadow: var(--shadow-sm);
    }
    .cm-pin-form {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: end;
        margin-top: 0.85rem;
    }
    .cm-pin-field { display: flex; flex-direction: column; gap: 0.3rem; }
    .cm-pin-field label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); }

    .cm-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.75);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 1rem;
    }
    .cm-modal.open { display: flex; }
    .cm-modal-box {
        background: var(--bg-card);
        border-radius: 18px;
        padding: 1rem;
        max-width: 520px;
        width: 100%;
        text-align: center;
    }
    .cm-modal-box img {
        max-width: 100%;
        max-height: 70vh;
        border-radius: 12px;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="cm-status cm-ok">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="cm-status cm-err">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="cm-top">
        <form method="GET" action="{{ route('checadores.movil.index') }}" class="cm-filters">
            <input type="date" name="fecha" class="cm-input" value="{{ $fecha }}">
            <select name="tipo" class="cm-select">
                <option value="">Todos los tipos</option>
                <option value="ENTRADA" {{ $tipo === 'ENTRADA' ? 'selected' : '' }}>Entrada</option>
                <option value="SALIDA" {{ $tipo === 'SALIDA' ? 'selected' : '' }}>Salida</option>
            </select>
            <input type="text" name="q" class="cm-input" value="{{ $busqueda }}" placeholder="Buscar empleado o #...">
            <button type="submit" class="cm-btn cm-btn-primary">Filtrar</button>
            <a href="{{ route('checadores.movil.index') }}" class="cm-btn cm-btn-secondary">Hoy</a>
        </form>

        <div style="display: flex; flex-wrap: wrap; gap: 0.6rem;">
            <a href="{{ route('checadores.movil.accesos') }}" class="cm-btn cm-btn-primary">
                Administrar Accesos y PINs
            </a>
            <a href="{{ route('checador-movil.login') }}" target="_blank" class="cm-btn cm-btn-secondary">
                Abrir portal móvil
            </a>
        </div>
    </div>

    <div class="cm-card">
        <table class="cm-table">
            <thead>
                <tr>
                    <th>Selfie</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Tipo</th>
                    <th>N° Emp</th>
                    <th>Empleado</th>
                    <th>Sucursal</th>
                    <th>Ubicación GPS</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($checadas as $ch)
                    <tr>
                        <td>
                            <img class="cm-thumb"
                                 src="{{ route('checadores.movil.foto', ['id' => $ch->id]) }}"
                                 alt="Selfie"
                                 onclick="verFotoMovil('{{ route('checadores.movil.foto', ['id' => $ch->id]) }}', '{{ e($ch->Nombre_Completo ?: ('#' . $ch->N_Empleado)) }} — {{ $ch->tipo }} {{ substr((string) $ch->hora, 0, 5) }}')">
                        </td>
                        <td>{{ $ch->fecha?->format('d/m/Y') }}</td>
                        <td><strong>{{ substr((string) $ch->hora, 0, 5) }}</strong></td>
                        <td>
                            <span class="cm-pill {{ $ch->tipo === 'ENTRADA' ? 'cm-in' : 'cm-out' }}">{{ $ch->tipo }}</span>
                        </td>
                        <td>{{ $ch->N_Empleado }}</td>
                        <td>{{ $ch->Nombre_Completo ?: '—' }}</td>
                        <td>{{ $ch->Sucursal ?: '—' }}</td>
                        <td>
                            <a class="cm-link"
                               href="https://www.google.com/maps?q={{ $ch->latitud }},{{ $ch->longitud }}"
                               target="_blank" rel="noopener">
                                {{ number_format($ch->latitud, 5) }}, {{ number_format($ch->longitud, 5) }}
                            </a>
                            @if ($ch->precision_metros !== null)
                                <span style="font-size: 0.74rem; color: var(--text-muted);">(±{{ $ch->precision_metros }} m)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                            No hay checadas móviles registradas con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($checadas->hasPages())
        <div style="margin-bottom: 1.5rem;">{{ $checadas->links() }}</div>
    @endif

    <div class="cm-modal" id="modalFotoMovil" onclick="if(event.target===this) this.classList.remove('open')">
        <div class="cm-modal-box">
            <div id="modalFotoTitulo" style="font-weight: 700; margin-bottom: 0.75rem; font-size: 0.92rem;"></div>
            <img id="modalFotoImg" src="" alt="Evidencia selfie">
            <div style="margin-top: 0.85rem;">
                <button type="button" class="cm-btn cm-btn-secondary" onclick="document.getElementById('modalFotoMovil').classList.remove('open')">Cerrar</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function verFotoMovil(url, titulo) {
        document.getElementById('modalFotoImg').src = url;
        document.getElementById('modalFotoTitulo').textContent = titulo;
        document.getElementById('modalFotoMovil').classList.add('open');
    }
    function togglePinInput(accion) {
        const wrap = document.getElementById('wrapPinNuevo');
        const input = document.getElementById('pinNuevo');
        const esReset = accion === 'resetear';
        wrap.style.display = esReset ? 'none' : 'flex';
        input.required = !esReset;
    }
</script>
@endpush
