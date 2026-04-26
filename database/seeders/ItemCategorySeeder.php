<?php

namespace Database\Seeders;

use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

class ItemCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Cables & Wires',
                'name_ar' => 'كابلات وأسلاك',
                'code' => 'CAB',
                'children' => [
                    ['name' => 'Power Cables',     'name_ar' => 'كابلات قوى',         'code' => 'CAB-PWR'],
                    ['name' => 'Control Cables',   'name_ar' => 'كابلات تحكم',        'code' => 'CAB-CTL'],
                    ['name' => 'Data Cables',      'name_ar' => 'كابلات بيانات',      'code' => 'CAB-DAT'],
                    ['name' => 'Fiber Optic',      'name_ar' => 'كابلات ألياف ضوئية', 'code' => 'CAB-FO'],
                ],
            ],
            [
                'name' => 'Switchgear & Panels',
                'name_ar' => 'لوحات ومفاتيح كهربائية',
                'code' => 'SWG',
                'children' => [
                    ['name' => 'LV Switchboards',   'name_ar' => 'لوحات جهد منخفض',  'code' => 'SWG-LV'],
                    ['name' => 'MV Switchgear',      'name_ar' => 'لوحات جهد متوسط', 'code' => 'SWG-MV'],
                    ['name' => 'Distribution Boards','name_ar' => 'لوحات توزيع',      'code' => 'SWG-DB'],
                    ['name' => 'Control Panels',     'name_ar' => 'لوحات تحكم',       'code' => 'SWG-CP'],
                ],
            ],
            [
                'name' => 'Conduits & Fittings',
                'name_ar' => 'أنابيب ومستلزمات',
                'code' => 'CON',
                'children' => [
                    ['name' => 'GI Conduits',    'name_ar' => 'أنابيب حديد مجلفن', 'code' => 'CON-GI'],
                    ['name' => 'PVC Conduits',   'name_ar' => 'أنابيب PVC',        'code' => 'CON-PVC'],
                    ['name' => 'Cable Trays',    'name_ar' => 'مسارات كابلات',     'code' => 'CON-CT'],
                    ['name' => 'Cable Ladders',  'name_ar' => 'سلالم كابلات',      'code' => 'CON-CL'],
                ],
            ],
            [
                'name' => 'Transformers',
                'name_ar' => 'محولات كهربائية',
                'code' => 'TRF',
                'children' => [
                    ['name' => 'Distribution Transformers', 'name_ar' => 'محولات توزيع',   'code' => 'TRF-DIS'],
                    ['name' => 'Dry Type Transformers',     'name_ar' => 'محولات جافة',    'code' => 'TRF-DRY'],
                ],
            ],
            [
                'name' => 'Lighting',
                'name_ar' => 'إضاءة',
                'code' => 'LGT',
                'children' => [
                    ['name' => 'Indoor Lighting',   'name_ar' => 'إضاءة داخلية',  'code' => 'LGT-IN'],
                    ['name' => 'Outdoor Lighting',  'name_ar' => 'إضاءة خارجية', 'code' => 'LGT-OUT'],
                    ['name' => 'Emergency Lighting','name_ar' => 'إضاءة طوارئ',  'code' => 'LGT-EM'],
                ],
            ],
            [
                'name' => 'Consumables & Safety',
                'name_ar' => 'مستهلكات ومعدات السلامة',
                'code' => 'CSM',
                'children' => [
                    ['name' => 'PPE',       'name_ar' => 'معدات الوقاية الشخصية', 'code' => 'CSM-PPE'],
                    ['name' => 'Tools',     'name_ar' => 'أدوات',                 'code' => 'CSM-TL'],
                    ['name' => 'Chemicals', 'name_ar' => 'مواد كيميائية',          'code' => 'CSM-CHM'],
                ],
            ],
        ];

        foreach ($categories as $cat) {
            $children = $cat['children'] ?? [];
            unset($cat['children']);

            $parent = ItemCategory::firstOrCreate(
                ['code' => $cat['code'], 'company_id' => 1],
                array_merge($cat, ['company_id' => 1])
            );

            foreach ($children as $child) {
                ItemCategory::firstOrCreate(
                    ['code' => $child['code'], 'company_id' => 1],
                    array_merge($child, ['company_id' => 1, 'parent_id' => $parent->id])
                );
            }
        }

        $this->command->info('Item categories seeded.');
    }
}
