<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class CaseBank {
 public static function all(): array {
  $bank = collect(config('simulation_cases', []))->keyBy('case_code')->map(fn($v) => $v + ['active'=>true]);
  foreach(DB::table('case_overrides')->get() as $row) {
   $bank->put($row->case_code, array_merge(json_decode($row->payload,true,512,JSON_THROW_ON_ERROR), ['case_code'=>$row->case_code,'active'=>(bool)$row->active]));
  }
  return $bank->values()->all();
 }
 public static function active(): array {
  return array_values(array_filter(self::all(), fn($v)=>$v['active']));
 }
}
