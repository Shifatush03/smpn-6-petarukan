<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeArticle(string $title, array $overrides = []): Article
    {
        return Article::create(array_merge([
            'slug' => Article::makeSlug($title),
            'category' => 'Prestasi',
            'title' => $title,
            'author' => 'Humas',
            'date_label' => 'Rabu',
            'image' => '/storage/berita/foto.jpg',
            'body_html' => '<p>Siswa meraih juara dalam lomba.</p>',
        ], $overrides));
    }

    public function test_article_permalink_renders_social_meta_tags(): void
    {
        $this->makeArticle('Juara Lomba Sains');

        $this->get('/berita/juara-lomba-sains')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Juara Lomba Sains - SMP Negeri 6 Petarukan">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<link rel="canonical" href="'.url('/berita/juara-lomba-sains').'">', false)
            ->assertSee('content="'.url('/storage/berita/foto.jpg').'"', false)
            ->assertSee('Siswa meraih juara dalam lomba.');
    }

    public function test_home_page_uses_default_social_meta_tags(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertDontSee('application/ld+json', false);
    }

    public function test_returns_404_for_draft_archived_and_unknown_permalinks(): void
    {
        $this->makeArticle('Draf', ['is_draft' => true]);
        $this->makeArticle('Arsip', ['is_archived' => true]);

        $this->get('/berita/draf')->assertNotFound();
        $this->get('/berita/arsip')->assertNotFound();
        $this->get('/berita/tidak-ada')->assertNotFound();
    }

    public function test_structured_data_cannot_break_out_of_its_script_tag(): void
    {
        $article = $this->makeArticle('</script><script>alert(1)</script>');

        $html = $this->get('/berita/'.$article->slug)->assertOk()->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringContainsString('\u003C/script\u003E', $html);
    }

    public function test_sitemap_lists_only_published_articles(): void
    {
        $this->makeArticle('Terbit');
        $this->makeArticle('Draf', ['is_draft' => true]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(url('/berita/terbit'))
            ->assertDontSee('/berita/draf');
    }

    public function test_rss_feed_lists_published_articles_with_escaped_titles(): void
    {
        $this->makeArticle('Juara & Prestasi');
        $this->makeArticle('Draf', ['is_draft' => true]);

        $this->get('/rss.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSee('Juara &amp; Prestasi', false)
            ->assertDontSee('Draf');
    }

    public function test_robots_txt_blocks_the_api_and_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /api/')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }
}
