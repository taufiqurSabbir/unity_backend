<?php
// Generate RuleController and FineController

// 1. RuleController
$ruleCtrl = <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\GroupRule;
use Illuminate\Http\Request;

class RuleController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) return response()->json(['success' => false, 'message' => 'No group'], 404);
            
            $rules = GroupRule::where('group_id', $group->id)
                ->where('is_active', true)
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(fn($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'description' => $r->description,
                    'created_at' => $r->created_at->format('Y-m-d'),
                ]);

            return response()->json([
                'success' => true, 
                'data' => $rules,
                'is_manager' => $user->isActiveManager(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager can create rules.'], 403);
            }

            $request->validate(['title' => 'required|string|max:255', 'description' => 'nullable|string']);
            $group = $user->groups()->first();

            $rule = GroupRule::create([
                'group_id' => $group->id,
                'title' => $request->title,
                'description' => $request->description,
                'created_by' => $user->id,
            ]);

            return response()->json(['success' => true, 'message' => 'Rule created.', 'data' => $rule], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }

            $rule = GroupRule::findOrFail($id);
            $request->validate(['title' => 'required|string|max:255', 'description' => 'nullable|string']);
            $rule->update($request->only('title', 'description'));
            return response()->json(['success' => true, 'message' => 'Rule updated.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }

            GroupRule::findOrFail($id)->update(['is_active' => false]);
            return response()->json(['success' => true, 'message' => 'Rule deleted.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/RuleController.php', $ruleCtrl);
echo "Written: RuleController.php (" . strlen($ruleCtrl) . " bytes)\n";

// 2. FineController
$fineCtrl = <<<'PHP'
<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Models\FineRule;
use App\Models\MonthlyPayment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class FineController extends Controller
{
    // List all fines for members
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();
            if (!$group) return response()->json(['success' => false, 'message' => 'No group'], 404);

            $fines = Fine::where('group_id', $group->id)
                ->with('user:id,name,phone')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn($f) => [
                    'id' => $f->id,
                    'user_id' => $f->user_id,
                    'name' => $f->user->name,
                    'phone' => $f->user->phone,
                    'amount' => $f->amount,
                    'reason' => $f->reason,
                    'status' => $f->status,
                    'paid_at' => $f->paid_at?->format('Y-m-d'),
                    'created_at' => $f->created_at->format('Y-m-d'),
                ]);

            $totalPending = $fines->where('status', 'pending')->sum('amount');
            $totalPaid = $fines->where('status', 'paid')->sum('amount');

            return response()->json([
                'success' => true,
                'data' => $fines,
                'total_pending' => $totalPending,
                'total_paid' => $totalPaid,
                'is_manager' => $user->isActiveManager(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // List fine rules
    public function rules(Request $request)
    {
        try {
            $user = $request->user();
            $group = $user->groups()->first();

            $rules = FineRule::where('group_id', $group->id)
                ->where('is_active', true)
                ->get()
                ->map(fn($r) => [
                    'id' => $r->id,
                    'missed_payments_threshold' => $r->missed_payments_threshold,
                    'fine_amount' => $r->fine_amount,
                    'description' => $r->description,
                ]);

            return response()->json([
                'success' => true, 
                'data' => $rules,
                'is_manager' => $user->isActiveManager(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Create fine rule
    public function createRule(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }

            $request->validate([
                'missed_payments_threshold' => 'required|integer|min:1',
                'fine_amount' => 'required|numeric|min:1',
                'description' => 'nullable|string|max:255',
            ]);

            $group = $user->groups()->first();
            FineRule::create([
                'group_id' => $group->id,
                'missed_payments_threshold' => $request->missed_payments_threshold,
                'fine_amount' => $request->fine_amount,
                'description' => $request->description ?? 'Fine for missing ' . $request->missed_payments_threshold . ' payments',
                'created_by' => $user->id,
            ]);

            return response()->json(['success' => true, 'message' => 'Fine rule created.'], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Delete fine rule
    public function deleteRule(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }
            FineRule::findOrFail($id)->update(['is_active' => false]);
            return response()->json(['success' => true, 'message' => 'Fine rule removed.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Check and apply fines based on fine rules
    public function checkAndApply(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }

            $group = $user->groups()->first();
            $fineRules = FineRule::where('group_id', $group->id)->where('is_active', true)->get();
            if ($fineRules->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'No fine rules set.'], 400);
            }

            $members = $group->activeMembers()->get();
            $applied = 0;

            foreach ($fineRules as $rule) {
                foreach ($members as $member) {
                    // Count total pending/missing regular payments
                    $missedCount = MonthlyPayment::where('group_id', $group->id)
                        ->where('user_id', $member->id)
                        ->where('type', 'regular')
                        ->where('status', '!=', 'paid')
                        ->count();

                    if ($missedCount >= $rule->missed_payments_threshold) {
                        // Check if fine already applied for this rule + user combo
                        $exists = Fine::where('group_id', $group->id)
                            ->where('user_id', $member->id)
                            ->where('fine_rule_id', $rule->id)
                            ->exists();

                        if (!$exists) {
                            Fine::create([
                                'group_id' => $group->id,
                                'user_id' => $member->id,
                                'fine_rule_id' => $rule->id,
                                'amount' => $rule->fine_amount,
                                'reason' => "Missed {$missedCount} payment(s) - {$rule->description}",
                                'status' => 'pending',
                            ]);
                            $applied++;
                        }
                    }
                }
            }

            return response()->json([
                'success' => true, 
                'message' => $applied > 0 ? "{$applied} fine(s) applied." : "No new fines to apply.",
                'applied' => $applied,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Mark fine as paid
    public function payFine(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user->isActiveManager()) {
                return response()->json(['success' => false, 'message' => 'Only manager.'], 403);
            }

            $fine = Fine::findOrFail($id);
            if ($fine->status === 'paid') {
                $fine->update(['status' => 'pending', 'paid_at' => null, 'collected_by' => null]);
                return response()->json(['success' => true, 'message' => 'Fine reverted to pending.']);
            } else {
                $fine->update(['status' => 'paid', 'paid_at' => now(), 'collected_by' => $user->id]);
                return response()->json(['success' => true, 'message' => 'Fine marked as paid.']);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
PHP;

file_put_contents('G:/unity_saving/backend/app/Http/Controllers/Api/FineController.php', $fineCtrl);
echo "Written: FineController.php (" . strlen($fineCtrl) . " bytes)\n";

// 3. Update routes
$routesFile = 'G:/unity_saving/backend/routes/api.php';
$routes = file_get_contents($routesFile);

if (strpos($routes, 'RuleController') === false) {
    $routes = str_replace(
        "use App\\Http\\Controllers\\Api\\BoostController;",
        "use App\\Http\\Controllers\\Api\\BoostController;\nuse App\\Http\\Controllers\\Api\\RuleController;\nuse App\\Http\\Controllers\\Api\\FineController;",
        $routes
    );

    $routes = str_replace(
        "    Route::post('/boosts/reject', [BoostController::class, 'reject']);\n});",
        "    Route::post('/boosts/reject', [BoostController::class, 'reject']);\n\n    // Group Rules\n    Route::get('/rules', [RuleController::class, 'index']);\n    Route::post('/rules', [RuleController::class, 'store']);\n    Route::put('/rules/{id}', [RuleController::class, 'update']);\n    Route::delete('/rules/{id}', [RuleController::class, 'destroy']);\n\n    // Fines\n    Route::get('/fines', [FineController::class, 'index']);\n    Route::get('/fine-rules', [FineController::class, 'rules']);\n    Route::post('/fine-rules', [FineController::class, 'createRule']);\n    Route::delete('/fine-rules/{id}', [FineController::class, 'deleteRule']);\n    Route::post('/fines/check', [FineController::class, 'checkAndApply']);\n    Route::post('/fines/{id}/pay', [FineController::class, 'payFine']);\n});",
        $routes
    );

    file_put_contents($routesFile, $routes);
    echo "Updated: api.php routes\n";
}
else {
    echo "Routes already exist\n";
}

echo "Done! All controllers and routes ready.\n";
