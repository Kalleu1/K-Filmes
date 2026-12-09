<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('filmes', function (Blueprint $table) {
            if (! Schema::hasColumn('filmes', 'color_palette')) {
                $table->json('color_palette')->nullable()->after('poster_banner');
            }

            if (! Schema::hasColumn('filmes', 'custom_accent_rgb')) {
                $table->string('custom_accent_rgb', 20)->nullable()->after('color_palette');
            }
        });
    }

    public function down(): void
    {
        Schema::table('filmes', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('filmes', 'custom_accent_rgb')) {
                $columns[] = 'custom_accent_rgb';
            }

            if (Schema::hasColumn('filmes', 'color_palette')) {
                $columns[] = 'color_palette';
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
