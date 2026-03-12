<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BoostController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) { return response()->json(['success' => false, 'message' => 'No group found.'], 404); }

            $boosts = MonthlyPayment::where('group_id', $group->id)
                ->where('type', 'boost')
                ->with('user:id,name,phone,avatar')
                ->orderBy('month', 'desc')
                ->get()
                ->groupBy('description')
                ->map(function ($payments, $description) use ($user) {
                    $paid = $payments->where('status', 'paid');
                    $sent = $payments->where('status', 'sent');
                    return [
                        'description' => $description ?: 'Boost Collection',
                        'amount' => $payments->first()->amount,
                        'month' => $payments->first()->month->format('Y-m'),
                        'total_members' => $payments->count(),
                        'paid_count' => $paid->count(),
                        'sent_count' => $sent->count(),
                        'pending_count' => $payments->count() - $paid->count() - $sent->count(),
                        'total_collected' => $paid->sum('amount'),
                        'is_manager' => $user->isActiveManager(),
                        'members' => $payments->map(fn($p) => [
                            'payment_id' => $p->id,
                            'user_id' => $p->user_id,
                            'name' => $p->user->name,
                            'phone' => $p->user->phone,
                            'status' => $p->status,
                            'paid_at' => $p->paid_at?->format('Y-m-d'),
                            'is_me' => $p->user_id === $user->id,
                        ])->values(),
                    ];
                })->values();

            return response()->json(['success' => true, 'data' => $boosts, 'is_manager' => $user->isActiveManager()]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Manager creates boost
    public function store(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only the active manager can create boosts.'], 403);
            }

            $request->validate(['amount' => 'required|numeric|min:1', 'description' => 'required|string|max:255']);
            $group = $user->groups()->first();
            $members = $group->activeMembers()->get();
            $tenure = $user->managerTenures()->where('is_active', true)->first();
            $month = Carbon::now()->startOfMonth();

            $created = 0;
            foreach ($members as $member) {
                MonthlyPayment::create([
                    'group_id' => $group->id,
                    'type' => 'boost',
                    'user_id' => $member->id,
                    'manager_tenure_id' => $tenure?->id,
                    'month' => $month,
                    'amount' => $request->amount,
                    'status' => 'pending',
                    'description' => $request->description,
                ]);
                $created++;
            }

            return response()->json(['success' => true, 'message' => "Boost created for {$created} members."], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Member marks their own boost as "sent"
    public function markAsSent(Request $request)
    {
        try {
            $user = $request->user();
            $request->validate(['payment_id' => 'required|exists:monthly_payments,id']);
            $payment = MonthlyPayment::findOrFail($request->payment_id);

            if ($payment->user_id !== $user->id) {
                return response()->json(['success' => false, 'message' => 'You can only mark your own payment.'], 403);
            }
            if ($payment->status === 'paid') {
                return response()->json(['success' => false, 'message' => 'Already approved.'], 400);
            }

            $payment->update(['status' => 'sent', 'paid_at' => now()]);
            return response()->json(['success' => true, 'message' => 'Marked as sent. Waiting for manager approval.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Manager approves
    public function approve(Request $request)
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

    // Manager rejects
    public function reject(Request $request)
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
}