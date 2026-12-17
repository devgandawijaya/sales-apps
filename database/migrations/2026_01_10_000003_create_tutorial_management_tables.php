<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorial_items', function (Blueprint $table) {
            $table->id();
            $table->string('module_no', 10)->default('00')->index();
            $table->string('module_slug', 120);
            $table->string('type', 16)->index(); // PPT | VIDEO
            $table->string('source', 16)->default('SYSTEM')->index(); // SYSTEM | MANUAL
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('target_roles', 255)->nullable();
            $table->string('version', 80)->nullable();
            $table->string('accent_hex', 12)->default('1D4ED8');
            $table->unsignedSmallInteger('step_count')->default(0);
            $table->unsignedSmallInteger('slide_count')->default(0);
            $table->text('embed_url')->nullable();
            $table->text('normalized_embed_url')->nullable();
            $table->string('embed_provider', 60)->nullable();
            $table->string('youtube_video_id', 32)->nullable();
            $table->string('thumbnail_url', 255)->nullable();
            $table->json('storyboard_json')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('synced_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['module_slug', 'type', 'source'], 'tutorial_items_slug_type_source_unique');
        });

        Schema::create('tutorial_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('COMPLETED'); // COMPLETED | FAILED
            $table->boolean('force_rebuild')->default(false);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('deleted_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->json('details_json')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorial_sync_logs');
        Schema::dropIfExists('tutorial_items');
    }
};
