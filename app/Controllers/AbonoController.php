<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\ContratoSaldos;
use App\Libraries\Notificaciones;
use App\Libraries\SchemaCompat;
use App\Models\ContratoAbonoModel;
use Config\Database;
use Throwable;

class AbonoController extends BaseController
{
    public function index(int $contratoId)
    {
        if (! AdminAccess::can('abonos.ver') || ! AdminAccess::can('contratos.ver')) {
            return $this->sinPermiso('No tienes permiso para ver los abonos de este contrato.');
        }

        return redirect()->to($this->urlContrato($contratoId));
    }

    public function store(int $contratoId)
    {
        $url = $this->urlContrato($contratoId);

        if (! AdminAccess::can('abonos.registrar')) {
            return redirect()->to($url)->with('error', 'No tienes permiso para registrar abonos.');
        }

        $db = Database::connect();
        if (! SchemaCompat::tieneAbonos($db)) {
            return redirect()->to($url)->with('error', SchemaCompat::MSG_ABONOS);
        }
        $contrato = $db->table('contratos')->where('id', $contratoId)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }
        if ($this->contratoCerrado($contrato)) {
            return redirect()->to($url)->with('error', 'El contrato está finalizado: no se pueden registrar abonos.')->with('abrir_modal', 'abono');
        }

        $fecha = $this->postString('fecha_abono');
        $monto = $this->montoPost('monto');
        $observacion = $this->postString('observacion');

        $error = $this->validarDatos($fecha, $monto, $observacion, (string) ($contrato['fecha_contrato'] ?? ''));
        if ($error !== null) {
            return redirect()->to($url)->withInput()->with('error', $error)->with('abrir_modal', 'abono');
        }

        $huella = ContratoSaldos::huella($contratoId, $fecha, $monto, $observacion);
        if ($db->table('contrato_abonos')->where('huella', $huella)->countAllResults() > 0) {
            return redirect()->to($url)->withInput()->with('error', 'Ya existe un abono con la misma fecha, monto y observación. Revisa el historial antes de duplicarlo.')->with('abrir_modal', 'abono');
        }

        $db->transBegin();
        try {
            $resumen = ContratoSaldos::resumen($db, $contratoId, true);
            if ($resumen['contrato'] === null) {
                throw new \RuntimeException('El contrato no está disponible.');
            }

            $id = (int) (new ContratoAbonoModel())->insert([
                'contrato_id' => $contratoId,
                'fecha_abono'  => $fecha,
                'monto'        => $monto,
                'usuario_id'   => (int) session()->get('id_usuario'),
                'observacion'  => $observacion !== '' ? $observacion : null,
                'estado'       => 'valido',
                'huella'       => $huella,
                'creado_en'    => date('Y-m-d H:i:s'),
            ]);
            if ($id < 1) {
                throw new \RuntimeException('No se pudo registrar el abono.');
            }

            ContratoSaldos::recalcular($db, $contratoId);

            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id'   => $contratoId,
                'tipo'          => 'abono_registrado',
                'detalle'       => json_encode([
                    'abono_id' => $id,
                    'fecha'    => $fecha,
                    'monto'    => $monto,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id'    => (int) session()->get('id_usuario'),
                'creado_en'     => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transacción del abono falló.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'No se pudo registrar el abono del contrato #' . $contratoId . ': ' . $exception->getMessage());
            $mensaje = str_contains($exception->getMessage(), 'Duplicate')
                ? 'Ese abono ya fue registrado. Revisa el historial para no duplicarlo.'
                : 'No se pudo registrar el abono. Inténtalo nuevamente.';

            return redirect()->to($url)->withInput()->with('error', $mensaje)->with('abrir_modal', 'abono');
        }

        return redirect()->to($url)->with('mensaje', 'Abono registrado. El saldo del contrato fue actualizado.');
    }

