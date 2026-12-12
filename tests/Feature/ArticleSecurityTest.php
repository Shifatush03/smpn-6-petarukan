<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleSecurityTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function articlePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Judul Berita',
            'category' => 'Kegiatan Siswa',
            'author' => 'Humas',
            'date_label' => 'Rabu, 9 Desember 2026',
            'body_html' => '<p>Isi berita yang sah.</p>',
        ], $overrides);
    }

    private function makeArticle(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'slug' => Article::makeSlug($overrides['title'] ?? 'Berita'),
            'category' => 'Kegiatan Siswa',
            'title' => 'Berita',
            'author' => 'Humas',
            'date_label' => 'Rabu',
            'image' => '/Gambar/IMG_0009.JPG',
            'body_html' => '<p>Isi</p>',
        ], $overrides));
    }

    public function test_returns_401_when_a_guest_creates_an_article(): void
    {
        $this->postJson('/api/articles', $this->articlePayload())->assertUnauthorized();

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_strips_scripts_handlers_and_javascript_urls_from_the_body(): void
    {
        $body = '<p onclick="steal()">Halo <script>alert(1)</script><a href="javascript:alert(1)">klik</a></p>'
            .'<img src="x" onerror="alert(2)"><iframe src="https://evil.test"></iframe><p class="ok">Aman</p>';

        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload(['body_html' => $body]))
            ->assertCreated();

        $stored = Article::first()->body_html;

        $this->assertStringNotContainsString('<script', $stored);
        $this->assertStringNotContainsString('onclick', $stored);
        $this->assertStringNotContainsString('onerror', $stored);
        $this->assertStringNotContainsString('javascript:', $stored);
        $this->assertStringNotContainsString('<iframe', $stored);
        $this->assertStringContainsString('<p class="ok">Aman</p>', $stored);
        $this->assertStringContainsString('Halo', $stored);
    }

    public function test_keeps_non_ascii_text_in_the_sanitized_body(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload(['body_html' => '<p>Siswa “berprestasi” – café</p>']))
            ->assertCreated();

        $this->assertStringContainsString('Siswa “berprestasi” – café', Article::first()->body_html);
    }

    public function test_returns_422_when_an_existing_photo_url_is_unsafe(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload([
                'existing_photos' => ['" onerror="alert(1)'],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('existing_photos.0');
    }

    public function test_returns_422_when_the_body_is_empty_after_sanitizing(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload(['body_html' => '<script>alert(1)</script>']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body_html');
    }

    public function test_hides_drafts_from_guests_on_the_article_list(): void
    {
        $this->makeArticle(['title' => 'Terbit']);
        $this->makeArticle(['title' => 'Rahasia', 'is_draft' => true]);

        $this->getJson('/api/articles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Terbit');
    }

    public function test_returns_404_when_a_guest_comments_on_a_draft_article(): void
    {
        $draft = $this->makeArticle(['is_draft' => true]);

        $this->postJson("/api/articles/{$draft->id}/comments", [
            'name' => 'Budi', 'role' => 'Siswa', 'text' => 'Komentar percobaan di draf.',
        ])->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_returns_429_when_a_guest_posts_more_than_three_comments_a_minute(): void
    {
        $article = $this->makeArticle();
        $payload = ['name' => 'Budi', 'role' => 'Siswa', 'text' => 'Komentar percobaan ke sekian.'];

        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/articles/{$article->id}/comments", $payload)->assertCreated();
        }

        $this->postJson("/api/articles/{$article->id}/comments", $payload)->assertTooManyRequests();
    }

    public function test_sends_security_headers_on_every_response(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_deleting_an_article_removes_its_photo_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/foto.png', 'x');
        $article = $this->makeArticle();
        $article->galleries()->create(['url' => '/storage/berita/foto.png', 'caption' => 'x']);

        $this->actingAs(User::factory()->create())
            ->deleteJson("/api/articles/{$article->id}")
            ->assertOk();

        Storage::disk('public')->assertMissing('berita/foto.png');
    }

    public function test_updating_an_article_removes_photos_that_were_dropped(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/lama.png', 'x');
        Storage::disk('public')->put('berita/tetap.png', 'x');
        $article = $this->makeArticle();
        $article->galleries()->createMany([
            ['url' => '/storage/berita/lama.png', 'caption' => 'x'],
            ['url' => '/storage/berita/tetap.png', 'caption' => 'x'],
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson("/api/articles/{$article->id}", $this->articlePayload([
                'existing_photos' => [1 => '/storage/berita/tetap.png'],
            ]))
            ->assertOk();

        Storage::disk('public')->assertMissing('berita/lama.png');
        Storage::disk('public')->assertExists('berita/tetap.png');
    }

    public function test_returns_422_when_an_existing_photo_url_contains_path_traversal(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload([
                'existing_photos' => ['/storage/berita/../../.env'],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('existing_photos.0');
    }

    public function test_removes_images_without_a_safe_src_from_the_body(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/articles', $this->articlePayload([
                'body_html' => '<p>Teks</p><img src="javascript:alert(1)">',
            ]))
            ->assertCreated();

        $this->assertStringNotContainsString('<img', Article::first()->body_html);
    }

    public function test_returns_a_generic_404_message_for_a_missing_api_record(): void
    {
        $this->postJson('/api/articles/999/comments', [
            'name' => 'Budi', 'role' => 'Siswa', 'text' => 'Komentar untuk berita yang tidak ada.',
        ])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);
    }
}
