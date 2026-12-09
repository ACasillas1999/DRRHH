{{--
    Modal "Agregar Usuario" compartido (partial). Lo incluyen:
      - usuarios/index      -> @include('usuarios._modal-crear', [...])
      - organigrama/index   -> con origen 'organigrama' (departamento fijo y solo roles a cargo)

    Variables que recibe:
      $departamentos                Lista de departamentos para el select
      $rolesCrear                   Roles que se pueden escoger
      $subdepartamentosPorDepartamento  Opciones de "Subdepartamento" (Puesto::subdepartamentosPorDepartamento())
      $responsablesPorDepartamento      Opciones de "Responsable" (Responsable::opcionesPorDepartamento())
      $origen                           null (Usuarios) | 'organigrama' (regresa al organigrama al guardar)

    Tipo de alta (solo organigrama, 4º parámetro de abrirModalCrear):
      'departamento'    -> "+" del departamento: solo rol Jefe, sin subdepartamento (el Jefe manda en todo el depto)
      'subdepartamento' -> "+" de un subdepartamento: solo Encargado/Gerente; Subdepartamento = ese o "Sin subdepartamento"
      null              -> Usuarios: todos los roles y todos los campos libres, como siempre
    El servidor (UsuarioController::store) vuelve a revisar la misma regla con el campo "alta".

    También trae las funciones JS llenarSubdepartamentos(), llenarResponsables(), alCambiarDepartamento()
    y normalizar(), que el modal Editar reutiliza (están en la misma página).
--}}
@php $origen = $origen ?? null; @endphp

@push('styles')
<style>
    /* Estilos del modal (compartidos por Agregar y, en usuarios/index, por Editar) */
    .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.6rem 1.1rem; border-radius: 10px; font-weight: 600; font-size: 0.875rem; text-decoration: none; border: 1px solid transparent; cursor: pointer; }
    .btn-primary { background-color: var(--primary); color: white; }
    .btn-secundario { background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main); }
    .modal-overlay { display: none; position: fixed; inset: 0; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 200; padding: 1rem; }
    .modal-box { background-color: var(--bg-card); border-radius: 16px; padding: 1.75rem; max-width: 460px; width: 100%; border: 1px solid var(--border-color); display: flex; flex-direction: column; gap: 1rem; max-height: 90vh; overflow-y: auto; text-align: left; }
    .modal-box h3 { font-size: 1.1rem; font-weight: 600; }
    .campo label { display: block; font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 0.35rem; }
    .campo input, .campo select { width: 100%; padding: 0.5rem 0.65rem; border-radius: 8px; border: 1px solid var(--border-color); background-color: var(--bg-page); color: var(--text-main); font-family: inherit; font-size: 0.85rem; }
    .campo select:disabled { opacity: 0.75; }
    .form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem; }
    .errores { background-color: rgba(220,38,38,0.05); border: 1px solid var(--baja); color: var(--baja); border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.8rem; }
</style>
@endpush

