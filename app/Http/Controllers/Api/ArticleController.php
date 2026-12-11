<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ArticleController extends Controller
{
    private const SAFE_URL_PATTERN = '#^(/(?!/)[A-Za-z0-9._~%/\\-]+|https?://[^\\s"\'<>\\\\]+)$#';

    public function index()
    {
        $query = Article::with(['galleries', 'comments'])->latest();

        if (!Auth::check()) {
            $query->where('is_draft', false)->where('is_archived', false);
        }

        $articles = $query->get()->map(function (Article $article) {
            return [
                'id' => $article->id,
                'category' => $article->category,
                'subbadge' => $article->subbadge,
                'title' => $article->title,
                'author' => $article->author,
                'date' => $article->date_label,
                'readTime' => $article->read_time,
                'image' => $article->image,
                'caption' => $article->caption,
                'tags' => $article->tags ?? [],
                'bodyHtml' => $article->body_html,
                'isDraft' => (bool) $article->is_draft,
                'isArchived' => (bool) $article->is_archived,
                'gallery' => $article->galleries->map(fn($g) => [
                    'url' => $g->url,
                    'caption' => $g->caption,
                ])->values(),
                'comments' => $article->comments->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'role' => $c->role,
                    'text' => $c->text,
                    'time' => $c->created_at?->diffForHumans() ?? 'Baru saja',
                ])->values(),
            ];
        });

        return response()->json($articles);
    }

    public function store(Request $request)
    {
        $validated = $this->validateArticle($request);
        $galleryRows = $this->buildGalleryRows($request, $validated['caption'] ?? $validated['title']);

        $article = Article::create([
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

        return response()->json(['id' => $article->id], 201);
    }

    public function update(Request $request, Article $article)
    {
        $validated = $this->validateArticle($request);
        $galleryRows = $this->buildGalleryRows($request, $validated['caption'] ?? $validated['title']);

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

        $article->galleries()->delete();
        if (!empty($galleryRows)) {
            $article->galleries()->createMany($galleryRows);
        }

        return response()->json(['id' => $article->id]);
    }

    public function updateStatus(Request $request, Article $article)
    {
        $data = $request->validate([
            'is_draft' => 'sometimes|boolean',
            'is_archived' => 'sometimes|boolean',
        ]);

        $article->update($data);

        return response()->json(['id' => $article->id]);
    }

    public function destroy(Article $article)
    {
        $article->delete();
        return response()->json(['deleted' => true]);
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
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2560',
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

        if ($tag === 'a') {
            $element->setAttribute('rel', 'noopener noreferrer nofollow');
            $element->setAttribute('target', '_blank');
        }
    }

    private function buildGalleryRows(Request $request, string $defaultCaption): array
    {
        $existing = $request->input('existing_photos', []);
        $uploaded = $request->file('photos', []);
        $captions = $request->input('photo_captions', []);

        $indices = array_unique(array_merge(array_keys($existing), array_keys($uploaded)));
        sort($indices, SORT_NUMERIC);

        $rows = [];
        foreach ($indices as $order => $idx) {
            $url = null;
            if (isset($uploaded[$idx])) {
                $path = $uploaded[$idx]->store('berita', 'public');
                $url = Storage::url($path);
            } elseif (!empty($existing[$idx])) {
                $url = $existing[$idx];
            }

            if ($url) {
                $rows[] = [
                    'url' => $url,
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