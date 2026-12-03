<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->executeSql('barbearia-inicial.sql');
    }

    public function down(): void
    {
        $this->executeSql('remover-barbearia-inicial.sql');
    }

    private function executeSql(string $file): void
    {
        $connection = DB::connection($this->getConnection());

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('O esquema da barbearia exige PostgreSQL.');
        }

        $sql = file_get_contents(__DIR__.'/sql/'.$file);

        if ($sql === false) {
            throw new RuntimeException("Não foi possível ler a migration SQL: {$file}");
        }

        $connection->unprepared($sql);
    }
};
