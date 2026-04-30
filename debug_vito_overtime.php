<?php

use App\Models\User;
use App\Models\Overtime;
use App\Models\AttendanceSetting;
use Carbon\Carbon;

echo "Debugging Overtime for 'Vito'...\n";

// 1. Find User
$user = User::where('name', 'like', '%Vito%')->first();
if (!$user) {
    echo "User 'Vito' not found.\n";
    exit;
}
echo "User Found: " . $user->name . " (ID: " . $user->id . ")\n";

// 2. Check Settings
$settings = AttendanceSetting::first();
echo "Settings:\n";
echo "- Min Duration: " . ($settings->overtime_min_duration ?? 'None') . "\n";
echo "- Rate: " . $settings->overtime_rate_per_hour . "\n";

// 3. Check Overtime Records
$overtimes = Overtime::where('user_id', $user->id)->get();
echo "Found " . $overtimes->count() . " overtime records for user.\n";

foreach ($overtimes as $ot) {
    echo "\n------------------------------------------------\n";
    echo "OT ID: " . $ot->id . "\n";
    echo "Date: " . $ot->date . "\n";
    echo "Status: '" . $ot->status . "'\n";
    echo "Start: " . $ot->start_time . "\n";
    echo "End: " . $ot->end_time . "\n";

    if (strtolower($ot->status) !== 'approved') {
        echo "SKIPPED: Status is not approved.\n";
        continue;
    }

    $start = Carbon::parse($ot->start_time);
    $end = Carbon::parse($ot->end_time);

    // Initial check
    if ($end->lt($start)) {
        echo "Crossing Midnight detected. Adding 1 day to end.\n";
        $end->addDay();
    }

    $durationMinutes = $start->diffInMinutes($end, false);
    echo "Duration (Minutes): " . $durationMinutes . "\n";

    // Min Duration Check
    if ($settings->overtime_min_duration) {
        $minParts = explode(':', $settings->overtime_min_duration);
        $minMinutes = ($minParts[0] * 60) + ($minParts[1] ?? 0);
        echo "Min Duration Required: " . $minMinutes . " mins\n";

        if ($durationMinutes < $minMinutes) {
            echo "SKIPPED: Duration < Min Duration.\n";
            continue;
        }
    }

    echo "VALID FOR PAYROLL (if date is within payroll period).\n";
}
