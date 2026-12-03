{{--
    Una persona a cargo dentro de un nodo del organigrama: "Rol: Nombre (Sucursal)".
    Con permiso de Usuarios el nombre es un botón que abre el modal Editar (partial usuarios._modal-editar).

    Variables: $p (fila de la consulta de PuestoController::organigrama), $etiqueta (texto del rol),
               $conSucursal (true solo para Gerente: muestra su sucursal)
--}}
<span class="node-persona">
    <span class="rol">{{ $etiqueta }}:</span>
    @can('modules.usuarios')
        @php
            // Solo los datos que necesita el modal (nunca la contraseña)
            $datosUsuario = [
                'ID' => $p->ID,
                'Username' => $p->Username,
                'Nombre' => $p->Nombre,
                'Correo' => $p->Correo,
                'Telefono' => $p->Telefono,
                'Rol' => $p->Rol,
                'Departamento' => $p->Departamento,
                'Responsable' => $p->Responsable,
            ];
        @endphp
        {{-- La directiva json escapa comillas y < > &: es seguro dentro del atributo con comillas simples --}}
        <button type="button" class="persona-link" title="Editar a {{ $p->Nombre }}"
                data-usuario='@json($datosUsuario)'
                onclick="abrirModalEditar(JSON.parse(this.dataset.usuario))">{{ $p->Nombre }}</button>
    @else
        {{ $p->Nombre }}
    @endcan
    @if(!empty($conSucursal) && $p->Fisica)
        <span class="sucursal">({{ $p->Fisica }})</span>
    @endif
</span>
