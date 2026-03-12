<?php
$content = <<<'PHP'
<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\MonthlyPayment;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ManagerTenure;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $group = Group::first();
        if (!$group) {
            return view('admin.dashboard', ['group' => null]);
        }

        $totalMembers = $group->activeMembers()->count();
        $totalSavings = MonthlyPayment::where('group_id', $group->id)->where('status', 'paid')->sum('amount');
        $totalInvestment = Project::where('group_id', $group->id)->sum('investment_amount');
        $totalProfit = Project::where('group_id', $group->id)->sum('profit_amount');
        $totalIncome = Transaction::where('group_id', $group->id)->where('type', 'income')->sum('amount');
        $totalExpense = Transaction::where('group_id', $group->id)->where('type', 'expense')->sum('amount');
        $balance = $totalSavings + $totalIncome - $totalExpense;

        $currentMonth = Carbon::now()->startOfMonth();
        $paidThisMonth = MonthlyPayment::where('group_id', $group->id)
            ->whereMonth('month', $currentMonth->month)
            ->whereYear('month', $currentMonth->year)
            ->where('status', 'paid')->count();

        $activeTenure = ManagerTenure::where('group_id', $group->id)->where('is_active', true)->with('user')->first();
        $currentManager = $activeTenure ? $activeTenure->user : null;

        $activeProjects = Project::where('group_id', $group->id)->where('status', 'active')->count();

        $recentTransactions = Transaction::where('group_id', $group->id)->orderBy('date', 'desc')->limit(10)->get();

        $recentPayments = MonthlyPayment::where('group_id', $group->id)->where('status', 'paid')
            ->with('user:id,name,phone')->orderBy('paid_at', 'desc')->limit(10)->get();

        return view('admin.dashboard', compact(
            'group', 'totalMembers', 'totalSavings', 'totalInvestment', 'totalProfit',
            'balance', 'paidThisMonth', 'activeTenure', 'currentManager', 'activeProjects',
            'recentTransactions', 'recentPayments', 'currentMonth'
        ));
    }
}
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Admin/AdminDashboardController.php', $content);
echo "Written: AdminDashboardController.php (" . strlen($content) . " bytes)\n";
