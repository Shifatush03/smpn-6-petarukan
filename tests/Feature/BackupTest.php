<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function seedPortalData(): Article
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/foto.jpg', 'isi-foto');
        Storage::disk('public')->put('galeri/thumbs/g.jpg', 'isi-thumb');

        $article = Article::create([
            'slug' => 'berita-uji', 'category' => 'Prestasi', 'title' => 'Berita Uji', 'author' => 'Humas',
            'date_label' => 'Rabu', 'image' => '/storage/berita/foto.jpg', 'body_html' => '<p>Isi uji</p>', 'tags' => ['a', 'b'],
        ]);
        $article->galleries()->create(['url' => '/storage/berita/foto.jpg', 'caption' => 'x']);
        $article->comments()->create(['name' => 'Budi', 'role' => 'Siswa', 'text' => 'Komentar untuk uji backup.']);
        GalleryPhoto::create(['album' => 'A', 'caption' => 'x', 'path' => 'galeri/g.jpg', 'thumb_path' => 'galeri/thumbs/g.jpg']);

        return $article;
    }

    private function downloadBackupCopy(User $admin): string
    {
        $response = $this->actingAs($admin)->get('/api/admin/backup')->assertOk();
        $copy = tempnam(sys_get_temp_dir(), 'backup-test-').'.zip';
        copy($response->baseResponse->getFile()->getPathname(), $copy);

        return $copy;
    }

    public function test_returns_401_when_a_guest_downloads_a_backup(): void
    {
        $this->getJson('/api/admin/backup')->assertUnauthorized();
    }

    public function test_admin_downloads_a_zip_with_data_and_photos(): void
    {
        $this->seedPortalData();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/api/admin/backup')->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $payload = json_decode($zip->getFromName('database.json'), true);

        $this->assertSame('portal-smpn6', $payload['app']);
        $this->assertSame('Berita Uji', $payload['tables']['articles'][0]['title']);
        $this->assertCount(1, $payload['tables']['comments']);
        $this->assertSame('isi-foto', $zip->getFromName('files/berita/foto.jpg'));
        $this->assertSame('isi-thumb', $zip->getFromName('files/galeri/thumbs/g.jpg'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'backup_download']);
    }

    public function test_restore_command_brings_back_data_and_photos(): void
    {
        $this->seedPortalData();
        $admin = User::factory()->admin()->create(['email' => 'admin@example.test']);
        $backup = $this->downloadBackupCopy($admin);

        foreach (['comments', 'article_galleries', 'gallery_photos', 'articles', 'activity_logs'] as $table) {
            DB::table($table)->delete();
        }
        Storage::disk('public')->deleteDirectory('berita');
        Storage::disk('public')->deleteDirectory('galeri');

        $this->artisan('portal:restore', ['file' => $backup, '--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('articles', ['slug' => 'berita-uji', 'title' => 'Berita Uji']);
        $this->assertDatabaseHas('comments', ['name' => 'Budi']);
        $this->assertDatabaseHas('gallery_photos', ['album' => 'A']);
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'role' => 'admin']);
        $this->assertSame(['a', 'b'], Article::first()->tags);
        Storage::disk('public')->assertExists('berita/foto.jpg');
        Storage::disk('public')->assertExists('galeri/thumbs/g.jpg');

        unlink($backup);
    }

    public function test_restore_command_rejects_files_that_are_not_portal_backups(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'bad-').'.zip';
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::CREATE);
        $zip->addFromString('database.json', json_encode(['app' => 'lain']));
        $zip->close();

        $this->artisan('portal:restore', ['file' => $file, '--force' => true])->assertFailed();

        unlink($file);
    }

    public function test_restore_command_ignores_zip_entries_that_escape_the_files_folder(): void
    {
        Storage::fake('public');
        $file = tempnam(sys_get_temp_dir(), 'slip-').'.zip';
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::CREATE);
        $zip->addFromString('database.json', json_encode(['app' => 'portal-smpn6', 'tables' => []]));
        $zip->addFromString('files/../../evil.php', '<?php echo 1;');
        $zip->addFromString('files/ok.txt', 'aman');
        $zip->close();

        $this->artisan('portal:restore', ['file' => $file, '--force' => true])->assertSuccessful();

        Storage::disk('public')->assertExists('ok.txt');
        $this->assertSame(['ok.txt'], Storage::disk('public')->allFiles());

        unlink($file);
    }
}
