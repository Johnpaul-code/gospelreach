<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('content_categories', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->timestamps();
        });
        foreach (['Sermon', 'Bible Teaching', 'Announcement', 'Event', 'Bible Verse', 'Inspirational Message', 'Testimony', 'General Ministry Content'] as $name) {
            DB::table('content_categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('content_posts', function (Blueprint $table) {
            $table->id(); $table->foreignId('church_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users'); $table->foreignId('category_id')->constrained('content_categories');
            $table->string('title'); $table->text('caption')->nullable(); $table->string('format')->default('Text');
            $table->string('status')->default('draft'); $table->timestamps(); $table->softDeletes();
            $table->index(['church_id', 'status', 'created_at']);
        });
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id(); $table->foreignId('content_post_id')->constrained('content_posts')->cascadeOnDelete();
            $table->string('path'); $table->string('mime'); $table->unsignedBigInteger('size'); $table->timestamps();
        });
        Schema::create('content_tags', function (Blueprint $table) {
            $table->id(); $table->foreignId('church_id')->constrained()->cascadeOnDelete(); $table->string('name');
            $table->unique(['church_id', 'name']);
        });
        Schema::create('content_post_tag', function (Blueprint $table) {
            $table->foreignId('content_post_id')->constrained('content_posts')->cascadeOnDelete();
            $table->foreignId('content_tag_id')->constrained('content_tags')->cascadeOnDelete();
            $table->primary(['content_post_id', 'content_tag_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('content_post_tag'); Schema::dropIfExists('content_tags'); Schema::dropIfExists('media_assets');
        Schema::dropIfExists('content_posts'); Schema::dropIfExists('content_categories');
    }
};