    public function anular(int $contratoId, int $abonoId)
    {
        $url = $this->urlContrato($contratoId);

        if (! AdminAccess::can('abonos.corregir')) {
            return redirect()->to($url)->with('error', 'No tienes permiso para anular abonos.');
        }

        $motivo = $this->postString('motivo_anulacion');
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 500) {
            return redirect()->to($url)->withInput()->with('error', 'Indica el motivo de la anulación (5 a 500 caracteres).');
        }

        $db = Database::connect();
        if (! SchemaCompat::tieneAbonos($db)) {
            return redirect()->to($url)->with('error', SchemaCompat::MSG_ABONOS);
        }
        $contrato = $db->table('contratos')->where('id', $contratoId)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }
        if ($this->contratoCerrado($contrato)) {
            return redirect()->to($url)->with('error', 'El contrato está finalizado: no se pueden anular abonos.');
        }

        $db->transBegin();
        try {
            ContratoSaldos::resumen($db, $contratoId, true);

            $abono = $db->query(
                'SELECT * FROM `contrato_abonos` WHERE `id` = ? AND `contrato_id` = ? FOR UPDATE',
                [$abonoId, $contratoId]
            )->getRowArray();

            if ($abono === null) {
                throw new \RuntimeException('El abono no pertenece a este contrato.');
            }
            if ($abono['estado'] !== 'valido') {
                throw new \RuntimeException('El abono ya se encuentra anulado.');
            }

            $db->table('contrato_abonos')->where('id', $abonoId)->update([
                'estado'           => 'anulado',
                'anulado_en'       => date('Y-m-d H:i:s'),
                'anulado_por'      => (int) session()->get('id_usuario'),
                'motivo_anulacion' => $motivo,
            ]);

            ContratoSaldos::recalcular($db, $contratoId);

            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id'   => $contratoId,
                'tipo'          => 'abono_anulado',
                'detalle'       => json_encode([
                    'abono_id' => $abonoId,
                    'motivo'   => $motivo,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id'    => (int) session()->get('id_usuario'),
                'creado_en'     => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transacción de anulación falló.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'No se pudo anular el abono #' . $abonoId . ': ' . $exception->getMessage());

            return redirect()->to($url)->with('error', $exception->getMessage());
        }

        return redirect()->to($url)->with('mensaje', 'Abono anulado. El saldo fue recalculado y el historial se conserva.');
    }

    public function corregir(int $contratoId, int $abonoId)
    {
        $url = $this->urlContrato($contratoId);

        if (! AdminAccess::can('abonos.corregir')) {
            return redirect()->to($url)->with('error', 'No tienes permiso para corregir abonos.');
        }

        $fecha = $this->postString('fecha_abono');
        $monto = $this->montoPost('monto');
        $observacion = $this->postString('observacion');
        $motivo = $this->postString('motivo_anulacion');

        $db = Database::connect();
        if (! SchemaCompat::tieneAbonos($db)) {
            return redirect()->to($url)->with('error', SchemaCompat::MSG_ABONOS);
        }
        $contrato = $db->table('contratos')->where('id', $contratoId)->get()->getRowArray();
        if ($contrato === null) {
            return redirect()->to(base_url('admin/contratos'))->with('error', 'No se encontró el contrato.');
        }
        if ($this->contratoCerrado($contrato)) {
            return redirect()->to($url)->with('error', 'El contrato está finalizado: no se pueden corregir abonos.');
        }

        $error = $this->validarDatos($fecha, $monto, $observacion, (string) ($contrato['fecha_contrato'] ?? ''));
        if ($error !== null) {
            return redirect()->to($url)->withInput()->with('error', $error);
        }
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 500) {
            return redirect()->to($url)->withInput()->with('error', 'Indica el motivo de la corrección (5 a 500 caracteres).');
        }

        $huella = ContratoSaldos::huella($contratoId, $fecha, $monto, $observacion, $abonoId);

        $db->transBegin();
        try {
            ContratoSaldos::resumen($db, $contratoId, true);

            $original = $db->query(
                'SELECT * FROM `contrato_abonos` WHERE `id` = ? AND `contrato_id` = ? FOR UPDATE',
                [$abonoId, $contratoId]
            )->getRowArray();

            if ($original === null) {
                throw new \RuntimeException('El abono no pertenece a este contrato.');
            }
            if ($original['estado'] !== 'valido') {
                throw new \RuntimeException('Solo se puede corregir un abono válido.');
            }

            $db->table('contrato_abonos')->where('id', $abonoId)->update([
                'estado'           => 'anulado',
                'anulado_en'       => date('Y-m-d H:i:s'),
                'anulado_por'      => (int) session()->get('id_usuario'),
                'motivo_anulacion' => $motivo,
            ]);

            $nuevoId = (int) (new ContratoAbonoModel())->insert([
                'contrato_id'          => $contratoId,
                'fecha_abono'          => $fecha,
                'monto'                => $monto,
                'usuario_id'           => (int) session()->get('id_usuario'),
                'observacion'          => $observacion !== '' ? $observacion : null,
                'estado'               => 'valido',
                'huella'               => $huella,
                'reemplaza_abono_id'   => $abonoId,
                'creado_en'            => date('Y-m-d H:i:s'),
            ]);
            if ($nuevoId < 1) {
                throw new \RuntimeException('No se pudo guardar la corrección.');
            }

            ContratoSaldos::recalcular($db, $contratoId);

            $db->table('eventos_comerciales')->insert([
                'cotizacion_id' => null,
                'contrato_id'   => $contratoId,
                'tipo'          => 'abono_corregido',
                'detalle'       => json_encode([
                    'abono_anterior' => $abonoId,
                    'abono_nuevo'    => $nuevoId,
                    'motivo'         => $motivo,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'usuario_id'    => (int) session()->get('id_usuario'),
                'creado_en'     => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('La transacción de corrección falló.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'No se pudo corregir el abono #' . $abonoId . ': ' . $exception->getMessage());
            $mensaje = str_contains($exception->getMessage(), 'Duplicate')
                ? 'La corrección coincide con otro abono ya registrado.'
                : $exception->getMessage();

            return redirect()->to($url)->withInput()->with('error', $mensaje);
        }

        return redirect()->to($url)->with('mensaje', 'Abono corregido. El original quedó anulado y el reemplazo registrado con trazabilidad.');
    }

    private function urlContrato(int $contratoId): string
    {
        return base_url('admin/contratos/' . $contratoId . '?tab=abonos#abonos');
    }

    private function contratoCerrado(array $contrato): bool
    {
        return in_array(
            mb_strtolower(trim((string) ($contrato['estado_contrato'] ?? ''))),
            ['finalizado', 'finalizada', 'cerrado', 'cerrada'],
            true
        );
    }

    private function validarDatos(string $fecha, ?float $monto, string $observacion, string $fechaContrato): ?string
    {
        $fechaObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($fechaObj === false || $fechaObj->format('Y-m-d') !== $fecha) {
            return 'Ingresa una fecha de abono válida.';
        }
        if ($fecha > date('Y-m-d')) {
            return 'La fecha del abono no puede ser futura.';
        }
        if ($fechaContrato !== '' && $fecha < $fechaContrato) {
            return 'La fecha del abono no puede ser anterior a la fecha del contrato.';
        }
        if ($monto === null || $monto <= 0) {
            return 'El monto debe ser mayor que cero.';
        }
        if (mb_strlen($observacion) > 500) {
            return 'La observación no puede superar los 500 caracteres.';
        }

        return null;
    }

    private function montoPost(string $campo): ?float
    {
        $raw = $this->request->getPost($campo);
        if (is_string($raw)) {
            $raw = str_replace(',', '.', trim($raw));
        }
        if (! is_numeric($raw)) {
            return null;
        }

        $monto = round((float) $raw, 2);

        return $monto > 0 && $monto <= 99999999.99 ? $monto : null;
    }
}
