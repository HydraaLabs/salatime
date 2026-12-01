<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Remove the "Haram Codes" feature: its table, its permissions and its description setting.
     */
    public function up(): void
    {
        // permission_role rows are removed by the cascading foreign key.
        DB::table('permissions')->where('group_name', 'haram_code')->delete();

        DB::table('settings')->where('name', 'haram_description')->delete();

        Schema::dropIfExists('haram_codes');
    }

    /**
     * Recreate the empty table only. The content and permissions are not restored.
     */
    public function down(): void
    {
        if (!Schema::hasTable('haram_codes')) {
            Schema::create('haram_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code')->nullable();
                $table->string('name')->nullable();
                $table->text('description')->nullable();
                $table->text('status_info')->nullable();
                $table->timestamps();
            });
        }
    }
};
