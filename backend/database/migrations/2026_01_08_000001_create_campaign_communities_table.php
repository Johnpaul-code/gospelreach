<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaign_communities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('community_id')->constrained()->restrictOnDelete();
            $table->string('caption_mode', 16)->default('inherited');
            $table->text('caption')->nullable();
            $table->boolean('caption_needs_review')->default(false);
            $table->timestamps();
            $table->unique(['campaign_id', 'community_id']);
            $table->index('community_id');
        });
    }
    public function down(): void { Schema::dropIfExists('campaign_communities'); }
};
