<?php
// Update PaymentController for member-sends, manager-approves flow
// Update BoostController to restrict creation to manager only

// 1. PaymentController
$paymentCtrl = <<<'PHP'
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
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/PaymentController.php', $paymentCtrl);
echo "Written: PaymentController.php (" . strlen($paymentCtrl) . " bytes)\n";

// 2. BoostController - with same flow
$boostCtrl = <<<'PHP'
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
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/BoostController.php', $boostCtrl);
echo "Written: BoostController.php (" . strlen($boostCtrl) . " bytes)\n";

// 3. Update routes
$routes = file_get_contents('G:/unity_saving/backend/routes/api.php');

// Add new payment routes
if (strpos($routes, 'markAsSent') === false) {
    $routes = str_replace(
        "Route::post('/payments/collect', [PaymentController::class , 'collectPayment']);",
        "Route::post('/payments/collect', [PaymentController::class , 'collectPayment']);\n    Route::post('/payments/mark-sent', [PaymentController::class, 'markAsSent']);\n    Route::post('/payments/approve', [PaymentController::class, 'approvePayment']);\n    Route::post('/payments/reject', [PaymentController::class, 'rejectPayment']);",
        $routes
    );
}

// Add new boost routes
if (strpos($routes, 'boosts/mark-sent') === false) {
    $routes = str_replace(
        "Route::post('/boosts/collect', [BoostController::class, 'collect']);",
        "Route::post('/boosts/mark-sent', [BoostController::class, 'markAsSent']);\n    Route::post('/boosts/approve', [BoostController::class, 'approve']);\n    Route::post('/boosts/reject', [BoostController::class, 'reject']);",
        $routes
    );
}

file_put_contents('G:/unity_saving/backend/routes/api.php', $routes);
echo "Updated: api.php routes\n";
echo "Done!\n";
