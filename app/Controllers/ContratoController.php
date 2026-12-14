<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\ContratoEtapas;
use App\Libraries\ContratoSaldos;
use App\Libraries\DocumentoCodigo;
use App\Libraries\Notificaciones;
use App\Models\ContratoAbonoModel;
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

        $resumen = ContratoSaldos::resumen($db, $id);
        $montoVigente = $resumen['monto_vigente'];
        $montoPagado = $resumen['abonado'];
        $saldoVigente = $resumen['saldo'];
        $abonos = $db->tableExists('contrato_abonos') ? (new ContratoAbonoModel())->porContrato($id) : [];
        $personaVigente = $this->personaVigente($contrato, $ajustes);

        $serviciosCatalogo = $db->tableExists('servicios')
            ? $db->table('servicios')
                ->select('id, nombre_item, precio_interno')
                ->where('activo', 1)
                ->orderBy('nombre_item', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $costoInternoEstimado = null;
        if (AdminAccess::isAdmin()) {
            $catalogo = (new ServicioModel())->select('id, nombre_item, precio_interno')->where('activo', 1)->findAll();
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
            'montoPagado' => $montoPagado,
            'resumen' => $resumen,
            'abonos' => $abonos,
            'personaVigente' => $personaVigente,
            'serviciosCatalogo' => $serviciosCatalogo,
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

        Notificaciones::paraPermiso(
            'contratos.ver',
            'contrato_etapa',
            'Avance de contrato actualizado',
            'Etapa "' . (ContratoEtapas::ETAPAS[$etapa] ?? $etapa) . '" · ' . $accion,
            'admin/contratos/' . $id,
            'contrato',
            $id
        );

        return redirect()->to($urlContrato)->with('mensaje', 'Avance operativo actualizado.');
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

    public function registrarCambio(int $id)
    {
        $url = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($url)->with('error', 'No tienes permiso para registrar cambios.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $tipo = $this->postString('tipo_cambio');
        $motivo = $this->postString('motivo');

        if (! in_array($tipo, ['alumno_alta', 'alumno_retiro', 'alumno_excepcion', 'alumnos_cantidad', 'persona', 'servicio'], true)
            || mb_strlen($motivo) < 5
            || mb_strlen($motivo) > 500) {
            return $this->errorCambio($url, 'Selecciona el cambio y escribe un motivo de 5 a 500 caracteres.');
        }

        $impacto = 0.0;
        $detalle = [];
        $alumnoId = null;
        $nuevoAlumno = null;
        $actualizarAlumno = [];
        $detalleAlumno = null;
        $nuevaCantidad = null;

        if ($tipo === 'alumno_alta') {
            $nombre = $this->postString('nombre_completo');
            $numero = $this->enteroOpcional('numero_lista', 1, 9999);
            $registro = $this->postString('tipo_registro');
            $observaciones = $this->postString('observaciones');
            $monto = $this->montoPost('monto_alta');

            if (mb_strlen($nombre) < 2
                || mb_strlen($nombre) > 150
                || $numero === false
                || ! in_array($registro, ['Regular', 'Incorporado'], true)
                || mb_strlen($observaciones) > 255
                || $monto === null
                || $monto < 0) {
                return $this->errorCambio($url, 'Revisa los datos del alumno y el monto de alta.');
            }

            $nuevoAlumno = [
                'contrato_id'       => $id,
                'nombre_completo'   => $nombre,
                'numero_lista'      => $numero,
                'tipo_registro'     => $registro,
                'precio_aplicado'   => $monto,
                'incluir_en_cuadro' => $this->request->getPost('incluir_en_cuadro') ? 1 : 0,
                'estado'            => 'Activo',
                'observaciones'     => $observaciones !== '' ? $observaciones : null,
            ];
            $impacto = $monto;
            $detalle = ['accion' => 'alta', 'alumno' => $nombre, 'monto' => $monto];
        } elseif ($tipo === 'alumno_retiro' || $tipo === 'alumno_excepcion') {
            $alumnoId = (int) $this->request->getPost('alumno_id');
            $alumno = $alumnoId > 0 ? $this->alumnoDelContrato($db, $id, $alumnoId) : null;
            if ($alumno === null) {
                return $this->errorCambio($url, 'Selecciona un alumno del contrato.');
            }
            if ((string) $alumno['estado'] === 'Retirado') {
                return $this->errorCambio($url, 'El alumno ya está retirado.');
            }

            $precioActual = $alumno['precio_aplicado'] === null
                ? $this->precioBaseContrato($contrato)
                : round((float) $alumno['precio_aplicado'], 2);
            $monto = $this->montoPost('monto_alumno');

            if ($monto === null || $monto < 0) {
                return $this->errorCambio($url, 'El monto debe estar entre 0.00 y 99999999.99.');
            }

            if ($tipo === 'alumno_retiro') {
                $actualizarAlumno = ['estado' => 'Retirado'];
                $impacto = round(-$monto, 2);
                $detalle = [
                    'accion'           => 'retiro',
                    'alumno_id'        => $alumnoId,
                    'alumno'           => $alumno['nombre_completo'],
                    'precio_anterior'  => $precioActual,
                    'monto_descontado' => $monto,
                ];
            } else {
                $delta = round($monto - $precioActual, 2);
                if ($delta === 0.0) {
                    return $this->errorCambio($url, 'El nuevo precio debe ser distinto del actual.');
                }

                $actualizarAlumno = ['precio_aplicado' => $monto];
                $impacto = $delta;
                $detalle = [
                    'accion'          => 'excepcion',
                    'alumno_id'       => $alumnoId,
                    'alumno'          => $alumno['nombre_completo'],
                    'precio_anterior' => $precioActual,
                    'precio_nuevo'    => $monto,
                ];
                $detalleAlumno = [
                    'alumno_id'       => $alumnoId,
                    'precio_anterior' => $precioActual,
                    'precio_nuevo'    => $monto,
                    'delta'           => $delta,
                ];
            }
        } elseif ($tipo === 'persona') {
            $persona = $this->postString('persona_encargada');
            $telefono = $this->postString('telefono_contacto');

            if (mb_strlen($persona) < 2
                || mb_strlen($persona) > 150
                || ! preg_match('/^[0-9]{9}$/', $telefono)) {
                return $this->errorCambio($url, 'Revisa el nombre y el teléfono/WhatsApp de 9 dígitos.');
            }

            $previos = $db->table('contrato_ajustes')
                ->where('contrato_id', $id)
                ->orderBy('creado_en', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            $vigente = $this->personaVigente($contrato, $previos);

            $detalle = [
                'persona_anterior'  => $vigente['persona_encargada'],
                'telefono_anterior' => $vigente['telefono_contacto'],
                'persona_nueva'     => $persona,
                'telefono_nuevo'    => $telefono,
            ];
        } elseif ($tipo === 'alumnos_cantidad') {
            $nuevaCantidad = filter_var($this->request->getPost('cantidad_nueva'), FILTER_VALIDATE_INT);
            $actual = ContratoSaldos::resumen($db, $id);

            if ($nuevaCantidad === false
                || $nuevaCantidad < 1
                || $nuevaCantidad > 999) {
                return $this->errorCambio($url, 'La nueva cantidad de alumnos debe estar entre 1 y 999.');
            }
            if ($nuevaCantidad === (int) $actual['cantidad_vigente']) {
                return $this->errorCambio($url, 'La nueva cantidad debe ser distinta de la cantidad vigente.');
            }

            $detalle = [
                'accion'           => 'cantidad',
                'cantidad_anterior' => (int) $actual['cantidad_vigente'],
                'cantidad_nueva'   => $nuevaCantidad,
            ];
        } else {
            $servicioId = (int) $this->request->getPost('servicio_id');
            $servicio = $servicioId > 0
                ? $db->table('servicios')
                    ->select('id, nombre_item, precio_interno')
                    ->where('id', $servicioId)
                    ->get()
                    ->getRowArray()
                : null;
            $monto = $this->montoPost('monto_servicio');
            $extra = $this->montoPost('ajuste_extra', true);

            if ($servicio === null
                || $monto === null
                || $monto < 0
                || $extra === null) {
                return $this->errorCambio($url, 'Revisa el servicio y el importe adicional.');
            }

            $impacto = round($monto + $extra, 2);
            if ($impacto === 0.0) {
                return $this->errorCambio($url, 'El impacto del servicio adicional no puede ser cero.');
            }

            $detalle = [
                'accion'                    => 'servicio_adicional',
                'servicio_id'               => $servicioId,
                'servicio'                  => $servicio['nombre_item'],
                'monto_servicio'            => $monto,
                'ajuste_extra'              => $extra,
                'precio_referencia_interno' => round((float) $servicio['precio_interno'], 2),
            ];
        }

        $db->transBegin();
        try {
            $bloqueo = ContratoSaldos::resumen($db, $id, true);
            if ($bloqueo['contrato'] === null) {
                throw new \RuntimeException('El contrato no está disponible.');
            }

            if ($tipo === 'alumnos_cantidad') {
                $vigente = (int) $bloqueo['cantidad_vigente'];
                if ($nuevaCantidad === $vigente) {
                    throw new \RuntimeException('La cantidad de alumnos cambió mientras se registraba el ajuste. Vuelve a intentarlo.');
                }
                if ((float) $bloqueo['precio_unitario'] <= 0) {
                    throw new \RuntimeException('El contrato no tiene un precio unitario válido para ajustar cantidades.');
                }

                $delta = $nuevaCantidad - $vigente;
                $impacto = round($delta * (float) $bloqueo['precio_unitario'], 2);
                $detalle = [
                    'accion'            => 'cantidad',
                    'cantidad_anterior' => $vigente,
                    'cantidad_nueva'    => $nuevaCantidad,
                    'delta'             => $delta,
                    'precio_unitario'   => (float) $bloqueo['precio_unitario'],
                    'impacto'           => $impacto,
                ];

                $db->table('contratos')->where('id', $id)->update(['cant_alumnos_vigente' => $nuevaCantidad]);
            }

            if ($nuevoAlumno !== null) {
                if (! $db->table('alumnos')->insert($nuevoAlumno)) {
                    throw new \RuntimeException('No se pudo crear el alumno.');
                }
                $alumnoId = (int) $db->insertID();
                $detalle['alumno_id'] = $alumnoId;
            }

            if ($actualizarAlumno !== []) {
                if (! $db->table('alumnos')
                    ->where('id', $alumnoId)
                    ->where('contrato_id', $id)
                    ->update($actualizarAlumno)) {
                    throw new \RuntimeException('No se pudo actualizar el alumno.');
                }
            }

            $codigo = DocumentoCodigo::siguiente(DocumentoCodigo::ADE);
            $insertado = $db->table('contrato_ajustes')->insert([
                'codigo'             => $codigo,
                'contrato_id'        => $id,
                'tipo'               => $tipo,
                'motivo'             => $motivo,
                'detalle_json'       => json_encode($detalle, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'impacto_financiero' => $impacto,
                'creado_por'         => (int) session()->get('id_usuario'),
                'creado_en'          => date('Y-m-d H:i:s'),
            ]);
            if (! $insertado) {
                throw new \RuntimeException('No se pudo guardar el ajuste.');
            }
            $ajusteId = (int) $db->insertID();

            if ($detalleAlumno !== null) {
                $detalleAlumno['ajuste_id'] = $ajusteId;
                if (! $db->table('ajuste_alumnos')->insert($detalleAlumno)) {
                    throw new \RuntimeException('No se pudo guardar el detalle del alumno.');
                }

                // Anti-doble conteo: la cabecera impacta el saldo; el detalle solo audita.
                $suma = $db->table('ajuste_alumnos')
                    ->selectSum('delta', 'total')
                    ->where('ajuste_id', $ajusteId)
                    ->get()
                    ->getRowArray();
                if (round((float) ($suma['total'] ?? 0), 2) !== $impacto) {
                    throw new \RuntimeException('El detalle del alumno no coincide con la cabecera.');
                }
            }

            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id'   => $id,
                'tipo'          => 'adenda_creada',
                'detalle'       => json_encode([
                    'codigo'  => $codigo,
                    'tipo'    => $tipo,
                    'impacto' => $impacto,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id'    => (int) session()->get('id_usuario'),
                'creado_en'     => date('Y-m-d H:i:s'),
            ]);

            ContratoSaldos::recalcular($db, $id);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transacción del cambio falló.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Failed to register contract change #' . $id . ': ' . $exception->getMessage());

            return $this->errorCambio($url, 'No se pudo registrar el cambio.');
        }

        Notificaciones::paraPermiso(
            'contratos.ver',
            'adenda_creada',
            'Cambio registrado en contrato',
            'Adenda ' . $codigo . ' · tipo ' . $tipo . ' · impacto S/ ' . number_format((float) $impacto, 2),
            'admin/contratos/' . $id,
            'contrato',
            $id
        );

        return redirect()->to($url)->with('mensaje', 'Cambio ' . $codigo . ' registrado. El documento original no se modificó.');
    }

    public function actualizarAlumno(int $id, int $alumnoId)
    {
        $url = base_url('admin/contratos/' . $id);

        if (! AdminAccess::can('contratos.editar')) {
            return redirect()->to($url)->with('error', 'No tienes permiso para editar alumnos.');
        }

        $db = Database::connect();
        if ($db->table('contratos')->where('id', $id)->countAllResults() === 0) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $alumno = $this->alumnoDelContrato($db, $id, $alumnoId);
        if ($alumno === null) {
            return redirect()->to($url)->with('error', 'El alumno no pertenece a este contrato.');
        }

        $nombre = $this->postString('nombre_completo');
        $numero = $this->enteroOpcional('numero_lista', 1, 9999);
        $registro = $this->postString('tipo_registro');
        $observaciones = $this->postString('observaciones');

        if (mb_strlen($nombre) < 2
            || mb_strlen($nombre) > 150
            || $numero === false
            || ! in_array($registro, ['Regular', 'Incorporado'], true)
            || mb_strlen($observaciones) > 255) {
            return $this->errorCambio($url, 'Revisa los datos del alumno.');
        }

        $db->table('alumnos')
            ->where('id', $alumnoId)
            ->where('contrato_id', $id)
            ->update([
                'nombre_completo'   => $nombre,
                'numero_lista'      => $numero,
                'tipo_registro'     => $registro,
                'incluir_en_cuadro' => $this->request->getPost('incluir_en_cuadro') ? 1 : 0,
                'observaciones'     => $observaciones !== '' ? $observaciones : null,
            ]);

        Notificaciones::paraPermiso(
            'contratos.ver',
            'alumno_actualizado',
            'Datos de alumno actualizados',
            $nombre . ' · contrato #' . $id,
            'admin/contratos/' . $id,
            'contrato',
            $id
        );

        return redirect()->to($url)->with('mensaje', 'Datos base del alumno actualizados. El precio y el saldo no cambiaron.');
    }

    private function montoPost(string $campo, bool $opcional = false): ?float
    {
        $raw = $this->request->getPost($campo);
        if ($opcional && ($raw === null || $raw === '')) {
            return 0.0;
        }
        if (is_string($raw)) {
            $raw = str_replace(',', '.', trim($raw));
        }
        if (! is_numeric($raw)) {
            return null;
        }

        $monto = round((float) $raw, 2);

        return abs($monto) <= 99999999.99 ? $monto : null;
    }

    private function enteroOpcional(string $campo, int $min, int $max)
    {
        $raw = $this->request->getPost($campo);
        if ($raw === null || $raw === '') {
            return null;
        }

        $valor = filter_var($raw, FILTER_VALIDATE_INT);

        return $valor === false || $valor < $min || $valor > $max ? false : $valor;
    }

    private function errorCambio(string $url, string $mensaje)
    {
        return redirect()->to($url)->withInput()->with('error', $mensaje);
    }

    private function personaVigente(array $contrato, array $ajustes): array
    {
        $vigente = [
            'persona_encargada' => (string) ($contrato['persona_encargada'] ?? ''),
            'telefono_contacto' => (string) ($contrato['telefono_contacto'] ?? ''),
        ];

        $cambios = array_values(array_filter(
            $ajustes,
            static fn ($ajuste) => ($ajuste['tipo'] ?? '') === 'persona'
        ));
        usort($cambios, static function ($a, $b) {
            return [
                (string) ($a['creado_en'] ?? ''),
                (int) ($a['id'] ?? 0),
            ] <=> [
                (string) ($b['creado_en'] ?? ''),
                (int) ($b['id'] ?? 0),
            ];
        });

        foreach ($cambios as $ajuste) {
            $detalle = json_decode((string) ($ajuste['detalle_json'] ?? ''), true);
            if (! is_array($detalle)) {
                continue;
            }

            $vigente['persona_encargada'] = (string) ($detalle['persona_nueva'] ?? $vigente['persona_encargada']);
            $vigente['telefono_contacto'] = (string) ($detalle['telefono_nuevo'] ?? $vigente['telefono_contacto']);
        }

        return $vigente;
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

    private function recalcularSaldoContrato($db, int $contratoId): float
    {
        return ContratoSaldos::recalcular($db, $contratoId)['saldo'];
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

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin/contratos/pdf', [
            'contrato' => $contrato,
        ]), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $nombreArchivo = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) (($contrato['codigo'] ?? '') ?: ($contrato['numero_contrato'] ?: 'contrato-' . $id)));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '.pdf"')
            ->setBody($pdf->output());
    }

    public function descargarAdendaPdf(int $id, int $ajusteId)
    {
        if (! AdminAccess::can('contratos.ver')) {
            return $this->sinPermiso('No tienes permiso para descargar adendas.');
        }

        $db = Database::connect();
        $contrato = $db->table('contratos')->where('id', $id)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }

        $ajuste = $db->table('contrato_ajustes')
            ->where('id', $ajusteId)
            ->where('contrato_id', $id)
            ->get()
            ->getRowArray();
        if ($ajuste === null) {
            return redirect()->to(base_url('admin/contratos/' . $id))->with('error', 'No se encontró la adenda solicitada.');
        }

        $creadoPor = null;
        if (! empty($ajuste['creado_por'])) {
            $creadoPor = $db->table('usuarios')
                ->select('nombre, usuario')
                ->where('id', (int) $ajuste['creado_por'])
                ->get()
                ->getRowArray();
        }

        $detalle = json_decode((string) ($ajuste['detalle_json'] ?? ''), true);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin/contratos/adenda_pdf', [
            'contrato' => $contrato,
            'ajuste'   => $ajuste,
            'detalle'  => is_array($detalle) ? $detalle : [],
            'creadoPor' => $creadoPor,
        ]), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $db->table('contrato_ajustes')->where('id', $ajusteId)->update([
            'pdf_generado_en' => date('Y-m-d H:i:s'),
        ]);

        $codigo = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) (($ajuste['codigo'] ?? '') ?: ('ade-' . $ajusteId)));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $codigo . '.pdf"')
            ->setBody($pdf->output());
    }
}
