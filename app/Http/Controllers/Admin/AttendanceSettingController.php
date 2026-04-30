<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AttendanceSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user->hasRole('admin') || $user->canAccessMenu('Attendance Setting')) {
                return $next($request);
            }
            abort(403, 'Unauthorized access.');
        });
    }

    public function index()
    {
        $setting = \App\Models\AttendanceSetting::first();
        if (!$setting) {
            $setting = \App\Models\AttendanceSetting::create([
                'latitude' => '-6.200000',
                'longitude' => '106.816666',
                'radius' => 100,
                'late_start_time' => '08:00:00',
                'penalty_per_hour' => 0,
                'penalty_cutoff_type' => 'time',
                'penalty_cutoff_value' => '09:00:00'
            ]);
        }
        return view('admin.attendance-setting.index', compact('setting'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'radius' => 'required|integer',
            'late_start_time' => 'required',
            'penalty_per_hour' => 'required|numeric',
            'penalty_cutoff_value' => 'required',
            'overtime_rate_per_hour' => 'nullable|numeric',
            'overtime_min_duration' => 'nullable'
        ]);

        $setting = \App\Models\AttendanceSetting::first();
        $setting->update($request->all());

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
