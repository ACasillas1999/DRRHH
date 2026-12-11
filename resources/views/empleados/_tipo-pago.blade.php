{{--
    Campo "Tipo de Pago" (Semanal / Quincenal) → laborales_empleado.Tipo_Pago (columna solo de DRRHH).
    Lo usan Agregar empleado (crear) y Editar datos laborales, para que los dos se vean y validen igual.
    Variable opcional: $valorTipoPago = valor guardado (en Editar); old() tiene prioridad si falló la validación.
    Radio buttons: mismo name = solo se puede marcar uno; required en el primero basta para todo el grupo.
--}}
@php $tipoPagoActual = old('Tipo_Pago', $valorTipoPago ?? null); @endphp
<div class="campo">
    <label>Tipo de Pago *</label>
    <div class="opciones-pago">
        @foreach (\App\Models\LaboralEmpleado::TIPOS_PAGO as $tipo)
            <label class="opcion-pago">
                <input type="radio" name="Tipo_Pago" value="{{ $tipo }}" @checked($tipoPagoActual === $tipo) @required($loop->first)>
                {{ $tipo }}
            </label>
        @endforeach
    </div>
</div>

@once
    @push('styles')
    <style>
        /* .campo label es block/mayúsculas y .campo input ocupa el 100%: aquí se regresa a normal para los radios */
        .opciones-pago { display: flex; gap: 1.25rem; padding: 0.45rem 0; }
        .campo .opcion-pago {
            display: inline-flex; align-items: center; gap: 0.4rem; margin: 0;
            font-size: 0.85rem; font-weight: 500; text-transform: none; letter-spacing: normal;
            color: var(--text-main); cursor: pointer;
        }
        .campo .opcion-pago input { width: auto; padding: 0; margin: 0; cursor: pointer; }
    </style>
    @endpush
@endonce
