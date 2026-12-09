<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('community_categories', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->timestamps();
        });
        foreach (['Christian Churches', 'Christian Fellowship', 'Bible Study Groups', 'Prayer Communities', 'Christian Youth Communities', 'Gospel Communities', 'Christian Organizations'] as $name) {
            DB::table('community_categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('communities', function (Blueprint $table) {
            $table->id(); $table->foreignId('category_id')->constrained('community_categories');
            $table->string('name'); $table->text('description')->nullable(); $table->string('platform', 100); $table->string('public_url', 2048);
            $table->string('country', 100)->nullable(); $table->string('location', 255)->nullable(); $table->string('language', 100)->nullable();
            $table->text('sharing_requirements')->nullable(); $table->text('content_restrictions')->nullable();
            $table->string('verification_status', 20)->default('unverified'); $table->string('listing_status', 20)->default('suspended');
            $table->string('source_name')->nullable(); $table->string('source_url', 2048)->nullable(); $table->date('last_reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['listing_status', 'verification_status']); $table->index(['listing_status', 'name', 'id']);
            $table->index('country'); $table->index('location'); $table->index('language'); $table->index('platform');
        });
        Schema::create('church_saved_communities', function (Blueprint $table) {
            $table->foreignId('church_id')->constrained()->cascadeOnDelete(); $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent(); $table->primary(['church_id', 'community_id']);
        });
        Schema::create('community_submissions', function (Blueprint $table) {
            $table->id(); $table->foreignId('church_id')->constrained()->restrictOnDelete(); $table->foreignId('submitted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('community_categories'); $table->string('name'); $table->text('description')->nullable();
            $table->string('platform', 100); $table->string('public_url', 2048); $table->string('country', 100)->nullable();
            $table->string('location')->nullable(); $table->string('language', 100)->nullable(); $table->text('sharing_requirements')->nullable(); $table->text('content_restrictions')->nullable();
            $table->string('status', 20)->default('pending_review')->index(); $table->foreignId('published_community_id')->nullable()->constrained('communities')->restrictOnDelete();
            $table->timestamps(); $table->index(['church_id', 'created_at', 'id']);
        });
        Schema::create('community_review_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('submission_id')->nullable()->constrained('community_submissions')->restrictOnDelete();
            $table->foreignId('community_id')->nullable()->constrained('communities')->restrictOnDelete();
            $table->string('operator_identity', 128); $table->string('action', 30); $table->string('before_status', 30)->nullable();
            $table->string('after_status', 30); $table->text('reason'); $table->string('evidence_reference', 2048)->nullable();
            $table->date('reviewed_on'); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('community_review_events'); Schema::dropIfExists('community_submissions'); Schema::dropIfExists('church_saved_communities');
        Schema::dropIfExists('communities'); Schema::dropIfExists('community_categories');
    }
};
