<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\BackupController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreBackup extends Command
{
    protected $signature = 'portal:restore {file : Path to a backup .zip downloaded from Mode Admin} {--force : Do not ask for confirmation}';

    protected $description = 'Replace all portal data and uploaded photos with the contents of a backup file';

    public function handle(): int
    {
        $file = $this->argument('file');
        $zip = new ZipArchive;

        if (! is_file($file) || $zip->open($file) !== true) {
            $this->error("Tidak dapat membuka file backup: {$file}");

            return self::FAILURE;
        }

        $payload = json_decode((string) $zip->getFromName('database.json'), true);

        if (! is_array($payload) || ($payload['app'] ?? null) !== 'portal-smpn6' || ! isset($payload['tables'])) {
            $this->error('File ini bukan backup portal yang valid.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Semua data dan foto saat ini akan DIGANTI oleh isi backup. Lanjutkan?')) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($payload) {
            foreach (array_reverse(BackupController::TABLES) as $table) {
                DB::table($table)->delete();
            }

            foreach (BackupController::TABLES as $table) {
                $columns = Schema::getColumnListing($table);

                foreach (array_chunk($payload['tables'][$table] ?? [], 100) as $chunk) {
                    DB::table($table)->insert(array_map(
                        fn (array $row) => array_intersect_key($row, array_flip($columns)),
                        $chunk
                    ));
                }
            }
        });

        $disk = Storage::disk('public');
        $restored = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if (! str_starts_with($name, 'files/') || str_ends_with($name, '/') || str_contains($name, '..')) {
                continue;
            }

            $disk->put(substr($name, strlen('files/')), $zip->getFromIndex($i));
            $restored++;
        }

        $zip->close();

        $this->info("Backup dipulihkan: {$restored} file foto dan semua tabel data.");

        return self::SUCCESS;
    }
}
