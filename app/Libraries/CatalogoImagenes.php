<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class CatalogoImagenes
{
    /**
     * Límite por defecto (5 MB) para las imágenes de portafolios.
     * Los servicios pueden solicitar un límite mayor de forma explícita.
     */
    public const MAX_BYTES = 5242880;

    /**
     * Tipos MIME admitidos y sus extensiones de archivo permitidas.
     *
     * @var array<string, list<string>>
     */
    private const MIME_EXTENSIONES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/jpg'  => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];

    /**
     * Tipos de imagen reconocidos por getimagesize().
     *
     * @var list<int>
     */
    private const TIPOS_IMAGEN = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const CARPETAS = ['servicios', 'portafolios'];

    /**
     * Guarda una imagen del catálogo en public/uploads/{carpeta}.
     *
     * @return string|false|null Ruta relativa, false si el archivo no es válido, null si no se envió.
     */
    public function guardar(mixed $archivo, string $carpeta, int $maxBytes = self::MAX_BYTES): string|false|null
    {
        if (! $archivo instanceof UploadedFile || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($this->validar($archivo, $maxBytes) !== null) {
            return false;
        }

        $extension = $this->extensionParaMime($archivo->getMimeType());
        if ($extension === null) {
            return false;
        }

        $carpeta = strtolower(trim($carpeta, '/\\'));
        if (! in_array($carpeta, self::CARPETAS, true)) {
            return false;
        }

        $directorio = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $carpeta;
        if (! $this->asegurarDirectorio($directorio)) {
            return false;
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        try {
            $archivo->move($directorio, $nombre);
        } catch (Throwable $exception) {
            log_message('error', 'No se pudo mover la imagen del catálogo: ' . $exception->getMessage());

            return false;
        }

        if (! is_file($directorio . DIRECTORY_SEPARATOR . $nombre)) {
            log_message('error', 'La imagen del catálogo no quedó guardada en ' . $directorio);

            return false;
        }

        return 'uploads/' . $carpeta . '/' . $nombre;
    }

    /**
     * Comprueba un archivo sin moverlo. Devuelve null si es válido y un
     * mensaje legible si debe rechazarse.
     */
    public function validar(mixed $archivo, int $maxBytes = self::MAX_BYTES): ?string
    {
        if (! $archivo instanceof UploadedFile || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $nombre = $archivo->getName() !== '' ? $archivo->getName() : 'archivo';

        if ($archivo->getError() !== UPLOAD_ERR_OK) {
            return 'El archivo «' . $nombre . '» no se pudo subir. Inténtalo de nuevo.';
        }

        if (! $archivo->isValid()) {
            return 'El archivo «' . $nombre . '» no es una subida válida.';
        }

        if ($archivo->getSize() > $maxBytes) {
            return 'La imagen «' . $nombre . '» supera el máximo de '
                . $this->formatearPeso($maxBytes) . '.';
        }

        $mime = $this->normalizarMime($archivo->getMimeType());
        if ($mime === null) {
            return 'El archivo «' . $nombre . '» no es una imagen permitida. Usa JPG, JPEG, PNG o WebP.';
        }

        $extension = strtolower($archivo->getClientExtension());
        if (! in_array($extension, self::MIME_EXTENSIONES[$mime], true)) {
            return 'La extensión de «' . $nombre . '» no coincide con una imagen permitida. Usa JPG, JPEG, PNG o WebP.';
        }

        // Verifica que el contenido sea realmente una imagen y que coincida
        // con el tipo declarado, sin importar el nombre del archivo.
        $info = @getimagesize($archivo->getTempName());
        if ($info === false
            || ! isset($info[0], $info[1], $info[2])
            || (int) $info[0] < 1
            || (int) $info[1] < 1
            || ! in_array((int) $info[2], self::TIPOS_IMAGEN, true)) {
            return 'El archivo «' . $nombre . '» no contiene una imagen válida.';
        }

        $mimeContenido = $this->normalizarMime($info['mime'] ?? '');
        if ($mimeContenido === null || $mimeContenido !== $mime) {
            return 'El contenido de «' . $nombre . '» no coincide con una imagen permitida.';
        }

        return null;
    }

    /**
     * Elimina un archivo solo si ya no lo referencia ningún servicio ni portafolio.
     */
    public function eliminar(?string $ruta): void
    {
        $ruta = $this->normalizar($ruta);
        if ($ruta === ''
            || ! preg_match('#^uploads/(servicios|portafolios)/[A-Za-z0-9._-]+$#', $ruta)
            || basename($ruta) !== substr($ruta, strrpos($ruta, '/') + 1)) {
            return;
        }

        $db = db_connect();
        $referencias = $db->table('servicios')->where('imagen', $ruta)->countAllResults();
        $referencias += $db->table('servicios')->like('galeria_json', $ruta, 'both')->countAllResults();

        if ($db->tableExists('portafolios')) {
            $referencias += $db->table('portafolios')->where('imagen', $ruta)->countAllResults();
        }

        if ($referencias > 0) {
            return;
        }

        $archivo = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $ruta);
        if (is_file($archivo) && ! @unlink($archivo)) {
            log_message('error', 'No se pudo eliminar la imagen del catálogo: ' . $archivo);
        }
    }

    /**
     * Normaliza una ruta local. Las URL externas no se consideran archivos gestionados.
     */
    public function normalizar(?string $ruta): string
    {
        $ruta = trim((string) $ruta);
        if ($ruta === '' || preg_match('#^https?://#i', $ruta)) {
            return '';
        }

        $ruta = str_replace('\\', '/', $ruta);
        $ruta = ltrim($ruta, '/');

        if (str_starts_with($ruta, 'public/')) {
            $ruta = substr($ruta, 7);
        }

        return $ruta;
    }

    private function normalizarMime(?string $mime): ?string
    {
        $mime = strtolower(trim((string) $mime));
        if ($mime === 'image/jpg' || $mime === 'image/pjpeg') {
            $mime = 'image/jpeg';
        }

        return isset(self::MIME_EXTENSIONES[$mime]) ? $mime : null;
    }

    private function extensionParaMime(?string $mime): ?string
    {
        $mime = $this->normalizarMime($mime);
        if ($mime === null) {
            return null;
        }

        return self::MIME_EXTENSIONES[$mime][0];
    }

    private function formatearPeso(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 0, '.', '') . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    private function asegurarDirectorio(string $directorio): bool
    {
        if (! is_dir($directorio)) {
            if (! @mkdir($directorio, 0755, true) && ! is_dir($directorio)) {
                log_message('error', 'No se pudo crear la carpeta de imágenes: ' . $directorio);

                return false;
            }
        }

        @chmod($directorio, 0755);

        if (! is_writable($directorio)) {
            log_message('error', 'La carpeta de imágenes no tiene permisos de escritura: ' . $directorio);

            return false;
        }

        return true;
    }
}
