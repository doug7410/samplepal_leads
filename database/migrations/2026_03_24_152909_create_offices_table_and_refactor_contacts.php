<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create offices table
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('territory_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city_or_region')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('country')->nullable();
            $table->string('email')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Add office_id to contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('office_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Drop territory_id from contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['territory_id']);
            $table->dropColumn('territory_id');
        });

        // Remove location fields from territories
        Schema::table('territories', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'address_line_1',
                'address_line_2',
                'city_or_region',
                'state',
                'zip_code',
                'country',
                'email',
                'contact_name',
                'contact_phone',
                'contact_email',
            ]);
        });
    }

    public function down(): void
    {
        // Add location fields back to territories
        Schema::table('territories', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city_or_region')->nullable();
            $table->string('state')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('country')->nullable();
            $table->string('email')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
        });

        // Add territory_id back to contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('territory_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Drop office_id from contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['office_id']);
            $table->dropColumn('office_id');
        });

        Schema::dropIfExists('offices');
    }
};
