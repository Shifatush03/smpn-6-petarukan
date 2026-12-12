<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PublicPageController extends Controller
{
    public function home()
    {
        return view('portal', ['article' => null]);
    }

    public function article(string $slug)
    {
        $article = $this->published()->where('slug', $slug)->firstOrFail();

        return view('portal', ['article' => $article]);
    }

    public function sitemap(): Response
    {
        $articles = $this->published()->latest()->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', ['articles' => $articles])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function feed(): Response
    {
        $articles = $this->published()->latest()->limit(30)->get();

        return response()
            ->view('feed', ['articles' => $articles])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=900');
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /api/\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function published()
    {
        return Article::query()->where('is_draft', false)->where('is_archived', false);
    }
}
