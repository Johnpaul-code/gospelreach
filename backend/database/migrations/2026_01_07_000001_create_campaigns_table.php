<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->constrained()->cascadeOnDelete();
            // Content cleanup must remain possible; the draft becomes unavailable instead of blocking deletion.
            $table->foreignId('content_post_id')->nullable()->constrained('content_posts')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamps();
            $table->index(['church_id', 'status', 'id']);
        });
    }
    public function down(): void { Schema::dropIfExists('campaigns'); }
};
