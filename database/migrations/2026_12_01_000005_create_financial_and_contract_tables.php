<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_process_id')->unique()->constrained('procurement_processes')->cascadeOnDelete();
            $table->decimal('orcamento_original', 18, 2)->default(0.00);
            $table->decimal('alteracao_orcamento', 18, 2)->default(0.00);
            $table->decimal('orcamento_contrato', 18, 2)->nullable();
            $table->decimal('gasta', 18, 2)->nullable();
            $table->decimal('selu_ona_actual', 18, 2)->nullable();
            $table->decimal('balanco', 18, 2)->nullable();
            $table->decimal('prosesu_ezekusaun', 10, 4)->nullable();
            $table->string('klasifikasaun_desenpenho', 30)->nullable()->index();
            $table->boolean('is_over_budget')->default(false)->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('financial_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_process_id')->constrained('procurement_processes')->cascadeOnDelete();
            $table->string('field_name', 60)->index();
            $table->decimal('previous_value', 18, 2)->nullable();
            $table->decimal('new_value', 18, 2)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_process_id')->unique()->constrained('procurement_processes')->cascadeOnDelete();
            $table->decimal('valor_pedidu_adiantamento', 18, 2)->nullable();
            $table->date('data_pago_adiantamento')->nullable();
            $table->decimal('porcento_adiantamento', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('retentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_process_id')->unique()->constrained('procurement_processes')->cascadeOnDelete();
            $table->decimal('valor_retensaun', 18, 2)->nullable();
            $table->string('pagamento_ba_retensaun', 30)->nullable();
            $table->date('data_pago_retensaun')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_process_id')->unique()->constrained('procurement_processes')->cascadeOnDelete();
            $table->string('contract_number', 120)->nullable();
            $table->date('data_hahu_kontratu')->nullable()->index();
            $table->date('data_remata_kontratu')->nullable()->index();
            $table->integer('total_loron_kontratu')->nullable();
            $table->string('total_loron_kontratu_label', 120)->nullable();
            $table->date('alterasaun_data')->nullable()->index();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contract_date_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('procurement_process_id')->constrained('procurement_processes')->cascadeOnDelete();
            $table->string('field_changed', 60);
            $table->date('previous_date')->nullable();
            $table->date('new_date');
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_date_changes');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('retentions');
        Schema::dropIfExists('advances');
        Schema::dropIfExists('financial_histories');
        Schema::dropIfExists('financial_records');
    }
};
