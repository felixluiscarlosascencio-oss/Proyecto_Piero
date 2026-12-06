<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;
use App\Libraries\CatalogoImagenes;
use App\Libraries\Notificaciones;
use App\Models\PortafolioModel;
use App\Models\ServicioModel;
use Throwable;

class ServicioAdminController extends BaseController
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
        $nombres = [];
        foreach ($portafolios as $portafolio) {
            $nombres[(int) $portafolio['id']] = $portafolio['titulo'];
        }

        $servicios = (new ServicioModel())
            ->where('portafolio_id >', 0)
            ->orderBy('portafolio_id', 'ASC')
            ->orderBy('orden', 'ASC')
            ->orderBy('nombre_item', 'ASC')
            ->findAll();

        $conteos = [];
        $porPortafolio = [];
        foreach ($servicios as &$servicio) {
            $idPortafolio = (int) ($servicio['portafolio_id'] ?? 0);
            $servicio['portafolio_titulo'] = $nombres[$idPortafolio] ?? null;
            $porPortafolio[$idPortafolio][] = $servicio;
            $conteos[$idPortafolio] = ($conteos[$idPortafolio] ?? 0) + 1;
        }
        unset($servicio);

        foreach ($portafolios as &$portafolio) {
            $portafolio['total_servicios'] = $conteos[(int) $portafolio['id']] ?? 0;
        }
        unset($portafolio);

        return view('admin/servicios/index', [
            'servicios'              => $servicios,
            'portafolios'            => $portafolios,
            'serviciosPorPortafolio' => $porPortafolio,
        ]);
    }

    public function nuevo()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        return view('admin/servicios/form', [
            'servicio'    => null,
            'portafolios' => $this->portafolios(),
        ]);
    }

    public function crear()
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if (! $this->validarFormulario()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        if (! $this->portafolioValido()) {
            return redirect()->back()->withInput()->with('error', 'Selecciona un portafolio válido.');
        }

        $imagen = $this->imagenes()->guardar($this->request->getFile('imagen'), 'servicios');
        if ($imagen === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen. Verifica que sea JPG, PNG o WebP de hasta 5 MB.');
        }

        $model = new ServicioModel();
        try {
            $id = $model->insert($this->datosServicio($imagen));
        } catch (Throwable $exception) {
            $this->imagenes()->eliminar($imagen);
            log_message('error', 'Failed to create a service: ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el servicio.');
        }
        if ($id === false) {
            $this->imagenes()->eliminar($imagen);

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el servicio: ' . implode(' ', $model->errors()));
        }

        Auditoria::registrar('servicio_creado', 'servicio', (int) $id, [
            'nombre' => $this->request->getPost('nombre_item'),
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'servicio_creado',
            'Servicio agregado al catálogo',
            (string) $this->request->getPost('nombre_item'),
            'admin/servicios',
            'servicio',
            (int) $id
        );

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Servicio creado correctamente.');
    }

    public function editar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $servicio = (new ServicioModel())->find($id);
        if ($servicio === null) {
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el servicio.');
        }

        return view('admin/servicios/form', [
            'servicio'    => $servicio,
            'portafolios' => $this->portafolios(),
        ]);
    }

    public function actualizar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $model = new ServicioModel();
        $servicio = $model->find($id);
        if ($servicio === null) {
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el servicio.');
        }
        if (! $this->validarFormulario()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        if (! $this->portafolioValido()) {
            return redirect()->back()->withInput()->with('error', 'Selecciona un portafolio válido.');
        }

        $imagenAnterior = trim((string) ($servicio['imagen'] ?? ''));
        $imagenSubida = $this->imagenes()->guardar($this->request->getFile('imagen'), 'servicios');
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
        $datos = $this->datosServicio($imagen);
        if ($cambioImagen) {
            $datos['galeria_json'] = '[]';
        }

        try {
            $actualizado = $model->update($id, $datos);
        } catch (Throwable $exception) {
            if ($cambioImagen) {
                $this->imagenes()->eliminar($imagen);
            }
            log_message('error', 'Failed to update service ' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio.');
        }
        if (! $actualizado) {
            if ($cambioImagen) {
                $this->imagenes()->eliminar($imagen);
            }

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio: ' . implode(' ', $model->errors()));
        }

        if ($cambioImagen) {
            $this->imagenes()->eliminar($imagenAnterior);
        }

        Auditoria::registrar('servicio_actualizado', 'servicio', $id, [
            'nombre' => $this->request->getPost('nombre_item'),
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'servicio_actualizado',
            'Servicio actualizado en el catálogo',
            (string) $this->request->getPost('nombre_item'),
            'admin/servicios',
            'servicio',
            $id
        );

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Servicio actualizado correctamente.');
    }

    public function eliminar(int $id)
    {
        if (! AdminAccess::isAdmin()) {
            return redirect()->to(base_url('admin/cotizaciones'))->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $model = new ServicioModel();
        $servicio = $model->find($id);
        if ($servicio === null) {
            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se encontró el servicio.');
        }

        try {
            if (! $model->delete($id)) {
                return redirect()->to(base_url('admin/servicios'))->with('error', 'No se pudo eliminar el servicio.');
            }
        } catch (Throwable $exception) {
            log_message('error', 'Failed to delete service ' . $id . ': ' . $exception->getMessage());

            return redirect()->to(base_url('admin/servicios'))->with('error', 'No se pudo eliminar el servicio porque está asociado a otros registros.');
        }

        $this->imagenes()->eliminar($servicio['imagen'] ?? null);
        Auditoria::registrar('servicio_eliminado', 'servicio', $id, [
            'nombre' => $servicio['nombre_item'],
        ]);
        Notificaciones::paraPermiso(
            'cotizaciones.ver',
            'servicio_eliminado',
            'Servicio retirado del catálogo',
            (string) $servicio['nombre_item'],
            'admin/servicios',
            'servicio',
            $id
        );

        return redirect()->to(base_url('admin/servicios'))->with('mensaje', 'Servicio eliminado correctamente.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function portafolios(): array
    {
        return (new PortafolioModel())
            ->orderBy('orden', 'ASC')
            ->orderBy('titulo', 'ASC')
            ->findAll();
    }

    private function validarFormulario(): bool
    {
        return $this->validate([
            'nombre_item'        => 'required|string|min_length[2]|max_length[100]',
            'descripcion'        => 'permit_empty|string|max_length[16000]',
            'detalle_largo'      => 'permit_empty|string|max_length[16000]',
            'etiqueta_destacada' => 'permit_empty|string|max_length[100]',
            'medida'             => 'permit_empty|string|max_length[100]',
            'formato'            => 'permit_empty|string|max_length[100]',
            'precio_interno'     => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[99999999.99]',
            'nivel'              => 'permit_empty|in_list[Inicial,Primaria,Secundaria,General]',
            'portafolio_id'      => 'required|integer|greater_than[0]',
            'orden'              => 'permit_empty|integer',
        ]);
    }

    private function portafolioValido(): bool
    {
        $id = $this->request->getPost('portafolio_id');
        if ($id === null || $id === '') {
            return false;
        }
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return false;
        }

        return (new PortafolioModel())->find($id) !== null;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosServicio(?string $imagen): array
    {
        $texto = function (string $campo): ?string {
            $valor = $this->request->getPost($campo);
            if (! is_string($valor)) {
                return null;
            }
            $valor = trim($valor);

            return $valor === '' ? null : $valor;
        };

        $portafolioId = $this->request->getPost('portafolio_id');
        $portafolioId = $portafolioId === null || $portafolioId === ''
            ? null
            : (int) filter_var($portafolioId, FILTER_VALIDATE_INT);

        $nivel = $texto('nivel');

        return [
            'nombre_item'        => trim((string) $this->request->getPost('nombre_item')),
            'descripcion'        => $texto('descripcion'),
            'detalle_largo'      => $texto('detalle_largo'),
            'etiqueta_destacada' => $texto('etiqueta_destacada'),
            'medida'             => $texto('medida'),
            'formato'            => $texto('formato'),
            'precio_interno'     => number_format((float) $this->request->getPost('precio_interno'), 2, '.', ''),
            'portafolio_id'      => $portafolioId,
            'nivel'              => $nivel,
            'imagen'             => $imagen,
            'activo'             => $this->request->getPost('activo') ? 1 : 0,
            'orden'              => (int) ($this->request->getPost('orden') ?? 0),
        ];
    }

    private function imagenes(): CatalogoImagenes
    {
        return new CatalogoImagenes();
    }
}
