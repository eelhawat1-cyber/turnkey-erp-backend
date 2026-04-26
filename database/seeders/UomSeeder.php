<?php

namespace Database\Seeders;

use App\Models\UnitOfMeasure;
use Illuminate\Database\Seeder;

class UomSeeder extends Seeder
{
    public function run(): void
    {
        $uoms = [
            ['name' => 'Piece',       'name_ar' => 'قطعة',       'symbol' => 'PC'],
            ['name' => 'Meter',       'name_ar' => 'متر',         'symbol' => 'M'],
            ['name' => 'Meter Square','name_ar' => 'متر مربع',   'symbol' => 'M²'],
            ['name' => 'Meter Cubic', 'name_ar' => 'متر مكعب',   'symbol' => 'M³'],
            ['name' => 'Kilogram',    'name_ar' => 'كيلوغرام',   'symbol' => 'KG'],
            ['name' => 'Ton',         'name_ar' => 'طن',           'symbol' => 'TON'],
            ['name' => 'Liter',       'name_ar' => 'لتر',          'symbol' => 'L'],
            ['name' => 'Box',         'name_ar' => 'صندوق',        'symbol' => 'BOX'],
            ['name' => 'Roll',        'name_ar' => 'بكرة',         'symbol' => 'ROLL'],
            ['name' => 'Set',         'name_ar' => 'طقم',          'symbol' => 'SET'],
            ['name' => 'Pair',        'name_ar' => 'زوج',          'symbol' => 'PAIR'],
            ['name' => 'Lot',         'name_ar' => 'دفعة',         'symbol' => 'LOT'],
            ['name' => 'Hour',        'name_ar' => 'ساعة',         'symbol' => 'HR'],
            ['name' => 'Day',         'name_ar' => 'يوم',          'symbol' => 'DAY'],
            ['name' => 'Lump Sum',    'name_ar' => 'مبلغ إجمالي', 'symbol' => 'LS'],
        ];

        foreach ($uoms as $uom) {
            UnitOfMeasure::firstOrCreate(
                ['symbol' => $uom['symbol'], 'company_id' => 1],
                array_merge($uom, ['company_id' => 1, 'is_active' => true])
            );
        }

        $this->command->info('Units of measure seeded.');
    }
}
