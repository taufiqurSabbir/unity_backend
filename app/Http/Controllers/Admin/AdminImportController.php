<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Group;
use App\Models\MonthlyPayment;
use App\Models\ManagerTenure;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\Fine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminImportController extends Controller
{
    public function index()
    {
        $group = Group::first();
        $stats = [
            'members' => $group ? $group->members()->count() : 0,
            'payments' => MonthlyPayment::where('type', 'regular')->count(),
            'boosts' => MonthlyPayment::where('type', 'boost')->count(),
            'transactions' => Transaction::count(),
            'projects' => Project::count(),
            'fines' => Fine::count(),
        ];

        $tenures = ManagerTenure::with('user')
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(function ($t) {
            $label = ($t->user->name ?? 'Unknown') . ' (' . ($t->start_date ?Carbon::parse($t->start_date)->format('M Y') : '?') . ' - ' . ($t->is_active ? 'Current' : ($t->end_date ?Carbon::parse($t->end_date)->format('M Y') : '?')) . ')';
            return ['id' => $t->id, 'label' => $label, 'is_active' => $t->is_active];
        });

        return view('admin.import.index', compact('stats', 'tenures'));
    }

    public function downloadTemplate($type)
    {
        $templates = [
            'managers' => [
                'headers' => ['phone', 'start_date', 'end_date'],
                'sample' => ['01700000001', '2025-01-01', '2025-12-31'],
            ],
            'members' => [
                'headers' => ['name', 'phone', 'password', 'joined_at'],
                'sample' => ['Karim Uddin', '01700000001', 'password123', '2025-01-15'],
            ],
            'payments' => [
                'headers' => ['phone', 'amount', 'month', 'year', 'status', 'paid_at'],
                'sample' => ['01700000001', '1000', '1', '2026', 'paid', '2026-01-10'],
            ],
            'boosts' => [
                'headers' => ['phone', 'amount', 'month', 'year', 'status', 'paid_at', 'description'],
                'sample' => ['01700000001', '5000', '3', '2026', 'paid', '2026-03-05', 'Emergency boost'],
            ],
            'expenses' => [
                'headers' => ['category', 'amount', 'description', 'date'],
                'sample' => ['Seed Purchase', '5000', 'Bought rice seeds', '2026-01-20'],
            ],
            'income' => [
                'headers' => ['category', 'amount', 'description', 'date'],
                'sample' => ['Crop Sale', '15000', 'Sold rice harvest', '2026-03-01'],
            ],
            'projects' => [
                'headers' => ['title', 'type', 'investment_amount', 'profit_amount', 'status', 'description', 'start_date'],
                'sample' => ['Rice Farming', 'crop', '50000', '75000', 'completed', 'Season 1 rice', '2025-12-01'],
            ],
            'fines' => [
                'headers' => ['phone', 'amount', 'reason', 'status', 'paid_at'],
                'sample' => ['01700000001', '500', 'Missed 3 payments', 'pending', ''],
            ],
        ];

        if (!isset($templates[$type])) {
            return back()->with('error', 'Invalid template type.');
        }

        $t = $templates[$type];
        $filename = "import_template_{$type}.csv";
        $content = implode(',', $t['headers']) . "\n" . implode(',', $t['sample']) . "\n";

        return response($content)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Find the manager tenure that covers a given date
     */
    private function findTenureByDate(int $groupId, $date): ?ManagerTenure
    {
        if (!$date)
            return null;
        $d = Carbon::parse($date);

        // Find tenure where start_date <= date AND (end_date >= date OR is_active)
        $tenure = ManagerTenure::where('group_id', $groupId)
            ->where('start_date', '<=', $d->format('Y-m-d'))
            ->where(function ($q) use ($d) {
            $q->where('end_date', '>=', $d->format('Y-m-d'))
                ->orWhereNull('end_date')
                ->orWhere('is_active', true);
        })
            ->orderBy('start_date', 'desc')
            ->first();

        // Fallback: if no exact match, get the nearest tenure before the date
        if (!$tenure) {
            $tenure = ManagerTenure::where('group_id', $groupId)
                ->where('start_date', '<=', $d->format('Y-m-d'))
                ->orderBy('start_date', 'desc')
                ->first();
        }

        return $tenure;
    }

    public function import(Request $request)
    {
        $request->validate([
            'type' => 'required|in:managers,members,payments,boosts,expenses,income,projects,fines',
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $type = $request->type;
        $file = $request->file('file');
        $rows = array_map('str_getcsv', file($file->getRealPath()));
        $headers = array_map('trim', array_shift($rows));

        if (empty($rows)) {
            return back()->with('error', 'CSV file is empty.');
        }

        $group = Group::first();
        if (!$group) {
            return back()->with('error', 'No group found. Create a group first.');
        }

        $imported = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $rowNum = $i + 2;
                if (count($row) < count($headers)) {
                    $errors[] = "Row {$rowNum}: Not enough columns.";
                    continue;
                }
                $data = array_combine($headers, array_map('trim', $row));

                switch ($type) {
                    case 'managers':
                        $imported += $this->importManagerTenure($data, $group, $errors, $rowNum);
                        break;
                    case 'members':
                        $imported += $this->importMember($data, $group, $errors, $rowNum);
                        break;
                    case 'payments':
                        $imported += $this->importPayment($data, $group, 'regular', $errors, $rowNum);
                        break;
                    case 'boosts':
                        $imported += $this->importPayment($data, $group, 'boost', $errors, $rowNum);
                        break;
                    case 'expenses':
                        $imported += $this->importTransaction($data, $group, 'expense', $errors, $rowNum);
                        break;
                    case 'income':
                        $imported += $this->importTransaction($data, $group, 'income', $errors, $rowNum);
                        break;
                    case 'projects':
                        $imported += $this->importProject($data, $group, $errors, $rowNum);
                        break;
                    case 'fines':
                        $imported += $this->importFine($data, $group, $errors, $rowNum);
                        break;
                }
            }
            DB::commit();
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }

        $msg = "{$imported} record(s) imported successfully.";
        if (!empty($errors)) {
            $msg .= ' ' . count($errors) . ' error(s): ' . implode(' | ', array_slice($errors, 0, 5));
        }

        return back()->with('success', $msg);
    }

    private function importManagerTenure(array $data, Group $group, array &$errors, int $row): int
    {
        if (empty($data['phone']) || empty($data['start_date'])) {
            $errors[] = "Row {$row}: Phone and start_date required.";
            return 0;
        }

        $user = User::where('phone', $data['phone'])->first();
        if (!$user) {
            $errors[] = "Row {$row}: User {$data['phone']} not found. Import members first.";
            return 0;
        }

        // Assign manager role
        if (!$user->hasRole('manager')) {
            $user->assignRole('manager');
        }

        $isActive = empty($data['end_date']);

        // If this is the active manager, deactivate any other active tenures first
        if ($isActive) {
            ManagerTenure::where('group_id', $group->id)->where('is_active', true)->update(['is_active' => false]);
        }

        ManagerTenure::create([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'start_date' => $data['start_date'],
            'end_date' => !empty($data['end_date']) ? $data['end_date'] : null,
            'is_active' => $isActive,
        ]);

        return 1;
    }

    private function importMember(array $data, Group $group, array &$errors, int $row): int
    {
        if (empty($data['name']) || empty($data['phone'])) {
            $errors[] = "Row {$row}: Name and phone required.";
            return 0;
        }

        $user = User::where('phone', $data['phone'])->first();
        if (!$user) {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password'] ?? 'password'),
                'is_active' => true,
                'joined_at' => $data['joined_at'] ?? now(),
            ]);
            $user->assignRole('member');
        }

        if (!$group->members()->where('user_id', $user->id)->exists()) {
            $group->members()->attach($user->id, [
                'status' => 'active',
                'joined_at' => $data['joined_at'] ?? now(),
            ]);
        }

        return 1;
    }

    private function importPayment(array $data, Group $group, string $type, array &$errors, int $row): int
    {
        if (empty($data['phone']) || empty($data['amount'])) {
            $errors[] = "Row {$row}: Phone and amount required.";
            return 0;
        }

        $user = User::where('phone', $data['phone'])->first();
        if (!$user) {
            $errors[] = "Row {$row}: User {$data['phone']} not found.";
            return 0;
        }

        // Auto-detect manager tenure from month/year
        $month = $data['month'] ?? now()->month;
        $year = $data['year'] ?? now()->year;
        $paymentDate = Carbon::createFromDate($year, $month, 1);
        $tenure = $this->findTenureByDate($group->id, $paymentDate);

        MonthlyPayment::create([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'manager_tenure_id' => $tenure ? $tenure->id : null,
            'amount' => $data['amount'],
            'month' => $month,
            'year' => $year,
            'status' => $data['status'] ?? 'pending',
            'paid_at' => (!empty($data['paid_at']) && ($data['status'] ?? '') === 'paid') ? $data['paid_at'] : null,
            'type' => $type,
            'description' => $data['description'] ?? null,
        ]);

        return 1;
    }

    private function importTransaction(array $data, Group $group, string $type, array &$errors, int $row): int
    {
        if (empty($data['amount'])) {
            $errors[] = "Row {$row}: Amount required.";
            return 0;
        }

        $date = $data['date'] ?? now()->format('Y-m-d');
        $tenure = $this->findTenureByDate($group->id, $date);

        Transaction::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure ? $tenure->id : null,
            'type' => $type,
            'category' => $data['category'] ?? ucfirst($type),
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'date' => $date,
            'created_by' => auth()->id(),
        ]);

        return 1;
    }

    private function importProject(array $data, Group $group, array &$errors, int $row): int
    {
        if (empty($data['title'])) {
            $errors[] = "Row {$row}: Title required.";
            return 0;
        }

        $validTypes = ['land_purchase', 'land_rent', 'crop', 'other'];
        $projectType = in_array($data['type'] ?? '', $validTypes) ? $data['type'] : 'other';
        $startDate = $data['start_date'] ?? now()->format('Y-m-d');
        $tenure = $this->findTenureByDate($group->id, $startDate);

        Project::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure ? $tenure->id : null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $projectType,
            'investment_amount' => $data['investment_amount'] ?? 0,
            'profit_amount' => $data['profit_amount'] ?? 0,
            'status' => $data['status'] ?? 'planned',
            'start_date' => $startDate,
        ]);

        if (($data['investment_amount'] ?? 0) > 0) {
            Transaction::create([
                'group_id' => $group->id,
                'manager_tenure_id' => $tenure ? $tenure->id : null,
                'type' => 'expense',
                'category' => 'Project Investment',
                'amount' => $data['investment_amount'],
                'description' => "Investment in project: {$data['title']}",
                'date' => $startDate,
                'created_by' => auth()->id(),
            ]);
        }

        if (($data['profit_amount'] ?? 0) > 0) {
            Transaction::create([
                'group_id' => $group->id,
                'manager_tenure_id' => $tenure ? $tenure->id : null,
                'type' => 'income',
                'category' => 'Project Earning',
                'amount' => $data['profit_amount'],
                'description' => "Earning from project: {$data['title']}",
                'date' => $startDate,
                'created_by' => auth()->id(),
            ]);
        }

        return 1;
    }

    private function importFine(array $data, Group $group, array &$errors, int $row): int
    {
        if (empty($data['phone']) || empty($data['amount'])) {
            $errors[] = "Row {$row}: Phone and amount required.";
            return 0;
        }

        $user = User::where('phone', $data['phone'])->first();
        if (!$user) {
            $errors[] = "Row {$row}: User {$data['phone']} not found.";
            return 0;
        }

        Fine::create([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'fine_rule_id' => null,
            'amount' => $data['amount'],
            'reason' => $data['reason'] ?? 'Imported fine',
            'status' => $data['status'] ?? 'pending',
            'paid_at' => (!empty($data['paid_at']) && ($data['status'] ?? '') === 'paid') ? $data['paid_at'] : null,
        ]);

        return 1;
    }
}
