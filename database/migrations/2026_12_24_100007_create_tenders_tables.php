<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->string('entity_ar', 200);
            $table->string('entity_en', 200)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('governorate_id')->constrained();
            $table->dateTime('deadline_at');
            $table->decimal('booklet_price_egp', 12, 2)->nullable();
            $table->decimal('deposit_egp', 14, 2)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'deadline_at']);
        });

        Schema::create('tender_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('users')->cascadeOnDelete();
            $table->string('company_name', 180);
            $table->string('commercial_reg_no', 60);
            $table->string('tax_number', 60);
            $table->string('contact_name', 120);
            $table->string('contact_phone', 20);
            $table->string('contact_email', 180);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_note')->nullable();
            $table->string('deposit_status', 20)->default('not_required');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tender_id', 'supplier_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tender_applications');
        Schema::dropIfExists('tenders');
    }
};
