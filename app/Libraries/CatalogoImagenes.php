<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class CatalogoImagenes
{
    private const MAX_BYTES = 5242880;

    private const MIME_EXTENSIONES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const CARPETAS = ['servicios', 'portafolios'];

    /**
     * Guarda una imagen del catálogo en public/uploads/{carpeta}.
     *
     * @return string|false|null Ruta relativa, false si el archivo no es válido, null si no se envió.
     */
    public function guardar(mixed $archivo, string $carpeta): string|false|null
    {
        if (! $archivo instanceof UploadedFile || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $extension = self::MIME_EXTENSIONES[$archivo->getMimeType()] ?? null;
        if ($archivo->getError() !== UPLOAD_ERR_OK
            || ! $archivo->isValid()
            || $archivo->getSize() > self::MAX_BYTES
            || $extension === null) {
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
