<?php

namespace Database\Seeders;

use App\Models\InvoicingType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoicingTypeSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'Normal', 'color' => 'primary', 'counts_for_goal' => true, 'sort_order' => 10],
            ['name' => 'Contrato', 'color' => 'success', 'counts_for_goal' => true, 'sort_order' => 20],
            ['name' => 'Cortesia', 'color' => 'gray', 'counts_for_goal' => false, 'sort_order' => 30],
            ['name' => 'Permuta', 'color' => 'warning', 'counts_for_goal' => false, 'sort_order' => 40],
            ['name' => 'Bonificação', 'color' => 'info', 'counts_for_goal' => false, 'sort_order' => 50],
            ['name' => 'Compensação', 'color' => 'danger', 'counts_for_goal' => false, 'sort_order' => 60],
        ];

        foreach ($defaults as $row) {
            InvoicingType::firstOrCreate(
                ['name' => $row['name']],
                [
                    'color' => $row['color'],
                    'counts_for_goal' => $row['counts_for_goal'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        // Vincula PIs antigas sem tipo de faturamento como "Normal"
        if (Schema::hasTable('insertion_orders') && Schema::hasColumn('insertion_orders', 'invoicing_type_id')) {
            $defaultId = InvoicingType::defaultId();
            if ($defaultId) {
                DB::table('insertion_orders')
                    ->whereNull('invoicing_type_id')
                    ->update(['invoicing_type_id' => $defaultId]);
            }
        }
    }
}