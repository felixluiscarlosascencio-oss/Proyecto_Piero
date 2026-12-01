<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\ContratoEtapas;
use App\Libraries\DocumentoCodigo;
use App\Models\ServicioModel;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

class ContratoController extends BaseController
{
    public function index()
    {
        if (! AdminAccess::can('contratos.ver')) {
            return $this->sinPermiso('No tienes permiso para ver contratos.');
        }

        $db = Database::connect();
        $contratos = $db->table('contratos')->orderBy('id', 'DESC')->get()->getResultArray();
        $etapas = $this->etapasPorContrato($db, array_map(static fn ($contrato) => (int) $contrato['id'], $contratos));
        $totalEtapas = count(ContratoEtapas::ETAPAS);

        foreach ($contratos as &$contrato) {
            $filas = $etapas[(int) $contrato['id']] ?? [];
            $contrato['etapas_completadas'] = count(array_filter($filas, static fn ($etapa) => $etapa['estado'] === 'completada'));
            $contrato['etapas_total'] = $totalEtapas;
        }
        unset($contrato);

        return view('admin/contratos/index', ['contratos' => $contratos]);
    }

    public function editar(int $id)
    {
        if (! AdminAccess::can('contratos.ver')) {
            return $this->sinPermiso('No tienes permiso para ver contratos.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $alumnos = $db->table('alumnos')
            ->where('contrato_id', $id)
            ->orderBy('numero_lista', 'ASC')
            ->get()
            ->getResultArray();

        $precioBaseAlumno = $this->precioBaseContrato($contrato);
        $excepciones = $this->excepcionesPorAlumno($db, $id);

        foreach ($alumnos as &$alumno) {
            $alumno['excepcion_delta'] = $excepciones[(int) $alumno['id']] ?? 0.0;
            if ($alumno['precio_aplicado'] === null) {
                $alumno['precio_aplicado'] = $precioBaseAlumno;
            }
        }
        unset($alumno);

        $ajustes = $db->table('contrato_ajustes')
            ->where('contrato_id', $id)
            ->orderBy('creado_en', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $etapas = $this->etapasContrato($db, $id);
        foreach (['servicios', 'agenda', 'cuadros'] as $detalle) {
            $datos = json_decode($contrato[$detalle . '_json'] ?? '[]', true);
            $contrato[$detalle] = is_array($datos) ? $datos : [];
        }
        $montoVigente = (float) ($contrato['monto_total'] ?? 0);
        foreach ($ajustes as $ajuste) {
            $montoVigente += (float) ($ajuste['impacto_financiero'] ?? 0);
        }
        $montoPagado = (float) ($contrato['monto_pagado'] ?? 0);
        $saldoVigente = round($montoVigente - $montoPagado, 2);

        $costoInternoEstimado = null;
        if (AdminAccess::isAdmin()) {
            $catalogo = (new ServicioModel())->select('id, nombre_item, precio_interno')->findAll();
            $porId = [];
            $porNombre = [];
            foreach ($catalogo as $servicioCatalogo) {
                $porId[(int) $servicioCatalogo['id']] = (float) $servicioCatalogo['precio_interno'];
                $porNombre[(string) $servicioCatalogo['nombre_item']] = (float) $servicioCatalogo['precio_interno'];
            }

            $costoUnitario = 0.0;
            $serviciosVinculados = 0;
            foreach ($contrato['servicios'] as $servicio) {
                if (! is_array($servicio)) {
                    continue;
                }
                $servicioId = filter_var($servicio['servicio_id'] ?? null, FILTER_VALIDATE_INT);
                $costo = $servicioId !== false && isset($porId[$servicioId])
                    ? $porId[$servicioId]
                    : ($porNombre[(string) ($servicio['nombre'] ?? '')] ?? null);
                if ($costo !== null) {
                    $costoUnitario += $costo;
                    $serviciosVinculados++;
                }
            }
            if ($serviciosVinculados > 0) {
                $costoInternoEstimado = round($costoUnitario * (int) $contrato['cant_alumnos_inicial'], 2);
            }
        }

        return view('admin/contratos/editar', [
            'contrato' => $contrato,
            'alumnos' => $alumnos,
            'ajustes' => $ajustes,
            'etapas' => $etapas,
            'precioBaseAlumno' => $precioBaseAlumno,
            'montoVigente' => $montoVigente,
            'saldoVigente' => $saldoVigente,
            'costoInternoEstimado' => $costoInternoEstimado,
        ]);
    }

    public function actualizarEtapa(int $id)
    {
        $urlContrato = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($urlContrato)->with('error', 'No tienes permiso para actualizar el avance operativo.');
        }

        $db = Database::connect();
        if ($db->table('contratos')->where('id', $id)->countAllResults() === 0) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $etapa = $this->postString('etapa');
        $accion = $this->postString('accion');
        if (! array_key_exists($etapa, ContratoEtapas::ETAPAS)
            || ! in_array($accion, ['iniciar', 'completar', 'reabrir'], true)) {
            return redirect()->to($urlContrato)->with('error', 'Etapa o acción no válida.');
        }

        $actual = $db->table('contrato_etapas')
            ->where('contrato_id', $id)
            ->where('etapa_codigo', $etapa)
            ->get()
            ->getRowArray();
        if ($actual === null) {
            return redirect()->to($urlContrato)->with('error', 'La etapa no está inicializada para este contrato.');
        }

        $estadoActual = (string) $actual['estado'];
        if (($accion === 'iniciar' && $estadoActual !== 'pendiente')
            || ($accion === 'completar' && ! in_array($estadoActual, ['pendiente', 'en_proceso'], true))
            || ($accion === 'reabrir' && $estadoActual !== 'completada')) {
            return redirect()->to($urlContrato)->with('error', 'La etapa no permite esa acción.');
        }

        $ahora = date('Y-m-d H:i:s');
        $datos = [
            'estado' => $accion === 'completar' ? 'completada' : 'en_proceso',
            'responsable_id' => (int) session()->get('id_usuario'),
        ];

        if ($accion === 'reabrir') {
            $datos['completado_en'] = null;
        } else {
            $datos['iniciado_en'] = $actual['iniciado_en'] ?: $ahora;
            $datos['completado_en'] = $accion === 'completar' ? $ahora : null;
        }

        if ($accion === 'completar' && $etapa === 'entrega') {
            $evidencia = $this->postString('evidencia_url');
            $notas = $this->postString('notas');

            if ($evidencia === '' && $notas === '') {
                return redirect()->to($urlContrato)->withInput()->with('error', 'La entrega necesita un enlace de Drive o una referencia USB.');
            }
            if ($evidencia !== '') {
                $urlValida = filter_var($evidencia, FILTER_VALIDATE_URL);
                $esquema = $urlValida !== false ? strtolower((string) parse_url($urlValida, PHP_URL_SCHEME)) : '';
                if ($urlValida === false || ! in_array($esquema, ['http', 'https'], true) || mb_strlen($evidencia) > 500) {
                    return redirect()->to($urlContrato)->withInput()->with('error', 'El enlace de Drive no es válido.');
                }
                $datos['evidencia_url'] = $evidencia;
            }
            if ($notas !== '') {
                if (mb_strlen($notas) > 1000) {
                    return redirect()->to($urlContrato)->withInput()->with('error', 'La referencia USB no puede superar los 1000 caracteres.');
                }
                $datos['notas'] = $notas;
            }
        }

        $db->table('contrato_etapas')
            ->where('contrato_id', $id)
            ->where('etapa_codigo', $etapa)
            ->update($datos);

        return redirect()->to($urlContrato)->with('mensaje', 'Avance operativo actualizado.');
    }

    public function crearAjuste(int $id)
    {
        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No tienes permiso para registrar adendas.');
        }

        $db = Database::connect();
        if ($db->table('contratos')->where('id', $id)->countAllResults() === 0) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $tipo = $this->postString('tipo');
        $motivo = $this->postString('motivo');
        $impacto = $this->request->getPost('impacto_financiero');
        if (! in_array($tipo, ['alumnos', 'servicio', 'recargo'], true)
            || mb_strlen($motivo) < 5
            || mb_strlen($motivo) > 500
            || ($tipo !== 'servicio' && (! is_numeric($impacto) || abs((float) $impacto) > 99999999.99))) {
            return redirect()->back()->withInput()->with('error', 'Revisa el tipo, motivo e impacto financiero de la adenda.');
        }

        $detalle = [];
        $impactoFinanciero = is_numeric($impacto) ? round((float) $impacto, 2) : 0.0;
        if ($tipo === 'alumnos') {
            $cantidadDelta = filter_var($this->request->getPost('cantidad_delta'), FILTER_VALIDATE_INT);
            if ($cantidadDelta === false || $cantidadDelta === 0 || abs($cantidadDelta) > 10000) {
                return redirect()->back()->withInput()->with('error', 'La variación de alumnos debe ser un entero entre -10000 y 10000, distinto de cero.');
            }
            $detalle = ['cantidad_alumnos_delta' => $cantidadDelta];
        } elseif ($tipo === 'servicio') {
            $accion = $this->postString('accion_servicio');
            $nombre = $this->postString('servicio_nombre');
            $cantidad = filter_var($this->request->getPost('servicio_cantidad'), FILTER_VALIDATE_INT);
            $precio = $this->request->getPost('servicio_precio');
            if (! in_array($accion, ['agregar', 'retirar'], true)
                || $nombre === ''
                || mb_strlen($nombre) > 120
                || $cantidad === false
                || $cantidad < 1
                || $cantidad > 10000
                || ! is_numeric($precio)
                || (float) $precio < 0
                || (float) $precio > 99999999.99
                || $cantidad * (float) $precio > 99999999.99) {
                return redirect()->back()->withInput()->with('error', 'Revisa la operación, servicio, cantidad y precio de la adenda.');
            }
            $impactoFinanciero = round($cantidad * (float) $precio, 2) * ($accion === 'retirar' ? -1 : 1);
            $detalle = [
                'accion' => $accion,
                'servicio' => $nombre,
                'cantidad' => $cantidad,
                'precio_unitario' => round((float) $precio, 2),
            ];
        } else {
            $concepto = $this->postString('concepto_recargo');
            if ($concepto === '' || mb_strlen($concepto) > 150 || $impactoFinanciero <= 0) {
                return redirect()->back()->withInput()->with('error', 'El recargo necesita un concepto y un impacto positivo.');
            }
            $detalle = ['concepto' => $concepto];
        }

        $db->transBegin();
        try {
            $codigo = DocumentoCodigo::siguiente(DocumentoCodigo::ADE);
            $insertado = $db->table('contrato_ajustes')->insert([
                'codigo' => $codigo,
                'contrato_id' => $id,
                'tipo' => $tipo,
                'motivo' => $motivo,
                'detalle_json' => json_encode($detalle, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'impacto_financiero' => $impactoFinanciero,
                'creado_por' => (int) session()->get('id_usuario'),
                'creado_en' => date('Y-m-d H:i:s'),
            ]);
            if (! $insertado) {
                throw new \RuntimeException('The addendum could not be saved.');
            }
            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id' => $id,
                'tipo' => 'adenda_creada',
                'detalle' => json_encode([
                    'codigo' => $codigo,
                    'tipo' => $tipo,
                    'impacto' => $impactoFinanciero,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id' => (int) session()->get('id_usuario'),
                'creado_en' => date('Y-m-d H:i:s'),
            ]);
            $this->recalcularSaldoContrato($db, $id);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('The addendum transaction failed.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Failed to create a contract addendum for contract #' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar la adenda.');
        }

        return redirect()->to(base_url('admin/contratos/' . $id))->with('mensaje', 'Adenda ' . $codigo . ' registrada. El contrato original permanece sin cambios.');
    }

    private function etapasPorContrato($db, array $contratoIds): array
    {
        if ($contratoIds === []) {
            return [];
        }

        $filas = $db->table('contrato_etapas')
            ->whereIn('contrato_id', $contratoIds)
            ->get()
            ->getResultArray();

        $agrupadas = [];
        foreach ($filas as $fila) {
            $agrupadas[(int) $fila['contrato_id']][] = $fila;
        }

        return $agrupadas;
    }

    private function etapasContrato($db, int $contratoId): array
    {
        $filas = $this->etapasPorContrato($db, [$contratoId])[$contratoId] ?? [];
        $porCodigo = array_column($filas, null, 'etapa_codigo');
        $etapas = [];

        foreach (ContratoEtapas::ETAPAS as $codigo => $nombre) {
            $etapa = $porCodigo[$codigo] ?? [
                'etapa_codigo'    => $codigo,
                'estado'          => 'pendiente',
                'iniciado_en'     => null,
                'completado_en'   => null,
                'responsable_id'  => null,
                'notas'           => null,
                'evidencia_url'   => null,
            ];
            $etapa['nombre'] = $nombre;
            $etapas[] = $etapa;
        }

        return $etapas;
    }

    public function guardarAlumno(int $id, ?int $alumnoId = null)
    {
        $urlContrato = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($urlContrato)->with('error', 'No tienes permiso para editar alumnos.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $alumno = null;
        if ($alumnoId !== null) {
            $alumno = $this->alumnoDelContrato($db, $id, $alumnoId);
            if ($alumno === null) {
                return redirect()->to($urlContrato)->with('error', 'El alumno no pertenece a este contrato.');
            }
        }

        $nombre = $this->postString('nombre_completo');
        $numeroRaw = $this->request->getPost('numero_lista');
        $numero = ($numeroRaw === null || $numeroRaw === '')
            ? null
            : filter_var($numeroRaw, FILTER_VALIDATE_INT);
        $tipo = $this->postString('tipo_registro');
        $estado = $this->postString('estado');
        $observaciones = $this->postString('observaciones');

        $numeroValido = $numero === null || ($numero !== false && $numero >= 1 && $numero <= 9999);

        if (mb_strlen($nombre) < 2
            || mb_strlen($nombre) > 150
            || ! $numeroValido
            || ! in_array($tipo, ['Regular', 'Incorporado'], true)
            || ! in_array($estado, ['Activo', 'Retirado'], true)
            || mb_strlen($observaciones) > 255) {
            return redirect()->to($urlContrato)->withInput()->with('error', 'Revisa los datos del alumno.');
        }

        $datos = [
            'nombre_completo'   => $nombre,
            'numero_lista'      => $numero === false ? null : $numero,
            'tipo_registro'     => $tipo,
            'estado'            => $estado,
            'incluir_en_cuadro' => $this->request->getPost('incluir_en_cuadro') ? 1 : 0,
            'observaciones'     => $observaciones !== '' ? $observaciones : null,
        ];

        if ($alumno === null) {
            $datos['contrato_id'] = $id;
            $datos['precio_aplicado'] = $this->precioBaseContrato($contrato);
            $db->table('alumnos')->insert($datos);
            $mensaje = 'Alumno agregado al padrón.';
        } else {
            $db->table('alumnos')
                ->where('id', $alumnoId)
                ->where('contrato_id', $id)
                ->update($datos);
            $mensaje = 'Datos del alumno actualizados.';
        }

        return redirect()->to($urlContrato)->with('mensaje', $mensaje);
    }

    public function eliminarAlumno(int $id, int $alumnoId)
    {
        $urlContrato = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($urlContrato)->with('error', 'No tienes permiso para editar alumnos.');
        }

        $db = Database::connect();
        if ($db->table('contratos')->where('id', $id)->countAllResults() === 0) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $alumno = $this->alumnoDelContrato($db, $id, $alumnoId);
        if ($alumno === null) {
            return redirect()->to($urlContrato)->with('error', 'El alumno no pertenece a este contrato.');
        }

        $tieneExcepciones = $db->table('ajuste_alumnos')
            ->where('alumno_id', $alumnoId)
            ->countAllResults() > 0;

        if ($tieneExcepciones) {
            return redirect()->to($urlContrato)->with('error', 'El alumno tiene excepciones registradas. Cámbialo a Retirado para conservar el historial.');
        }

        $db->table('alumnos')->where('id', $alumnoId)->where('contrato_id', $id)->delete();

        return redirect()->to($urlContrato)->with('mensaje', 'Alumno eliminado del padrón.');
    }

    public function crearExcepcionAlumno(int $id, int $alumnoId)
    {
        $urlContrato = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($urlContrato)->with('error', 'No tienes permiso para registrar excepciones.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $alumno = $this->alumnoDelContrato($db, $id, $alumnoId);
        if ($alumno === null) {
            return redirect()->to($urlContrato)->with('error', 'El alumno no pertenece a este contrato.');
        }

        $motivo = $this->postString('motivo');
        $precioRaw = $this->request->getPost('precio_nuevo');

        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 500 || ! is_numeric($precioRaw)) {
            return redirect()->to($urlContrato)->withInput()->with('error', 'Revisa el motivo y el precio de la excepción.');
        }

        $precioNuevo = round((float) $precioRaw, 2);
        $precioAnterior = ($alumno['precio_aplicado'] === null || $alumno['precio_aplicado'] === '')
            ? $this->precioBaseContrato($contrato)
            : round((float) $alumno['precio_aplicado'], 2);
        $delta = round($precioNuevo - $precioAnterior, 2);

        if ($precioNuevo < 0 || $precioNuevo > 99999999.99 || $delta === 0.0) {
            return redirect()->to($urlContrato)->withInput()->with('error', 'El precio debe ser distinto del actual y estar entre 0 y 99999999.99.');
        }

        $db->transBegin();
        try {
            $codigo = DocumentoCodigo::siguiente(DocumentoCodigo::ADE);

            $insertado = $db->table('contrato_ajustes')->insert([
                'codigo'             => $codigo,
                'contrato_id'        => $id,
                'tipo'               => 'alumno_excepcion',
                'motivo'             => $motivo,
                'detalle_json'       => json_encode([
                    'alumno_id' => $alumnoId,
                    'alumno'    => $alumno['nombre_completo'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'impacto_financiero' => $delta,
                'creado_por'         => (int) session()->get('id_usuario'),
                'creado_en'          => date('Y-m-d H:i:s'),
            ]);
            if (! $insertado) {
                throw new \RuntimeException('The student exception header could not be saved.');
            }
            $ajusteId = (int) $db->insertID();

            $detalleInsertado = $db->table('ajuste_alumnos')->insert([
                'ajuste_id'       => $ajusteId,
                'alumno_id'       => $alumnoId,
                'precio_anterior' => $precioAnterior,
                'precio_nuevo'    => $precioNuevo,
                'delta'           => $delta,
            ]);
            if (! $detalleInsertado) {
                throw new \RuntimeException('The student exception detail could not be saved.');
            }

            // Anti-doble conteo: cabecera y detalle deben coincidir.
            // Solo la cabecera entra al saldo; el detalle nunca se suma aparte.
            $sumaDetalle = $db->table('ajuste_alumnos')
                ->selectSum('delta', 'total')
                ->where('ajuste_id', $ajusteId)
                ->get()
                ->getRowArray();
            if (round((float) ($sumaDetalle['total'] ?? 0), 2) !== $delta) {
                throw new \RuntimeException('The student exception detail does not match the header impact.');
            }

            $this->recalcularPrecioAlumno($db, $contrato, $alumnoId);

            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id'   => $id,
                'tipo'          => 'adenda_creada',
                'detalle'       => json_encode([
                    'codigo'    => $codigo,
                    'tipo'      => 'alumno_excepcion',
                    'alumno_id' => $alumnoId,
                    'impacto'   => $delta,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id'    => (int) session()->get('id_usuario'),
                'creado_en'     => date('Y-m-d H:i:s'),
            ]);

            $this->recalcularSaldoContrato($db, $id);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('The student exception transaction failed.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Failed to create a student exception for contract #' . $id . ', student #' . $alumnoId . ': ' . $exception->getMessage());

            return redirect()->to($urlContrato)->withInput()->with('error', 'No se pudo registrar la excepción.');
        }

        return redirect()->to($urlContrato)->with('mensaje', 'Excepción registrada para ' . $alumno['nombre_completo'] . '.');
    }

    private function alumnoDelContrato($db, int $contratoId, int $alumnoId): ?array
    {
        $alumno = $db->table('alumnos')
            ->where('id', $alumnoId)
            ->where('contrato_id', $contratoId)
            ->get()
            ->getRowArray();

        return $alumno ?: null;
    }

    private function precioBaseContrato(array $contrato): float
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

    private function excepcionesPorAlumno($db, int $contratoId): array
    {
        $filas = $db->table('ajuste_alumnos')
            ->select('ajuste_alumnos.alumno_id, SUM(ajuste_alumnos.delta) AS delta_total')
            ->join('contrato_ajustes', 'contrato_ajustes.id = ajuste_alumnos.ajuste_id')
            ->where('contrato_ajustes.contrato_id', $contratoId)
            ->where('contrato_ajustes.tipo', 'alumno_excepcion')
            ->groupBy('ajuste_alumnos.alumno_id')
            ->get()
            ->getResultArray();

        $porAlumno = [];
        foreach ($filas as $fila) {
            $porAlumno[(int) $fila['alumno_id']] = round((float) $fila['delta_total'], 2);
        }

        return $porAlumno;
    }

    private function recalcularPrecioAlumno($db, array $contrato, int $alumnoId): float
    {
        $ultimo = $db->table('ajuste_alumnos')
            ->where('alumno_id', $alumnoId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $precio = $ultimo !== null
            ? round((float) $ultimo['precio_nuevo'], 2)
            : $this->precioBaseContrato($contrato);

        $db->table('alumnos')
            ->where('id', $alumnoId)
            ->where('contrato_id', (int) $contrato['id'])
            ->update(['precio_aplicado' => $precio]);

        return $precio;
    }

    private function recalcularSaldoContrato($db, int $contratoId): float
    {
        $contrato = $db->table('contratos')
            ->select('monto_total, monto_pagado')
            ->where('id', $contratoId)
            ->get()
            ->getRowArray();

        // Solo las cabeceras impactan el saldo. El detalle de ajuste_alumnos
        // es auditoría y nunca se suma aquí: evita el doble conteo.
        $totalAjustes = $db->table('contrato_ajustes')
            ->selectSum('impacto_financiero', 'total')
            ->where('contrato_id', $contratoId)
            ->get()
            ->getRowArray();

        $saldo = round(
            (float) ($contrato['monto_total'] ?? 0)
            + (float) ($totalAjustes['total'] ?? 0)
            - (float) ($contrato['monto_pagado'] ?? 0),
            2
        );

        $db->table('contratos')->where('id', $contratoId)->update([
            'monto_saldo' => $saldo,
        ]);

        return $saldo;
    }

    public function descargarPdf(int $id)
    {
        if (! AdminAccess::can('contratos.ver')) {
            return $this->sinPermiso('No tienes permiso para descargar contratos.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        foreach (['servicios', 'agenda', 'cuadros'] as $detalle) {
            $datos = json_decode($contrato[$detalle . '_json'] ?? '[]', true);
            if (! is_array($datos)) {
                log_message('error', 'Invalid ' . $detalle . ' data in contract #' . $id . ' while generating PDF.');

                return redirect()->to(base_url('admin/contratos/' . $id))->with('error', 'No se pudo leer el contenido del contrato para generar el PDF.');
            }
            $contrato[$detalle] = $datos;
        }

        $ajustes = $db->table('contrato_ajustes')
            ->where('contrato_id', $id)
            ->orderBy('creado_en', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $montoVigente = (float) ($contrato['monto_total'] ?? 0);
        foreach ($ajustes as $ajuste) {
            $montoVigente += (float) ($ajuste['impacto_financiero'] ?? 0);
        }
        $saldoVigente = round($montoVigente - (float) ($contrato['monto_pagado'] ?? 0), 2);

        $precioBaseAlumno = $this->precioBaseContrato($contrato);
        $alumnos = $db->table('alumnos')
            ->where('contrato_id', $id)
            ->orderBy('numero_lista', 'ASC')
            ->get()
            ->getResultArray();
        $excepciones = $this->excepcionesPorAlumno($db, $id);
        $alumnosConExcepcion = [];

        foreach ($alumnos as $alumno) {
            $delta = $excepciones[(int) $alumno['id']] ?? 0.0;
            if ($delta === 0.0) {
                continue;
            }
            $alumno['excepcion_delta'] = $delta;
            $alumno['precio_aplicado'] = (float) ($alumno['precio_aplicado'] ?? $precioBaseAlumno);
            $alumnosConExcepcion[] = $alumno;
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin/contratos/pdf', [
            'contrato' => $contrato,
            'ajustes' => $ajustes,
            'alumnos' => $alumnosConExcepcion,
            'montoVigente' => $montoVigente,
            'saldoVigente' => $saldoVigente,
        ]), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $nombreArchivo = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) (($contrato['codigo'] ?? '') ?: ($contrato['numero_contrato'] ?: 'contrato-' . $id)));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '.pdf"')
            ->setBody($pdf->output());
    }
}
