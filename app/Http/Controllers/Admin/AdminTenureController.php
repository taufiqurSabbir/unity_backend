<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\ManagerTenure;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AdminTenureController extends Controller
{
    public function index()
    {
        $tenures = ManagerTenure::with(['user', 'group'])
            ->withCount('payments')
            ->orderBy('start_date', 'desc')
            ->get();

        $members = User::role('member')->where('is_active', true)->get();

        return view('admin.tenures.index', compact('tenures', 'members'));
    }

    public function assign(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
        ]);

        $group = Group::first();

        // Deactivate current manager tenure
        ManagerTenure::where('group_id', $group->id)
            ->where('is_active', true)
            ->update([
            'is_active' => false,
            'end_date' => Carbon::parse($request->start_date)->subDay(),
        ]);

        // Remove manager role from old manager
        $oldManagers = User::role('manager')->get();
        foreach ($oldManagers as $old) {
            $old->removeRole('manager');
        }

        // Create new tenure
        ManagerTenure::create([
            'group_id' => $group->id,
            'user_id' => $request->user_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => true,
        ]);

        // Assign manager role
        $newManager = User::find($request->user_id);
        $newManager->assignRole('manager');

        return redirect()->route('admin.tenures.index')
            ->with('success', 'Manager assigned successfully.');
    }

    public function endTenure(ManagerTenure $tenure)
    {
        $tenure->update([
            'is_active' => false,
            'end_date' => now(),
        ]);

        $tenure->user->removeRole('manager');

        return back()->with('success', 'Manager tenure ended.');
    }

    public function report(ManagerTenure $tenure)
    {
        $tenure->load(['user', 'payments.user', 'projects.expenses', 'transactions']);

        $paymentsByMonth = $tenure->payments
            ->groupBy(fn($p) => $p->month->format('Y-m'))
            ->sortKeysDesc();

        return view('admin.tenures.report', compact('tenure', 'paymentsByMonth'));
    }
}
