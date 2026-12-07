<?php

namespace App\Writes;

use App\Support\CuilGenerator;
use Illuminate\Database\ConnectionInterface;

class SociosWriteRepository
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        return $this->connection->transaction(fn (): int => (int) $this->connection->table('SOCIOS')->insertGetId([
            ...$this->fields($data),
            'ESTADO' => 1,
            'ID_USUARIO' => 0,
            'SIS_FECHA_ALTA' => now(),
        ]));
    }

    /** @param array<string, mixed> $data */
    public function update(int $socioId, array $data): void
    {
        $this->connection->transaction(function () use ($socioId, $data): void {
            $this->connection->table('SOCIOS')->where('ID', $socioId)->update([
                ...$this->fields($data),
                'ID_USUARIO' => 0,
                'SIS_FECHA_MOD' => now(),
            ]);
        });
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function fields(array $data): array
    {
        $cuil = CuilGenerator::generateForBirthSex($data['dni'], $data['sexo_nacimiento']);

        return [
            'CODIGO' => $data['codigo'], 'NOMBRE' => $data['nombre'], 'DNI' => $data['dni'],
            'SEXO_NACIMIENTO' => $data['sexo_nacimiento'],
            'CUIL_PREFIJO' => substr($cuil, 0, 2),
            'CUIL' => $cuil,
            'FECHA' => $data['fecha'] ?? null, 'TELEFONO1' => $data['telefono'] ?? null,
            'EMAIL1' => $data['email'] ?? null, 'EMAIL_INST' => $data['email_institucional'] ?? null,
            'DOMICILIO' => $data['domicilio'] ?? null, 'CP' => $data['cp'] ?? null,
            'ID_LOC' => $data['id_localidad'] ?? null, 'ID_PCIA' => $data['id_provincia'] ?? null,
            'ID_REGIMEN' => $data['id_regimen'] ?? null, 'ID_PRIORIDAD' => $data['id_prioridad'],
            'VTO_DOC' => $data['vto_documentacion'] ?? null, 'VTO_CONST' => $data['vto_constancia'] ?? null,
            'OBS1' => $data['observaciones'] ?? null,
        ];
    }
}
