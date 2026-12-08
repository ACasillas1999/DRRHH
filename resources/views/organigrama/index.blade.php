@extends('layouts.app')

@section('title', 'Organigrama')
@section('page_title', 'Organigrama Corporativo')

@push('styles')
<style>
    .section-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 1.75rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
    }

    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }
    .empty-state { padding: 3rem; text-align: center; color: var(--text-muted); }

    .hidden { display: none !important; }

    /* Tree Chart Corporate Structure */
    .tree-container {
        width: 100%;
        overflow-x: auto;
        padding: 2.5rem 1rem;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        display: block;
        text-align: center;
        min-height: 500px;
    }

    .tree-root {
        display: inline-block;
        text-align: center;
        margin: 0 auto;
        padding: 0 3rem;
    }

    /* CSS tree connector lines */
    .tree-branch {
        display: flex;
        justify-content: center;
        position: relative;
        padding-top: 24px;
        margin: 0;
        list-style: none;
    }

    /* Vertical line from parent */
    .tree-branch::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        width: 2px;
        height: 24px;
        background-color: var(--primary);
    }

    .tree-item {
        position: relative;
        padding: 24px 12px 0 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    /* Horizontal connector lines */
    .tree-item::before, .tree-item::after {
        content: '';
        position: absolute;
        top: 0;
        right: 50%;
        width: 50%;
        height: 24px;
        border-top: 2px solid var(--primary);
    }
    .tree-item::after {
        right: auto;
        left: 50%;
        border-left: 2px solid var(--primary);
    }

    /* Remove connectors for single child */
    .tree-item:only-child::after, .tree-item:only-child::before { display: none; }
    .tree-item:only-child { padding-top: 0; }

    /* Remove connectors from edges */
    .tree-item:first-child::before, .tree-item:last-child::after { border: 0 none; }
    .tree-item:first-child::after { border-radius: 12px 0 0 0; }
    .tree-item:last-child::before {
        border-right: 2px solid var(--primary);
        border-radius: 0 12px 0 0;
    }

    /* Node Cards Styling */
    .tree-node {
        background-color: var(--bg-card);
        border: 2px solid var(--border-color);
        border-radius: 14px;
        padding: 0.85rem 1.25rem;
        box-shadow: var(--shadow-sm);
        text-align: center;
        min-width: 190px;
        max-width: 250px;
        transition: all 0.3s ease;
        z-index: 10;
        position: relative;
    }
    .tree-node:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--primary);
    }

    .node-root {
        background: linear-gradient(135deg, var(--primary), #1e40af);
        color: white;
        border: none;
        font-weight: 800;
        font-size: 1.05rem;
        padding: 1rem 2rem;
        border-radius: 16px;
    }
    .node-root:hover { border-color: transparent; }

    .node-dept {
        border-color: var(--primary);
        background-color: var(--primary-light);
        color: var(--primary);
        font-weight: 700;
    }

    .node-subdept {
        border-color: var(--border-color);
        background-color: var(--bg-card);
        color: var(--text-main);
        text-align: left;
    }

    .node-title {
        font-weight: 700;
        font-size: 0.85rem;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.35rem;
        display: block;
        text-align: center;
    }

    .node-puestos-list {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        margin-top: 0.5rem;
    }

    .node-puesto-item {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        color: var(--text-muted);
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .node-puesto-item:hover {
        background-color: var(--primary-light);
        color: var(--primary);
        border-color: var(--primary);
    }

    /* Nodo del departamento: contenedor con dos botones (un <button> no puede ir dentro de otro):
       .dept-toggle muestra/oculta sus personas y .btn-agregar-persona abre el modal de alta.
       El relleno va en el BOTÓN y no en el div: así todo el recuadro responde al clic
       (si el relleno queda en el div, un clic en el borde cae fuera del botón y "no reacciona"). */
    .tree-node.node-dept { padding: 0; }
    .dept-toggle { display: block; width: 100%; background: none; border: none; padding: 0.85rem 1.25rem; color: inherit; font: inherit; cursor: pointer; }
    .mostrar-personas > .node-dept { background-color: var(--primary); color: white; }
    /* Fila del nodo depto: personas a la izquierda y el botón "+" pegado a su derecha.
       Oculta por defecto; se ve solo con el departamento abierto. Lleva el margen del recuadro
       (el div .node-dept ya no tiene relleno) */
    .dept-fila-personas { display: none; align-items: flex-start; gap: 0.5rem; padding: 0 1.25rem 0.6rem; }
    .mostrar-personas > .node-dept > .dept-fila-personas { display: flex; }
    .dept-fila-personas > .node-personas { margin-top: 0; }
    /* Botón "+": cuadrito del alto de una línea de texto, para alinearse con "Jefe: Nombre" */
    .btn-agregar-persona { flex-shrink: 0; width: 1.4rem; height: 1.4rem; padding: 0; border-radius: 6px; border: 1px dashed currentColor; background: transparent; color: inherit; font-family: inherit; font-size: 1rem; line-height: 1; font-weight: 600; cursor: pointer; }
    .btn-agregar-persona:hover { background-color: rgba(255, 255, 255, 0.15); }

    /* Nombre de la persona como enlace que abre el modal Editar (solo con permiso de Usuarios) */
    .persona-link { background: none; border: none; padding: 0; color: inherit; font: inherit; text-decoration: underline dotted; cursor: pointer; text-align: left; }
    .persona-link:hover { text-decoration: underline; }

    /* Personas a cargo: ocultas por defecto. Se ven solo dentro del departamento
       que tenga la clase .mostrar-personas (la pone el clic). Una clase en el contenedor
       y el CSS muestra todo lo que está adentro: jefes, encargados, gerentes y avisos. */
    .node-personas { display: none; margin-top: 0.5rem; flex-direction: column; gap: 0.2rem; font-size: 0.75rem; text-align: left; }
    .mostrar-personas .node-personas { display: flex; }
    .node-persona { line-height: 1.3; }
    .node-persona .rol { font-weight: 700; }
    .node-persona .sucursal { color: var(--text-muted); }
    .node-personas + .node-puestos-list { border-top: 1px dashed var(--border-color); padding-top: 0.5rem; }
    /* Fila del nodo subdepto: personas a la izquierda (ocupan el ancho libre) y el "+" a la derecha.
       Oculta hasta abrir el departamento, igual que las personas */
    .sub-fila-personas { display: none; align-items: flex-start; gap: 0.5rem; margin-top: 0.5rem; }
    .mostrar-personas .sub-fila-personas { display: flex; }
    .sub-fila-personas > .node-personas { flex: 1; margin-top: 0; }
    /* Línea punteada entre las personas y la lista de puestos (solo con la fila visible) */
    .mostrar-personas .sub-fila-personas + .node-puestos-list { border-top: 1px dashed var(--border-color); padding-top: 0.5rem; }
    /* Nodo fijo de Encargados/Gerentes sin Responsable (borde rojo punteado) */
    /* Título del subdepartamento como botón: se le quita el aspecto de botón del navegador y se
       conserva la línea inferior de .node-title. Todo el ancho del título responde al clic */
    .sub-toggle { width: 100%; background: none; border: none; border-bottom: 1px solid var(--border-color); color: inherit; font-family: inherit; cursor: pointer; }
    /* La "manita" en todo el cuadro: coincide con el borde azul que sale al pasar el puntero */
    .node-subdept { cursor: pointer; }
    /* Subdepartamento abierto por su propio clic: borde azul para saber cuál es */
    .tree-item.mostrar-personas > .node-subdept { border-color: var(--primary); }
    .node-sin-asignar { border-style: dashed; border-color: var(--baja); }
    .node-sin-asignar .node-title { color: var(--baja); }
    .sin-personas { font-style: italic; opacity: 0.85; }
    .ayuda-organigrama { color: var(--text-muted); font-size: 0.8rem; margin-top: 1rem; }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="status-msg status-error">{{ session('error') }}</div>
    @endif
    {{-- Errores de validación al agregar una persona desde el modal --}}
    @if ($errors->any())
        <div class="status-msg status-error">
            <ul style="margin-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="section-card" style="padding-bottom: 0.5rem;">
        <h2 style="font-size: 1.15rem; font-weight:600; margin-bottom:0.5rem;">Organigrama Corporativo de Puestos</h2>
        <p style="color:var(--text-muted); font-size:0.875rem; margin-bottom:2rem;">Estructura jerárquica organizacional del Grupo Ascencio.</p>

        <div class="tree-container">
            <div class="tree-root">
                <!-- Root Node -->
                <div class="tree-node node-root">
                    <span>GRUPO ASCENCIO</span>
                </div>

                <!-- Department Branch -->
                <ul class="tree-branch">
                    @forelse($hierarchy as $dep => $subdeps)
                        @php
                            // Personas a cargo de este departamento (vienen del controlador; puede no haber)
                            $personasDep = $aCargo[$dep] ?? ['jefes' => [], 'subs' => [], 'sinAsignar' => []];
                        @endphp
                        @php
                            // ¿Hay alguien a cargo en este departamento? (para el aviso "Sin personas a cargo")
                            $hayPersonas = count($personasDep['jefes']) || count($personasDep['subs']) || count($personasDep['sinAsignar']);
                            // Alta de persona a cargo: solo con permiso de Usuarios y en departamentos reales
                            $puedeAgregar = $dep !== 'Sin departamento' && auth()->user()?->can('modules.usuarios');
                        @endphp
                        {{-- data-departamento: para reabrir este departamento al regresar de agregar a alguien --}}
                        <li class="tree-item" data-departamento="{{ $dep }}">
                            <div class="tree-node node-dept">
                                {{-- Muestra/oculta SUS personas a cargo (el árbol siempre está desplegado) --}}
                                <button type="button" class="dept-toggle" onclick="togglePersonas(this)">
                                    <span>{{ $dep }}</span>
                                </button>
                                {{-- Fila "personas + botón de agregar": van FUERA del botón de arriba porque cada nombre
                                     puede ser un botón (abre Editar) y un <button> no puede ir dentro de otro.
                                     Es una fila flex para que el "+" quede AL LADO del Jefe y no debajo --}}
                                <div class="dept-fila-personas">
                                    <div class="node-personas">
                                        {{-- Jefe: manda sobre todo el departamento, por eso va en este nodo --}}
                                        @foreach($personasDep['jefes'] as $p)
                                            @include('organigrama._persona', ['etiqueta' => 'Jefe'])
                                        @endforeach
                                        @unless($hayPersonas)
                                            <span class="node-persona sin-personas">Sin personas a cargo</span>
                                        @endunless
                                    </div>
                                    @if($puedeAgregar)
                                        {{-- Solo el símbolo "+": el texto completo va en title (globito al pasar el mouse)
                                             y en aria-label (lo que leen los lectores de pantalla) --}}
                                        <button type="button" class="btn-agregar-persona" data-departamento="{{ $dep }}"
                                                title="Agregar Jefe / Encargado / Gerente"
                                                aria-label="Agregar Jefe / Encargado / Gerente en {{ $dep }}"
                                                onclick="abrirModalCrear(this.dataset.departamento)">+</button>
                                    @endif
                                </div>
                            </div>
                            <ul class="tree-branch">
                                @foreach($subdeps as $sub => $puestosList)
                                    @php $personasSub = $personasDep['subs'][$sub] ?? []; @endphp
                                    <li class="tree-item">
                                        {{-- Todo el cuadro responde al clic (clicSubdepartamento), no solo el título --}}
                                        <div class="tree-node node-subdept" onclick="clicSubdepartamento(event, this)">
                                            {{-- El título sigue siendo <button> (sin onclick propio: su clic sube al cuadro) para que
                                                 el subdepartamento se pueda abrir también con el teclado (Tab + Enter) --}}
                                            <button type="button" class="node-title sub-toggle">{{ $sub }}</button>
                                            {{-- Fila "personas + botón de agregar" (igual que en el nodo del departamento).
                                                 Se dibuja si hay personas o si el usuario puede agregar --}}
                                            @if(count($personasSub) || $puedeAgregar)
                                                <div class="sub-fila-personas">
                                                    {{-- Encargado y Gerente: mandan sobre su subdepartamento --}}
                                                    <div class="node-personas">
                                                        @foreach(['Encargado', 'Gerente'] as $rol)
                                                            @foreach($personasSub[$rol] ?? [] as $p)
                                                                {{-- El Gerente además se limita a su sucursal --}}
                                                                @include('organigrama._persona', ['etiqueta' => $rol, 'conSucursal' => $rol === 'Gerente'])
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                    {{-- Mismo botón y misma función que el del departamento: abre el modal de alta con el
                                                         Departamento fijo. NO amarra a la persona a este subdepartamento: eso lo decide
                                                         el campo Subdepartamento del modal --}}
                                                    @if($puedeAgregar)
                                                        <button type="button" class="btn-agregar-persona" data-departamento="{{ $dep }}"
                                                                title="Agregar Jefe / Encargado / Gerente"
                                                                aria-label="Agregar Jefe / Encargado / Gerente en {{ $dep }}"
                                                                onclick="abrirModalCrear(this.dataset.departamento)">+</button>
                                                    @endif
                                                </div>
                                            @endif
                                            @if(count($puestosList))
                                                <div class="node-puestos-list">
                                                    @foreach($puestosList as $puesto)
                                                        <div class="node-puesto-item" title="{{ $puesto->Descripcion ?: 'Sin descripción' }}">
                                                            {{ $puesto->Nombre_Puesto }}
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                                {{-- Nodo FIJO para Encargados/Gerentes sin Responsable: el título siempre se ve
                                     (aviso para RH) y los nombres solo con el clic, como en los demás nodos.
                                     No se oculta el <li> completo porque un <li> oculto sigue contando como
                                     :last-child y deja colgando la línea del nodo vecino. --}}
                                @if(count($personasDep['sinAsignar']))
                                    <li class="tree-item">
                                        <div class="tree-node node-subdept node-sin-asignar" onclick="clicSubdepartamento(event, this)">
                                            <button type="button" class="node-title sub-toggle">Sin subdepartamento asignado</button>
                                            <div class="node-personas">
                                                @foreach($personasDep['sinAsignar'] as $p)
                                                    @include('organigrama._persona', ['etiqueta' => $p->Rol])
                                                @endforeach
                                            </div>
                                        </div>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @empty
                        <li style="list-style: none;">
                            <p class="empty-state">No hay datos de estructura organizativa disponibles.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
        <p class="ayuda-organigrama">Haz clic en un departamento para ver a sus personas a cargo (Jefe, Encargados y Gerentes).</p>
    </div>

    {{-- Modal "Agregar Usuario" compartido con Usuarios. Va FUERA del árbol: los nodos usan
         transform al pasar el mouse y eso rompería el position: fixed del modal. --}}
    @can('modules.usuarios')
        @include('usuarios._modal-crear', ['origen' => 'organigrama'])
        {{-- Editar depende del de Crear (CSS y funciones JS): siempre después --}}
        @include('usuarios._modal-editar', ['origen' => 'organigrama'])
    @endcan
@endsection

@push('scripts')
<script>
    // Muestra las personas a cargo del nodo clickeado y oculta las de los demás (solo uno a la vez).
    // Sirve para los dos niveles porque la clase .mostrar-personas se pone en el <li> MÁS CERCANO al botón:
    //   - clic en un departamento    -> su <li> contiene todo: Jefe + personas de todos sus subdepartamentos
    //   - clic en un subdepartamento -> su <li> solo contiene lo suyo: sus personas y su "+"
    // No consulta al servidor: todo ya viene en la página; el CSS muestra lo que esté dentro del <li> marcado.
    // Sin flecha: el nodo abierto se distingue por el color (depto azul, subdepto con borde azul).
    function togglePersonas(elemento) {
        const nodo = elemento.closest('li.tree-item'); // <li> del departamento o del subdepartamento
        const estabaVisible = nodo.classList.contains('mostrar-personas');

        document.querySelectorAll('.mostrar-personas').forEach(li => {
            li.classList.remove('mostrar-personas');
        });

        // Si ya estaba visible, el clic solo lo oculta
        if (!estabaVisible) {
            nodo.classList.add('mostrar-personas');
        }
    }

    // Clic en cualquier parte del cuadro de un subdepartamento: muestra/oculta SOLO sus personas y su "+".
    // El clic en algo de adentro "sube" (burbujea) hasta el cuadro; por eso se revisa dónde cayó:
    // si fue en un nombre (abre Editar) o en el "+" (abre Agregar), ese botón hace lo suyo y aquí no se hace nada.
    function clicSubdepartamento(evento, cuadro) {
        if (evento.target.closest('.persona-link, .btn-agregar-persona')) return;
        togglePersonas(cuadro);
    }

    // Al regresar de agregar a alguien (?abrir=DEPTO) se deja ese departamento abierto
    // para ver a la persona nueva en su lugar.
    (function () {
        const abrir = @json($abrir ?? '');
        if (!abrir) return;
        const li = [...document.querySelectorAll('li.tree-item[data-departamento]')]
            .find(el => el.dataset.departamento === abrir);
        if (li) {
            togglePersonas(li.querySelector('.dept-toggle'));
            li.scrollIntoView({ block: 'center', inline: 'center' });
        }
    })();
</script>
@endpush
