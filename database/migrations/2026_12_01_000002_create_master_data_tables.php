<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('full_label', 320)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direction_id')->constrained('directions')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('full_label', 320)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('full_label', 320)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('sub_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 350);
            $table->string('full_label', 420)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_program_id')->constrained('sub_programs')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->text('name');
            $table->string('full_label', 500)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('funding_sources', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('full_label', 320)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('budget_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('name_en', 255)->nullable();
            $table->string('full_label', 320)->index();
            $table->string('full_label_en', 320)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_category_id')->constrained('budget_categories')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('name_en', 255)->nullable();
            $table->string('full_label', 320)->index();
            $table->string('full_label_en', 320)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('sub_rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained('rubrics')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('name_en', 255)->nullable();
            $table->string('full_label', 320)->index();
            $table->string('full_label_en', 320)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('full_label', 320)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->index();
            $table->string('phone', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('nuit', 60)->nullable();
            $table->string('email', 150)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('sub_rubrics');
        Schema::dropIfExists('rubrics');
        Schema::dropIfExists('budget_categories');
        Schema::dropIfExists('funding_sources');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('sub_programs');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('directions');
    }
};
