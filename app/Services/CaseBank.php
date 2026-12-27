<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CaseBank
{
    public static function all(): array
    {
        $bank = collect(config('simulation_cases', []))->keyBy('case_code')->map(fn ($v) => $v + ['active' => true]);
        foreach (DB::table('case_overrides')->get() as $row) {
            $payload = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
            $base = $bank->get($row->case_code);
            if ($base === null && str_starts_with((string) config('simulation_cases.0.catalog_version', ''), 'excel-30-')) {
                continue;
            }
            if (isset($base['catalog_version']) && ($payload['catalog_version'] ?? null) !== $base['catalog_version']) {
                continue;
            }
            $bank->put($row->case_code, array_merge($payload, ['case_code' => $row->case_code, 'active' => (bool) $row->active]));
        }

        return $bank->values()->all();
    }

    public static function active(): array
    {
        return array_values(array_filter(self::all(), fn ($v) => $v['active']));
    }
}
