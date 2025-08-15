<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EncargadoSeeder extends Seeder
{

public function run(): void
    {
        // Lista de emails de encargados
        $encargados = [
              '2019110501@udh.edu.pe',
              '2019110465@udh.edu.pe',
            // Agregar más emails según necesites
        ];

        foreach ($encargados as $email) {
            // Crear usuario encargado (SIN campo codigo)
            User::create([
                'name' => 'Por definir',
                'apellido_paterno' => 'Por definir',
                'apellido_materno' => 'Por definir',
                'email' => $email,
                'avatar' => '', // Campo text, no puede ser null
                'google_id' => null, // Se completará con OAuth
                'tipo' => 3, // Tipo encargado
                'activo' => true,
            ]);

            $this->command->info("✅ Encargado creado: {$email}");
        }

        $this->command->info("🎉 Total de encargados creados: " . count($encargados));
    }
}
