<?php

namespace App\Controllers;

use App\Models\PortafolioModel;
use App\Models\ServicioModel;

class Home extends BaseController
{
    public function index(): string
    {
        $recaptchaSiteKey = trim((string) env('RECAPTCHA_SITE_KEY'));
        $recaptchaSecretKey = trim((string) env('RECAPTCHA_SECRET_KEY'));
        $recaptchaConfigured = $recaptchaSiteKey !== '' && $recaptchaSecretKey !== '';

        $portafolios = (new PortafolioModel())
            ->where('activo', 1)
            ->orderBy('orden', 'ASC')
            ->orderBy('titulo', 'ASC')
            ->findAll();

        $servicios = (new ServicioModel())
            ->where('activo', 1)
            ->orderBy('orden', 'ASC')
            ->orderBy('nombre_item', 'ASC')
            ->findAll();

        $idsPortafolios = [];
        foreach ($portafolios as $portafolio) {
            $idsPortafolios[(int) $portafolio['id']] = true;
        }

        $porPortafolio = [];
        $serviciosVisibles = [];
        foreach ($servicios as $servicio) {
            $idPortafolio = (int) ($servicio['portafolio_id'] ?? 0);
            if ($idPortafolio < 1 || ! isset($idsPortafolios[$idPortafolio])) {
                continue;
            }

            $porPortafolio[$idPortafolio][] = $servicio;
            $serviciosVisibles[] = $servicio;
        }

        $catalogosPorCategoria = [];
        foreach ($portafolios as $portafolio) {
            $categoriaPortafolio = (string) ($portafolio['categoria'] ?? '');
            if ($categoriaPortafolio !== '' && ! isset($catalogosPorCategoria[$categoriaPortafolio])) {
                $catalogosPorCategoria[$categoriaPortafolio] = base_url('catalogo/' . (int) $portafolio['id']);
            }
        }

        foreach ($portafolios as &$portafolio) {
            $portafolio['servicios'] = $porPortafolio[(int) $portafolio['id']] ?? [];
            $portafolio['te_ofrecemos_lista'] = lista_desde_texto($portafolio['te_ofrecemos'] ?? null);
            $portafolio['obsequios_lista'] = lista_desde_texto($portafolio['obsequios'] ?? null);
            $portafolio['condiciones_lista'] = lista_desde_texto($portafolio['condiciones'] ?? null);
        }
        unset($portafolio);

        return view('public/home', [
            'portafolios'            => $portafolios,
            'servicios'              => $serviciosVisibles,
            'catalogosPorCategoria'  => $catalogosPorCategoria,
            'recaptchaSiteKey'       => $recaptchaConfigured ? $recaptchaSiteKey : '',
            'recaptchaMisconfigured' => ! $recaptchaConfigured,
        ]);
    }

    public function catalogo(int $id): string
    {
        $portafolio = (new PortafolioModel())
            ->where('id', $id)
            ->where('activo', 1)
            ->first();

        if ($portafolio === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $servicios = (new ServicioModel())
            ->where('portafolio_id', $id)
            ->where('activo', 1)
            ->orderBy('orden', 'ASC')
            ->orderBy('nombre_item', 'ASC')
            ->findAll();

        return view('public/catalogo', [
            'portafolio' => $portafolio,
            'servicios'  => $servicios,
        ]);
    }
}
