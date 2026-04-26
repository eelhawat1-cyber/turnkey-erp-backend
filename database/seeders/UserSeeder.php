<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'       => 'Super Admin',
                'name_ar'    => 'المدير العام',
                'email'      => 'admin@turnkey-erp.com',
                'password'   => 'password',
                'job_title'  => 'System Administrator',
                'role'       => 'super_admin',
            ],
            [
                'name'       => 'Ahmed Al-Rashid',
                'name_ar'    => 'أحمد الراشد',
                'email'      => 'procurement@turnkey-erp.com',
                'password'   => 'password',
                'job_title'  => 'Procurement Manager',
                'role'       => 'procurement_manager',
            ],
            [
                'name'       => 'Khalid Al-Omar',
                'name_ar'    => 'خالد العمر',
                'email'      => 'projects@turnkey-erp.com',
                'password'   => 'password',
                'job_title'  => 'Project Manager',
                'role'       => 'project_manager',
            ],
            [
                'name'       => 'Sara Al-Mutairi',
                'name_ar'    => 'سارة المطيري',
                'email'      => 'warehouse@turnkey-erp.com',
                'password'   => 'password',
                'job_title'  => 'Warehouse Manager',
                'role'       => 'warehouse_manager',
            ],
            [
                'name'       => 'Mohammed Al-Zahrani',
                'name_ar'    => 'محمد الزهراني',
                'email'      => 'finance@turnkey-erp.com',
                'password'   => 'password',
                'job_title'  => 'Finance Manager',
                'role'       => 'finance_manager',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::firstOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'company_id' => 1,
                    'password'   => Hash::make($data['password']),
                    'is_active'  => true,
                ])
            );

            $user->syncRoles([$role]);
        }

        $this->command->info('Users seeded. Default password: password');
    }
}
