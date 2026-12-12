<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function store(Request $request, Article $article)
    {
        if (! Auth::check() && ($article->is_draft || $article->is_archived)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'role' => 'required|string|max:100',
            'text' => 'required|string|min:10|max:600',
        ]);

        $comment = $article->comments()->create($validated);

        return response()->json([
            'id' => $comment->id,
            'name' => $comment->name,
            'role' => $comment->role,
            'text' => $comment->text,
            'time' => 'Baru saja',
        ], 201);
    }

    public function destroy(Comment $comment)
    {
        $article = $comment->article;
        $comment->delete();

        ActivityLog::record('comment_delete', 'Menghapus komentar pada berita: '.($article?->title ?? '-'));

        return response()->json(['deleted' => true]);
    }
}