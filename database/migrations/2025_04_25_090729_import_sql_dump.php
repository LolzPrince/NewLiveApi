<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportSqlDump extends Migration
{
    /**
     * Запуск миграции
     */
    public function up()
    {
        // Путь к SQL-файлу относительно папки migrations
        $sqlFile = database_path('migrations/dump.sql');

        // Проверяем существование файла
        if (!File::exists($sqlFile)) {
            throw new \Exception("SQL dump file not found: {$sqlFile}");
        }

        // Получаем содержимое файла
        $sql = File::get($sqlFile);

        // Выполняем SQL-запросы
        DB::unprepared($sql);

        // Альтернативный вариант для больших файлов:
        // $this->executeSqlFile($sqlFile);
    }

    /**
     * Откат миграции (опционально)
     */
    public function down()
    {
        // Здесь можно реализовать откат изменений
        // Например, удалить созданные таблицы
        // DB::statement('DROP TABLE IF EXISTS table1, table2');
    }

    /**
     * Метод для выполнения больших SQL-файлов по частям
     */
    protected function executeSqlFile($filePath)
    {
        $command = sprintf(
            'mysql -h %s -u %s -p%s %s < %s',
            config('database.connections.mysql.host'),
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password'),
            config('database.connections.mysql.database'),
            $filePath
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            throw new \Exception("Error executing SQL file: " . implode("\n", $output));
        }
    }
}
