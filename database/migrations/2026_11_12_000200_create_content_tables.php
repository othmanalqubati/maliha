<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الصفحات والسياسات القابلة للتحرير من لوحة التحكم
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('type', 20)->default('page'); // page | policy
            $table->json('title');
            $table->json('body')->nullable();
            $table->boolean('is_published')->default(true);
            // نص أولي يحتاج مراجعة (يظهر في «جاهزية الإطلاق») — ليس نصًا قانونيًا معتمدًا
            $table->boolean('needs_review')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->json('question');
            $table->json('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('pages');
    }
};
