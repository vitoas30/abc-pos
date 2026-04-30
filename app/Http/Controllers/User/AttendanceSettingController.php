<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Admin\AttendanceSettingController as BaseController;
use Illuminate\Http\Request;

class AttendanceSettingController extends BaseController
{
    public function __construct()
    {
        // Override parent middleware with permission check for 'Attendance Setting' menu
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user->canAccessMenu('Attendance Setting')) {
                return $next($request);
            }
            abort(403, 'Unauthorized access.');
        });
    }

    public function index()
    {
        // Copy of parent logic but returning user view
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
        // Return view from user folder
        return view('user.attendance-setting.index', compact('setting'));
    }

    // Use update method from parent, but redirected back() will work fine as it goes to previous page
    // However, the form action in the view needs to point to THIS controller's update route.
    public function update(Request $request)
    {
        $response = parent::update($request);
        return $response;
    }
}
