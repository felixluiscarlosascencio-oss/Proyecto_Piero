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
