<?php
// Generate all API controllers

$controllers = [
    'DashboardController' => <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\MonthlyPayment;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\ManagerTenure;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) { return response()->json(['success' => false, 'message' => 'No group found.'], 404); }

            $activeTenure = ManagerTenure::where('group_id', $group->id)->where('is_active', true)->with('user')->first();
            $currentMonth = Carbon::now()->startOfMonth();
            $totalSavings = MonthlyPayment::where('group_id', $group->id)->where('status', 'paid')->sum('amount');
            $totalInvestment = Project::where('group_id', $group->id)->sum('investment_amount');
            $totalProfit = Project::where('group_id', $group->id)->sum('profit_amount');
            $totalIncome = Transaction::where('group_id', $group->id)->where('type', 'income')->sum('amount');
            $totalExpense = Transaction::where('group_id', $group->id)->where('type', 'expense')->sum('amount');
            $balance = $totalSavings + $totalIncome - $totalExpense;
            $totalMembers = $group->activeMembers()->count();
            $paidThisMonth = MonthlyPayment::where('group_id', $group->id)->whereMonth('month', $currentMonth->month)->whereYear('month', $currentMonth->year)->where('status', 'paid')->count();
            $myPayment = MonthlyPayment::where('group_id', $group->id)->where('user_id', $user->id)->whereMonth('month', $currentMonth->month)->whereYear('month', $currentMonth->year)->first();
            $activeProjects = Project::where('group_id', $group->id)->where('status', 'active')->count();
            $recentTxns = Transaction::where('group_id', $group->id)->orderBy('date', 'desc')->limit(5)->get()->map(fn($t) => ['id' => $t->id, 'type' => $t->type, 'category' => $t->category, 'amount' => $t->amount, 'description' => $t->description, 'date' => $t->date->format('Y-m-d')]);

            return response()->json([
                'success' => true,
                'data' => [
                    'group' => ['id' => $group->id, 'name' => $group->name, 'monthly_amount' => $group->monthly_amount],
                    'current_manager' => $activeTenure ? ['id' => $activeTenure->user->id, 'name' => $activeTenure->user->name, 'phone' => $activeTenure->user->phone, 'avatar' => $activeTenure->user->avatar, 'start_date' => $activeTenure->start_date->format('Y-m-d'), 'end_date' => $activeTenure->end_date?->format('Y-m-d')] : null,
                    'is_current_manager' => $user->isActiveManager(),
                    'financial_overview' => ['total_savings' => $totalSavings, 'total_investment' => $totalInvestment, 'total_profit' => $totalProfit, 'balance' => $balance],
                    'this_month' => ['total_members' => $totalMembers, 'paid_count' => $paidThisMonth, 'pending_count' => $totalMembers - $paidThisMonth, 'my_payment_status' => $myPayment ? $myPayment->status : 'pending'],
                    'active_projects' => $activeProjects,
                    'recent_transactions' => $recentTxns,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'line' => $e->getLine()], 500);
        }
    }
}
PHP,

    'PaymentController' => <<<'PHP'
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
        $query = MonthlyPayment::where('group_id', $group->id)->with('user:id,name,phone,avatar');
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
            $payments = MonthlyPayment::where('group_id', $group->id)->whereMonth('month', $month->month)->whereYear('month', $month->year)->get()->keyBy('user_id');
            $memberList = $members->map(function ($member) use ($payments, $group) {
                $payment = $payments->get($member->id);
                return ['user_id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'avatar' => $member->avatar, 'amount' => $group->monthly_amount, 'status' => $payment ? $payment->status : 'pending', 'paid_at' => $payment?->paid_at?->format('Y-m-d H:i'), 'payment_id' => $payment?->id];
            });
            $paidCount = $memberList->where('status', 'paid')->count();
            return response()->json(['success' => true, 'data' => ['month' => $month->format('Y-m'), 'monthly_amount' => $group->monthly_amount, 'total_members' => $members->count(), 'paid_count' => $paidCount, 'pending_count' => $members->count() - $paidCount, 'total_collected' => $paidCount * $group->monthly_amount, 'members' => $memberList->values()]]);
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
        $payment = MonthlyPayment::firstOrCreate(['group_id' => $group->id, 'user_id' => $request->user_id, 'month' => $month], ['manager_tenure_id' => $tenure?->id, 'amount' => $group->monthly_amount, 'status' => 'pending']);
        $payment->update(['status' => 'paid', 'paid_at' => now(), 'collected_by' => $user->id]);
        return response()->json(['success' => true, 'message' => 'Payment collected.', 'data' => $payment->fresh()->load('user:id,name,phone')]);
    }

    public function myPayments(Request $request)
    {
        $user = $request->user();
        $group = $user->groups()->first();
        $payments = MonthlyPayment::where('group_id', $group->id)->where('user_id', $user->id)->orderBy('month', 'desc')->get()->map(fn($p) => ['id' => $p->id, 'amount' => $p->amount, 'month' => $p->month->format('Y-m'), 'status' => $p->status, 'paid_at' => $p->paid_at?->format('Y-m-d H:i')]);
        return response()->json(['success' => true, 'data' => $payments]);
    }
}
PHP,

    'ProjectController' => <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $group = $user->groups()->first();
        $query = Project::where('group_id', $group->id);
        if ($request->has('status')) { $query->where('status', $request->status); }
        return response()->json(['success' => true, 'data' => $query->orderBy('created_at', 'desc')->paginate(20)]);
    }

    public function show(Request $request, Project $project)
    {
        $project->load('expenses');
        return response()->json(['success' => true, 'data' => ['project' => $project, 'total_expenses' => $project->totalExpenses(), 'net_profit' => $project->netProfit()]]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can create projects.'], 403); }
        $request->validate(['title' => 'required|string|max:255', 'type' => 'required|in:land_purchase,land_rent,crop,other', 'investment_amount' => 'required|numeric|min:0']);
        $group = $user->groups()->first();
        $tenure = $user->managerTenures()->where('is_active', true)->first();
        $project = Project::create(['group_id' => $group->id, 'manager_tenure_id' => $tenure?->id, 'title' => $request->title, 'description' => $request->description, 'type' => $request->type, 'investment_amount' => $request->investment_amount, 'status' => 'planned', 'start_date' => $request->start_date ?? now()]);
        return response()->json(['success' => true, 'data' => $project], 201);
    }

    public function update(Request $request, Project $project)
    {
        $user = $request->user();
        if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can update.'], 403); }
        $project->update($request->only(['title', 'description', 'type', 'investment_amount', 'profit_amount', 'status', 'start_date', 'end_date']));
        return response()->json(['success' => true, 'data' => $project->fresh()]);
    }

    public function addExpense(Request $request, Project $project)
    {
        $user = $request->user();
        if (!$user->isActiveManager()) { return response()->json(['success' => false, 'message' => 'Only manager can add expenses.'], 403); }
        $request->validate(['title' => 'required|string|max:255', 'amount' => 'required|numeric|min:0', 'date' => 'required|date']);
        $expense = $project->expenses()->create(['title' => $request->title, 'amount' => $request->amount, 'description' => $request->description, 'date' => $request->date]);
        return response()->json(['success' => true, 'data' => $expense], 201);
    }
}
PHP,

    'MemberController' => <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\MonthlyPayment;
