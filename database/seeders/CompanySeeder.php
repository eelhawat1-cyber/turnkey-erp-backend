<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::firstOrCreate(
            ['id' => 1],
            [
                'name'     => 'Turnkey Electrical Contracting Co.',
                'name_ar'  => 'شركة مقاولات كهربائية تسليم مفتاح',
                'email'    => 'info@turnkey-erp.com',
                'phone'    => '+966500000000',
                'city'     => 'Riyadh',
                'country'  => 'SA',
                'currency' => 'SAR',
            ]
        );
    }
}
