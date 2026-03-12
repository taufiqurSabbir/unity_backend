<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $group = $user->groups()->first();
        $query = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->with('user:id,name,phone,avatar');
        if ($request->has('month')) { $month = Carbon::parse($request->month); $query->whereMonth('month', $month->month)->whereYear('month', $month->year); }
        if ($request->has('status')) { $query->where('status', $request->status); }
        return response()->json(['success' => true, 'data' => $query->orderBy('month', 'desc')->paginate(50)]);
    }

    public function monthlySummary(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            $month = $request->has('month') ? Carbon::parse($request->month)->startOfMonth() : Carbon::now()->startOfMonth();
            $members = $group->activeMembers()->get();
            $payments = MonthlyPayment::where('group_id', $group->id)->where('type', 'regular')->whereMonth('month', $month->month)->whereYear('month', $month->year)->get()->keyBy('user_id');
            $memberList = $members->map(function ($member) use ($payments, $group) {
                $payment = $payments->get($member->id);
                return ['user_id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'avatar' => $member->avatar, 'amount' => $group->monthly_amount, 'status' => $payment ? $payment->status : 'pending', 'paid_at' => $payment?->paid_at?->format('Y-m-d H:i'), 'payment_id' => $payment?->id];
            });
            $paidCount = $memberList->where('status', 'paid')->count();
            $sentCount = $memberList->where('status', 'sent')->count();
            return response()->json(['success' => true, 'data' => [
                'month' => $month->format('Y-m'),
                'monthly_amount' => $group->monthly_amount,
                'total_members' => $members->count(),
                'paid_count' => $paidCount,
                'sent_count' => $sentCount,
                'pending_count' => $members->count() - $paidCount - $sentCount,
                'total_collected' => $paidCount * $group->monthly_amount,
                'members' => $memberList->values(),
                'is_manager' => $user->isActiveManager(),
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Member marks their own payment as "sent"
    public function markAsSent(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            $month = $request->has('month') ? Carbon::parse($request->month)->startOfMonth() : Carbon::now()->startOfMonth();
            $tenure = \App\Models\ManagerTenure::where('group_id', $group->id)->where('is_active', true)->first();

            $payment = MonthlyPayment::firstOrCreate(
                ['group_id' => $group->id, 'user_id' => $user->id, 'month' => $month, 'type' => 'regular'],
                ['manager_tenure_id' => $tenure?->id, 'amount' => $group->monthly_amount, 'status' => 'pending']
            );

            if ($payment->status === 'paid') {
                return response()->json(['success' => false, 'message' => 'Already approved by manager.'], 400);
            }

            $payment->update(['status' => 'sent', 'paid_at' => now()]);
            return response()->json(['success' => true, 'message' => 'Payment marked as sent. Waiting for manager approval.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Manager approves a "sent" payment
    public function approvePayment(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager can approve.'], 403);
            }

            $request->validate(['payment_id' => 'required|exists:monthly_payments,id']);
            $payment = MonthlyPayment::findOrFail($request->payment_id);
            $payment->update(['status' => 'paid', 'collected_by' => $user->id]);
            return response()->json(['success' => true, 'message' => 'Payment approved.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Manager rejects back to pending
    public function rejectPayment(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager can reject.'], 403);
            }

            $request->validate(['payment_id' => 'required|exists:monthly_payments,id']);
            $payment = MonthlyPayment::findOrFail($request->payment_id);
            $payment->update(['status' => 'pending', 'paid_at' => null, 'collected_by' => null]);
            return response()->json(['success' => true, 'message' => 'Payment rejected.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function collectPayment(Request $request)
    {
        $user = $request->user();
        if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can collect.'], 403); }
        $request->validate(['user_id' => 'required|exists:users,id', 'month' => 'required|date']);
        $group = $user->groups()->first();
        $month = Carbon::parse($request->month)->startOfMonth();
        $tenure = $user->managerTenures()->where('is_active', true)->first();
        $payment = MonthlyPayment::firstOrCreate(['group_id' => $group->id, 'user_id' => $request->user_id, 'month' => $month, 'type' => 'regular'], ['manager_tenure_id' => $tenure?->id, 'amount' => $group->monthly_amount, 'status' => 'pending']);
        $payment->update(['status' => 'paid', 'paid_at' => now(), 'collected_by' => $user->id]);
        return response()->json(['success' => true, 'message' => 'Payment collected.', 'data' => $payment->fresh()->load('user:id,name,phone')]);
    }

    public function myPayments(Request $request)
    {
        $user = $request->user();
        $group = $user->groups()->first();
        $payments = MonthlyPayment::where('group_id', $group->id)->where('user_id', $user->id)->where('type', 'regular')->orderBy('month', 'desc')->get()->map(fn($p) => ['id' => $p->id, 'amount' => $p->amount, 'month' => $p->month->format('Y-m'), 'status' => $p->status, 'paid_at' => $p->paid_at?->format('Y-m-d H:i')]);
        return response()->json(['success' => true, 'data' => $payments]);
    }
}