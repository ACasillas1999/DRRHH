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
 *
 * Uso:  php artisan vacaciones:aviso-aniversario --simular        (solo enlista, no envía ni guarda)
 *       php artisan vacaciones:aviso-aniversario --fecha=2027-01-10 --simular   (como si hoy fuera esa fecha)
 */
class AvisoVacacionesAniversario extends Command
{
    protected $signature = 'vacaciones:aviso-aniversario
                            {--simular : Solo muestra a quién se le enviaría, sin enviar ni guardar}
                            {--fecha= : Fecha a usar como "hoy" (AAAA-MM-DD), para pruebas}';

    protected $description = 'Envía por WhatsApp el aviso de "te quedan 90 días para tomar tus vacaciones" (aniversario + 90 días)';

    private const DIAS_AVISO = 90;   // el aviso sale a los 90 días del aniversario
    private const DIAS_LIMITE = 180; // el plazo vence a los 180 días del aniversario

    public function handle(WhatsAppService $wa): int
    {
        $simular = (bool) $this->option('simular');
        // Solo la FECHA de hoy en México (sin hora ni zona) para que las restas den días completos
        $hoy = Carbon::parse($this->option('fecha') ?: now('America/Mexico_City')->toDateString())->startOfDay();

        // Sin WhatsApp configurado no se guarda nada: así los avisos salen el día que se configure
        if (!$simular && !$wa->isConfigured()) {
            $this->warn('WhatsApp no está configurado (WABA_TOKEN / WABA_PHONE_NUMBER_ID). No se envió nada.');
            return self::SUCCESS;
        }

        $empleados = DB::table('laborales_empleado as le')
            ->join('fechas_laborales as f', 'f.N_Empleado', '=', 'le.N_Empleado')
            ->join('personales as p', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->where('le.Estatus', 'ACTIVO')
            ->where('le.N_Empleado', '>', 0)
            ->whereNotNull('f.Fecha_Ingreso')
            ->where('le.Dias_Vacaciones_Disponibles', '>', 0)
            ->select('le.N_Empleado', 'p.Nombre_Completo', 'p.Celular', 'p.Telefono', 'f.Fecha_Ingreso', 'le.Dias_Vacaciones_Disponibles')
            ->get();

        $filas = [];
        $cont = ['ENVIADO' => 0, 'FALLIDO' => 0, 'SIN_TELEFONO' => 0];

        foreach ($empleados as $emp) {
            $aniversario = $this->ultimoAniversario(Carbon::parse($emp->Fecha_Ingreso), $hoy);
            if ($aniversario === null) {
                continue; // aún no cumple su primer año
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
        if ($filas) {
            $this->table(['#', 'Empleado', 'Aniversario', 'Saldo', 'Le quedan', 'Hasta', 'Teléfono', 'Resultado'], $filas);
        }
        if (!$simular) {
            $this->line("Enviados: {$cont['ENVIADO']} · Fallidos: {$cont['FALLIDO']} · Sin teléfono: {$cont['SIN_TELEFONO']}");
        }

        return self::SUCCESS;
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
