<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\ManagerTenure;
use App\Models\MonthlyPayment;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        $adminRole = Role::create(['name' => 'admin']);
        $managerRole = Role::create(['name' => 'manager']);
        $memberRole = Role::create(['name' => 'member']);

        // Create admin user
        $admin = User::create([
            'name' => 'Admin',
            'phone' => '01700000000',
            'email' => 'admin@unitysaving.com',
            'password' => Hash::make('password'),
            'is_active' => true,
            'joined_at' => now(),
        ]);
        $admin->assignRole('admin');

        // Create group
        $group = Group::create([
            'name' => 'Unity Saving Group',
            'monthly_amount' => 1000.00,
            'description' => 'Our group savings for land investment and crop projects.',
            'created_by' => $admin->id,
        ]);

        // Create sample members
        $members = [];
        $names = [
            'Rahim Uddin', 'Karim Hossain', 'Jabbar Ali',
            'Salam Ahmed', 'Hanif Miah', 'Rashid Khan',
            'Faruk Islam', 'Nasir Uddin', 'Belal Hossain',
            'Jamal Mia',
        ];
        $phones = [
            '01711111111', '01722222222', '01733333333',
            '01744444444', '01755555555', '01766666666',
            '01777777777', '01788888888', '01799999999',
            '01710101010',
        ];

        foreach ($names as $i => $name) {
            $user = User::create([
                'name' => $name,
                'phone' => $phones[$i],
                'password' => Hash::make('password'),
                'is_active' => true,
                'joined_at' => Carbon::now()->subMonths(6),
            ]);
            $user->assignRole('member');
            $members[] = $user;

            // Add to group
            $group->members()->attach($user->id, [
                'status' => 'active',
                'joined_at' => Carbon::now()->subMonths(6),
            ]);
        }

        // Also add admin to group
        $group->members()->attach($admin->id, [
            'status' => 'active',
            'joined_at' => Carbon::now()->subMonths(6),
        ]);

        // Create a manager tenure (first member is manager)
        $manager = $members[0];
        $manager->assignRole('manager');

        $tenure = ManagerTenure::create([
            'group_id' => $group->id,
            'user_id' => $manager->id,
            'start_date' => Carbon::now()->subMonths(3),
            'end_date' => Carbon::now()->addMonths(9),
            'is_active' => true,
            'notes' => 'First manager assignment.',
        ]);

        // Create sample monthly payments for the last 3 months
        $allMembers = array_merge([$admin], $members);
        for ($m = 3; $m >= 1; $m--) {
            $month = Carbon::now()->subMonths($m)->startOfMonth();
            foreach ($allMembers as $member) {
                $isPaid = rand(0, 10) > 1; // 90% chance paid
                MonthlyPayment::create([
                    'group_id' => $group->id,
                    'user_id' => $member->id,
                    'manager_tenure_id' => $tenure->id,
                    'amount' => $group->monthly_amount,
                    'month' => $month,
                    'status' => $isPaid ? 'paid' : 'pending',
                    'paid_at' => $isPaid ? $month->copy()->addDays(rand(1, 15)) : null,
                    'collected_by' => $isPaid ? $manager->id : null,
                ]);
            }
        }

        // Create a sample project
        $project = Project::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure->id,
            'title' => 'Rice Cultivation - Season 1',
            'description' => 'Rented 2 bigha land for Boro rice cultivation.',
            'type' => 'crop',
            'investment_amount' => 15000.00,
            'profit_amount' => 8000.00,
            'status' => 'completed',
            'start_date' => Carbon::now()->subMonths(3),
            'end_date' => Carbon::now()->subMonth(),
        ]);

        $project->expenses()->create([
            'title' => 'Seed Purchase',
            'amount' => 3000.00,
            'date' => Carbon::now()->subMonths(3),
        ]);
        $project->expenses()->create([
            'title' => 'Fertilizer',
            'amount' => 2500.00,
            'date' => Carbon::now()->subMonths(2),
        ]);
        $project->expenses()->create([
            'title' => 'Labor Cost',
            'amount' => 4000.00,
            'date' => Carbon::now()->subMonths(2),
        ]);

        // Create an active project
        Project::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure->id,
            'title' => 'Land Purchase - Rampal',
            'description' => 'Purchasing agricultural land in Rampal area.',
            'type' => 'land_purchase',
            'investment_amount' => 50000.00,
            'status' => 'active',
            'start_date' => Carbon::now()->subMonth(),
        ]);

        // Create sample transactions
        Transaction::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure->id,
            'type' => 'income',
            'category' => 'Crop Sale',
            'amount' => 23000.00,
            'description' => 'Sold 20 maunds of rice from Season 1.',
            'date' => Carbon::now()->subMonth(),
            'created_by' => $manager->id,
        ]);

        Transaction::create([
            'group_id' => $group->id,
            'manager_tenure_id' => $tenure->id,
            'type' => 'expense',
            'category' => 'Land Registration',
            'amount' => 5000.00,
            'description' => 'Registration fees for Rampal land.',
            'date' => Carbon::now()->subWeeks(2),
            'created_by' => $manager->id,
        ]);

        $this->command->info('✅ Demo data seeded successfully!');
        $this->command->info('Admin: 01700000000 / password');
        $this->command->info('Manager: 01711111111 / password');
        $this->command->info('Member: 01722222222 / password');
    }
}
