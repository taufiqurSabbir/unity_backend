<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * List transactions with filters
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $group = $user->groups()->first();

        if (!$group) {
            return response()->json(['success' => false, 'message' => 'No group found.'], 404);
        }

        $query = Transaction::where('group_id', $group->id)
            ->with(['creator', 'managerTenure.user']);

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('tenure_id')) {
            $query->where('manager_tenure_id', $request->tenure_id);
        }

        if ($request->has('from_date')) {
            $query->where('date', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->where('date', '<=', $request->to_date);
        }

        $transactions = $query->orderBy('date', 'desc')->paginate(20);

        // Summary
        $totalIncome = Transaction::where('group_id', $group->id)->income()->sum('amount');
        $totalExpense = Transaction::where('group_id', $group->id)->expense()->sum('amount');

        return response()->json([
            'success' => true,
            'summary' => [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
            ],
            'data' => $transactions,
            'is_manager' => $user->isActiveManager(),
        ]);
    }

    /**
     * Create transaction (Manager only)
     */
    public function store(Request $request)
    {
        $manager = $request->user();

        if (!$manager->isActiveManager()) {
            return response()->json(['success' => false, 'message' => 'Only active manager can add transactions.'], 403);
        }

        $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'sometimes|nullable|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'sometimes|nullable|string',
            'date' => 'required|date',
        ]);

        $group = $manager->groups()->first();
        $tenure = $manager->activeManagerTenure();

        $transaction = Transaction::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure->id,
            'type' => $request->type,
            'category' => $request->category,
            'amount' => $request->amount,
            'description' => $request->description,
            'date' => $request->date,
            'created_by' => $manager->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaction recorded.',
            'data' => $transaction,
        ], 201);
    }
}
