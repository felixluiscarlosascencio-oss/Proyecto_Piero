<?php

namespace App\Libraries;

/**
 * Cálculos únicos de importes, abonos y cantidades de un contrato.
 *
 * El contrato original nunca se sobrescribe: el monto vigente se obtiene de
 * `monto_total` más los impactos de las adendas. El monto abonado se obtiene
 * únicamente de abonos válidos. `monto_pagado` y `monto_saldo` se conservan
 * como cachés para el dashboard y las vistas existentes.
 */
class ContratoSaldos
{
    /**
     * @return array{
     *   contrato: array<string,mixed>|null,
     *   total_original: float,
     *   total_ajustes: float,
     *   monto_vigente: float,
     *   abonado: float,
     *   saldo: float,
     *   umbral_50: float,
     *   cumple_50: bool,
     *   excedente: float,
     *   restante_contraentrega: float,
     *   cantidad_inicial: int,
     *   cantidad_vigente: int,
     *   precio_unitario: float
     * }
     */
    public static function resumen($db, int $contratoId, bool $bloquear = false): array
    {
        $sql = 'SELECT * FROM `contratos` WHERE `id` = ?';
        if ($bloquear && $db->getPlatform() === 'MySQLi') {
            $sql .= ' FOR UPDATE';
        }

        $contrato = $db->query($sql, [$contratoId])->getRowArray();
        if ($contrato === null) {
            return self::vacio();
        }

        $ajustes = $db->table('contrato_ajustes')
            ->select('tipo, detalle_json, impacto_financiero')
            ->where('contrato_id', $contratoId)
            ->get()
            ->getResultArray();

        $totalAjustes = 0.0;
        $deltaCantidad = 0;
        foreach ($ajustes as $ajuste) {
            $totalAjustes += (float) ($ajuste['impacto_financiero'] ?? 0);
            if (($ajuste['tipo'] ?? '') === 'alumnos_cantidad') {
                $detalle = json_decode((string) ($ajuste['detalle_json'] ?? ''), true);
                if (is_array($detalle)) {
                    $deltaCantidad += (int) ($detalle['delta'] ?? 0);
                }
            }
        }

        $totalOriginal = round((float) ($contrato['monto_total'] ?? 0), 2);
        $montoVigente = round($totalOriginal + $totalAjustes, 2);

        $abonado = 0.0;
        if ($db->tableExists('contrato_abonos')) {
            $filaAbonos = $db->table('contrato_abonos')
                ->selectSum('monto', 'total')
                ->where('contrato_id', $contratoId)
                ->where('estado', 'valido')
                ->get()
                ->getRowArray();
            $abonado = round((float) ($filaAbonos['total'] ?? 0), 2);
        } else {
            // Compatibilidad mientras la migración no esté aplicada en una base.
            $abonado = round((float) ($contrato['monto_pagado'] ?? 0), 2);
        }

        $cantidadInicial = max(1, (int) ($contrato['cant_alumnos_inicial'] ?? 1));
        $cantidadVigente = (int) ($contrato['cant_alumnos_vigente'] ?? 0);
        if ($cantidadVigente <= 0) {
            $cantidadVigente = max(1, $cantidadInicial + $deltaCantidad);
        }

        $saldo = round($montoVigente - $abonado, 2);
        $umbral = round($montoVigente * 0.50, 2);

        return [
            'contrato'                 => $contrato,
            'total_original'           => $totalOriginal,
            'total_ajustes'            => round($totalAjustes, 2),
            'monto_vigente'            => $montoVigente,
            'abonado'                  => $abonado,
            'saldo'                    => $saldo,
            'umbral_50'                => $umbral,
            'cumple_50'                => $abonado >= $umbral,
            'excedente'                => $saldo < 0 ? round(abs($saldo), 2) : 0.0,
            'restante_contraentrega'   => $saldo > 0 ? $saldo : 0.0,
            'cantidad_inicial'         => $cantidadInicial,
            'cantidad_vigente'         => $cantidadVigente,
            'precio_unitario'          => self::precioUnitario($contrato),
        ];
    }

    /**
     * Recalcula y persiste las cachés del contrato.
     * Debe llamarse dentro de una transacción y con el contrato bloqueado.
     */
    public static function recalcular($db, int $contratoId, bool $bloquear = true): array
    {
        $resumen = self::resumen($db, $contratoId, $bloquear);
        if ($resumen['contrato'] === null) {
            return $resumen;
        }

        $datos = [
            'monto_pagado' => $resumen['abonado'],
            'monto_saldo'  => $resumen['saldo'],
        ];
        if ($db->fieldExists('cant_alumnos_vigente', 'contratos')) {
            $datos['cant_alumnos_vigente'] = $resumen['cantidad_vigente'];
        }

        $db->table('contratos')->where('id', $contratoId)->update($datos);

        return $resumen;
    }

    public static function precioUnitario(array $contrato): float
    {
        $servicios = $contrato['servicios'] ?? null;
        if (! is_array($servicios)) {
            $servicios = json_decode((string) ($contrato['servicios_json'] ?? '[]'), true);
        }

        $base = 0.0;
        foreach (is_array($servicios) ? $servicios : [] as $servicio) {
            if (is_array($servicio)) {
                $base += (float) ($servicio['precio_unitario'] ?? 0);
            }
        }

        if ($base > 0) {
            return round($base, 2);
        }

        $cantidad = max(1, (int) ($contrato['cant_alumnos_inicial'] ?? 1));

        return round((float) ($contrato['monto_total'] ?? 0) / $cantidad, 2);
    }

    /**
     * Huella para bloquear duplicados accidentales. Incluye el reemplazo para
     * que una corrección con los mismos datos pueda registrarse como nueva.
     */
    public static function huella(int $contratoId, string $fecha, float $monto, string $observacion, ?int $reemplazaId = null): string
    {
        return hash('sha256', implode('|', [
            $contratoId,
            $fecha,
            number_format($monto, 2, '.', ''),
            mb_strtolower(trim($observacion)),
            $reemplazaId ?? 0,
        ]));
    }

    private static function vacio(): array
    {
        return [
            'contrato'               => null,
            'total_original'         => 0.0,
            'total_ajustes'          => 0.0,
            'monto_vigente'          => 0.0,
            'abonado'                => 0.0,
            'saldo'                  => 0.0,
            'umbral_50'              => 0.0,
            'cumple_50'              => true,
            'excedente'              => 0.0,
            'restante_contraentrega' => 0.0,
            'cantidad_inicial'       => 0,
            'cantidad_vigente'       => 0,
            'precio_unitario'        => 0.0,
        ];
    }
}
