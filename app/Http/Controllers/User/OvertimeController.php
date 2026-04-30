<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isManager = $user->canAccessMenu('Lembur');

        $query = \App\Models\Overtime::query();

        if ($isManager) {
            $query->with(['user', 'project', 'task']);
        } else {
            $query->where('user_id', $user->id)->with(['project', 'task']);
        }

        $overtimes = $query->latest()->paginate(10);

        // For the submission form
        $projects = \App\Models\Project::all(); // Managers can see all projects
        $tasks = \App\Models\Task::all(); // Simplification
        $users = $isManager ? \App\Models\User::all() : null;

        return view('user.overtime.index', compact('overtimes', 'projects', 'tasks', 'isManager', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'reason' => 'required|string',
        ]);

        $user = auth()->user();
        $targetUserId = ($user->canAccessMenu('Lembur') && $request->user_id) ? $request->user_id : $user->id;

        \App\Models\Overtime::create([
            'user_id' => $targetUserId,
            'project_id' => $request->project_id,
            'task_id' => $request->task_id,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan lembur berhasil dibuat!');
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user->canAccessMenu('Lembur')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'admin_notes' => 'nullable|string'
        ]);

        $overtime = \App\Models\Overtime::findOrFail($id);

        $updateData = [
            'status' => $request->status,
            'admin_notes' => $request->admin_notes
        ];

        // Calculate amount if status is approved (Logic synced from Admin\OvertimeController)
        if ($request->status === 'approved') {
            $settings = \App\Models\AttendanceSetting::first();

            if ($settings && $settings->overtime_rate_per_hour > 0) {
                $start = \Carbon\Carbon::parse($overtime->start_time);
                $end = \Carbon\Carbon::parse($overtime->end_time);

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
                    $updateData['amount'] = $amount;
                } else {
                    $updateData['amount'] = 0;
                }
            }

            $updateData['approved_at'] = now();
        } else {
            $updateData['amount'] = null;
            $updateData['approved_at'] = null;
        }

        $overtime->update($updateData);

        // Update related payroll if exists
        $this->updateRelatedPayroll($overtime);

        return back()->with('success', 'Status lembur berhasil diperbarui.');
    }

    private function updateRelatedPayroll($overtime)
    {
        $payroll = \App\Models\Payroll::where('user_id', $overtime->user_id)
            ->whereDate('period_start', '<=', $overtime->date)
            ->whereDate('period_end', '>=', $overtime->date)
            ->first();

        if (!$payroll) {
            return;
        }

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
        $user = auth()->user();
        $query = \App\Models\Overtime::where('status', 'pending');

        if (!$user->canAccessMenu('Lembur')) {
            $query->where('user_id', $user->id);
        }

        $overtime = $query->findOrFail($id);
        $overtime->delete();

        return back()->with('success', 'Pengajuan lembur berhasil dihapus.');
    }
}
