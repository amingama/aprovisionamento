<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->string('icon', 60)->default('bi-info-circle-fill');
            $table->string('color', 30)->default('primary');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_category_id')->constrained('notice_categories')->restrictOnDelete();
            $table->string('title', 255)->index();
            $table->longText('content');
            $table->enum('importance', ['NORMAL', 'IMPORTANTE', 'URJENTE', 'KRÍTIKU'])->default('NORMAL')->index();
            $table->enum('status', ['draft', 'pending_approval', 'published', 'rejected', 'archived', 'cancelled'])->default('draft')->index();
            $table->boolean('requires_approval')->default(false);
            $table->date('publication_date')->nullable()->index();
            $table->string('publication_time', 10)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->date('valid_from')->nullable()->index();
            $table->date('valid_until')->nullable()->index();
            $table->string('publisher_name', 150);
            $table->string('department_name', 180)->nullable()->index();
            $table->enum('target_scope', ['institution', 'direction', 'division'])->default('institution')->index();
            $table->foreignId('direction_id')->nullable()->constrained('directions')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('image_path', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'valid_from', 'valid_until']);
        });

        Schema::create('notice_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->string('mime_type', 120);
            $table->string('extension', 20);
            $table->unsignedBigInteger('file_size');
            $table->boolean('is_image')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('notice_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['notice_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('notice_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approver_role', 100)->nullable();
            $table->enum('decision', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_approvals');
        Schema::dropIfExists('notice_reads');
        Schema::dropIfExists('notice_attachments');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('notice_categories');
    }
};
