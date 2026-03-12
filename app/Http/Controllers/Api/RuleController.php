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