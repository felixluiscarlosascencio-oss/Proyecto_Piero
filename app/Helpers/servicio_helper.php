<?php

/**
 * Devuelve la galería de un servicio como lista de rutas válidas.
 */
function galeria_servicio(mixed $json): array
{
    $imagenes = $json;

    if (is_string($json) && $json !== '') {
        $imagenes = json_decode($json, true);
    }

    if (! is_array($imagenes)) {
        return [];
    }

    return array_values(array_filter(
        $imagenes,
        static fn ($imagen): bool => is_string($imagen) && $imagen !== ''
    ));
}

/**
 * Imagen principal de un servicio, usando la galería antigua como respaldo.
 *
 * @param array<string, mixed> $servicio
 */
function imagen_servicio(array $servicio): string
{
    $imagen = trim((string) ($servicio['imagen'] ?? ''));
    if ($imagen !== '') {
        return $imagen;
    }

    $galeria = galeria_servicio($servicio['galeria_json'] ?? null);

    return $galeria[0] ?? '';
}

/**
 * Imagen principal de un portafolio.
 *
 * @param array<string, mixed> $portafolio
 */
function imagen_portafolio(array $portafolio): string
{
    return trim((string) ($portafolio['imagen'] ?? ''));
}

/**
 * URL pública segura para una imagen local o externa.
 */
function imagen_url(?string $ruta): string
{
    $ruta = trim((string) $ruta);
    if ($ruta === '') {
        return '';
    }

    if (preg_match('#^(https?:)?//#i', $ruta)) {
        return $ruta;
    }

    $ruta = str_replace('\\', '/', $ruta);
    $ruta = ltrim($ruta, '/');
    if (str_starts_with($ruta, 'public/')) {
        $ruta = substr($ruta, 7);
    }

    return base_url($ruta);
}

/**
 * Convierte un textarea (un elemento por línea) en una lista limpia.
 *
 * @return list<string>
 */
function lista_desde_texto(mixed $texto): array
{
    if (! is_string($texto) || trim($texto) === '') {
        return [];
    }

    $lineas = preg_split('/\R/u', $texto) ?: [];

    return array_values(array_filter(
        array_map('trim', $lineas),
        static fn (string $linea): bool => $linea !== ''
    ));
}
