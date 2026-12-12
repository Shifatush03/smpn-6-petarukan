<?php

namespace Tests\Feature;

use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryPhotoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lists_gallery_photos_for_guests(): void
    {
        GalleryPhoto::create(['album' => 'Upacara', 'caption' => 'Upacara Senin', 'path' => 'galeri/a.jpg']);

        $this->getJson('/api/gallery')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.album', 'Upacara')
            ->assertJsonPath('0.caption', 'Upacara Senin')
            ->assertJsonPath('0.url', '/storage/galeri/a.jpg');
    }

    public function test_returns_401_when_a_guest_uploads_a_gallery_photo(): void
    {
        Storage::fake('public');

        $this->postJson('/api/gallery', [
            'album' => 'Upacara',
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertUnauthorized();

        $this->assertDatabaseCount('gallery_photos', 0);
    }

    public function test_admin_uploads_photos_into_an_album(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Upacara Bendera',
                'caption' => 'Upacara hari Senin',
                'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
            ])
            ->assertCreated()
            ->assertJsonPath('created', 2);

        $this->assertDatabaseCount('gallery_photos', 2);
        $this->assertDatabaseHas('gallery_photos', ['album' => 'Upacara Bendera', 'caption' => 'Upacara hari Senin']);

        foreach (GalleryPhoto::all() as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }
    }

    public function test_caption_defaults_to_the_album_name(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Pramuka',
                'photos' => [UploadedFile::fake()->image('a.jpg')],
            ])
            ->assertCreated();

        $this->assertDatabaseHas('gallery_photos', ['album' => 'Pramuka', 'caption' => 'Pramuka']);
    }

    public function test_returns_422_when_the_upload_is_not_an_image(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', [
                'album' => 'Upacara',
                'photos' => [UploadedFile::fake()->create('script.php', 10, 'text/x-php')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos.0');

        $this->assertDatabaseCount('gallery_photos', 0);
    }

    public function test_returns_422_when_the_album_name_is_missing(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/gallery', ['photos' => [UploadedFile::fake()->image('a.jpg')]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('album');
    }

    public function test_admin_deletes_a_photo_and_its_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('galeri/a.jpg', 'x');
        $photo = GalleryPhoto::create(['album' => 'Upacara', 'caption' => 'x', 'path' => 'galeri/a.jpg']);

        $this->actingAs(User::factory()->create())
            ->deleteJson("/api/gallery/{$photo->id}")
            ->assertOk();

        $this->assertDatabaseMissing('gallery_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing('galeri/a.jpg');
    }

    public function test_returns_401_when_a_guest_deletes_a_photo(): void
    {
        $photo = GalleryPhoto::create(['album' => 'Upacara', 'caption' => 'x', 'path' => 'galeri/a.jpg']);

        $this->deleteJson("/api/gallery/{$photo->id}")->assertUnauthorized();

        $this->assertModelExists($photo);
    }
}
