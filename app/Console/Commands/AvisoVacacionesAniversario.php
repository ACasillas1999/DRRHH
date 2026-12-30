<?php

namespace App\Console\Commands;

use App\Models\VacacionAvisoAniversario;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 12-21: aviso por WhatsApp "te quedan 90 días para tomar tus vacaciones".
 *
 * Reglas (decisiones del usuario 12-21):
 * - Aviso a los 90 días del aniversario de ingreso; el plazo vence a los 180 días del aniversario.
 * - Solo al EMPLEADO (personales.Celular o Telefono), solo ACTIVOS y solo si tiene saldo > 0.
 * - Si el día del aviso ya pasó pero el plazo sigue vigente (servidor apagado o primera vez), se manda
 *   igual con los días reales que le quedan. Si el plazo ya venció, no se manda.
 * - FALLIDO se reintenta en la siguiente corrida; SIN_TELEFONO solo cuando ya tenga número.
 * - Una fila por empleado + aniversario en vacaciones_avisos_aniversario (nunca se repite un ENVIADO).
 * - 12-22 ARRANQUE: la primera corrida real en cada servidor guarda su fecha (fila Tipo = ARRANQUE) y
 *   solo se avisa a aniversarios de esa fecha en adelante. Así al activarlo en producción no sale nada
 *   de golpe: cada empleado empieza a recibirlo desde su SIGUIENTE aniversario. El modo prueba lo ignora.
 * - 12-29 INTERRUPTOR (reemplaza VAC_AVISO_ACTIVO del .env, decisión del usuario: ya nada en el .env):
 *   envía de verdad solo si el permiso actions.vacaciones_aviso_90 está activo en AL MENOS UN rol
 *   (/roles → Notificaciones), como las demás notificaciones. Es general: todos los empleados o ninguno.
 *   Nace apagado. OJO: cada servidor tiene sus propios roles; prenderlo solo en producción (.142), en el
 *   .117 duplicaría los WhatsApp a los mismos celulares. Apagado: --simular y --telefono siguen funcionando.
 *
 * Uso:  php artisan vacaciones:aviso-aniversario --simular        (solo enlista, no envía ni guarda)
 *       php artisan vacaciones:aviso-aniversario --fecha=2027-01-10 --simular   (como si hoy fuera esa fecha)
 *       php artisan vacaciones:aviso-aniversario --empleado=1434 --telefono=3313668331
 *           (PRUEBA: datos reales del 1434, pero el WhatsApp va SOLO a ese teléfono y no se guarda nada)
 */
class AvisoVacacionesAniversario extends Command
{
    protected $signature = 'vacaciones:aviso-aniversario
                            {--simular : Solo muestra a quién se le enviaría, sin enviar ni guardar}
                            {--fecha= : Fecha a usar como "hoy" (AAAA-MM-DD), para pruebas}
                            {--empleado= : Solo procesa a este número de empleado}
                            {--telefono= : PRUEBA: envía a este número en vez del del empleado y no guarda nada (exige --empleado)}';

    protected $description = 'Envía por WhatsApp el aviso de "te quedan 90 días para tomar tus vacaciones" (aniversario + 90 días)';

    private const DIAS_AVISO = 90;   // el aviso sale a los 90 días del aniversario
    private const DIAS_LIMITE = 180; // el plazo vence a los 180 días del aniversario

