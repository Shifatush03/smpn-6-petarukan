<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ProcessesImages;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleGallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ArticleController extends Controller
{
    use ProcessesImages;

    private const SAFE_URL_PATTERN = '#^(?!.*\.\.)(/(?!/)[A-Za-z0-9._~%/\\-]+|https?://[^\\s"\'<>\\\\]+)$#';

    public function index(Request $request)
    {
        $limit = max(1, min(100, $request->integer('limit', 30)));
        $offset = max(0, $request->integer('offset', 0));

        $total = $this->visibleArticles()->count();
        $articles = $this->visibleArticles()
            ->with('galleries')
            ->withCount('comments')
            ->latest()
            ->orderByDesc('id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $articles->map(fn (Article $article) => $this->summary($article))->values(),
            'meta' => [
                'total' => $total,
                'offset' => $offset,
                'limit' => $limit,
                'has_more' => $offset + $articles->count() < $total,
                'counts' => $this->counts(),
            ],
        ]);
    }

    public function search(Request $request)
    {
        $term = trim(str_replace(['%', '_', '\\'], ' ', mb_substr($request->string('q')->toString(), 0, 100)));

        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        $like = "%{$term}%";

        $articles = $this->visibleArticles()
            ->with('galleries')
            ->withCount('comments')
            ->where(fn ($query) => $query
                ->where('title', 'like', $like)
                ->orWhere('category', 'like', $like)
                ->orWhere('subbadge', 'like', $like)
                ->orWhere('caption', 'like', $like)
                ->orWhere('body_html', 'like', $like)
                ->orWhere('tags', 'like', $like))
            ->latest()
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return response()->json([
            'data' => $articles->map(fn (Article $article) => $this->summary($article))->values(),
        ]);
    }

    public function show(Article $article)
    {
        if (! Auth::check() && ($article->is_draft || $article->is_archived)) {
            abort(404);
        }

        $article->load(['galleries', 'comments'])->loadCount('comments');

        return response()->json($this->summary($article) + [
            'bodyHtml' => $article->body_html,
            'comments' => $article->comments->map(fn ($comment) => [
                'id' => $comment->id,
                'name' => $comment->name,
                'role' => $comment->role,
                'text' => $comment->text,
                'time' => $comment->created_at?->diffForHumans() ?? 'Baru saja',
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateArticle($request);
        $galleryRows = $this->buildGalleryRows($request, $validated['caption'] ?? $validated['title']);

        $article = Article::create([
            'slug' => Article::makeSlug($validated['title']),
            'category' => $validated['category'],
            'subbadge' => $validated['subbadge'] ?? $validated['category'],
            'title' => $validated['title'],
            'author' => $validated['author'],
            'date_label' => $validated['date_label'],
            'read_time' => $this->estimateReadTime($validated['body_html']),
            'image' => $galleryRows[0]['url'] ?? '/Gambar/DSC04281.JPG',
            'caption' => $validated['caption'] ?? $validated['title'],
            'tags' => $validated['tags'] ?? ['SMPN 6 Petarukan', $validated['category']],
            'body_html' => $validated['body_html'],
            'is_draft' => $request->boolean('is_draft'),
            'is_archived' => false,
        ]);

        if (!empty($galleryRows)) {
            $article->galleries()->createMany($galleryRows);
        }

        ActivityLog::record('article_create', "Membuat berita: {$article->title}");

        return response()->json(['id' => $article->id, 'slug' => $article->slug], 201);
    }

    public function update(Request $request, Article $article)
    {
        $validated = $this->validateArticle($request);
        $knownThumbs = $article->galleries()->pluck('thumb_url', 'url')->all();
        $galleryRows = $this->buildGalleryRows($request, $validated['caption'] ?? $validated['title'], $knownThumbs);

        $article->update([
            'category' => $validated['category'],
            'subbadge' => $validated['subbadge'] ?? $validated['category'],
            'title' => $validated['title'],
            'author' => $validated['author'],
            'date_label' => $validated['date_label'],
            'read_time' => $this->estimateReadTime($validated['body_html']),
            'image' => $galleryRows[0]['url'] ?? $article->image,
            'caption' => $validated['caption'] ?? $validated['title'],
            'tags' => $validated['tags'] ?? ['SMPN 6 Petarukan', $validated['category']],
            'body_html' => $validated['body_html'],
            'is_draft' => $request->boolean('is_draft'),
        ]);

        $previousUrls = array_keys($knownThumbs);
        $article->galleries()->delete();
        $this->deleteUnreferencedPhotos(array_diff($previousUrls, array_column($galleryRows, 'url')));
        if (!empty($galleryRows)) {
            $article->galleries()->createMany($galleryRows);
        }

        ActivityLog::record('article_update', "Mengubah berita: {$article->title}");

        return response()->json(['id' => $article->id, 'slug' => $article->slug]);
    }

    public function updateStatus(Request $request, Article $article)
    {
        $data = $request->validate([
            'is_draft' => 'sometimes|boolean',
            'is_archived' => 'sometimes|boolean',
        ]);

        $article->update($data);

        $status = $article->is_archived ? 'diarsipkan' : ($article->is_draft ? 'dijadikan draf' : 'diterbitkan');
        ActivityLog::record('article_status', "Berita {$status}: {$article->title}");

        return response()->json(['id' => $article->id]);
    }

    public function destroy(Article $article)
    {
        $photoUrls = $article->galleries()->pluck('url');
        $title = $article->title;
        $article->delete();
        $this->deleteUnreferencedPhotos($photoUrls);

        ActivityLog::record('article_delete', "Menghapus berita: {$title}");

        return response()->json(['deleted' => true]);
    }

    private function visibleArticles()
    {
        return Article::query()->when(
            ! Auth::check(),
            fn ($query) => $query->where('is_draft', false)->where('is_archived', false)
        );
    }

    private function counts(): array
    {
        $published = Article::where('is_draft', false)->where('is_archived', false);

        $counts = [
            'published' => (clone $published)->count(),
            'categories' => (clone $published)
                ->selectRaw('category, count(*) as total')
                ->groupBy('category')
                ->pluck('total', 'category'),
        ];

        if (Auth::check()) {
            $counts['draft'] = Article::where('is_archived', false)->where('is_draft', true)->count();
            $counts['archived'] = Article::where('is_archived', true)->count();
        }

        return $counts;
    }

    private function summary(Article $article): array
    {
        $first = $article->galleries->first();

        return [
            'id' => $article->id,
            'slug' => $article->slug,
            'category' => $article->category,
            'subbadge' => $article->subbadge,
            'title' => $article->title,
            'author' => $article->author,
            'date' => $article->date_label,
            'readTime' => $article->read_time,
            'image' => $article->image,
            'thumb' => ($first && $first->url === $article->image ? $first->thumb_url : null) ?? $article->image,
            'caption' => $article->caption,
            'tags' => $article->tags ?? [],
            'isDraft' => (bool) $article->is_draft,
            'isArchived' => (bool) $article->is_archived,
            'commentCount' => $article->comments_count ?? 0,
            'gallery' => $article->galleries->map(fn ($g) => [
                'url' => $g->url,
                'thumb' => $g->thumb_url ?? $g->url,
                'caption' => $g->caption,
            ])->values(),
        ];
    }

    /**
     * Remove uploaded article photos (and their thumbnails) once no gallery row uses them.
     */
    private function deleteUnreferencedPhotos(iterable $urls): void
    {
        foreach ($urls as $url) {
            if (! preg_match('#^/storage/berita/([A-Za-z0-9._-]+)$#', (string) $url, $matches)) {
                continue;
            }

            if (ArticleGallery::where('url', $url)->exists()) {
                continue;
            }

            $this->deleteStoredImage("berita/{$matches[1]}", "berita/thumbs/{$matches[1]}");
        }
    }

    private function validateArticle(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'subbadge' => 'nullable|string|max:100',
            'author' => 'required|string|max:150',
            'date_label' => 'required|string|max:100',
            'caption' => 'nullable|string|max:1000',
            'tags' => 'nullable|array|max:20',
            'tags.*' => 'string|max:50',
            'body_html' => 'required|string|max:200000',
            'is_draft' => 'nullable',
            'photos' => 'nullable|array|max:30',
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2560|dimensions:max_width=5000,max_height=5000',
            'existing_photos.*' => ['nullable', 'string', 'max:500', 'regex:'.self::SAFE_URL_PATTERN],
            'photo_captions.*' => 'nullable|string|max:1000',
        ]);

        $validated['body_html'] = $this->sanitizeBodyHtml($validated['body_html']);

        if (trim(strip_tags($validated['body_html'])) === '') {
            throw ValidationException::withMessages([
                'body_html' => 'Isi berita tidak boleh kosong.',
            ]);
        }

        return $validated;
    }

    /**
     * Keep only a small allow-list of tags and attributes so stored article HTML
     * can never carry scripts, event handlers or javascript: URLs.
     */
    private function sanitizeBodyHtml(string $html): string
    {
        $allowedTags = [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'span', 'div', 'ul', 'ol', 'li',
            'h2', 'h3', 'h4', 'blockquote', 'a', 'img', 'figure', 'figcaption',
        ];
        $removedWithContent = [
            'script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'form',
            'input', 'button', 'textarea', 'select', 'svg', 'math', 'base', 'template',
        ];

        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);
        if ($root === null) {
            return '';
        }

        $this->sanitizeChildren($root, $allowedTags, $removedWithContent);

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return $clean;
    }

    private function sanitizeChildren(\DOMNode $parent, array $allowedTags, array $removedWithContent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof \DOMText) {
                continue;
            }

            if (! $node instanceof \DOMElement) {
                $parent->removeChild($node);

                continue;
            }

            $tag = strtolower($node->nodeName);

            if (in_array($tag, $removedWithContent, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeChildren($node, $allowedTags, $removedWithContent);

            if (! in_array($tag, $allowedTags, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeAttributes($node, $tag);
        }
    }

    private function sanitizeAttributes(\DOMElement $element, string $tag): void
    {
        $allowedAttributes = match ($tag) {
            'a' => ['class', 'href', 'title'],
            'img' => ['class', 'src', 'alt', 'title'],
            default => ['class'],
        };

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = trim($attribute->nodeValue);

            $isSafe = in_array($name, $allowedAttributes, true)
                && match ($name) {
                    'href' => preg_match('#^(https?://|mailto:|/(?!/))#i', $value) === 1,
                    'src' => preg_match(self::SAFE_URL_PATTERN, $value) === 1,
                    default => true,
                };

            if (! $isSafe) {
                $element->removeAttribute($attribute->nodeName);
            }
        }

        if ($tag === 'img' && ! $element->hasAttribute('src')) {
            $element->parentNode?->removeChild($element);

            return;
        }

        if ($tag === 'a') {
            $element->setAttribute('rel', 'noopener noreferrer nofollow');
            $element->setAttribute('target', '_blank');
        }
    }

    private function buildGalleryRows(Request $request, string $defaultCaption, array $knownThumbs = []): array
    {
        $existing = $request->input('existing_photos', []);
        $uploaded = $request->file('photos', []);
        $captions = $request->input('photo_captions', []);

        $indices = array_unique(array_merge(array_keys($existing), array_keys($uploaded)));
        sort($indices, SORT_NUMERIC);

        $rows = [];
        foreach ($indices as $order => $idx) {
            $url = null;
            $thumbUrl = null;
            if (isset($uploaded[$idx])) {
                $stored = $this->storeProcessedImage($uploaded[$idx], 'berita');
                $url = Storage::url($stored['path']);
                $thumbUrl = $stored['thumb_path'] ? Storage::url($stored['thumb_path']) : null;
            } elseif (!empty($existing[$idx])) {
                $url = $existing[$idx];
                $thumbUrl = $knownThumbs[$url] ?? null;
            }

            if ($url) {
                $rows[] = [
                    'url' => $url,
                    'thumb_url' => $thumbUrl,
                    'caption' => $captions[$idx] ?? $defaultCaption,
                    'sort_order' => $order,
                ];
            }
        }

        return $rows;
    }

    private function estimateReadTime(string $bodyHtml): string
    {
        $words = str_word_count(strip_tags($bodyHtml));
        $minutes = max(2, (int) ceil($words / 180));
        return "{$minutes} menit baca";
    }
}