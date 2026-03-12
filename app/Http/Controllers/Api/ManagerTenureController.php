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