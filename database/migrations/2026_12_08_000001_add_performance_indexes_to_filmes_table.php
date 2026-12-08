<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('filmes', function (Blueprint $table) {
            $table->index(['user_id', 'assistido'], 'filmes_user_assistido_idx');
            $table->index(['user_id', 'favorito'], 'filmes_user_favorito_idx');
            $table->index(['user_id', 'data_assistida'], 'filmes_user_data_assistida_idx');
            $table->index(['user_id', 'created_at'], 'filmes_user_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('filmes', function (Blueprint $table) {
            $table->dropIndex('filmes_user_assistido_idx');
            $table->dropIndex('filmes_user_favorito_idx');
            $table->dropIndex('filmes_user_data_assistida_idx');
            $table->dropIndex('filmes_user_created_at_idx');
        });
    }
};
