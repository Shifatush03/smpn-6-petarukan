<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageProcessingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function sizeOf(string $path): array
    {
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));

        return [$width, $height];
    }

    public function test_gallery_upload_is_downsized_and_gets_a_thumbnail(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Besar',
                'photos' => [UploadedFile::fake()->image('besar.jpg', 3200, 2000)],
            ])
            ->assertCreated();

        $photo = GalleryPhoto::firstOrFail();

        $this->assertSame([1600, 1000], $this->sizeOf($photo->path));
        $this->assertSame([480, 300], $this->sizeOf($photo->thumb_path));
        $this->assertStringContainsString('/thumbs/', $photo->thumb_path);
    }

    public function test_small_images_are_not_enlarged(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Kecil',
                'photos' => [UploadedFile::fake()->image('kecil.png', 300, 200)],
            ])
            ->assertCreated();

        $photo = GalleryPhoto::firstOrFail();

        $this->assertSame([300, 200], $this->sizeOf($photo->path));
        $this->assertStringEndsWith('.png', $photo->path);
    }

    public function test_gallery_list_exposes_the_thumbnail_url(): void
    {
        Storage::fake('public');
        GalleryPhoto::create(['album' => 'A', 'caption' => 'x', 'path' => 'galeri/a.jpg', 'thumb_path' => 'galeri/thumbs/a.jpg']);
        GalleryPhoto::create(['album' => 'B', 'caption' => 'x', 'path' => 'galeri/lama.jpg']);

        $response = $this->getJson('/api/gallery')->assertOk();

        $this->assertSame('/storage/galeri/thumbs/a.jpg', $response->json('1.thumb'));
        $this->assertSame('/storage/galeri/lama.jpg', $response->json('0.thumb'));
    }

    public function test_deleting_a_gallery_photo_removes_the_file_and_its_thumbnail(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('galeri/a.jpg', 'x');
        Storage::disk('public')->put('galeri/thumbs/a.jpg', 'x');
        $photo = GalleryPhoto::create(['album' => 'A', 'caption' => 'x', 'path' => 'galeri/a.jpg', 'thumb_path' => 'galeri/thumbs/a.jpg']);

        $this->actingAs(User::factory()->create())->deleteJson("/api/gallery/{$photo->id}")->assertOk();

        Storage::disk('public')->assertMissing('galeri/a.jpg');
        Storage::disk('public')->assertMissing('galeri/thumbs/a.jpg');
    }

    public function test_article_photos_get_thumbnails_and_lose_them_on_delete(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/api/articles', [
            'title' => 'Berita Foto', 'category' => 'Prestasi', 'author' => 'Humas', 'date_label' => 'Rabu',
            'body_html' => '<p>Isi</p>',
            'photos' => [UploadedFile::fake()->image('foto.jpg', 2400, 1600)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $article = Article::firstOrFail();
        $row = $article->galleries()->firstOrFail();
        $this->assertNotNull($row->thumb_url);

        $name = basename($row->url);
        Storage::disk('public')->assertExists("berita/{$name}");
        Storage::disk('public')->assertExists("berita/thumbs/{$name}");

        $this->deleteJson("/api/articles/{$article->id}")->assertOk();

        Storage::disk('public')->assertMissing("berita/{$name}");
        Storage::disk('public')->assertMissing("berita/thumbs/{$name}");
    }

    public function test_keeping_an_existing_photo_on_update_keeps_its_thumbnail(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/lama.jpg', 'x');
        Storage::disk('public')->put('berita/thumbs/lama.jpg', 'x');
        $article = Article::create([
            'slug' => 'berita', 'category' => 'Prestasi', 'title' => 'Berita', 'author' => 'Humas',
            'date_label' => 'Rabu', 'image' => '/storage/berita/lama.jpg', 'body_html' => '<p>Isi</p>',
        ]);
        $article->galleries()->create(['url' => '/storage/berita/lama.jpg', 'thumb_url' => '/storage/berita/thumbs/lama.jpg', 'caption' => 'x']);

        $this->actingAs(User::factory()->create())
            ->postJson("/api/articles/{$article->id}", [
                'title' => 'Berita', 'category' => 'Prestasi', 'author' => 'Humas', 'date_label' => 'Rabu',
                'body_html' => '<p>Isi baru</p>', 'existing_photos' => ['/storage/berita/lama.jpg'],
            ])->assertOk();

        $this->assertSame('/storage/berita/thumbs/lama.jpg', $article->galleries()->first()->thumb_url);
        Storage::disk('public')->assertExists('berita/thumbs/lama.jpg');
    }

    public function test_returns_422_when_an_image_is_larger_than_the_allowed_dimensions(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Raksasa',
                'photos' => [UploadedFile::fake()->image('raksasa.jpg', 6000, 100)],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos.0');
    }
}
