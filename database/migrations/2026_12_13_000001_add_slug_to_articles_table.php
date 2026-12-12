<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->unique()->after('title');
        });

        DB::table('articles')->orderBy('id')->get()->each(function ($article) {
            $base = Str::slug(Str::limit($article->title, 80, '')) ?: 'berita';
            $slug = DB::table('articles')->where('slug', $base)->exists() ? "{$base}-{$article->id}" : $base;

            DB::table('articles')->where('id', $article->id)->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
