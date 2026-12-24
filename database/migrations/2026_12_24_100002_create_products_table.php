<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('unit_id')->constrained();
            $table->string('name', 180);
            $table->text('description');
            $table->decimal('price', 14, 2)->nullable();
            $table->decimal('discount_price', 14, 2)->nullable();
            $table->date('discount_ends_at')->nullable();
            $table->decimal('available_quantity', 14, 3)->nullable();
            $table->decimal('min_order_quantity', 14, 3)->nullable();
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['supplier_profile_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index('discount_ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
