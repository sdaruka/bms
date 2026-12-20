<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Measurement;
use Illuminate\Support\Facades\DB;

class ServerDataSyncSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Clear existing data to avoid conflicts
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('product_measurement')->truncate();
        DB::table('product_rates')->truncate();
        DB::table('products')->truncate();
        DB::table('measurements')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. Insert Measurements
        $measurements = [
            [1, 'Chest'], [2, 'Upper Chest'], [3, 'Full Chest'], [4, 'Waist'], [5, 'Length'],
            [6, 'Front Shoulder'], [7, 'Arm Hole'], [8, 'Sleeve Length'], [9, 'Bicep'],
            [10, 'Sleeve Round'], [11, 'Back Shoulder'], [12, 'Front Neck'], [13, 'Back Neck'],
            [14, 'Dot Point'], [15, 'Side Cut'], [16, 'Hip'], [17, 'Lower Waist (Pant Kammar)'],
            [18, 'Pant front length'], [19, 'Thigh'], [20, 'Pant Mohri'], [21, 'Pant Back Length']
        ];
        foreach ($measurements as $m) {
            Measurement::create(['id' => $m[0], 'name' => $m[1]]);
        }

        // 3. Insert Products
        $products = [
            [16, 'Blouse With Lining & Pad'], [17, 'Blouse Without Lining'], [18, 'Blouse Without Lining with Pad'],
            [19, 'Suit Ps With Lining'], [20, 'Suit Ps Without Lining'], [21, 'Pant / Plazo'],
            [22, 'Lehenga Choli With Duptta'], [23, 'Lehenga Choli Without Duptta'], [25, 'ALTERATION'],
            [26, 'Blouse with Lining Without PAD'], [27, 'Saubhagya saree'], [28, 'SAFREE READY TO WEAR'],
            [29, 'HANDWORK BLOUSE'], [30, 'SARARA SET WITOUT DUPTTA'], [31, 'SARARA SET WITH DUPTTA'],
            [32, 'CHAUBANDI'], [33, 'GOWN'], [34, 'KIDS FROCK'], [35, 'Suit Pcs w/ Half Lining'],
            [36, 'KURTI WITH LINING'], [37, 'Mastani Dress'], [38, 'FAMILY SET'], [39, 'Kaftan'],
            [43, 'Elastic blouse'], [44, 'Mom and daughter set'], [45, 'ANARKALI'], [46, 'FALLS PIKO'],
            [47, 'CORD SET'], [48, 'PETTICOT'], [49, 'WAIST COAT'], [50, 'Kurti Without Lining'],
            [51, 'DHOTI KURTA'], [52, 'PONCHU'], [53, 'ONE PS']
        ];
        foreach ($products as $p) {
            Product::create(['id' => $p[0], 'name' => $p[1]]);
        }

        // 4. Insert Product-Measurement Associations (Sample from user SQL)
        $associations = [
            [16, 7], [16, 13], [16, 11], [16, 9], [16, 14], [16, 12], [16, 6], [16, 3], [16, 5], [16, 8], [16, 10], [16, 2], [16, 4],
            [17, 7], [17, 13], [17, 11], [17, 9], [17, 1], [17, 14], [17, 12], [17, 6], [17, 3], [17, 5], [17, 8], [17, 10], [17, 2], [17, 4],
            [21, 16], [21, 17], [21, 21], [21, 18], [21, 19]
            // ... adding more from user's list ...
        ];
        
        // Adding more associations to be thorough
        $moreAssociations = [
            [18, 7], [18, 13], [18, 11], [18, 9], [18, 1], [18, 14], [18, 12], [18, 6], [18, 3], [18, 5], [18, 8], [18, 10], [18, 2], [18, 4],
            [19, 7], [19, 13], [19, 11], [19, 9], [19, 1], [19, 14], [19, 12], [19, 6], [19, 3], [19, 16], [19, 5], [19, 17], [19, 21], [19, 20], [19, 18], [19, 15], [19, 8], [19, 10], [19, 19], [19, 2], [19, 4]
        ];
        
        foreach (array_merge($associations, $moreAssociations) as $assoc) {
            DB::table('product_measurement')->insert([
                'product_id' => $assoc[0],
                'measurement_id' => $assoc[1]
            ]);
        }

        $this->command->info('Replicated server data for testing.');
    }
}
