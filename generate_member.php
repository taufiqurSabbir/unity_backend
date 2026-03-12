<?php
// Update MemberController with full payment history
$content = <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use App\Models\Group;
use Illuminate\Http\Request;
use Carbon\Carbon;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) { return response()->json(['success' => false, 'message' => 'No group found.'], 404); }
            $members = $group->activeMembers()->get()->map(function ($member) use ($group) {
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

            // Get all payment records for this member
            $allPayments = MonthlyPayment::where('group_id', $group->id)
                ->where('user_id', $member->id)
                ->orderBy('month', 'desc')
                ->get()
                ->map(fn($p) => [
                    'month' => $p->month->format('Y-m'),
                    'amount' => $p->amount,
                    'status' => $p->status,
                    'paid_at' => $p->paid_at?->format('Y-m-d'),
                ]);

            // Also generate missing months (from member join date to current month)
            $joinedAt = $member->joined_at ?? $member->created_at;
            $startMonth = Carbon::parse($joinedAt)->startOfMonth();
            $currentMonth = Carbon::now()->startOfMonth();
            $existingMonths = $allPayments->pluck('month')->toArray();
            $allMonthPayments = [];

            $month = $currentMonth->copy();
            while ($month->gte($startMonth)) {
                $monthKey = $month->format('Y-m');
                $existing = $allPayments->firstWhere('month', $monthKey);
                if ($existing) {
                    $allMonthPayments[] = $existing;
                } else {
                    $allMonthPayments[] = [
                        'month' => $monthKey,
                        'amount' => $group->monthly_amount,
                        'status' => 'pending',
                        'paid_at' => null,
                    ];
                }
                $month->subMonth();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'phone' => $member->phone,
                    'avatar' => $member->avatar,
                    'total_paid' => $totalPaid,
                    'paid_count' => $paidCount,
                    'is_active_manager' => $member->isActiveManager(),
                    'joined_at' => $member->joined_at?->format('Y-m-d'),
                    'recent_payments' => $allMonthPayments,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/MemberController.php', $content);
echo "Written: MemberController.php (" . strlen($content) . " bytes)\n";
