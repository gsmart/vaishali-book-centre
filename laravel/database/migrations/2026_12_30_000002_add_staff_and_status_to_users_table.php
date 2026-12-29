<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->json('permissions')->nullable()->after('role');               // staff only, see App\Enums\Permission
            $table->string('status', 12)->default('active')->after('permissions'); // see App\Enums\AccountStatus
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable();
        });

        // Links made by the team last longer than "forgot password" links, so they have their own table.
        Schema::create('invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // "Box manager" is now staff with these two areas ticked.
        DB::table('users')->where('role', 'box_manager')
            ->update(['role' => 'staff', 'permissions' => json_encode(['boxes', 'enquiries'])]);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'staff')->update(['role' => 'box_manager']);

        Schema::dropIfExists('invitation_tokens');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['phone', 'permissions', 'status', 'last_login_at']);
        });
    }
};
