<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\Auditoria;
use App\Libraries\Notificaciones;
use App\Models\PortafolioModel;
use App\Models\ServicioModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class ServicioAdminController extends BaseController
{
    private const MAX_IMAGE_SIZE = 5242880;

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
            ->orderBy('portafolio_id', 'ASC')
            ->orderBy('orden', 'ASC')
            ->orderBy('nombre_item', 'ASC')
            ->findAll();
        foreach ($servicios as &$servicio) {
            $servicio['portafolio_titulo'] = $nombres[(int) ($servicio['portafolio_id'] ?? 0)] ?? null;
        }
        unset($servicio);

        return view('admin/servicios/index', [
            'servicios'   => $servicios,
            'portafolios' => $portafolios,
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

        $imagen = $this->guardarImagen();
        if ($imagen === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen. Verifica que sea JPG, PNG o WebP de hasta 5 MB.');
        }

        $model = new ServicioModel();
        try {
            $id = $model->insert($this->datosServicio($imagen));
        } catch (Throwable $exception) {
            $this->eliminarArchivo($imagen);
            log_message('error', 'Failed to create a service: ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el servicio.');
        }
        if ($id === false) {
            $this->eliminarArchivo($imagen);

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
        $imagen = $this->guardarImagen();
        if ($imagen === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen. Verifica que sea JPG, PNG o WebP de hasta 5 MB.');
        }
        $limpiarGaleria = false;
        if ($imagen === null) {
            if ($this->request->getPost('eliminar_imagen')) {
                $imagen = null;
                $limpiarGaleria = true;
            } else {
                $imagen = $imagenAnterior;
            }
        } elseif ($imagen !== $imagenAnterior) {
            $limpiarGaleria = true;
        }

        $datos = $this->datosServicio($imagen);
        if ($limpiarGaleria) {
            $datos['galeria_json'] = '[]';
        }

        try {
            $actualizado = $model->update($id, $datos);
        } catch (Throwable $exception) {
            $this->eliminarArchivo($imagen);
            log_message('error', 'Failed to update service ' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio.');
        }
        if (! $actualizado) {
            $this->eliminarArchivo($imagen === $imagenAnterior ? null : $imagen);

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio: ' . implode(' ', $model->errors()));
        }

        if ($imagen !== $imagenAnterior) {
            $this->eliminarArchivo($imagenAnterior);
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

        $this->eliminarArchivo($servicio['imagen'] ?? null);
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
            'precio_interno'     => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[99999999.99]',
            'nivel'              => 'permit_empty|in_list[Inicial,Primaria,Secundaria,General]',
            'portafolio_id'      => 'permit_empty|integer',
            'orden'              => 'permit_empty|integer',
        ]);
    }

    private function portafolioValido(): bool
    {
        $id = $this->request->getPost('portafolio_id');
        if ($id === null || $id === '') {
            return true;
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
            'precio_interno'     => number_format((float) $this->request->getPost('precio_interno'), 2, '.', ''),
            'portafolio_id'      => $portafolioId,
            'nivel'              => $nivel,
            'imagen'             => $imagen,
            'activo'             => $this->request->getPost('activo') ? 1 : 0,
            'orden'              => (int) ($this->request->getPost('orden') ?? 0),
        ];
    }

    /**
     * @return string|false|null Ruta relativa, false si hubo error, null si no se subió archivo.
     */
    private function guardarImagen(): string|false|null
    {
        $archivo = $this->request->getFile('imagen');
        if (! $archivo instanceof UploadedFile || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $archivo->isValid()
            || $archivo->getSize() > self::MAX_IMAGE_SIZE
            || ! in_array($archivo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return false;
        }

        $destino = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'servicios';
        if (! is_dir($destino) && ! mkdir($destino, 0755, true) && ! is_dir($destino)) {
            log_message('error', 'Could not create the public service image directory.');

            return false;
        }

        $nombre = $archivo->getRandomName();
        try {
            $archivo->move($destino, $nombre);
        } catch (Throwable $exception) {
            log_message('error', 'Failed to move a service image: ' . $exception->getMessage());

            return false;
        }

        return 'uploads/servicios/' . $nombre;
    }

    private function eliminarArchivo(?string $imagen): void
    {
        if (! is_string($imagen) || $imagen === '') {
            return;
        }

        $prefijo = 'uploads/servicios/';
        if (! str_starts_with($imagen, $prefijo)) {
            return;
        }
        $nombre = substr($imagen, strlen($prefijo));
        if ($nombre === '' || basename($nombre) !== $nombre) {
            return;
        }
        $ruta = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'servicios' . DIRECTORY_SEPARATOR . $nombre;
        if (is_file($ruta) && ! unlink($ruta)) {
            log_message('error', 'Could not remove service image: ' . $ruta);
        }
    }
}
