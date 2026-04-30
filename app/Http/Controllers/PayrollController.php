<?php

namespace App\Http\Controllers;

use App\Models\Allowance;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Overtime;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\User;
use App\Models\UserAllowance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user->hasRole('admin') || $user->canAccessMenu('Payroll')) {
                return $next($request);
            }
            abort(403, 'Unauthorized access.');
        });
    }

    public function index(Request $request)
    {
        $query = Payroll::with('user');

        if ($request->has('month')) {
            $query->where('month', $request->month);
        } else {
            // Default show current month
            $query->where('month', Carbon::now()->format('Y-m'));
        }

        $payrolls = $query->latest()->paginate(10);
        $month = $request->month ?? Carbon::now()->format('Y-m');

        return view('admin.payroll.index', compact('payrolls', 'month'));
    }

    public function create()
    {
        return view('admin.payroll.create');
    }

    public function store(Request $request)
    {
        $result = $this->processPayrollGeneration($request);

        if ($result['success']) {
            return redirect()->route('admin.payroll.index', ['month' => $result['month']])->with('success', "Generate success! {$result['count']} payrolls created.");
        } else {
            return back()->with('error', 'Error generating payroll: ' . $result['error']);
        }
    }

    protected function processPayrollGeneration(Request $request)
    {
        $request->validate([
            'month' => 'required|date_format:Y-m',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $month = $request->month;
        $startDate = Carbon::parse($request->period_start);
        $endDate = Carbon::parse($request->period_end);

        // Enforce period to stay within the selected calendar month
        $monthDate = Carbon::parse($month . '-01');
        $monthStart = $monthDate->copy()->startOfMonth();
        $monthEnd = $monthDate->copy()->endOfMonth();

        if ($startDate->lt($monthStart)) {
            $startDate = $monthStart;
        }
        if ($endDate->gt($monthEnd)) {
            $endDate = $monthEnd;
        }

        // Settings for calculation
        $settings = AttendanceSetting::first();
        if (!$settings) {
            return ['success' => false, 'error' => 'Please configure Attendance Settings first.'];
        }

        DB::beginTransaction();
        try {
            // Get all active users
            $users = User::all();

            $count = 0;

            foreach ($users as $user) {
                // Check if payroll already exists for this month
                $existingPayroll = Payroll::where('user_id', $user->id)->where('month', $month)->first();
                if ($existingPayroll) {
                    // Delete existing to allow regeneration (re-calculation)
                    PayrollDetail::where('payroll_id', $existingPayroll->id)->delete();
                    $existingPayroll->delete();
                }

                // 1. Basic Salary
                $basicSalary = $user->salary ?? 0;

                // 2. Allowances
                $totalAllowance = 0;
                $userAllowances = UserAllowance::where('user_id', $user->id)->with('allowance')->get();
                $allowanceDetails = [];

                foreach ($userAllowances as $ua) {
                    $amount = $ua->custom_amount ?? $ua->allowance->amount ?? 0;
                    $totalAllowance += $amount;
                    $allowanceDetails[] = [
                        'type' => 'allowance',
                        'name' => $ua->allowance->name,
                        'amount' => $amount
                    ];
                }

                // BPJS Deductions (1% Kesehatan, 2% Ketenagakerjaan) based on allowances presence
                $bpjsKesehatanDed = 0;
                $bpjsKetenagakerjaanDed = 0;
                foreach ($userAllowances as $ua) {
                    $name = strtolower($ua->allowance->name);
                    if (str_contains($name, 'bpjs kesehatan') || str_contains($name, 'kesehatan')) {
                        $bpjsKesehatanDed = $basicSalary * 0.01;
                    }
                    if (str_contains($name, 'bpjs ketenagakerjaan') || str_contains($name, 'ketenagakerjaan')) {
                        $bpjsKetenagakerjaanDed = $basicSalary * 0.02;
                    }
                }

                // 3. Overtime
                $totalOvertime = 0;
                $overtimeHours = 0;
                if ($settings->overtime_rate_per_hour > 0) {
                    $overtimes = Overtime::where('user_id', $user->id)
                        ->where('status', 'approved') // Only approved overtimes
                        ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                        ->get();

                    foreach ($overtimes as $ot) {
                        $start = Carbon::parse($ot->start_time);
                        $end = Carbon::parse($ot->end_time);

                        // Handle midnight crossing
                        if ($end->lt($start)) {
                            $end->addDay();
                        }

                        $durationMinutes = $start->diffInMinutes($end, false);

                        // Only count if meets min duration
                        if ($settings->overtime_min_duration) {
                            $minParts = explode(':', $settings->overtime_min_duration);
                            $minMinutes = ($minParts[0] * 60) + ($minParts[1] ?? 0);
                            if ($durationMinutes < $minMinutes) {
                                continue;
                            }
                        }

                        // Convert minutes to hours (decimal)
                        $duration = $durationMinutes / 60;
                        $amount = $duration * $settings->overtime_rate_per_hour;
                        $totalOvertime += $amount;
                        $overtimeHours += $duration;
                    }
                }

                // 4. Deductions (Late)
                $lateTimes = 0;
                $lateAmount = 0;
                if ($settings->penalty_per_hour > 0) {
                    $attendances = Attendance::where('user_id', $user->id)
                        ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                        ->get();

                    foreach ($attendances as $attendance) {
                        if (
                            $attendance->status == 'late' ||
                            ($attendance->check_in && $attendance->check_in > $settings->late_start_time)
                        ) {

                            $lateTimes++;
                            // Calculate late duration if check_in exists
                            if ($attendance->check_in) {
                                $checkIn = Carbon::parse($attendance->check_in);
                                $lateThreshold = Carbon::parse($settings->late_start_time);
                                $diffHours = $checkIn->diffInHours($lateThreshold);
                                if ($diffHours < 1)
                                    $diffHours = 1;

                                $hoursLate = ceil($settings->penalty_per_hour > 0 ? $diffHours : 1);
                                $lateAmount += $hoursLate * $settings->penalty_per_hour;
                            } else {
                                $lateAmount += $settings->penalty_per_hour;
                            }
                        }
                    }
                }

                $totalDeduction = $lateAmount + $bpjsKesehatanDed + $bpjsKetenagakerjaanDed;

                // 5. Net Salary
                $grossSalary = $basicSalary + $totalAllowance + $totalOvertime;
                $netSalary = $grossSalary - $totalDeduction;

                // Create Payroll Record
                $payroll = Payroll::create([
                    'user_id' => $user->id,
                    'month' => $month,
                    'period_start' => $startDate,
                    'period_end' => $endDate,
                    'basic_salary' => $basicSalary,
                    'total_allowance' => $totalAllowance,
                    'total_overtime' => $totalOvertime,
                    'late_times' => $lateTimes,
                    'late_amount' => $lateAmount,
                    'gross_salary' => $grossSalary,
                    'total_deduction' => $totalDeduction,
                    'net_salary' => $netSalary,
                    'status' => 'draft'
                ]);

                // Create Details
                // Allowances
                foreach ($allowanceDetails as $detail) {
                    PayrollDetail::create([
                        'payroll_id' => $payroll->id,
                        'type' => 'allowance',
                        'name' => $detail['name'],
                        'amount' => $detail['amount']
                    ]);
                }

                // Overtime
                if ($totalOvertime > 0) {
                    PayrollDetail::create([
                        'payroll_id' => $payroll->id,
                        'type' => 'earning',
                        'name' => "Overtime ({$overtimeHours} hours)",
                        'amount' => $totalOvertime
                    ]);
                }

                // Late Deduction
                if ($lateAmount > 0) {
                    PayrollDetail::create([
                        'payroll_id' => $payroll->id,
                        'type' => 'deduction',
                        'name' => "Late Penalty ({$lateTimes} times)",
                        'amount' => $lateAmount
                    ]);
                }

                // BPJS Deductions
                if ($bpjsKesehatanDed > 0) {
                    PayrollDetail::create([
                        'payroll_id' => $payroll->id,
                        'type' => 'deduction',
                        'name' => "BPJS Kesehatan Staf 1%",
                        'amount' => $bpjsKesehatanDed
                    ]);
                }
                if ($bpjsKetenagakerjaanDed > 0) {
                    PayrollDetail::create([
                        'payroll_id' => $payroll->id,
                        'type' => 'deduction',
                        'name' => "BPJS Ketenagakerjaan Staf 2%",
                        'amount' => $bpjsKetenagakerjaanDed
                    ]);
                }

                $count++;
            }

            DB::commit();

            return ['success' => true, 'count' => $count, 'month' => $month];

        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function show(Payroll $payroll)
    {
        $payroll->load(['user.position', 'details']);
        return view('admin.payroll.show', compact('payroll'));
    }

    public function destroy(Payroll $payroll)
    {
        $payroll->delete();
        return back()->with('success', 'Payroll record deleted.');
    }

    public function sendEmail(Payroll $payroll)
    {
        try {
            $payroll->load(['user.position', 'details']);

            // Check if user has email
            if (!$payroll->user->email) {
                return back()->with('error', 'Karyawan tidak memiliki email.');
            }

            // Send email
            \Mail::to($payroll->user->email)->send(new \App\Mail\PayslipMail($payroll));

            return back()->with('success', 'Slip gaji berhasil dikirim ke ' . $payroll->user->email);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengirim email: ' . $e->getMessage());
        }
    }

    public function destroyMonth(Request $request)
    {
        $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        $month = $request->month;

        DB::beginTransaction();

        try {
            $payrolls = Payroll::where('month', $month)->get();

            if ($payrolls->count() > 0) {
                foreach ($payrolls as $payroll) {
                    PayrollDetail::where('payroll_id', $payroll->id)->delete();
                    $payroll->delete();
                }
                DB::commit();
                return back()->with('success', "All payroll records for {$month} have been deleted.");
            } else {
                return back()->with('error', 'No payroll found for this month.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error deleting payroll: ' . $e->getMessage());
        }
    }
}
