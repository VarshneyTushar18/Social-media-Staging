<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $keys = [
            'privacy_policy_content',
            'terms_of_use_content',
            'delete_data_content',
        ];

        foreach ($keys as $name) {
            $row = DB::table('options')->where('name', $name)->first();

            if ($row === null || ! is_string($row->value) || $row->value === '') {
                continue;
            }

            $value = str_replace(
                'https://social.tech2globe.tech/portal/dashboard',
                'https://digierp.tech2globe.tech/portal/dashboard',
                $row->value,
            );

            $value = preg_replace(
                '#<strong>Website:</strong> <a href="https://digierp\.tech2globe\.tech/portal/dashboard">https://digierp\.tech2globe\.tech/portal/dashboard</a>#',
                '<strong>Website:</strong> <a href="https://digierp.tech2globe.tech/">https://digierp.tech2globe.tech/</a>',
                $value,
            ) ?? $value;

            if ($value !== $row->value) {
                DB::table('options')->where('name', $name)->update([
                    'value' => $value,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally not reverting host changes to avoid overwriting admin edits.
    }
};