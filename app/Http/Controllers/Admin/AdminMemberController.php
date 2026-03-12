<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Group;
use App\Models\MonthlyPayment;
use App\Models\Transaction;
use App\Models\Fine;
use App\Models\ManagerTenure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminMemberController extends Controller
{
    public function index()
    {
        $members = User::with('roles')
            ->orderBy('name')
            ->get();

        return view('admin.members.index', compact('members'));
    }

    public function create()
    {
        $group = Group::first();
        $dueInfo = null;

        if ($group) {
            // Calculate how much a new member would owe
            // Find all distinct months where regular payments exist
            $paymentMonths = MonthlyPayment::where('group_id', $group->id)
                ->where('type', 'regular')
                ->select('month')
                ->distinct()
                ->orderBy('month')
                ->pluck('month');

            // Get the typical monthly amount (most common amount)
            $typicalAmount = MonthlyPayment::where('group_id', $group->id)
                ->where('type', 'regular')
                ->select('amount', DB::raw('COUNT(*) as cnt'))
                ->groupBy('amount')
                ->orderBy('cnt', 'desc')
                ->first();

            $monthlyAmount = $typicalAmount ? $typicalAmount->amount : 0;
            $totalMonths = $paymentMonths->count();
            $totalDue = $monthlyAmount * $totalMonths;

            $dueInfo = [
                'total_months' => $totalMonths,
                'monthly_amount' => $monthlyAmount,
                'total_due' => $totalDue,
                'months_list' => $paymentMonths,
            ];
        }

        return view('admin.members.create', compact('dueInfo'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_active' => true,
            'joined_at' => now(),
        ]);

        $user->assignRole('member');

        // Add to the first group
        $group = Group::first();
        if ($group) {
            $group->members()->attach($user->id, [
                'status' => 'active',
                'joined_at' => now(),
            ]);

            // Create pending payments for all previous months if requested
            if ($request->has('create_dues')) {
                $tenure = ManagerTenure::where('group_id', $group->id)
                    ->where('is_active', true)->first();

                $paymentMonths = MonthlyPayment::where('group_id', $group->id)
                    ->where('type', 'regular')
                    ->select('month')
                    ->distinct()
                    ->pluck('month');

                $typicalAmount = MonthlyPayment::where('group_id', $group->id)
                    ->where('type', 'regular')
                    ->select('amount', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('amount')
                    ->orderBy('cnt', 'desc')
                    ->first();

                $amount = $typicalAmount ? $typicalAmount->amount : 1000;

                foreach ($paymentMonths as $month) {
                    MonthlyPayment::firstOrCreate([
                        'group_id' => $group->id,
                        'user_id' => $user->id,
                        'month' => $month,
                        'type' => 'regular',
                    ], [
                        'manager_tenure_id' => $tenure ? $tenure->id : null,
                        'amount' => $amount,
                        'status' => 'pending',
                    ]);
                }
            }
        }

        $msg = 'Member added successfully.';
        if ($request->has('create_dues')) {
            $msg .= ' Pending dues created for all previous months.';
        }

        return redirect()->route('admin.members.index')->with('success', $msg);
    }

    public function edit(User $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    public function update(Request $request, User $member)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone,' . $member->id,
            'email' => 'nullable|email|unique:users,email,' . $member->id,
            'is_active' => 'sometimes|boolean',
        ]);

        $member->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'is_active' => $request->has('is_active'),
        ]);

        if ($request->filled('password')) {
            $member->update(['password' => Hash::make($request->password)]);
        }

        return redirect()->route('admin.members.index')
            ->with('success', 'Member updated successfully.');
    }

    public function toggleStatus(User $member)
    {
        $member->update(['is_active' => !$member->is_active]);

        return back()->with('success', 'Member status updated.');
    }

    /**
     * Show member removal page with financial summary
     */
    public function showRemove(User $member)
    {
        $group = Group::first();

        // Calculate member's financial summary
        $totalPaid = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'paid')
            ->where('type', 'regular')
            ->sum('amount');

        $totalBoost = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'paid')
            ->where('type', 'boost')
            ->sum('amount');

        $totalFinesPaid = Fine::where('user_id', $member->id)
            ->where('status', 'paid')
            ->sum('amount');

        $totalFinesPending = Fine::where('user_id', $member->id)
            ->where('status', 'pending')
            ->sum('amount');

        $paidCount = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'paid')
            ->where('type', 'regular')
            ->count();

        $pendingCount = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'pending')
            ->where('type', 'regular')
            ->count();

        $totalContribution = $totalPaid + $totalBoost;

        $summary = [
            'total_paid' => $totalPaid,
            'total_boost' => $totalBoost,
            'total_contribution' => $totalContribution,
            'fines_paid' => $totalFinesPaid,
            'fines_pending' => $totalFinesPending,
            'paid_months' => $paidCount,
            'pending_months' => $pendingCount,
        ];

        return view('admin.members.remove', compact('member', 'summary'));
    }

    /**
     * Process member removal with penalty deduction
     */
    public function processRemove(Request $request, User $member)
    {
        $request->validate([
            'penalty_percent' => 'required|numeric|min:0|max:100',
        ]);

        $group = Group::first();
        $penaltyPercent = $request->penalty_percent;

        // Calculate totals
        $totalPaid = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'paid')
            ->where('type', 'regular')
            ->sum('amount');

        $totalBoost = MonthlyPayment::where('user_id', $member->id)
            ->where('status', 'paid')
            ->where('type', 'boost')
            ->sum('amount');

        $totalContribution = $totalPaid + $totalBoost;
        $penaltyAmount = round($totalContribution * ($penaltyPercent / 100), 2);
        $refundAmount = $totalContribution - $penaltyAmount;

        $tenure = ManagerTenure::where('group_id', $group->id)
            ->where('is_active', true)->first();

        DB::beginTransaction();
        try {
            // Record penalty as income for the group
            if ($penaltyAmount > 0) {
                Transaction::create([
                    'group_id' => $group->id,
                    'manager_tenure_id' => $tenure ? $tenure->id : null,
                    'type' => 'income',
                    'category' => 'Member Removal Penalty',
                    'amount' => $penaltyAmount,
                    'description' => "Penalty ({$penaltyPercent}%) from removing member: {$member->name}. Refunded: ৳" . number_format($refundAmount, 0),
                    'date' => now(),
                    'created_by' => auth()->id(),
                ]);
            }

            // Record refund as expense
            if ($refundAmount > 0) {
                Transaction::create([
                    'group_id' => $group->id,
                    'manager_tenure_id' => $tenure ? $tenure->id : null,
                    'type' => 'expense',
                    'category' => 'Member Removal Refund',
                    'amount' => $refundAmount,
                    'description' => "Refund to removed member: {$member->name}. Total contribution: ৳" . number_format($totalContribution, 0) . ", Penalty: {$penaltyPercent}%",
                    'date' => now(),
                    'created_by' => auth()->id(),
                ]);
            }

            // Deactivate member from group
            if ($group) {
                $group->members()->updateExistingPivot($member->id, [
                    'status' => 'inactive',
                ]);
            }
            $member->update(['is_active' => false]);

            DB::commit();
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed: ' . $e->getMessage());
        }

        return redirect()->route('admin.members.index')
            ->with('success', "Member {$member->name} removed. Penalty: ৳" . number_format($penaltyAmount, 0) . " (kept). Refund: ৳" . number_format($refundAmount, 0) . " (returned).");
    }
}
