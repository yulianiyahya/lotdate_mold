<?php

namespace Database\Seeders;

use App\Models\Mold;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MoldDummySeeder extends Seeder
{
    public function run(): void
    {
        $pic = User::where('role', '!=', 'Atasan')->first() ?? User::first();
        $today = Carbon::today();

        // [nama, selisih hari jatuh tempo dari hari ini, lead time, satuan, status yang diharapkan]
        $rows = [
            ['Normal - 200 hari lagi',        200, 1, 'Month', 'NORMAL'],
            ['Normal - 120 hari lagi',        120, 2, 'Month', 'NORMAL'],
            ['Normal - batas (8 hari, lead 7 hari)', 8, 7, 'Day', 'NORMAL'],
            ['Warning - 10 hari lagi',         10, 1, 'Month', 'WARNING'],
            ['Warning - 25 hari lagi',         25, 1, 'Month', 'WARNING'],
            ['Warning - batas (7 hari, lead 7 hari)', 7, 7, 'Day', 'WARNING'],
            ['Warning - jatuh tempo hari ini',  0, 7, 'Day', 'WARNING'],
            ['Expired - kemarin',              -1, 1, 'Month', 'EXPIRED'],
            ['Expired - 15 hari lalu',        -15, 1, 'Month', 'EXPIRED'],
            ['Expired - 90 hari lalu',        -90, 1, 'Month', 'EXPIRED'],
        ];

        foreach ($rows as $i => [$name, $offset, $lead, $unit, $expected]) {
            $due = $today->copy()->addDays($offset);

            Mold::create([
                'part_name'          => "[DUMMY] {$name}",
                'part_no'            => 'DMY-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'category'           => $i % 2 ? 'Inject' : 'Blow',
                'spec'               => 'Dummy spec',
                'type'               => 'Dummy',
                'location'           => 'Rak Uji',
                'kebutuhan'          => 1,
                'supplier'           => 'Supplier Uji',
                'pic_id'             => $pic?->id,
                'frequency_value'    => 1,
                'frequency_unit'     => 'Year',
                'lead_time_value'    => $lead,
                'lead_time_unit'     => $unit,
                'last_replaced_date' => $due->copy()->subYear(),
                'next_due_date'      => $due,
                'reminder_sent_at'   => null,
                'is_active'          => true,
            ]);

            $this->command?->info(str_pad($expected, 8) . " | {$name} | jatuh tempo {$due->format('d/m/Y')}");
        }
    }
}