    public function handle(WhatsAppService $wa): int
    {
        $simular = (bool) $this->option('simular');
        // Solo la FECHA de hoy en México (sin hora ni zona) para que las restas den días completos
        $hoy = Carbon::parse($this->option('fecha') ?: now('America/Mexico_City')->toDateString())->startOfDay();

        // Limitaciones para pruebas (12-21, después del envío accidental a todos)
        $soloEmpleado = $this->option('empleado') !== null ? (int) $this->option('empleado') : null;
        $telPrueba = $this->option('telefono') !== null ? $wa->normalizePhone(trim((string) $this->option('telefono'))) : null;

        if ($this->option('telefono') !== null) {
            // Sin --empleado, --telefono mandaría TODOS los avisos a ese número: no se permite
            if (!$soloEmpleado) {
                $this->error('--telefono exige --empleado=N. No se envió nada.');
                return self::FAILURE;
            }
            if (!$telPrueba) {
                $this->error('El --telefono no es válido. No se envió nada.');
                return self::FAILURE;
            }
            $this->warn("MODO PRUEBA: se envía solo a {$telPrueba} y no se guarda nada en vacaciones_avisos_aniversario.");
        }

        // Interruptor (12-29): apagado no envía ni guarda nada (tampoco la fecha de arranque).
        // --simular y el modo prueba (--telefono) sí se permiten para poder revisar y probar.
        $activoEnRoles = $this->interruptorActivoEnRoles();
        if (!$simular && !$telPrueba && !$activoEnRoles) {
            $this->warn('Aviso de vacaciones APAGADO (el permiso "Notif. Vacaciones — Aviso 90 días" no está activo en ningún rol). No se envió nada.');
            return self::SUCCESS;
        }
        if ($simular) {
            // En simulación solo se informa cómo está, para saber si una corrida real enviaría
            $this->line('Interruptor en /roles (Aviso 90 días): ' . ($activoEnRoles ? 'ACTIVO' : 'APAGADO'));
        }

        // Sin WhatsApp configurado no se guarda nada: así los avisos salen el día que se configure
        if (!$simular && !$wa->isConfigured()) {
            $this->warn('WhatsApp no está configurado (WABA_TOKEN / WABA_PHONE_NUMBER_ID). No se envió nada.');
            return self::SUCCESS;
        }

        // Fecha de arranque de este servidor (ver nota arriba). --simular no la guarda: usa hoy como si arrancara.
        $arranque = null;
        if (!$telPrueba) {
            $arranque = $this->fechaArranque($simular);
            $this->line('Avisos activos para aniversarios desde: ' . $arranque->format('d/m/Y'));
        }

        $empleados = DB::table('laborales_empleado as le')
            ->join('fechas_laborales as f', 'f.N_Empleado', '=', 'le.N_Empleado')
            ->join('personales as p', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->where('le.Estatus', 'ACTIVO')
            ->where('le.N_Empleado', '>', 0)
            ->whereNotNull('f.Fecha_Ingreso')
            ->where('le.Dias_Vacaciones_Disponibles', '>', 0)
            ->when($soloEmpleado, fn ($q) => $q->where('le.N_Empleado', $soloEmpleado))
            ->select('le.N_Empleado', 'p.Nombre_Completo', 'p.Celular', 'p.Telefono', 'f.Fecha_Ingreso', 'le.Dias_Vacaciones_Disponibles')
            ->get();

        $filas = [];
        $cont = ['ENVIADO' => 0, 'FALLIDO' => 0, 'SIN_TELEFONO' => 0];

        foreach ($empleados as $emp) {
            $aniversario = $this->ultimoAniversario(Carbon::parse($emp->Fecha_Ingreso), $hoy);
            if ($aniversario === null) {
                continue; // aún no cumple su primer año
            }

            if ($arranque && $aniversario->lt($arranque)) {
                continue; // aniversario anterior al arranque: su primer aviso será en su siguiente aniversario
            }

            $diasDesde = (int) $aniversario->diffInDays($hoy);
            if ($diasDesde < self::DIAS_AVISO || $diasDesde >= self::DIAS_LIMITE) {
                continue; // todavía no toca, o el plazo ya venció
            }

            $limite = $aniversario->copy()->addDays(self::DIAS_LIMITE);
            $diasRestantes = (int) $hoy->diffInDays($limite);
            $nEmp = (int) $emp->N_Empleado;
            $saldo = (int) $emp->Dias_Vacaciones_Disponibles;
            $nombre = trim((string) $emp->Nombre_Completo) ?: "Empleado #{$nEmp}";
            $telefono = $wa->normalizePhone(trim((string) ($emp->Celular ?: $emp->Telefono ?: '')));

            // MODO PRUEBA: el mensaje va al teléfono de prueba, nunca al del empleado, y no se guarda
            if ($telPrueba) {
                $fila = [$nEmp, $nombre, $aniversario->format('d/m/Y'), $saldo, $diasRestantes, $limite->format('d/m/Y'), $telPrueba];
                if ($simular) {
                    $filas[] = array_merge($fila, ['SE ENVIARÍA (PRUEBA)']);
                    continue;
                }
                $ok = $wa->sendAvisoVacacionesAniversario(
                    $telPrueba, $nombre, $saldo, $diasRestantes, $limite->format('d/m/Y'), $aniversario->format('d/m/Y')
                );
                $filas[] = array_merge($fila, [$ok ? 'ENVIADO (PRUEBA)' : 'FALLIDO (PRUEBA, ver laravel.log)']);
                continue;
            }

            $previo = VacacionAvisoAniversario::where('N_Empleado', $nEmp)
                ->where('Tipo', VacacionAvisoAniversario::TIPO_AVISO_90)
                ->whereDate('Fecha_Aniversario', $aniversario->toDateString())
                ->first();

            if ($previo && $previo->Estatus === VacacionAvisoAniversario::ESTATUS_ENVIADO) {
                continue; // ya se le avisó este año
            }
            if ($previo && $previo->Estatus === VacacionAvisoAniversario::ESTATUS_SIN_TELEFONO && !$telefono) {
                continue; // sigue sin número: no tiene caso reintentar
            }

            $fila = [
                $nEmp,
                $nombre,
                $aniversario->format('d/m/Y'),
                $saldo,
                $diasRestantes,
                $limite->format('d/m/Y'),
                $telefono ?: '—',
            ];

            if ($simular) {
                $filas[] = array_merge($fila, [$telefono ? 'SE ENVIARÍA' : 'SIN_TELEFONO']);
                continue;
            }

            if (!$telefono) {
                $estatus = VacacionAvisoAniversario::ESTATUS_SIN_TELEFONO;
                $error = 'El empleado no tiene celular ni teléfono válido.';
            } else {
                $ok = $wa->sendAvisoVacacionesAniversario(
                    $telefono, $nombre, $saldo, $diasRestantes, $limite->format('d/m/Y'), $aniversario->format('d/m/Y')
                );
                $estatus = $ok ? VacacionAvisoAniversario::ESTATUS_ENVIADO : VacacionAvisoAniversario::ESTATUS_FALLIDO;
                $error = $ok ? null : 'WhatsApp rechazó o no respondió (ver storage/logs/laravel.log).';
            }

            $datos = [
                'Fecha_Limite' => $limite->toDateString(),
                'Saldo'        => $saldo,
                'Telefono'     => $telefono,
                'Estatus'      => $estatus,
                'Error'        => $error,
                'Enviado_En'   => $estatus === VacacionAvisoAniversario::ESTATUS_ENVIADO ? now('America/Mexico_City') : null,
            ];

            if ($previo) {
                $previo->update($datos + ['Intentos' => $previo->Intentos + 1]);
            } else {
                VacacionAvisoAniversario::create($datos + [
                    'N_Empleado'        => $nEmp,
                    'Tipo'              => VacacionAvisoAniversario::TIPO_AVISO_90,
                    'Fecha_Aniversario' => $aniversario->toDateString(),
                    'Intentos'          => 1,
                ]);
            }

            $cont[$estatus]++;
            $filas[] = array_merge($fila, [$estatus]);
        }

        $this->info(($simular ? '[SIMULACIÓN] ' : '') . 'Hoy: ' . $hoy->format('d/m/Y') . ' · avisos: ' . count($filas));
        if ($soloEmpleado && !$filas) {
            $this->warn("El empleado {$soloEmpleado} no está en la ventana de aviso (aniversario +90 a +180 días), no es ACTIVO, no tiene saldo o ya se le avisó.");
        }
        if ($filas) {
            $this->table(['#', 'Empleado', 'Aniversario', 'Saldo', 'Le quedan', 'Hasta', 'Teléfono', 'Resultado'], $filas);
        }
        if (!$simular && !$telPrueba) {
            $this->line("Enviados: {$cont['ENVIADO']} · Fallidos: {$cont['FALLIDO']} · Sin teléfono: {$cont['SIN_TELEFONO']}");
        }

        return self::SUCCESS;
    }

    /**
     * 12-29: ¿el permiso actions.vacaciones_aviso_90 está activo en al menos un rol?
     * Se lee de la pivote permission_role, que es el estado real que guarda /roles (igual que Role::hasPermission).
     * Si la migración del permiso no se ha corrido, el permiso no existe → false (apagado).
     */
    private function interruptorActivoEnRoles(): bool
    {
        return DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permissions.clave', 'actions.vacaciones_aviso_90')
            ->exists();
    }

    /**
     * Fecha de arranque guardada en este servidor. Si no existe: con --simular devuelve hoy (sin guardar);
     * en corrida real la guarda con la fecha REAL de hoy (no la de --fecha) y la devuelve.
     */
    private function fechaArranque(bool $simular): Carbon
    {
        $fila = VacacionAvisoAniversario::where('Tipo', VacacionAvisoAniversario::TIPO_ARRANQUE)->first();
        if ($fila) {
            return Carbon::parse($fila->Fecha_Aniversario)->startOfDay();
        }

        $hoyReal = now('America/Mexico_City')->startOfDay();
        if ($simular) {
            $this->warn('Aún no hay fecha de arranque: la primera corrida real la guardará (hoy no se avisaría a nadie).');
            return $hoyReal;
        }

        VacacionAvisoAniversario::create([
            'N_Empleado'        => 0,
            'Tipo'              => VacacionAvisoAniversario::TIPO_ARRANQUE,
            'Fecha_Aniversario' => $hoyReal->toDateString(),
            'Fecha_Limite'      => $hoyReal->toDateString(),
            'Saldo'             => 0,
            'Estatus'           => VacacionAvisoAniversario::TIPO_ARRANQUE,
            'Intentos'          => 0,
        ]);
        $this->warn('Primera corrida en este servidor: fecha de arranque guardada ' . $hoyReal->format('d/m/Y') . '.');

        return $hoyReal;
    }

    /**
     * Último aniversario de ingreso que ya ocurrió (<= hoy). null si aún no cumple el primer año.
     * Ingreso 29/02: en años no bisiestos Carbon lo pasa al 01/03.
     */
    private function ultimoAniversario(Carbon $ingreso, Carbon $hoy): ?Carbon
    {
        $aniv = $ingreso->copy()->year($hoy->year)->startOfDay();
        if ($aniv->gt($hoy)) {
            $aniv->subYear();
        }

        return $aniv->gt($ingreso) ? $aniv : null;
    }
}
