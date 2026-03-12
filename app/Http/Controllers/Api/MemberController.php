<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use App\Models\Group;
use App\Models\User;
use App\Models\Fine;
use App\Models\Transaction;
use App\Models\ManagerTenure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) { return response()->json(['success' => false, 'message' => 'No group found.'], 404); }
            $members = $group->activeMembers()->get()->filter(fn($member) => !$member->hasRole('admin'))->values()->map(function ($member) use ($group) {
                $totalPaid = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->where('status', 'paid')->sum('amount');
                return ['id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'avatar' => $member->avatar, 'status' => $member->pivot->status ?? 'active', 'joined_at' => $member->joined_at?->format('Y-m-d'), 'total_paid' => $totalPaid, 'is_active_manager' => $member->isActiveManager()];
            });
            return response()->json(['success' => true, 'data' => $members]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $memberId)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            $member = $group->members()->findOrFail($memberId);
            $totalPaid = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->where('status', 'paid')->sum('amount');
            $paidCount = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->where('status', 'paid')->count();
            $allPayments = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->orderBy('month', 'desc')->get()->map(fn($p) => ['month' => $p->month->format('Y-m'), 'amount' => $p->amount, 'status' => $p->status, 'paid_at' => $p->paid_at?->format('Y-m-d')]);
            $joinedAt = $member->joined_at ?? $member->created_at;
            $startMonth = Carbon::parse($joinedAt)->startOfMonth();
            $currentMonth = Carbon::now()->startOfMonth();
            $allMonthPayments = [];
            $month = $currentMonth->copy();
            while ($month->gte($startMonth)) {
                $monthKey = $month->format('Y-m');
                $existing = $allPayments->firstWhere('month', $monthKey);
                if ($existing) { $allMonthPayments[] = $existing; } else { $allMonthPayments[] = ['month' => $monthKey, 'amount' => $group->monthly_amount, 'status' => 'pending', 'paid_at' => null]; }
                $month->subMonth();
            }
            return response()->json(['success' => true, 'data' => ['id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'avatar' => $member->avatar, 'total_paid' => $totalPaid, 'paid_count' => $paidCount, 'is_active_manager' => $member->isActiveManager(), 'joined_at' => $member->joined_at?->format('Y-m-d'), 'recent_payments' => $allMonthPayments]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function newMemberDues(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can do this.'], 403); }
            $group = $user->groups()->first();
            $paymentMonths = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->select('month')->distinct()->orderBy('month')->pluck('month');
            $typicalAmount = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->select('amount', DB::raw('COUNT(*) as cnt'))->groupBy('amount')->orderBy('cnt', 'desc')->first();
            $monthlyAmount = $typicalAmount ? $typicalAmount->amount : 0;
            $totalMonths = $paymentMonths->count();
            return response()->json(['success' => true, 'data' => ['total_months' => $totalMonths, 'monthly_amount' => $monthlyAmount, 'total_due' => $monthlyAmount * $totalMonths]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can add members.'], 403); }
            $request->validate(['name' => 'required|string|max:255', 'phone' => 'required|string|unique:users,phone', 'password' => 'nullable|string|min:6']);
            $group = $user->groups()->first();
            $tenure = ManagerTenure::where('group_id', $group->id)->where('is_active', true)->first();
            DB::beginTransaction();
            $newUser = User::create(['name' => $request->name, 'phone' => $request->phone, 'password' => Hash::make($request->password ?? 'password'), 'is_active' => true, 'joined_at' => now()]);
            $newUser->assignRole('member');
            $group->members()->attach($newUser->id, ['status' => 'active', 'joined_at' => now()]);
            if ($request->create_dues) {
                $paymentMonths = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->select('month')->distinct()->pluck('month');
                $typicalAmount = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->select('amount', DB::raw('COUNT(*) as cnt'))->groupBy('amount')->orderBy('cnt', 'desc')->first();
                $amount = $typicalAmount ? $typicalAmount->amount : 1000;
                foreach ($paymentMonths as $m) {
                    MonthlyPayment::firstOrCreate(['group_id' => $group->id, 'user_id' => $newUser->id, 'month' => $m, 'type' => 'regular'], ['manager_tenure_id' => $tenure ? $tenure->id : null, 'amount' => $amount, 'status' => 'pending']);
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Member added successfully.', 'data' => ['id' => $newUser->id, 'name' => $newUser->name, 'phone' => $newUser->phone]], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function removalSummary(Request $request, $memberId)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can do this.'], 403); }
            $member = User::findOrFail($memberId);
            $totalPaid = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'regular')->sum('amount');
            $totalBoost = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'boost')->sum('amount');
            $paidMonths = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'regular')->count();
            $pendingMonths = MonthlyPayment::where('user_id', $member->id)->where('status', 'pending')->where('type', 'regular')->count();
            $finesPaid = 0; $finesPending = 0;
            try { $finesPaid = Fine::where('user_id', $member->id)->where('status', 'paid')->sum('amount'); } catch (\Exception $e) {}
            try { $finesPending = Fine::where('user_id', $member->id)->where('status', 'pending')->sum('amount'); } catch (\Exception $e) {}
            $totalContribution = $totalPaid + $totalBoost;
            return response()->json(['success' => true, 'data' => ['id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'total_paid' => $totalPaid, 'total_boost' => $totalBoost, 'total_contribution' => $totalContribution, 'fines_paid' => $finesPaid, 'fines_pending' => $finesPending, 'paid_months' => $paidMonths, 'pending_months' => $pendingMonths]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function remove(Request $request, $memberId)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can remove members.'], 403); }
            $request->validate(['penalty_percent' => 'required|numeric|min:0|max:100']);
            $group = $user->groups()->first();
            $member = User::findOrFail($memberId);
            $penaltyPercent = $request->penalty_percent;
            $totalPaid = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'regular')->sum('amount');
            $totalBoost = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'boost')->sum('amount');
            $totalContribution = $totalPaid + $totalBoost;
            $penaltyAmount = round($totalContribution * ($penaltyPercent / 100), 2);
            $refundAmount = $totalContribution - $penaltyAmount;
            $tenure = ManagerTenure::where('group_id', $group->id)->where('is_active', true)->first();
            DB::beginTransaction();
            if ($penaltyAmount > 0) {
                Transaction::create(['group_id' => $group->id, 'manager_tenure_id' => $tenure ? $tenure->id : null, 'type' => 'income', 'category' => 'Member Removal Penalty', 'amount' => $penaltyAmount, 'description' => "Penalty from removing: {$member->name}", 'date' => now(), 'created_by' => $user->id]);
            }
            if ($refundAmount > 0) {
                Transaction::create(['group_id' => $group->id, 'manager_tenure_id' => $tenure ? $tenure->id : null, 'type' => 'expense', 'category' => 'Member Removal Refund', 'amount' => $refundAmount, 'description' => "Refund to: {$member->name}", 'date' => now(), 'created_by' => $user->id]);
            }
            $group->members()->updateExistingPivot($member->id, ['status' => 'inactive']);
            $member->update(['is_active' => false]);
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Member removed successfully.', 'data' => ['penalty_amount' => $penaltyAmount, 'refund_amount' => $refundAmount]]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
