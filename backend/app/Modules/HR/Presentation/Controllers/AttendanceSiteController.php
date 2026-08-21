<?php

namespace App\Modules\HR\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HR\Infrastructure\Models\AttendanceSiteModel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AttendanceSiteController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(AttendanceSiteModel::where('company_id', $request->attributes->get('tenantUser')->company_id)->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $site = AttendanceSiteModel::create([
            'id' => (string) Str::uuid(), 'company_id' => $request->attributes->get('tenantUser')->company_id,
            'name' => $data['name'], 'token' => Str::random(32), 'is_active' => true,
        ]);
        return response()->json(['site' => $site, 'attendance_url' => url('/attendance/scan?site=' . $site->token)], 201);
    }
}
