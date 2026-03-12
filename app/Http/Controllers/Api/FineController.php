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