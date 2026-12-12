<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Modules\AppSEO\Support\SeoPlanLimits;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('plans')) {
            return;
        }

        DB::table('plans')
            ->select(['id', 'slug', 'permissions'])
            ->orderBy('id')
            ->chunkById(50, function ($plans): void {
                foreach ($plans as $plan) {
                    $permissions = json_decode((string) ($plan->permissions ?? '{}'), true);
                    if (! is_array($permissions)) {
                        $permissions = [];
                    }

                    $defaults = SeoPlanLimits::defaultsForPlanSlug((string) ($plan->slug ?? ''));

                    $changed = false;
                    foreach ($defaults as $key => $value) {
                        if (! array_key_exists($key, $permissions)) {
                            $permissions[$key] = $value;
                            $changed = true;
                        }
                    }

                    if ($changed) {
                        DB::table('plans')
                            ->where('id', $plan->id)
                            ->update([
                                'permissions' => json_encode($permissions),
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Non-destructive backfill; leave merged permissions in place.
    }
};