<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class BackupController extends Controller
{
    /**
     * Tables included in a backup, in the order they must be restored.
     */
    public const TABLES = ['users', 'articles', 'article_galleries', 'comments', 'gallery_photos', 'activity_logs'];

    public function download(): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'portal-backup-');
        $zip = new ZipArchive;
        $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $tables = [];
        foreach (self::TABLES as $table) {
            $tables[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }

        $zip->addFromString('database.json', json_encode([
            'app' => 'portal-smpn6',
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        $disk = Storage::disk('public');
        foreach ($disk->allFiles() as $file) {
            if (basename($file) !== '.gitignore') {
                $zip->addFile($disk->path($file), "files/{$file}");
            }
        }

        $zip->close();

        ActivityLog::record('backup_download', 'Mengunduh backup data dan foto');

        return response()
            ->download($tempPath, 'backup-portal-'.now()->format('Ymd-His').'.zip', ['Cache-Control' => 'no-store, private'])
            ->deleteFileAfterSend(true);
    }
}
