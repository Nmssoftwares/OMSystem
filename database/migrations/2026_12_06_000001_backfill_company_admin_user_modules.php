<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->join('assign_modules', 'users.company_id', '=', 'assign_modules.company_id')
            ->join('modules', 'assign_modules.module_id', '=', 'modules.id')
            ->where('users.role', 2)
            ->where('modules.status', 1)
            ->select('users.company_id', 'users.id as user_id', 'assign_modules.module_id')
            ->orderBy('users.id')
            ->orderBy('assign_modules.module_id')
            ->chunk(500, function ($assignments): void {
                $now = now();
                $rows = $assignments->map(fn ($assignment) => [
                    'company_id' => $assignment->company_id,
                    'user_id' => $assignment->user_id,
                    'module_id' => $assignment->module_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('user_modules')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        // These assignments are now user-managed; rolling back the migration
        // must not remove permissions that may have been edited since backfill.
    }
};
