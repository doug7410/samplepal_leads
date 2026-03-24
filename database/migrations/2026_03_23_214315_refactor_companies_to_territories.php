<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Back up existing tables
        DB::statement('CREATE TABLE companies_backup AS SELECT * FROM companies');
        DB::statement('CREATE TABLE contacts_backup AS SELECT * FROM contacts');
        DB::statement('CREATE TABLE campaign_companies_backup AS SELECT * FROM campaign_companies');
        DB::statement('CREATE TABLE campaign_contacts_backup AS SELECT * FROM campaign_contacts');

        // 2. Clear pivot tables
        DB::table('campaign_companies')->truncate();
        DB::table('campaign_contacts')->truncate();

        // 3. Clear contacts
        DB::table('contacts')->delete();

        // 4. Drop all FKs referencing companies before rename
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
        });
        Schema::table('campaign_companies', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['parent_company_id']);
            $table->dropColumn('parent_company_id');
        });

        // 5. Clear companies data (starting fresh)
        DB::table('companies')->delete();

        // 6. Rename companies → territories
        Schema::rename('companies', 'territories');
        Schema::table('territories', function (Blueprint $table) {
            $table->renameColumn('company_name', 'name');
            $table->renameColumn('company_phone', 'phone');
        });

        // 7. Create new companies table
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // 8. Add company_id FK to territories
        Schema::table('territories', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // 9. Update contacts: rename company_id → territory_id, add new FK
        Schema::table('contacts', function (Blueprint $table) {
            $table->renameColumn('company_id', 'territory_id');
        });
        Schema::table('contacts', function (Blueprint $table) {
            $table->foreign('territory_id')->references('id')->on('territories')->cascadeOnDelete();
        });

        // 10. Rename campaign_companies → campaign_territories
        Schema::table('campaign_companies', function (Blueprint $table) {
            $table->renameColumn('company_id', 'territory_id');
        });
        Schema::rename('campaign_companies', 'campaign_territories');
        Schema::table('campaign_territories', function (Blueprint $table) {
            $table->foreign('territory_id')->references('id')->on('territories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Reverse: rename back, restore FKs
        Schema::table('campaign_territories', function (Blueprint $table) {
            $table->dropForeign(['territory_id']);
            $table->renameColumn('territory_id', 'company_id');
        });
        Schema::rename('campaign_territories', 'campaign_companies');

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['territory_id']);
            $table->renameColumn('territory_id', 'company_id');
        });

        Schema::table('territories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->renameColumn('name', 'company_name');
            $table->renameColumn('phone', 'company_phone');
        });

        Schema::dropIfExists('companies');
        Schema::rename('territories', 'companies');

        Schema::table('contacts', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });
        Schema::table('campaign_companies', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });

        // Restore data from backups
        DB::statement('INSERT INTO companies SELECT * FROM companies_backup');
        DB::statement('INSERT INTO contacts SELECT * FROM contacts_backup');
        DB::statement('INSERT INTO campaign_companies SELECT * FROM campaign_companies_backup');
        DB::statement('INSERT INTO campaign_contacts SELECT * FROM campaign_contacts_backup');

        Schema::dropIfExists('companies_backup');
        Schema::dropIfExists('contacts_backup');
        Schema::dropIfExists('campaign_companies_backup');
        Schema::dropIfExists('campaign_contacts_backup');
    }
};
