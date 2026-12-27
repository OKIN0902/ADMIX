<?php

namespace App\Http\Controllers;

use App\Services\CaseBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherCaseController extends Controller
{
    private function authorizeTeacher(Request $r): void
    {
        abort_unless($r->user()->role === 'teacher', 403, 'Akses khusus guru.');
    }

    public function index(Request $r)
    {
        $this->authorizeTeacher($r);

        return response()->json(['cases' => CaseBank::all()]);
    }

    public function save(Request $r, string $code)
    {
        $this->authorizeTeacher($r);
        abort_unless(preg_match('/^[A-Z0-9-]{1,32}$/D', $code) && $code !== 'LEGACY', 422);
        $rules = ['active' => 'required|boolean', 'age' => 'required|integer|min:18|max:100', 'evidence' => 'present|array|max:10', 'evidence.*.title' => 'required|string|max:200', 'evidence.*.path' => ['required', 'string', 'max:250', 'regex:/^res:\/\/art\/case_evidence\/[A-Za-z0-9_\/-]+\.(png|webp|jpg)$/D']];
        foreach (['category', 'title', 'customer_name', 'organization', 'phone_number', 'order_code', 'reference_label', 'product', 'order_date', 'delivery_estimate', 'simulation_date', 'complaint', 'shipping_status', 'cause', 'expectation', 'tone', 'follow_up', 'initial_message'] as $field) {
            $rules[$field] = 'required|string|max:2000';
        }
        $rules['phone_number'] = 'present|nullable|string|max:100';
        $data = $r->validate($rules);
        $data['phone_number'] = $data['phone_number'] ?? '';
        $base = collect(CaseBank::all())->firstWhere('case_code', $code);
        if ($base) {
            $data = array_replace($base, $data);
        }
        $active = $data['active'];
        unset($data['active']);
        $data['case_code'] = $code;
        DB::transaction(function () use ($code, $data, $active) {
            // Serialize teacher changes, including the last-active-case check.
            DB::table('users')->where('role', 'teacher')->orderBy('id')->lockForUpdate()->get();
            DB::table('case_overrides')->upsert([['case_code' => $code, 'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'active' => $active, 'created_at' => now(), 'updated_at' => now()]], ['case_code'], ['payload', 'active', 'updated_at']);
            abort_if(count(CaseBank::active()) === 0, 422, 'Minimal satu kasus harus aktif.');
        });

        return response()->json(['message' => 'Studi kasus tersimpan.']);
    }
}