<div id="modalCrear" class="modal-overlay">
    <div class="modal-box">
        <h3>Agregar Usuario</h3>
        <form method="POST" action="{{ route('usuarios.store') }}">
            @csrf
            {{-- Marca para reabrir este modal si la validación falla --}}
            <input type="hidden" name="form_crear" value="1">
            @if($origen)
                <input type="hidden" name="origen" value="{{ $origen }}">
            @endif
            {{-- Tipo de alta del organigrama ('departamento' | 'subdepartamento'). Lo llena abrirModalCrear;
                 deshabilitado no se envía (Usuarios) --}}
            <input type="hidden" name="alta" id="crearAlta" disabled>

            {{-- old(): Laravel recuerda lo capturado si la validación falla y regresa a la página --}}
            <div class="campo"><label>Nombre de Usuario</label><input type="text" name="username" value="{{ old('username') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Nombre</label><input type="text" name="nombre" value="{{ old('nombre') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Correo</label><input type="email" name="correo" value="{{ old('correo') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Teléfono</label><input type="text" name="telefono" value="{{ old('telefono') }}"></div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Rol</label>
                {{-- Las opciones se filtran con JS según el tipo de alta (filtrarRoles) --}}
                <select name="rol" id="crearRol" required>
                    @foreach($rolesCrear as $r)
                        <option value="{{ $r }}" @selected(old('rol') === $r)>{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Departamento</label>
                <select name="departamento" id="crearDepartamento" onchange="alCambiarDepartamento('crear')">
                    <option value="">Seleccione un departamento</option>
                    @foreach($departamentos as $dep)
                        <option value="{{ $dep }}" @selected(old('departamento') === $dep)>{{ $dep }}</option>
                    @endforeach
                </select>
                {{-- Departamento fijo (organigrama): el select se deshabilita (no se envía) y este
                     campo oculto manda el valor. Empieza deshabilitado para no enviarse en Usuarios. --}}
                <input type="hidden" name="departamento" id="crearDepartamentoFijo" disabled>
            </div>
            {{-- "Subdepartamento": campo directo. Lista TODOS los subdepartamentos del departamento (salen de
                 los puestos) y guarda el texto en usuarios.SubDepartamento. Es el que lee el Organigrama --}}
            <div class="campo" id="crearCampoSubdepartamento" style="margin-top:0.75rem;">
                <label>Subdepartamento</label>
                <select name="subdepartamento" id="crearSubdepartamento" disabled>
                    <option value="">Seleccione un departamento primero</option>
                </select>
                {{-- Subdepartamento del cuadro donde se dio "+" (organigrama). No se guarda: solo sirve para
                     volver a armar las 2 opciones si la validación falla y el modal se reabre --}}
                <input type="hidden" name="sub_cuadro" id="crearSubCuadro" disabled>
            </div>
            {{-- Campo del legacy: guarda el ID de responsables en usuarios.Responsable. Se conserva porque
                 el legacy filtra Incidencias y Vacaciones con él. El Organigrama solo lo usa de respaldo
                 cuando el Subdepartamento de arriba está vacío --}}
            <div class="campo" style="margin-top:0.75rem;">
                <label>Responsable</label>
                <select name="responsable" id="crearResponsable" disabled>
                    <option value="">Seleccione un departamento primero</option>
                </select>
            </div>
            <div class="campo" style="margin-top:0.75rem;"><label>Contraseña</label><input type="password" name="password" required></div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <button type="button" class="btn btn-secundario" onclick="cerrarModalCrear()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Opciones de los dos selects que dependen del departamento (vienen del controlador, ya con la página).
    // La directiva json de Blade escapa el contenido para que sea seguro dentro de <script>.
    // (No escribir la directiva con arroba en comentarios: Blade la ejecuta aunque esté en un comentario JS.)
    //   subdepartamentosPorDepartamento: { DEPTO: ['COMPRAS', 'LOGISTICA', ...] }   -> salen de los puestos
    //   responsablesPorDepartamento:     { DEPTO: [{ id, texto }, ...] }            -> tabla responsables
    const subdepartamentosPorDepartamento = @json($subdepartamentosPorDepartamento);
    const responsablesPorDepartamento = @json($responsablesPorDepartamento);

    // Misma normalización que los modelos Puesto y Responsable (sin acentos, mayúsculas, sin espacios extra)
    function normalizar(texto) {
        return (texto || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toUpperCase().trim();
    }

    // Llena el select "Subdepartamento" (directo) según el departamento elegido. Instantáneo (sin fetch).
    // "seleccionado" = subdepartamento que ya tiene el usuario (Editar), el del cuadro donde se dio "+"
    // (Organigrama) o lo capturado si falló la validación. Si no aparece en la lista se agrega como
    // "valor actual" para que guardar NUNCA lo borre.
    function llenarSubdepartamentos(prefijo, seleccionado = null) {
        const departamento = document.getElementById(prefijo + 'Departamento').value;
        const select = document.getElementById(prefijo + 'Subdepartamento');
        const opciones = subdepartamentosPorDepartamento[normalizar(departamento)] || [];
        const actual = seleccionado ? String(seleccionado).trim() : '';

        select.innerHTML = '';

        if (!departamento && !actual) {
            select.add(new Option('Seleccione un departamento primero', ''));
            select.disabled = true;   // deshabilitado -> no se envía -> se guarda vacío
            return;
        }

        if (opciones.length === 0 && !actual) {
            select.add(new Option('Este departamento no tiene subdepartamentos', ''));
            select.disabled = true;
            return;
        }

        // new Option(texto, valor, porDefecto, seleccionada) escribe el texto como texto plano: sin riesgo de XSS.
        // Se compara normalizado para que "Conexion " y "CONEXION" cuenten como el mismo.
        let encontrado = false;
        select.add(new Option('Sin subdepartamento', ''));
        opciones.forEach(sub => {
            const esActual = actual !== '' && normalizar(sub) === normalizar(actual);
            if (esActual) encontrado = true;
            select.add(new Option(sub, sub, false, esActual));
        });

        if (actual && !encontrado) {
            select.add(new Option(actual + ' (valor actual)', actual, false, true));
        }
        select.disabled = false;
    }

    // Llena el select "Responsable" según el departamento elegido.
    // "seleccionado" = ID de responsables que ya tiene el usuario; si no está en la lista se agrega
    // como "valor actual" para que guardar NUNCA lo borre.
    function llenarResponsables(prefijo, seleccionado = null) {
        const departamento = document.getElementById(prefijo + 'Departamento').value;
        const select = document.getElementById(prefijo + 'Responsable');
        const opciones = responsablesPorDepartamento[normalizar(departamento)] || [];
        const actual = seleccionado ? String(seleccionado) : '';

        select.innerHTML = '';

        if (!departamento && !actual) {
            select.add(new Option('Seleccione un departamento primero', ''));
            select.disabled = true;
            return;
        }

        if (opciones.length === 0 && !actual) {
            // Igual que el legacy: deshabilitado -> no se envía -> se guarda vacío
            select.add(new Option('No hay responsables disponibles', ''));
            select.disabled = true;
            return;
        }

        select.add(new Option('Seleccione un responsable', ''));
        opciones.forEach(o => select.add(new Option(o.texto, o.id, false, o.id === actual)));

        if (actual && !opciones.some(o => o.id === actual)) {
            select.add(new Option('Valor actual (ID ' + actual + ')', actual, false, true));
        }
        select.disabled = false;
    }

    // Al cambiar de departamento a mano: los dos selects se vuelven a llenar SIN nada elegido,
    // porque lo que estaba elegido era del departamento anterior.
    function alCambiarDepartamento(prefijo) {
        llenarSubdepartamentos(prefijo);
        llenarResponsables(prefijo);
    }

    // Roles que permite cada tipo de alta del organigrama (null = todos los de la lista)
    const ROLES_POR_ALTA = {
        departamento: ['Jefe'],
        subdepartamento: ['Encargado', 'Gerente'],
    };
    // Copia de TODAS las opciones de Rol tal como vienen del servidor, para poder volver a ponerlas
    // (el mismo modal se puede abrir desde un departamento y luego desde un subdepartamento)
    const rolesOriginales = [...document.getElementById('crearRol').options].map(o => o.value);

    // Deja en el select "Rol" solo los roles del tipo de alta. Si el que estaba elegido sigue
    // permitido (p. ej. lo capturado antes de un error), se conserva
    function filtrarRoles(tipoAlta) {
        const select = document.getElementById('crearRol');
        const anterior = select.value;
        const permitidos = ROLES_POR_ALTA[tipoAlta] || null;
        const roles = permitidos ? rolesOriginales.filter(r => permitidos.includes(r)) : rolesOriginales;

        select.innerHTML = '';
        roles.forEach(r => select.add(new Option(r, r, false, r === anterior)));
        if (roles.length === 0) {
            // El rol no existe en /roles: sin opciones, "required" no deja guardar
            select.add(new Option('No hay roles disponibles', ''));
        }
    }

    // Abre el modal.
    //   departamentoFijo (organigrama): deja el departamento puesto y bloqueado.
    //   subdepartamento: el del cuadro donde se dio "+" (o lo capturado si falló la validación).
    //   tipoAlta (organigrama): 'departamento' | 'subdepartamento' | null (ver comentario de arriba del archivo)
    //   subCuadroInicial: solo al reabrir tras un error: el subdepartamento del cuadro (old('sub_cuadro'))
    function abrirModalCrear(departamentoFijo = null, responsable = null, subdepartamento = null, tipoAlta = null, subCuadroInicial = null) {
        const select = document.getElementById('crearDepartamento');
        const fijo = document.getElementById('crearDepartamentoFijo');

        if (departamentoFijo) {
            // Si el departamento no está en la lista (p. ej. solo existe en usuarios), se agrega
            if (![...select.options].some(o => o.value === departamentoFijo)) {
                select.add(new Option(departamentoFijo, departamentoFijo));
            }
            select.value = departamentoFijo;
            select.disabled = true;      // se ve, pero no se puede cambiar ni se envía
            fijo.value = departamentoFijo;
            fijo.disabled = false;       // este es el que se envía
        } else {
            select.disabled = false;
            fijo.disabled = true;
        }

        llenarSubdepartamentos('crear', subdepartamento);
        llenarResponsables('crear', responsable);

        // Tipo de alta: qué roles se pueden escoger y qué pasa con el subdepartamento
        const alta = document.getElementById('crearAlta');
        alta.value = tipoAlta || '';
        alta.disabled = !tipoAlta;   // en Usuarios no se envía
        filtrarRoles(tipoAlta);

        const campoSub = document.getElementById('crearCampoSubdepartamento');
        const selectSub = document.getElementById('crearSubdepartamento');
        const subCuadro = document.getElementById('crearSubCuadro');
        campoSub.style.display = '';
        subCuadro.disabled = true;
        subCuadro.value = '';
        if (tipoAlta === 'departamento') {
            // Jefe: no lleva subdepartamento. Se esconde y se deshabilita (no se envía -> se guarda NULL)
            campoSub.style.display = 'none';
            selectSub.disabled = true;
        } else if (tipoAlta === 'subdepartamento') {
            // Encargado/Gerente: solo 2 opciones, el subdepartamento del cuadro (elegido de entrada)
            // o "Sin subdepartamento" (hay personas que están en el área pero sin subdepartamento).
            // subCuadro recuerda el del cuadro por si el modal se reabre tras un error con "Sin subdepartamento"
            const delCuadro = subCuadroInicial || subdepartamento || '';
            subCuadro.value = delCuadro;
            subCuadro.disabled = false;
            selectSub.innerHTML = '';
            selectSub.add(new Option(delCuadro, delCuadro, false, (subdepartamento || '') !== ''));
            selectSub.add(new Option('Sin subdepartamento', '', false, (subdepartamento || '') === ''));
            selectSub.disabled = false;
        }

        document.getElementById('modalCrear').style.display = 'flex';
    }

    function cerrarModalCrear() {
        document.getElementById('modalCrear').style.display = 'none';
    }

    @if($errors->any() && old('form_crear'))
        // La validación falló al agregar: se reabre el modal con lo capturado (old)
        abrirModalCrear(@json($origen === 'organigrama' ? old('departamento') : null), @json(old('responsable')), @json(old('subdepartamento')), @json($origen === 'organigrama' ? old('alta') : null), @json($origen === 'organigrama' ? old('sub_cuadro') : null));
    @endif
</script>
@endpush
