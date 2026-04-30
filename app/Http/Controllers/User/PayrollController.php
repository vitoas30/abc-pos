<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\PayrollController as BaseController;
use Illuminate\Http\Request;
use App\Models\Payroll;
use Carbon\Carbon;

class PayrollController extends BaseController
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user->canAccessMenu('Payroll')) {
                return $next($request);
            }
            abort(403, 'Unauthorized access.');
        });
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $month = $request->month ?? Carbon::now()->format('Y-m');
        $hasManageAccess = $this->checkManageAccess($user);

        // Fetch my own payrolls for the selected month
        $myPayrolls = Payroll::with('user')
            ->where('user_id', $user->id)
            ->where('month', $month)
            ->latest()
            ->get();

        $allPayrolls = null;
        if ($hasManageAccess) {
            $allPayrolls = Payroll::with('user')
                ->where('month', $month)
                ->latest()
                ->paginate(10);
        }

        $activeTab = ($request->has('page') || $request->get('tab') === 'all') ? 'all' : 'my';

        return view('user.payroll.index', compact('myPayrolls', 'allPayrolls', 'month', 'hasManageAccess', 'activeTab'));
    }

    public function create()
    {
        return view('user.payroll.create');
    }

    public function show(Payroll $payroll)
    {
        $user = auth()->user();
        $hasManageAccess = $this->checkManageAccess($user);

        if (!$hasManageAccess && $payroll->user_id !== $user->id) {
            abort(403, 'Unauthorized access to this payslip.');
        }

        $payroll->load(['user.position', 'details']);
        return view('user.payroll.show', compact('payroll', 'hasManageAccess'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasPermission('POST')) {
            abort(403, 'Unauthorized action.');
        }

        $result = $this->processPayrollGeneration($request);

        if ($result['success']) {
            return redirect()->route('user.payroll.index', ['month' => $result['month']])->with('success', "Generate success! {$result['count']} payrolls created.");
        } else {
            return back()->with('error', 'Error generating payroll: ' . $result['error']);
        }
    }

    public function sendEmail(Payroll $payroll)
    {
        $user = auth()->user();
        $hasManageAccess = $this->checkManageAccess($user);

        if (!$hasManageAccess && $payroll->user_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        return parent::sendEmail($payroll);
    }

    public function destroy(Payroll $payroll)
    {
        $user = auth()->user();
        if (!$this->checkManageAccess($user)) {
            abort(403, 'Unauthorized action.');
        }

        return parent::destroy($payroll);
    }

    public function destroyMonth(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasPermission('DELETE')) {
            abort(403, 'Unauthorized action.');
        }

        return parent::destroyMonth($request);
    }

    private function checkManageAccess($user)
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (!$user->position || !$user->position->category_id) {
            return false;
        }

        // Check for any permission other than 'SHOW' for 'Payroll' menu
        return \App\Models\Permission::where('position_id', $user->position->category_id)
            ->whereHas('menu', function ($q) {
                $q->where('name', 'Payroll');
            })
            ->where('name', '!=', 'SHOW')
            ->exists();
    }
}
