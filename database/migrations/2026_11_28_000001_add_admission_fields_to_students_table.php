<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->string('admission_code', 32)->nullable()->unique()->after('section_id');
            $table->string('admission_status', 20)->default('active')->after('admission_code');
            $table->boolean('is_late_admission')->default(false)->after('admission_status');
            $table->timestamp('activated_at')->nullable()->after('is_late_admission');
            $table->timestamp('code_expires_at')->nullable()->after('activated_at');
            $table->foreignId('registered_by')->nullable()->after('code_expires_at')->constrained('users')->nullOnDelete();
        });

        // Backfill activated_at for any pre-existing active student accounts
        DB::table('students')
            ->whereNotNull('user_id')
            ->whereNull('activated_at')
            ->update([
                'admission_status' => 'active',
                'activated_at' => DB::raw('created_at'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['registered_by']);
            $table->dropUnique(['admission_code']);
            $table->dropColumn([
                'admission_code',
                'admission_status',
                'is_late_admission',
                'activated_at',
                'code_expires_at',
                'registered_by',
            ]);

            $table->dropForeign(['user_id']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
