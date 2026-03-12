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