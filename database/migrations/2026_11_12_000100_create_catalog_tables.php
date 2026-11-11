<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الكتالوج: الأقسام، الموديلات، الخامات، الألوان، المقاسات، المنتجات ومتغيراتها وصورها.
 * الحقول النصية المترجمة من نوع JSON: {"ar": "...", "en": "..."}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // الموديل = عائلة تصميم (مثل: توت، كروس، كلتش). أساس «صمّمي شنطتك» لاحقًا.
        Schema::create('product_models', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->char('hex', 7);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_model_id')->nullable()->constrained()->nullOnDelete();
            $table->json('name');
            $table->string('slug', 160)->unique();
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->json('dimensions')->nullable();
            $table->json('care')->nullable();
            $table->decimal('base_price', 12, 2);
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_sample')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();

            // حقول مشتقة تُحدَّث عند الحفظ لتسريع البحث والفلترة والترتيب
            $table->text('search_text')->nullable();
            $table->decimal('min_price', 12, 2)->default(0)->index();
            $table->decimal('max_price', 12, 2)->default(0);

            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 64)->unique();
            $table->foreignId('color_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->nullable()->constrained()->restrictOnDelete();

            // السعر = سعر المنتج الأساسي + الفرق (قد يكون سالبًا، ولا ينزل السعر عن صفر)
            $table->decimal('price_delta', 12, 2)->default(0);

            // المخزون: المتاح = stock - reserved. لا يُعدَّل إلا عبر InventoryService.
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->unsignedInteger('low_stock_threshold')->nullable();

            $table->string('sale_mode', 20)->default('ready'); // ready | made_to_order | unavailable
            $table->unsignedSmallInteger('prep_days_min')->default(0);
            $table->unsignedSmallInteger('prep_days_max')->default(0);
            $table->boolean('is_customizable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'color_id', 'size_id', 'material_id'], 'variant_options_unique');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // الصورة مرتبطة باللون (لا بالمتغير) لأن المقاسات من نفس اللون تشترك في الصور
            $table->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path_large');
            $table->string('path_medium');
            $table->string('path_thumb');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->json('alt')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->index();
            $table->integer('stock_change')->default(0);
            $table->integer('reserved_change')->default(0);
            $table->unsignedInteger('stock_after');
            $table->unsignedInteger('reserved_after');
            $table->string('reason', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('sizes');
        Schema::dropIfExists('colors');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('product_models');
        Schema::dropIfExists('categories');
    }
};
