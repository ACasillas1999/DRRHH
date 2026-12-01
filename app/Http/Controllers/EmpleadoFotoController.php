<?php

namespace App\Http\Controllers;

use App\Models\Personal;
use App\Models\RutaDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmpleadoFotoController extends Controller
{
    /**
     * Port de la subida de foto de Detalles_Empleado.php: guarda en la carpeta del legacy
     * (RH/Fotos_Empleados) y con su mismo formato de ruta, para que ambas apps vean la foto.
     */
    public function store(Request $request, string $n_empleado): RedirectResponse
    {
        // Mismos formatos que el legacy ($allowedTypes)
        $request->validate([
            'foto_perfil' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'foto_perfil.mimes' => 'Solo se permiten formatos de imagen JPG, JPEG, PNG, GIF, y WEBP.',
        ]);

        // Carpeta física del legacy: C:/xampp/htdocs/RH/Fotos_Empleados
        $carpeta = rtrim(config('legacy.path'), '/') . '/Fotos_Empleados';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        // Desviación del legacy (arregla el bug de fotos): el legacy guarda con el nombre original
        // del archivo, así dos empleados con "WhatsApp Image.jpeg" se pisan la foto. Aquí se usa un
        // nombre identificativo: <N_Empleado>_<NOMBRE>_<AAAAMMDDHHMMSS>.<ext>
        // Ej: 942_JUAN_PEREZ_LOPEZ_20261201184700.jpg
        // El legacy lee la ruta guardada en Ruta_Foto_Empleado, así que ve la foto sin problema.
        // PENDIENTE: aplicar el mismo nombre en el legacy (Detalles_Empleado.php).
        $archivo = $request->file('foto_perfil');

        // Str::slug quita acentos/ñ y cambia espacios por "_"; strtoupper lo deja en mayúsculas
        $personal = Personal::where('N_Empleado', $n_empleado)->first();
        $nombre = $personal ? strtoupper(Str::slug((string) $personal->Nombre_Completo, '_')) : '';
        $nombre = trim(substr($nombre, 0, 60), '_'); // límite para nombres muy largos

        $extension = strtolower($archivo->getClientOriginalExtension());
        $fecha = now('America/Mexico_City')->format('YmdHis'); // hora de México (regla de la BD compartida)

        // Si no se encuentra el nombre, queda solo número y fecha
        $base = $nombre !== '' ? "{$n_empleado}_{$nombre}_{$fecha}" : "{$n_empleado}_{$fecha}";

        // Red de seguridad: si se sube dos veces en el mismo segundo, se agrega _1, _2...
        // La foto anterior NO se borra (se conserva por si hay que recuperarla).
        $nombreArchivo = "{$base}.{$extension}";
        $i = 1;
        while (file_exists($carpeta . '/' . $nombreArchivo)) {
            $nombreArchivo = "{$base}_{$i}.{$extension}";
            $i++;
        }
        $archivo->move($carpeta, $nombreArchivo);

        // Misma ruta que guarda el legacy ("/RH/Fotos_Empleados/...")
        RutaDocumento::updateOrCreate(
            ['N_Empleado' => $n_empleado],
            ['Ruta_Foto_Empleado' => '/RH/Fotos_Empleados/' . $nombreArchivo]
        );

        return redirect()->route('empleados.show', $n_empleado)->with('status', 'Foto actualizada correctamente.');
    }

}
