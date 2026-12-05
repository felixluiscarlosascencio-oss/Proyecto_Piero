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
        $individuales = [];
        $serviciosVisibles = [];
        foreach ($servicios as $servicio) {
            $idPortafolio = (int) ($servicio['portafolio_id'] ?? 0);
            if ($idPortafolio > 0) {
                if (! isset($idsPortafolios[$idPortafolio])) {
                    continue;
                }
                $porPortafolio[$idPortafolio][] = $servicio;
            } else {
                $individuales[] = $servicio;
            }
            $serviciosVisibles[] = $servicio;
        }

        foreach ($portafolios as &$portafolio) {
            $portafolio['servicios'] = $porPortafolio[(int) $portafolio['id']] ?? [];
            $portafolio['te_ofrecemos_lista'] = lista_desde_texto($portafolio['te_ofrecemos'] ?? null);
            $portafolio['obsequios_lista'] = lista_desde_texto($portafolio['obsequios'] ?? null);
        }
        unset($portafolio);

        return view('public/home', [
            'portafolios'           => $portafolios,
            'servicios'             => $serviciosVisibles,
            'serviciosIndividuales' => $individuales,
            'recaptchaSiteKey'      => $recaptchaConfigured ? $recaptchaSiteKey : '',
            'recaptchaMisconfigured' => ! $recaptchaConfigured,
        ]);
    }
}
