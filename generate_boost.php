<?php
// Update BoostController to include payment_id in response
$content = <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use App\Models\Group;
use App\Models\User;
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
                ->map(function ($payments, $description) {
                    $paid = $payments->where('status', 'paid');
                    return [
                        'description' => $description ?: 'Boost Collection',
                        'amount' => $payments->first()->amount,
                        'month' => $payments->first()->month->format('Y-m'),
                        'total_members' => $payments->count(),
                        'paid_count' => $paid->count(),
                        'pending_count' => $payments->count() - $paid->count(),
                        'total_collected' => $paid->sum('amount'),
                        'members' => $payments->map(fn($p) => [
                            'payment_id' => $p->id,
                            'user_id' => $p->user_id,
                            'name' => $p->user->name,
                            'phone' => $p->user->phone,
                            'status' => $p->status,
                            'paid_at' => $p->paid_at?->format('Y-m-d'),
                        ])->values(),
                    ];
                })->values();

            return response()->json(['success' => true, 'data' => $boosts]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only the active manager can create boosts.'], 403);
            }

            $request->validate([
                'amount' => 'required|numeric|min:1',
                'description' => 'required|string|max:255',
            ]);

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

            return response()->json([
                'success' => true,
                'message' => "Boost created for {$created} members.",
                'data' => ['members_count' => $created, 'amount' => $request->amount],
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function collect(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only the active manager can collect.'], 403);
            }

            $request->validate([
                'payment_id' => 'required|exists:monthly_payments,id',
            ]);

            $payment = MonthlyPayment::findOrFail($request->payment_id);
            if ($payment->status === 'paid') {
                $payment->update(['status' => 'pending', 'paid_at' => null, 'collected_by' => null]);
                return response()->json(['success' => true, 'message' => 'Payment marked as unpaid.', 'data' => $payment->fresh()]);
            } else {
                $payment->update(['status' => 'paid', 'paid_at' => now(), 'collected_by' => $user->id]);
                return response()->json(['success' => true, 'message' => 'Payment collected.', 'data' => $payment->fresh()]);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/BoostController.php', $content);
echo "Written: BoostController.php (" . strlen($content) . " bytes)\n";
