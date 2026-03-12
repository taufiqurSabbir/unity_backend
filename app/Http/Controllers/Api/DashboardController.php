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