use Illuminate\Http\Request;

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
        $user = $request->user();
        $group = $user->groups()->first();
        $member = $group->members()->findOrFail($memberId);
        $totalPaid = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->where('status', 'paid')->sum('amount');
        $recentPayments = MonthlyPayment::where('group_id', $group->id)->where('user_id', $member->id)->orderBy('month', 'desc')->limit(12)->get()->map(fn($p) => ['month' => $p->month->format('Y-m'), 'amount' => $p->amount, 'status' => $p->status]);
        return response()->json(['success' => true, 'data' => ['id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'total_paid' => $totalPaid, 'is_active_manager' => $member->isActiveManager(), 'recent_payments' => $recentPayments]]);
    }
}
PHP,

    'ManagerTenureController' => <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ManagerTenure;
use Illuminate\Http\Request;

class ManagerTenureController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) { return response()->json(['success' => false, 'message' => 'No group found.'], 404); }
            $tenures = ManagerTenure::where('group_id', $group->id)->with('user:id,name,phone,avatar')->orderBy('start_date', 'desc')->get()->map(function ($tenure) {
                return ['id' => $tenure->id, 'manager' => ['id' => $tenure->user->id, 'name' => $tenure->user->name, 'phone' => $tenure->user->phone, 'avatar' => $tenure->user->avatar], 'start_date' => $tenure->start_date->format('Y-m-d'), 'end_date' => $tenure->end_date?->format('Y-m-d'), 'is_active' => $tenure->is_active, 'payments_count' => $tenure->payments()->count(), 'total_collected' => $tenure->totalCollected(), 'total_invested' => $tenure->totalInvested(), 'total_profit' => $tenure->totalProfit()];
            });
            return response()->json(['success' => true, 'data' => $tenures]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function report(Request $request, $tenureId)
    {
        try {
            $tenure = ManagerTenure::with(['user', 'payments.user', 'projects', 'transactions'])->findOrFail($tenureId);
            return response()->json(['success' => true, 'data' => ['tenure' => ['id' => $tenure->id, 'manager' => $tenure->user->name, 'start_date' => $tenure->start_date->format('Y-m-d'), 'end_date' => $tenure->end_date?->format('Y-m-d'), 'is_active' => $tenure->is_active], 'summary' => ['total_collected' => $tenure->totalCollected(), 'total_invested' => $tenure->totalInvested(), 'total_profit' => $tenure->totalProfit()]]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
PHP,
];

$basePath = 'G:/unity_saving/backend/app/Http/Controllers/Api/';
foreach ($controllers as $name => $content) {
    file_put_contents($basePath . $name . '.php', $content);
    echo "Written: {$name}.php (" . strlen($content) . " bytes)\n";
}
echo "Done!\n";
