<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\Concerns\TenantContext;
use App\Models\Event;
use App\Models\HealthcareContact;
use App\Models\MaintenanceBill;
use App\Models\Notice;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::firstOrCreate(['id' => 1], [
            'name' => 'Shingapore Radhakunj',
            'slug' => 'ashoka-enclave',
            'is_active' => true,
        ]);
        TenantContext::set(1);

        // ---------- Roles (permission matrix shown on the Roles screen) ----------
        $roles = [
            ['name' => 'President', 'color' => '#B8863E', 'permissions' => [
                'View residents', 'Manage residents', 'Manage bills', 'Manage complaints',
                'Post notices', 'Manage events', 'View reports', 'Manage roles',
            ]],
            ['name' => 'Committee Member', 'color' => '#1F4D42', 'permissions' => [
                'View residents', 'Manage complaints', 'Post notices', 'Manage events', 'View reports',
            ]],
            ['name' => 'Resident', 'color' => '#5B6472', 'permissions' => [
                'View residents',
            ]],
            ['name' => 'Security', 'color' => '#B8483A', 'permissions' => [
                'View residents',
            ]],
        ];
        foreach ($roles as $r) {
            Role::updateOrCreate(['name' => $r['name']], $r);
        }

        // ---------- Admin / President account ----------
        $admin = User::updateOrCreate(
            ['mobile' => '9800000001'],
            [
                'name' => 'Rajesh Sharma',
                'email' => 'rajesh.sharma@email.com',
                'password' => Hash::make('password'),
                'role' => 'president',
                'house_no' => 'A-101',
                'block' => 'A',
                'members_count' => 4,
                'address' => 'A-101, Shingapore Radhakunj, Bhopal, MP',
                'status' => 'approved',
                'card_no' => 'AE-0101-22',
                'member_since' => '2022-03-01',
            ]
        );

        // ---------- Sample approved residents ----------
        $residents = [
            ['name' => 'Priya Kapoor', 'mobile' => '9800000002', 'house_no' => 'B-207', 'block' => 'B'],
            ['name' => 'Sunil Kohli', 'mobile' => '9800000003', 'house_no' => 'D-412', 'block' => 'D'],
            ['name' => 'Nisha Thakur', 'mobile' => '9800000004', 'house_no' => 'A-215', 'block' => 'A'],
            ['name' => 'Amit Verma', 'mobile' => '9800000005', 'house_no' => 'C-310', 'block' => 'C'],
        ];
        $residentModels = [];
        foreach ($residents as $r) {
            $residentModels[] = User::updateOrCreate(
                ['mobile' => $r['mobile']],
                [
                    'name' => $r['name'],
                    'password' => Hash::make('welcome123'),
                    'role' => 'resident',
                    'house_no' => $r['house_no'],
                    'block' => $r['block'],
                    'members_count' => rand(2, 5),
                    'status' => 'approved',
                    'card_no' => 'AE-'.substr($r['house_no'], -3).'-23',
                    'member_since' => now()->subMonths(rand(3, 30)),
                ]
            );
        }

        // ---------- Pending registrations (for the approvals panel) ----------
        User::updateOrCreate(
            ['mobile' => '9800000006'],
            [
                'name' => 'Karan Mehta',
                'password' => Hash::make('welcome123'),
                'role' => 'resident',
                'house_no' => 'E-118',
                'status' => 'pending',
            ]
        );
        User::updateOrCreate(
            ['mobile' => '9800000007'],
            [
                'name' => 'Sara Iyer',
                'password' => Hash::make('welcome123'),
                'role' => 'resident',
                'house_no' => 'B-303',
                'status' => 'pending',
            ]
        );

        // ---------- Maintenance bills ----------
        foreach ($residentModels as $i => $resident) {
            MaintenanceBill::updateOrCreate(
                ['user_id' => $resident->id, 'period' => now()->format('F Y')],
                [
                    'amount' => 2500,
                    'due_date' => now()->addDays(10),
                    'status' => $i % 2 === 0 ? 'paid' : 'pending',
                    'paid_at' => $i % 2 === 0 ? now()->subDays(2) : null,
                    'receipt_no' => $i % 2 === 0 ? 'RCPT-'.now()->format('ymd').'-'.$resident->id : null,
                ]
            );
        }

        // ---------- Complaints ----------
        Complaint::updateOrCreate(
            ['user_id' => $residentModels[0]->id, 'title' => 'Leaking pipe in basement parking'],
            ['category' => 'plumbing', 'status' => 'progress', 'description' => 'Water leakage near slot B-14, needs urgent attention.']
        );
        Complaint::updateOrCreate(
            ['user_id' => $residentModels[1]->id, 'title' => 'Streetlight not working near Block D'],
            ['category' => 'electrical', 'status' => 'pending', 'description' => 'The streetlight outside D-412 has been off for 3 days.']
        );

        // ---------- Notices ----------
        Notice::updateOrCreate(
            ['title' => 'Water supply maintenance on Sunday'],
            ['body' => 'Water supply will be interrupted from 10 AM to 2 PM for tank cleaning.', 'tag' => 'Maintenance', 'posted_by' => $admin->id]
        );
        Notice::updateOrCreate(
            ['title' => 'Annual Independence Day celebration'],
            ['body' => 'Join us at the clubhouse for flag hoisting and cultural events.', 'tag' => 'Event', 'posted_by' => $admin->id]
        );

        // ---------- Events ----------
        $event = Event::updateOrCreate(
            ['title' => 'Independence Day Celebration'],
            [
                'description' => 'Flag hoisting, cultural performances, and breakfast for all residents.',
                'location' => 'Clubhouse Lawn',
                'event_date' => now()->addDays(15),
                'amount_type' => 'fixed',
                'amount' => 200,
                'created_by' => $admin->id,
            ]
        );
        $event->organisers()->updateOrCreate(['name' => 'Priya Kapoor'], ['mobile' => '9800000002']);

        // ---------- Healthcare contacts ----------
        HealthcareContact::updateOrCreate(['name' => 'City Care Hospital'], ['category' => 'hospital', 'phone' => '0755-4000111', 'address' => '2 km from main gate']);
        HealthcareContact::updateOrCreate(['name' => 'Rapid Ambulance Service'], ['category' => 'ambulance', 'phone' => '108', 'address' => '24x7 service']);
        HealthcareContact::updateOrCreate(['name' => 'Wellness Pharmacy'], ['category' => 'pharmacy', 'phone' => '0755-4000222', 'address' => 'Opposite Block A gate']);

        $this->call(SuperAdminSeeder::class);
        $this->call(TenantModuleSeeder::class);
        $this->call(StateSeeder::class);
    }
}
