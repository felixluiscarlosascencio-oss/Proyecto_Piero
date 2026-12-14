<?php

namespace App\Controllers;

use App\Libraries\AdminAccess;
use App\Libraries\CatalogoImagenes;
use App\Libraries\Notificaciones;
use App\Models\PortafolioModel;
use App\Models\ServicioModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class ServicioAdminController extends BaseController
{
    private const MAX_ADICIONALES = 5;
    private const MAX_IMAGEN_BYTES = 10485760;
    private const MAX_TOTAL_BYTES = 36700160;

    public function index()
    {
        if (! AdminAccess::can('servicios.ver')) {
            return $this->sinPermiso('No tienes permisos para ver servicios.');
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
            'servicio'         => null,
            'portafolios'      => $this->portafolios(),
            'portafolioFijado' => $this->portafolioSolicitado(),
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

        $principal = $this->request->getFile('imagen');
        $adicionales = $this->archivosAdicionales();
        $errorArchivos = $this->validarImagenes($principal, $adicionales);
        if ($errorArchivos !== null) {
            return redirect()->back()->withInput()->with('error', $errorArchivos);
        }

        $imagen = $this->imagenes()->guardar($principal, 'servicios', self::MAX_IMAGEN_BYTES);
        if ($imagen === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen principal. Verifica que sea JPG, JPEG, PNG o WebP de hasta 10 MB.');
        }

        $galeria = [];
        foreach ($adicionales as $archivo) {
            $ruta = $this->imagenes()->guardar($archivo, 'servicios', self::MAX_IMAGEN_BYTES);
            if ($ruta === false || $ruta === null) {
                $this->imagenes()->eliminar($imagen);
                $this->eliminarGaleria($galeria);

                return redirect()->back()->withInput()->with('error', 'No se pudo cargar una de las imágenes adicionales. Verifica que sea JPG, JPEG, PNG o WebP de hasta 10 MB.');
            }
            $galeria[] = $ruta;
        }

        $model = new ServicioModel();
        $datos = $this->datosServicio($imagen);
        $datos['galeria_json'] = $this->jsonGaleria($galeria);
        try {
            $id = $model->insert($datos);
        } catch (Throwable $exception) {
            $this->imagenes()->eliminar($imagen);
            $this->eliminarGaleria($galeria);
            log_message('error', 'Failed to create a service: ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el servicio.');
        }
        if ($id === false) {
            $this->imagenes()->eliminar($imagen);
            $this->eliminarGaleria($galeria);

            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el servicio: ' . implode(' ', $model->errors()));
        }

        Notificaciones::paraPermiso(
            'servicios.ver',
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
            'servicio'         => $servicio,
            'portafolios'      => $this->portafolios(),
            'portafolioFijado' => null,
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
        $galeriaAnterior = $this->galeriaActual($servicio);
        $galeriaConservada = $this->galeriaSolicitada($galeriaAnterior);
        $principal = $this->request->getFile('imagen');
        $adicionales = $this->archivosAdicionales();

        $errorArchivos = $this->validarImagenes($principal, $adicionales, count($galeriaConservada));
        if ($errorArchivos !== null) {
            return redirect()->back()->withInput()->with('error', $errorArchivos);
        }

        $imagenSubida = $this->imagenes()->guardar($principal, 'servicios', self::MAX_IMAGEN_BYTES);
        if ($imagenSubida === false) {
            return redirect()->back()->withInput()->with('error', 'No se pudo cargar la imagen principal. Verifica que sea JPG, JPEG, PNG o WebP de hasta 10 MB.');
        }

        $quitarImagen = $this->request->getPost('eliminar_imagen') === '1';
        if ($imagenSubida !== null) {
            $imagen = $imagenSubida;
        } else {
            $imagen = $quitarImagen ? null : ($imagenAnterior !== '' ? $imagenAnterior : null);
        }

        $galeriaNueva = [];
        foreach ($adicionales as $archivo) {
            $ruta = $this->imagenes()->guardar($archivo, 'servicios', self::MAX_IMAGEN_BYTES);
            if ($ruta === false || $ruta === null) {
                if ($imagenSubida !== null) {
                    $this->imagenes()->eliminar($imagenSubida);
                }
                $this->eliminarGaleria($galeriaNueva);

                return redirect()->back()->withInput()->with('error', 'No se pudo cargar una de las imágenes adicionales. Verifica que sea JPG, JPEG, PNG o WebP de hasta 10 MB.');
            }
            $galeriaNueva[] = $ruta;
        }

        $galeriaFinal = array_values(array_merge($galeriaConservada, $galeriaNueva));
        $cambioImagen = ($imagen ?? '') !== $imagenAnterior;
        $datos = $this->datosServicio($imagen);
        $datos['galeria_json'] = $this->jsonGaleria($galeriaFinal);

        try {
            $actualizado = $model->update($id, $datos);
        } catch (Throwable $exception) {
            if ($imagenSubida !== null) {
                $this->imagenes()->eliminar($imagenSubida);
            }
            $this->eliminarGaleria($galeriaNueva);
            log_message('error', 'Failed to update service ' . $id . ': ' . $exception->getMessage());

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio.');
        }
        if (! $actualizado) {
            if ($imagenSubida !== null) {
                $this->imagenes()->eliminar($imagenSubida);
            }
            $this->eliminarGaleria($galeriaNueva);

            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el servicio: ' . implode(' ', $model->errors()));
        }

        if ($cambioImagen) {
            $this->imagenes()->eliminar($imagenAnterior);
        }

        // Solo se eliminan del servidor las imágenes adicionales que el usuario
        // quitó del formulario y que ya no referencia ningún otro registro.
        $this->eliminarGaleria(array_diff($galeriaAnterior, $galeriaFinal));

        Notificaciones::paraPermiso(
            'servicios.ver',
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
        $this->eliminarGaleria($this->galeriaActual($servicio));
        Notificaciones::paraPermiso(
            'servicios.ver',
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

    /**
     * Portafolio preseleccionado cuando se entra desde el botón + de una tarjeta.
     *
     * @return array<string, mixed>|null
     */
    private function portafolioSolicitado(): ?array
    {
        $solicitado = $this->request->getGet('portafolio');
        if (! is_string($solicitado) && ! is_int($solicitado)) {
            return null;
        }

        $id = filter_var($solicitado, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return null;
        }

        return (new PortafolioModel())->find($id);
    }

    private function validarFormulario(): bool
    {
        return $this->validate([
            'nombre_item'        => 'required|string|min_length[2]|max_length[100]',
            'detalle_largo'      => 'permit_empty|string|max_length[16000]',
            'etiqueta_destacada' => 'permit_empty|string|max_length[100]',
            'medida'             => 'permit_empty|string|max_length[100]',
            'formato'            => 'permit_empty|in_list[horizontal,vertical]',
            'precio_interno'     => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[99999999.99]',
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

        return [
            'nombre_item'        => trim((string) $this->request->getPost('nombre_item')),
            'detalle_largo'      => $texto('detalle_largo'),
            'etiqueta_destacada' => $texto('etiqueta_destacada'),
            'medida'             => $texto('medida'),
            'formato'            => $texto('formato'),
            'precio_interno'     => number_format((float) $this->request->getPost('precio_interno'), 2, '.', ''),
            'portafolio_id'      => $portafolioId,
            'imagen'             => $imagen,
            'activo'             => $this->request->getPost('activo') ? 1 : 0,
            'orden'              => (int) ($this->request->getPost('orden') ?? 0),
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    private function archivosAdicionales(): array
    {
        $archivos = $this->request->getFileMultiple('imagenes_adicionales');
        if (! is_array($archivos)) {
            return [];
        }

        $validos = [];
        foreach ($archivos as $archivo) {
            if ($archivo instanceof UploadedFile && $archivo->getError() !== UPLOAD_ERR_NO_FILE) {
                $validos[] = $archivo;
            }
        }

        return $validos;
    }

    /**
     * @param list<UploadedFile> $adicionales
     */
    private function validarImagenes(?UploadedFile $principal, array $adicionales, int $existentes = 0): ?string
    {
        if ($existentes + count($adicionales) > self::MAX_ADICIONALES) {
            return 'Puedes guardar hasta ' . self::MAX_ADICIONALES . ' imágenes adicionales por servicio.';
        }

        $archivos = [];
        if ($principal instanceof UploadedFile && $principal->getError() !== UPLOAD_ERR_NO_FILE) {
            $archivos[] = $principal;
        }
        $archivos = array_merge($archivos, $adicionales);

        $total = 0;
        foreach ($archivos as $archivo) {
            $error = $this->imagenes()->validar($archivo, self::MAX_IMAGEN_BYTES);
            if ($error !== null) {
                return $error;
            }
            $total += $archivo->getSize();
        }

        if ($total > self::MAX_TOTAL_BYTES) {
            return 'El conjunto de imágenes supera el máximo total de 35 MB. Reduce el tamaño de los archivos e inténtalo de nuevo.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $servicio
     *
     * @return list<string>
     */
    private function galeriaActual(array $servicio): array
    {
        return galeria_servicio($servicio['galeria_json'] ?? null);
    }

    /**
     * Conserva el orden y las eliminaciones enviados por el formulario, sin
     * aceptar rutas que no pertenezcan a la galería actual del servicio.
     *
     * @param list<string> $actual
     *
     * @return list<string>
     */
    private function galeriaSolicitada(array $actual): array
    {
        if ($this->request->getPost('galeria_actual_presente') !== '1') {
            return $actual;
        }

        $enviadas = $this->request->getPost('galeria_actual');
        if (! is_array($enviadas)) {
            return [];
        }

        $permitidas = array_flip($actual);
        $resultado = [];
        foreach ($enviadas as $ruta) {
            if (! is_string($ruta) || ! isset($permitidas[$ruta]) || in_array($ruta, $resultado, true)) {
                continue;
            }
            $resultado[] = $ruta;
        }

        return $resultado;
    }

    /**
     * @param list<string> $rutas
     */
    private function jsonGaleria(array $rutas): string
    {
        $json = json_encode(array_values($rutas), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $json === false ? '[]' : $json;
    }

    /**
     * @param iterable<string> $rutas
     */
    private function eliminarGaleria(iterable $rutas): void
    {
        foreach ($rutas as $ruta) {
            $this->imagenes()->eliminar($ruta);
        }
    }

    private function imagenes(): CatalogoImagenes
    {
        return new CatalogoImagenes();
    }
}
