<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_galleries', function (Blueprint $table) {
            $table->string('thumb_url')->nullable()->after('url');
        });

        Schema::table('gallery_photos', function (Blueprint $table) {
            $table->string('thumb_path')->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('article_galleries', function (Blueprint $table) {
            $table->dropColumn('thumb_url');
        });

        Schema::table('gallery_photos', function (Blueprint $table) {
            $table->dropColumn('thumb_path');
        });
    }
};
