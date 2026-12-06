<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddImagenToPortafolios extends Migration
{
    public function up()
    {
        $columnas = [
            'imagen'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'condiciones' => ['type' => 'TEXT', 'null' => true],
        ];

        foreach ($columnas as $nombre => $definicion) {
            if (! $this->db->fieldExists($nombre, 'portafolios')) {
                $this->forge->addColumn('portafolios', [$nombre => $definicion]);
            }
        }

        $condiciones = implode("\n", [
            'El CONTRATO ES CON UNA PERSONA ENCARGADA O COMITÉ DE AULA; la cancelación y entrega del producto se hará solo con la persona con la que se firma el contrato.',
            'La APROBACIÓN DEL DISEÑO FINAL QUEDA A RESPONSABILIDAD DEL CLIENTE, POR ESO SE PIDE REVISAR EL MATERIAL DIGITAL ENVIADO para evitar inconvenientes.',
            'Si ALGUIEN NO PUEDE ESTAR PRESENTE EN LA SESIÓN FOTOGRÁFICA SE DA LA ÚNICA OPCIÓN DE HACER LAS FOTOS EN ESTUDIO, PREVIA COORDINACIÓN TANTO DE PARTE DEL CONTRATANTE COMO DE NUESTRA EMPRESA.',
            'La entrega de FOTOS DIGITALES NO IMPRESAS se realiza al final del trabajo; el enlace Drive se reclama al momento de entrega del producto final.',
            'Si tiene contrato de filmación con nosotros, la entrega de éste es después de un mes de realizado el evento aproximadamente, previa coordinación del contratante con nuestra empresa.',
        ]);

        foreach ($this->db->table('portafolios')->get()->getResultArray() as $portafolio) {
            if (trim((string) ($portafolio['condiciones'] ?? '')) === '') {
                $this->db->table('portafolios')
                    ->where('id', (int) $portafolio['id'])
                    ->update(['condiciones' => $condiciones]);
            }
        }
    }

    public function down()
    {
        foreach (['imagen', 'condiciones'] as $columna) {
            if ($this->db->fieldExists($columna, 'portafolios')) {
                $this->forge->dropColumn('portafolios', $columna);
            }
        }
    }
}
