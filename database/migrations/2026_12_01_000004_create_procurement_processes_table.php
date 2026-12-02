<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_processes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no')->unique();
            $table->date('data_registo_iha_sistema')->index();
            $table->string('numero_cpv', 100)->nullable()->index();
            $table->string('numero_pr', 100)->nullable()->index();

            $table->foreignId('direction_id')->nullable()->constrained('directions')->restrictOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->restrictOnDelete();

            // Programmatic classification (available in form & DB; Excel INPUT_DATA column position unmapped)
            $table->foreignId('program_id')->nullable()->constrained('programs')->restrictOnDelete();
            $table->foreignId('sub_program_id')->nullable()->constrained('sub_programs')->restrictOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->restrictOnDelete();

            $table->foreignId('funding_source_id')->nullable()->constrained('funding_sources')->restrictOnDelete();
            $table->foreignId('budget_category_id')->nullable()->constrained('budget_categories')->restrictOnDelete();
            $table->foreignId('rubric_id')->nullable()->constrained('rubrics')->restrictOnDelete();
            $table->foreignId('sub_rubric_id')->nullable()->constrained('sub_rubrics')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete();

            // Additional INPUT_DATA fields (Z, AG..AT)
            $table->unsignedSmallInteger('tinan')->nullable()->index();
            $table->string('nome_projecto', 500)->nullable()->index();
            $table->string('ponto_fokal', 150)->nullable();
            $table->string('numero_po', 120)->nullable()->index();
            $table->string('lokalizasaun_projetu', 150)->nullable();
            $table->string('prosesu_aprovisionamento', 120)->nullable()->index();

            $table->foreignId('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->string('vendor_name_snapshot', 255)->nullable();
            $table->string('numero_telefone', 100)->nullable();
            $table->date('data_pago')->nullable();
            $table->string('categoria', 120)->nullable()->index();
            $table->text('observasaun')->nullable();
            $table->string('status_prosesu', 100)->nullable()->index();
            $table->string('assinatura', 50)->nullable()->index();
            $table->text('nota_observasaun')->nullable();
            $table->string('status', 100)->nullable()->index();

            // Normalized workflow status (Section 9)
            $table->string('workflow_status', 60)->default('Raskunhu')->index();
            $table->boolean('is_archived')->default(false)->index();
            $table->text('cancel_reason')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_processes');
    }
};
