<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_slug_redirects', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('certificate_profile_id')
                ->constrained('certificate_profiles')
                ->cascadeOnDelete();

            $table->string('slug', 150)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_slug_redirects');
    }
};
