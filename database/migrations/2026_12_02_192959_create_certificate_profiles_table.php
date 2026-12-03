<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->string('job_title_es', 120);
            $table->string('job_title_en', 120);
            $table->text('description_es');
            $table->text('description_en');
            $table->string('photo_path');
            $table->string('photo_alt')->nullable();
            $table->string('badge_path');
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index('is_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_profiles');
    }
};
