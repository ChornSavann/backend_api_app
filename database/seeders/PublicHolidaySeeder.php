<?php

namespace Database\Seeders;

use App\Models\HR\PublicHoliday;
use Illuminate\Database\Seeder;

class PublicHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            ['title_kh' => 'ទិវាចូលឆ្នាំសកល', 'title_en' => 'International New Year Day', 'holiday_date' => '2026-01-01'],
            ['title_kh' => 'ទិវាជ័យជម្នះលើរបបប្រល័យពូជសាសន៍', 'title_en' => 'Victory over Genocide Day', 'holiday_date' => '2026-01-07'],
            ['title_kh' => 'ទិវាអន្តរជាតិនារី', 'title_en' => 'International Women\'s Day', 'holiday_date' => '2026-03-08'],
            ['title_kh' => 'ពិធីបុណ្យចូលឆ្នាំថ្មី ប្រពៃណីជាតិ (ថ្ងៃទី១)', 'title_en' => 'Khmer New Year Day 1', 'holiday_date' => '2026-04-14'],
            ['title_kh' => 'ពិធីបុណ្យចូលឆ្នាំថ្មី ប្រពៃណីជាតិ (ថ្ងៃទី២)', 'title_en' => 'Khmer New Year Day 2', 'holiday_date' => '2026-04-15'],
            ['title_kh' => 'ពិធីបុណ្យចូលឆ្នាំថ្មី ប្រពៃណីជាតិ (ថ្ងៃទី៣)', 'title_en' => 'Khmer New Year Day 3', 'holiday_date' => '2026-04-16'],
            ['title_kh' => 'ទិវាពលកម្មអន្តរជាតិ', 'title_en' => 'International Labor Day', 'holiday_date' => '2026-05-01'],
            ['title_kh' => 'ពិធីបុណ្យវិសាខបូជា', 'title_en' => 'Visak Bochea Day', 'holiday_date' => '2026-05-01'],
            ['title_kh' => 'ព្រះរាជពិធីច្រត់ព្រះនង្គ័ល', 'title_en' => 'Royal Plowing Ceremony', 'holiday_date' => '2026-05-05'],
            ['title_kh' => 'ព្រះរាជពិធីបុណ្យចម្រើនព្រះជន្ម ព្រះមហាក្សត្រ', 'title_en' => 'King Norodom Sihamoni\'s Birthday', 'holiday_date' => '2026-05-14'],
            ['title_kh' => 'ទិវាជាតិនៃការចងចាំ', 'title_en' => 'National Day of Remembrance', 'holiday_date' => '2026-05-20'],
            ['title_kh' => 'ព្រះរាជពិធីបុណ្យចម្រើនព្រះជន្ម សម្តេចព្រះមហាក្សត្រី', 'title_en' => 'Queen Mother\'s Birthday', 'holiday_date' => '2026-06-18'],
            ['title_kh' => 'ទិវាប្រកាសរដ្ឋធម្មនុញ្ញ', 'title_en' => 'Constitutional Day', 'holiday_date' => '2026-09-24'],
            ['title_kh' => 'ពិធីបុណ្យភ្ជុំបិណ្ឌ (ថ្ងៃទី១)', 'title_en' => 'Pchum Ben Day 1', 'holiday_date' => '2026-10-10'],
            ['title_kh' => 'ពិធីបុណ្យភ្ជុំបិណ្ឌ (ថ្ងៃទី២)', 'title_en' => 'Pchum Ben Day 2', 'holiday_date' => '2026-10-11'],
            ['title_kh' => 'ពិធីបុណ្យភ្ជុំបិណ្ឌ (ថ្ងៃទី៣)', 'title_en' => 'Pchum Ben Day 3', 'holiday_date' => '2026-10-12'],
            ['title_kh' => 'ទិវាប្រារព្ធពិធីគោរពព្រះវិញ្ញាណក្ខន្ធ ព្រះបរមរតនកោដ្ឋ', 'title_en' => 'Commemoration Day of King Father', 'holiday_date' => '2026-10-15'],
            ['title_kh' => 'ព្រះរាជពិធីគ្រងព្រះបរមរាជសម្បត្តិ', 'title_en' => 'Coronation Day of King Sihamoni', 'holiday_date' => '2026-10-29'],
            ['title_kh' => 'ទិវាបុណ្យឯករាជ្យជាតិ', 'title_en' => 'Independence Day', 'holiday_date' => '2026-11-09'],
            ['title_kh' => 'ព្រះរាជពិធីបុណ្យអុំទូក (ថ្ងៃទី១)', 'title_en' => 'Water Festival Day 1', 'holiday_date' => '2026-11-23'],
            ['title_kh' => 'ព្រះរាជពិធីបុណ្យអុំទូក (ថ្ងៃទី២)', 'title_en' => 'Water Festival Day 2', 'holiday_date' => '2026-11-24'],
            ['title_kh' => 'ព្រះរាជពិធីបុណ្យអុំទូក (ថ្ងៃទី៣)', 'title_en' => 'Water Festival Day 3', 'holiday_date' => '2026-11-25'],
        ];

        foreach ($holidays as $item) {
            PublicHoliday::updateOrCreate(
                ['holiday_date' => $item['holiday_date']],
                [
                    'title_kh' => $item['title_kh'],
                    'title_en' => $item['title_en'],
                    'year' => 2026,
                    'is_paid' => true,
                ]
            );
        }
    }
}