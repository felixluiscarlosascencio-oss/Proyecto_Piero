<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;
use App\Libraries\CatalogoImagenes;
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

        // El catálogo completo se administra desde un único apartado.
        return redirect()->to(base_url('admin/servicios'));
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

        $imagen = $this->imagenes()->guardar($this->request->getFile('imagen'), 'portafolios');
        if ($imagen === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen. Verifica que sea JPG, PNG o WebP de hasta 5 MB.');
        }

        $model = new PortafolioModel();
        try {
            $id = $model->insert($this->datosPortafolio($imagen));
        } catch (Throwable $exception) {
            $this->imagenes()->eliminar($imagen);
            log_message('error', 'Failed to create a portfolio: ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el portafolio.');
        }
        if ($id === false) {
            $this->imagenes()->eliminar($imagen);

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
            'admin/servicios',
            'portafolio',
            (int) $id
        );

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Portafolio creado correctamente.');
    }

    public function editar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $portafolio = (new PortafolioModel())->find($id);
        if ($portafolio === null) {
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el portafolio.');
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
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el portafolio.');
        }
        if (! $this->validarFormulario()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $imagenAnterior = trim((string) ($portafolio['imagen'] ?? ''));
        $imagenSubida = $this->imagenes()->guardar($this->request->getFile('imagen'), 'portafolios');
        if ($imagenSubida === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen. Verifica que sea JPG, PNG o WebP de hasta 5 MB.');
        }

        if ($imagenSubida === null) {
            $imagen = $this->request->getPost('eliminar_imagen')
                ? null
                : ($imagenAnterior !== '' ? $imagenAnterior : null);
        } else {
            $imagen = $imagenSubida;
        }

        $cambioImagen = ($imagen ?? '') !== $imagenAnterior;

        try {
            $actualizado = $model->update($id, $this->datosPortafolio($imagen));
        } catch (Throwable $exception) {
            if ($cambioImagen) {
                $this->imagenes()->eliminar($imagen);
            }
            log_message('error', 'Failed to update portfolio ' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el portafolio.');
        }
        if (! $actualizado) {
            if ($cambioImagen) {
                $this->imagenes()->eliminar($imagen);
            }

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el portafolio: ' . implode(' ', $model->errors()));
        }

        if ($cambioImagen) {
            $this->imagenes()->eliminar($imagenAnterior);
        }

        Auditoria::registrar('portafolio_actualizado', 'portafolio', $id, [
            'titulo' => $this->postString('titulo'),
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'portafolio_actualizado',
            'Portafolio actualizado en el catálogo',
            $this->postString('titulo'),
            'admin/servicios',
            'portafolio',
            $id
        );

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Portafolio actualizado correctamente.');
    }

    public function eliminar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $model = new PortafolioModel();
        $portafolio = $model->find($id);
        if ($portafolio === null) {
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el portafolio.');
        }

        $modelos = db_connect()->table('servicios')->where('portafolio_id', $id)->countAllResults();
        if ($modelos > 0) {
            return redirect()->to(base_url('admin/servicios'))->with(
                'error',
                'No se puede eliminar este portafolio porque tiene ' . $modelos . ' modelo' . ($modelos === 1 ? '' : 's') . '. Reasígnalos o elimínalos primero.'
            );
        }

        try {
            if (! $model->delete($id)) {
                return redirect()->to(base_url('admin/servicios'))->with('error', 'No se pudo eliminar el portafolio.');
            }
        } catch (Throwable $exception) {
            log_message('error', 'Failed to delete portfolio ' . $id . ': ' . $exception->getMessage());

            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se pudo eliminar el portafolio.');
        }

        Auditoria::registrar('portafolio_eliminado', 'portafolio', $id, [
            'titulo' => $portafolio['titulo'],
        ]);
        $this->imagenes()->eliminar($portafolio['imagen'] ?? null);

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Portafolio eliminado correctamente.');
    }

    private function validarFormulario(): bool
    {
        return $this->validate([
            'titulo'       => 'required|string|min_length[2]|max_length[120]',
            'categoria'    => 'required|in_list[cuadros-inicial,cuadros-primaria-secundaria,anuarios]',
            'descripcion'  => 'permit_empty|string|max_length[16000]',
            'te_ofrecemos' => 'permit_empty|string|max_length[16000]',
            'obsequios'    => 'permit_empty|string|max_length[16000]',
            'condiciones'  => 'permit_empty|string|max_length[16000]',
            'orden'        => 'permit_empty|integer',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datosPortafolio(?string $imagen): array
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
            'descripcion'  => $texto('descripcion'),
            'te_ofrecemos' => $texto('te_ofrecemos'),
            'obsequios'    => $texto('obsequios'),
            'condiciones'  => $texto('condiciones'),
            'imagen'       => $imagen,
            'activo'       => $this->request->getPost('activo') ? 1 : 0,
            'orden'        => (int) ($this->request->getPost('orden') ?? 0),
        ];
    }

    private function imagenes(): CatalogoImagenes
    {
        return new CatalogoImagenes();
    }
}
