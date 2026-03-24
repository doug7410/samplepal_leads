<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('champion_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_champion');
            $table->string('source');
            $table->text('reasoning')->nullable();
            $table->timestamps();

            $table->index('contact_id');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('is_champion')->default(false)->after('categorization_approved');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('is_champion');
        });

        Schema::dropIfExists('champion_assessments');
    }
};
