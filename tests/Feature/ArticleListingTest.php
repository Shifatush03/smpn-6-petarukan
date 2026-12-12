<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ArticleListingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeArticle(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'category' => 'Kegiatan Siswa',
            'title' => 'Berita',
            'author' => 'Humas',
            'date_label' => 'Rabu',
            'image' => '/Gambar/IMG_0009.JPG',
            'body_html' => '<p>Isi</p>',
        ], $overrides, [
            'slug' => $overrides['slug'] ?? Article::makeSlug($overrides['title'] ?? 'Berita'),
        ]));
    }

    public function test_list_returns_summaries_without_body_or_comments(): void
    {
        $article = $this->makeArticle(['title' => 'Outing Class', 'body_html' => '<p>Rahasia isi</p>']);
        $article->comments()->create(['name' => 'Budi', 'role' => 'Siswa', 'text' => 'Komentar panjang untuk uji.']);

        $this->getJson('/api/articles')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'outing-class')
            ->assertJsonPath('data.0.commentCount', 1)
            ->assertJsonMissingPath('data.0.bodyHtml')
            ->assertJsonMissingPath('data.0.comments')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.has_more', false);
    }

    public function test_list_paginates_with_limit_and_offset(): void
    {
        foreach (range(1, 5) as $number) {
            $this->makeArticle(['title' => "Berita {$number}"]);
        }

        $this->getJson('/api/articles?limit=2&offset=0')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.has_more', true);

        $this->getJson('/api/articles?limit=2&offset=4')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.has_more', false);
    }

    public function test_counts_hide_draft_and_archived_totals_from_guests(): void
    {
        $this->makeArticle(['title' => 'Terbit']);
        $this->makeArticle(['title' => 'Draf', 'is_draft' => true]);
        $this->makeArticle(['title' => 'Arsip', 'is_archived' => true]);

        $this->getJson('/api/articles')
            ->assertJsonPath('meta.counts.published', 1)
            ->assertJsonPath('meta.counts.categories.Kegiatan Siswa', 1)
            ->assertJsonMissingPath('meta.counts.draft');

        $this->actingAs(User::factory()->create())
            ->getJson('/api/articles')
            ->assertJsonPath('meta.counts.draft', 1)
            ->assertJsonPath('meta.counts.archived', 1);
    }

    public function test_show_returns_the_body_and_comments_by_slug(): void
    {
        $article = $this->makeArticle(['title' => 'Lomba Sains', 'body_html' => '<p>Isi lengkap</p>']);
        $article->comments()->create(['name' => 'Ani', 'role' => 'Guru', 'text' => 'Komentar panjang untuk uji.']);

        $this->getJson('/api/articles/lomba-sains')
            ->assertOk()
            ->assertJsonPath('bodyHtml', '<p>Isi lengkap</p>')
            ->assertJsonPath('comments.0.name', 'Ani');
    }

    public function test_returns_404_when_a_guest_opens_a_draft_by_slug(): void
    {
        $this->makeArticle(['title' => 'Rahasia', 'is_draft' => true]);

        $this->getJson('/api/articles/rahasia')->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->getJson('/api/articles/rahasia')
            ->assertOk();
    }

    public function test_search_matches_the_body_and_skips_drafts_for_guests(): void
    {
        $this->makeArticle(['title' => 'Berita A', 'body_html' => '<p>Kunjungan ke museum</p>']);
        $this->makeArticle(['title' => 'Berita B', 'body_html' => '<p>museum rahasia</p>', 'is_draft' => true]);

        $this->getJson('/api/articles/search?q=museum')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Berita A');
    }

    public function test_search_ignores_terms_shorter_than_two_characters_and_wildcards(): void
    {
        $this->makeArticle(['title' => 'Berita A']);

        $this->getJson('/api/articles/search?q=a')->assertJsonCount(0, 'data');
        $this->getJson('/api/articles/search?q=%25')->assertJsonCount(0, 'data');
    }

    public function test_slugs_are_unique_and_never_collide_with_the_search_route(): void
    {
        $first = $this->makeArticle(['title' => 'Upacara Bendera']);
        $second = $this->makeArticle(['title' => 'Upacara Bendera']);
        $reserved = $this->makeArticle(['title' => 'Search']);

        $this->assertSame('upacara-bendera', $first->slug);
        $this->assertSame('upacara-bendera-2', $second->slug);
        $this->assertSame('search-berita', $reserved->slug);
    }

    public function test_slug_stays_the_same_when_the_title_changes(): void
    {
        $article = $this->makeArticle(['title' => 'Judul Lama']);

        $this->actingAs(User::factory()->create())
            ->postJson("/api/articles/{$article->id}", [
                'title' => 'Judul Baru', 'category' => 'Kegiatan Siswa', 'author' => 'Humas',
                'date_label' => 'Rabu', 'body_html' => '<p>Isi</p>',
            ])
            ->assertOk()
            ->assertJsonPath('slug', 'judul-lama');
    }

    public function test_an_article_created_without_a_slug_gets_one_automatically(): void
    {
        $article = Article::create([
            'category' => 'Prestasi', 'title' => 'Tanpa Slug Eksplisit', 'author' => 'Humas',
            'date_label' => 'Rabu', 'image' => '/Gambar/IMG_0009.JPG', 'body_html' => '<p>Isi</p>',
        ]);

        $this->assertSame('tanpa-slug-eksplisit', $article->slug);
    }
}
