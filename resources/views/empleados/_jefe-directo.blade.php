{{--
    Campo "Jefe Directo" → laborales_empleado.Jefe_Directo_ID (FK a usuarios.ID, columna solo de DRRHH).
    Lo usan Agregar empleado y Editar datos laborales. Opcional: "Sin jefe directo" guarda NULL.
    Variables: $opcionesJefe = [ID => texto] (LaboralEmpleado::opcionesJefeDirecto());
               $valorJefe = jefe guardado (en Editar); old() tiene prioridad si falló la validación.
--}}
@php $jefeActual = (string) old('Jefe_Directo_ID', $valorJefe ?? ''); @endphp
<div class="campo"><label>Jefe Directo</label>
    <select name="Jefe_Directo_ID">
        <option value="">Sin jefe directo</option>
        @foreach ($opcionesJefe as $idUsuario => $texto)
            <option value="{{ $idUsuario }}" @selected($jefeActual === (string) $idUsuario)>{{ $texto }}</option>
        @endforeach
    </select>
</div>
