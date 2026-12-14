<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Carga el catálogo maestro real de PIERO PRODUCCIONES.
 *
 * Es idempotente: actualiza por `categoria` (portafolios) o `id`
 * (servicios) y nunca elimina registros ni sobrescribe datos operativos.
 * No contiene credenciales ni datos de demostración.
 */
class MasterDataSeeder extends Seeder
{
    public function run()
    {
        $ahora = date('Y-m-d H:i:s');
        $condiciones = implode("\r\n", [
            'El CONTRATO ES CON UNA PERSONA ENCARGADA O COMITÉ DE AULA; la cancelación y entrega del producto se hará solo con la persona con la que se firma el contrato.',
            'La APROBACIÓN DEL DISEÑO FINAL QUEDA A RESPONSABILIDAD DEL CLIENTE, POR ESO SE PIDE REVISAR EL MATERIAL DIGITAL ENVIADO para evitar inconvenientes.',
            'Si ALGUIEN NO PUEDE ESTAR PRESENTE EN LA SESIÓN FOTOGRÁFICA SE DA LA ÚNICA OPCIÓN DE HACER LAS FOTOS EN ESTUDIO, PREVIA COORDINACIÓN TANTO DE PARTE DEL CONTRATANTE COMO DE NUESTRA EMPRESA.',
            'La entrega de FOTOS DIGITALES NO IMPRESAS se realiza al final del trabajo; el enlace Drive se reclama al momento de entrega del producto final.',
            'Si tiene contrato de filmación con nosotros, la entrega de éste es después de un mes de realizado el evento aproximadamente, previa coordinación del contratante con nuestra empresa.',
        ]);

        $portafolios = [
            [
                'titulo'         => 'Cuadros Inicial',
                'categoria'      => 'cuadros-inicial',
                'te_ofrecemos'   => implode("\r\n", [
                    '02 locaciones (colegio y parque o playa). NO INCLUYE MOVILIDAD DEL PERSONAL EN SESIÓN EXTERIOR.',
                    'Duración de sesión de fotos aprox. 02 horas (varía de acuerdo a la cantidad de alumnos).',
                    'Toga para foto personalizada, NO PARA FOTO GRUPAL.',
                ]),
                'obsequios'      => implode("\r\n", [
                    'CUADRO FOTOGRAMA PARA DOCENTE.',
                    'REEL DEL VIDEO DETRÁS DE CÁMARA, SÓLO APLICA SI TU SESIÓN DE FOTOS ES ANTES DE OCTUBRE.',
                    'DRIVE DE TODAS LAS FOTOS QUE SE TOMAN, RECLAMAR AL MOMENTO DE ENTREGA DE PRODUCTO FINAL.',
                ]),
                'condiciones'    => $condiciones,
                'imagen'         => null,
                'descripcion'    => null,
                'activo'         => 1,
                'orden'          => 1,
            ],
            [
                'titulo'         => 'Cuadros Primaria y Secundaria',
                'categoria'      => 'cuadros-primaria-secundaria',
                'te_ofrecemos'   => null,
                'obsequios'      => null,
                'condiciones'    => $condiciones,
                'imagen'         => null,
                'descripcion'    => null,
                'activo'         => 1,
                'orden'          => 2,
            ],
            [
                'titulo'         => 'Anuarios',
                'categoria'      => 'anuarios',
                'te_ofrecemos'   => null,
                'obsequios'      => null,
                'condiciones'    => $condiciones,
                'imagen'         => null,
                'descripcion'    => null,
                'activo'         => 1,
                'orden'          => 3,
            ],
        ];

        foreach ($portafolios as $portafolio) {
            $existente = $this->db->table('portafolios')
                ->where('categoria', $portafolio['categoria'])
                ->get()
                ->getRowArray();

            if ($existente === null) {
                $portafolio['creado_en']      = $ahora;
                $portafolio['actualizado_en'] = $ahora;
                $this->db->table('portafolios')->insert($portafolio);
                continue;
            }

            $portafolio['actualizado_en'] = $ahora;
            $this->db->table('portafolios')
                ->where('id', (int) $existente['id'])
                ->update($portafolio);
        }

        $servicios = [
            [
                'id'                 => 3,
                'nombre_item'        => 'MI PRINCESA KPOP',
                'descripcion'        => 'Nuevo modelo 2026',
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'CUADRO BRILLANTE',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => null,
                'imagen'             => 'uploads/servicios/06f1d2a6fc925c87c0050696c8a5fc49.jpg',
                'activo'             => 1,
                'orden'              => 0,
                'medida'             => '60 X 60',
                'formato'            => null,
            ],
            [
                'id'                 => 4,
                'nombre_item'        => 'MI PRÌNCIPE ROBLOX',
                'descripcion'        => 'Nuevo modelo 2026',
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'CUADRO BRILLANTE',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => 'Inicial',
                'imagen'             => 'uploads/servicios/c087652f815905dc3098242769587b21.jpg',
                'activo'             => 1,
                'orden'              => 2,
                'medida'             => '60 X 60',
                'formato'            => null,
            ],
            [
                'id'                 => 5,
                'nombre_item'        => 'CAPY PRINCESS',
                'descripcion'        => null,
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'SUPER BIOMADERA 3D',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => null,
                'imagen'             => 'uploads/servicios/30ca60bf19fafb321e8e63b1c4a14dbd.jpg',
                'activo'             => 1,
                'orden'              => 3,
                'medida'             => null,
                'formato'            => null,
            ],
            [
                'id'                 => 6,
                'nombre_item'        => 'SUPER CAPY',
                'descripcion'        => null,
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'SUPER BIOMADERA 3D',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => null,
                'imagen'             => 'uploads/servicios/d394c9d9fcb2072e478623d56aa5e8cf.jpg',
                'activo'             => 1,
                'orden'              => 4,
                'medida'             => null,
                'formato'            => null,
            ],
            [
                'id'                 => 7,
                'nombre_item'        => 'MI DULCE PRINCESA',
                'descripcion'        => null,
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'SUPER BIOMADERA 3D',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => null,
                'imagen'             => 'uploads/servicios/4a1337a8cf84446e4e09f7065b2a955f.jpg',
                'activo'             => 1,
                'orden'              => 5,
                'medida'             => null,
                'formato'            => null,
            ],
            [
                'id'                 => 8,
                'nombre_item'        => 'MI PRÍNCIPE',
                'descripcion'        => null,
                'detalle_largo'      => null,
                'galeria_json'       => '[]',
                'etiqueta_destacada' => 'SUPER BIOMADERA 3D',
                'precio_interno'     => 125.00,
                'portafolio_id'      => 1,
                'nivel'              => null,
                'imagen'             => 'uploads/servicios/039debf95797a566ef9b1cbe88db046a.jpg',
                'activo'             => 1,
                'orden'              => 6,
                'medida'             => null,
                'formato'            => null,
            ],
        ];

        foreach ($servicios as $servicio) {
            $existente = $this->db->table('servicios')
                ->where('id', $servicio['id'])
                ->get()
                ->getRowArray();

            if ($existente === null) {
                $this->db->table('servicios')->insert($servicio);
                continue;
            }

            $this->db->table('servicios')
                ->where('id', $servicio['id'])
                ->update($servicio);
        }
    }
}
