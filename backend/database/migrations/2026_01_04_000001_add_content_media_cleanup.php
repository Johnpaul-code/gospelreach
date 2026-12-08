<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->boolean('pending_delete')->default(false)->index();
        });
        Schema::create('content_media_cleanup', function (Blueprint $table) {
            $table->id(); $table->string('path')->unique(); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('content_media_cleanup');
        Schema::table('media_assets', function (Blueprint $table) { $table->dropColumn('pending_delete'); });
    }
};
