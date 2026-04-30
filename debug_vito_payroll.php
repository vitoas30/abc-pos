<?php
use App\Models\Payroll;
use App\Models\User;

echo "Checking Payroll Records for 'Vito' (ID: 6)...\n";
$payrolls = Payroll::where('user_id', 6)->get();

if ($payrolls->count() === 0) {
    echo "No payroll records found for User 6.\n";
    exit;
}

foreach ($payrolls as $payroll) {
    echo "\nMonth: " . $payroll->month . "\n";
    echo "Period Start: " . $payroll->period_start . "\n";
    echo "Period End: " . $payroll->period_end . "\n";
    echo "Total Overtime Amount: " . $payroll->total_overtime . "\n";
    echo "Details:\n";
    foreach ($payroll->details as $detail) {
        if ($detail->type === 'earning' && strpos(strtolower($detail->name), 'overtime') !== false) {
            echo "- " . $detail->name . ": " . $detail->amount . "\n";
        }
    }
}
