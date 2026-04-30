<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index()
    {
        $overtimes = \App\Models\Overtime::with(['user', 'project', 'task'])
            ->latest()
            ->paginate(10);

        $users = \App\Models\User::all();
        $projects = \App\Models\Project::all();
        // Ideally fetch tasks via AJAX, but for now fetch all or handle in view logically
        $tasks = \App\Models\Task::all();

        return view('admin.overtime.index', compact('overtimes', 'users', 'projects', 'tasks'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'reason' => 'required|string',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string',
        ]);

        $data = [
            'user_id' => $request->user_id,
            'project_id' => $request->project_id,
            'task_id' => $request->task_id,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'reason' => $request->reason,
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
        ];

        // Calculate amount if status is approved
        if ($request->status === 'approved') {
            $settings = \App\Models\AttendanceSetting::first();

            if ($settings && $settings->overtime_rate_per_hour > 0) {
                $start = \Carbon\Carbon::parse($request->start_time);
                $end = \Carbon\Carbon::parse($request->end_time);

                // Handle midnight crossing
                if ($end->lt($start)) {
                    $end->addDay();
                }

                $durationMinutes = $start->diffInMinutes($end, false);

                // Check minimum duration
                $meetsMinDuration = true;
                if ($settings->overtime_min_duration) {
                    $minParts = explode(':', $settings->overtime_min_duration);
                    $minMinutes = ($minParts[0] * 60) + ($minParts[1] ?? 0);
                    $meetsMinDuration = $durationMinutes >= $minMinutes;
                }

                if ($meetsMinDuration) {
                    $duration = $durationMinutes / 60;
                    $amount = $duration * $settings->overtime_rate_per_hour;
                    $data['amount'] = $amount;
                } else {
                    $data['amount'] = 0;
                }
            }

            $data['approved_at'] = now();
        }

        \App\Models\Overtime::create($data);

        return back()->with('success', 'Data lembur berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'admin_notes' => 'nullable|string'
        ]);

        $overtime = \App\Models\Overtime::findOrFail($id);

        $updateData = [
            'status' => $request->status,
            'admin_notes' => $request->admin_notes
        ];

        // Calculate amount if status is approved
        if ($request->status === 'approved') {
            $settings = \App\Models\AttendanceSetting::first();

            if ($settings && $settings->overtime_rate_per_hour > 0) {
                $start = \Carbon\Carbon::parse($overtime->start_time);
                $end = \Carbon\Carbon::parse($overtime->end_time);

                // Handle midnight crossing
                if ($end->lt($start)) {
                    $end->addDay();
                }

                $durationMinutes = $start->diffInMinutes($end, false);

                // Check minimum duration
                $meetsMinDuration = true;
                if ($settings->overtime_min_duration) {
                    $minParts = explode(':', $settings->overtime_min_duration);
                    $minMinutes = ($minParts[0] * 60) + ($minParts[1] ?? 0);
                    $meetsMinDuration = $durationMinutes >= $minMinutes;
                }

                if ($meetsMinDuration) {
                    // Convert minutes to hours (decimal)
                    $duration = $durationMinutes / 60;
                    $amount = $duration * $settings->overtime_rate_per_hour;
                    $updateData['amount'] = $amount;
                } else {
                    $updateData['amount'] = 0;
                }
            }

            $updateData['approved_at'] = now();
        } else {
            // Reset amount and approved_at if not approved
            $updateData['amount'] = null;
            $updateData['approved_at'] = null;
        }

        $overtime->update($updateData);

        // Update related payroll if exists
        $this->updateRelatedPayroll($overtime);

        return back()->with('success', 'Status lembur berhasil diperbarui.' .
            ($request->status === 'approved' && isset($updateData['amount']) ?
                ' Nilai lembur: Rp ' . number_format($updateData['amount'], 0, ',', '.') : ''));
    }

    /**
     * Update payroll that includes this overtime period
     */
    private function updateRelatedPayroll($overtime)
    {
        // Find payroll that includes this overtime date
        $payroll = \App\Models\Payroll::where('user_id', $overtime->user_id)
            ->whereDate('period_start', '<=', $overtime->date)
            ->whereDate('period_end', '>=', $overtime->date)
            ->first();

        if (!$payroll) {
            return; // No payroll found for this period
        }

        // Recalculate total overtime for this payroll
        $settings = \App\Models\AttendanceSetting::first();
        $totalOvertime = 0;

        if ($settings && $settings->overtime_rate_per_hour > 0) {
            $overtimes = \App\Models\Overtime::where('user_id', $overtime->user_id)
                ->where('status', 'approved')
                ->whereBetween('date', [
                    \Carbon\Carbon::parse($payroll->period_start)->format('Y-m-d'),
                    \Carbon\Carbon::parse($payroll->period_end)->format('Y-m-d')
                ])
                ->get();

            foreach ($overtimes as $ot) {
                if ($ot->amount) {
                    $totalOvertime += $ot->amount;
                }
            }
        }

        // Update payroll
        $grossSalary = $payroll->basic_salary + $payroll->total_allowance + $totalOvertime;
        $netSalary = $grossSalary - $payroll->total_deduction;

        $payroll->update([
            'total_overtime' => $totalOvertime,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary
        ]);
    }

    public function destroy($id)
    {
        $overtime = \App\Models\Overtime::findOrFail($id);
        $overtime->delete();

        return back()->with('success', 'Data lembur berhasil dihapus.');
    }
}
