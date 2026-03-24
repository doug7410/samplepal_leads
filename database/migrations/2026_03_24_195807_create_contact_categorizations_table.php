<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_categorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('source');
            $table->string('old_category')->nullable();
            $table->string('new_category')->nullable();
            $table->text('reasoning')->nullable();
            $table->timestamps();

            $table->index('contact_id');
            $table->index('source');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('categorization_approved')->default(false)->after('job_title_category');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('categorization_approved');
        });

        Schema::dropIfExists('contact_categorizations');
    }
};
