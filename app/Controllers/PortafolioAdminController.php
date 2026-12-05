<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;
use App\Libraries\Notificaciones;
use App\Models\PortafolioModel;
use App\Models\ServicioModel;
use Throwable;

class PortafolioAdminController extends BaseController
{
    public function index()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $portafolios = (new PortafolioModel())
            ->orderBy('orden', 'ASC')
            ->orderBy('titulo', 'ASC')
            ->findAll();

        $conteos = [];
        $filas = db_connect()->table('servicios')
            ->select('portafolio_id, COUNT(*) AS total')
            ->where('portafolio_id IS NOT NULL', null, false)
            ->groupBy('portafolio_id')
            ->get()
            ->getResultArray();
        foreach ($filas as $fila) {
            $conteos[(int) $fila['portafolio_id']] = (int) $fila['total'];
        }

        foreach ($portafolios as &$portafolio) {
            $portafolio['total_servicios'] = $conteos[(int) $portafolio['id']] ?? 0;
        }
        unset($portafolio);

        return view('admin/portafolios/index', ['portafolios' => $portafolios]);
    }

    public function nuevo()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        return view('admin/portafolios/form', ['portafolio' => null]);
    }

    public function crear()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if (! $this->validarFormulario()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $model = new PortafolioModel();
        try {
            $id = $model->insert($this->datosPortafolio());
        } catch (Throwable $exception) {
            log_message('error', 'Failed to create a portfolio: ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el portafolio.');
        }
        if ($id === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el portafolio: ' . implode(' ', $model->errors()));
        }

        Auditoria::registrar('portafolio_creado', 'portafolio', (int) $id, [
            'titulo' => $this->postString('titulo'),
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'portafolio_creado',
            'Portafolio agregado al catálogo',
            $this->postString('titulo'),
            'admin/portafolios',
            'portafolio',
            (int) $id
        );

        return redirect()->to(base_url('admin/portafolios'))->with('mensaje', 'Portafolio creado correctamente.');
    }

    public function editar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $portafolio = (new PortafolioModel())->find($id);
        if ($portafolio === null) {
            return redirect()->to(base_url('admin/portafolios'))->with('error', 'No se encontró el portafolio.');
        }

        return view('admin/portafolios/form', [
            'portafolio' => $portafolio,
            'servicios'  => (new ServicioModel())
                ->where('portafolio_id', $id)
                ->orderBy('orden', 'ASC')
                ->orderBy('nombre_item', 'ASC')
                ->findAll(),
        ]);
    }

    public function actualizar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $model = new PortafolioModel();
        $portafolio = $model->find($id);
        if ($portafolio === null) {
            return redirect()->to(base_url('admin/portafolios'))->with('error', 'No se encontró el portafolio.');
        }
        if (! $this->validarFormulario()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            $actualizado = $model->update($id, $this->datosPortafolio());
        } catch (Throwable $exception) {
            log_message('error', 'Failed to update portfolio ' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el portafolio.');
        }
        if (! $actualizado) {
            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el portafolio: ' . implode(' ', $model->errors()));
        }

        Auditoria::registrar('portafolio_actualizado', 'portafolio', $id, [
            'titulo' => $this->postString('titulo'),
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'portafolio_actualizado',
            'Portafolio actualizado en el catálogo',
            $this->postString('titulo'),
            'admin/portafolios',
            'portafolio',
            $id
        );

        return redirect()->to(base_url('admin/portafolios'))->with('mensaje', 'Portafolio actualizado correctamente.');
    }

    public function eliminar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $model = new PortafolioModel();
        $portafolio = $model->find($id);
        if ($portafolio === null) {
            return redirect()->to(base_url('admin/portafolios'))->with('error', 'No se encontró el portafolio.');
        }

        // Los servicios no se eliminan: quedan como servicios individuales.
        db_connect()->table('servicios')->where('portafolio_id', $id)->update(['portafolio_id' => null]);

        try {
            if (! $model->delete($id)) {
                return redirect()->to(base_url('admin/portafolios'))->with('error', 'No se pudo eliminar el portafolio.');
            }
        } catch (Throwable $exception) {
            log_message('error', 'Failed to delete portfolio ' . $id . ': ' . $exception->getMessage());

            return redirect()->to(base_url('admin/portafolios'))->with('error', 'No se pudo eliminar el portafolio.');
        }

        Auditoria::registrar('portafolio_eliminado', 'portafolio', $id, [
            'titulo' => $portafolio['titulo'],
        ]);

        return redirect()->to(base_url('admin/portafolios'))->with('mensaje', 'Portafolio eliminado. Sus servicios quedaron como individuales.');
    }

    private function validarFormulario(): bool
    {
        return $this->validate([
            'titulo'       => 'required|string|min_length[2]|max_length[120]',
            'categoria'    => 'required|in_list[cuadros-inicial,cuadros-primaria-secundaria,anuarios]',
            'te_ofrecemos' => 'permit_empty|string|max_length[16000]',
            'obsequios'    => 'permit_empty|string|max_length[16000]',
            'orden'        => 'permit_empty|integer',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datosPortafolio(): array
    {
        $texto = function (string $campo): ?string {
            $valor = $this->request->getPost($campo);
            if (! is_string($valor)) {
                return null;
            }
            $valor = trim($valor);

            return $valor === '' ? null : $valor;
        };

        return [
            'titulo'       => $this->postString('titulo'),
            'categoria'    => $this->postString('categoria'),
            'te_ofrecemos' => $texto('te_ofrecemos'),
            'obsequios'    => $texto('obsequios'),
            'activo'       => $this->request->getPost('activo') ? 1 : 0,
            'orden'        => (int) ($this->request->getPost('orden') ?? 0),
        ];
    }
}
