<?php

namespace Database\Seeders;

use App\Category;
use App\Customer;
use App\OutgoingProduct;
use App\Product;
use App\Purchase;
use App\Sale;
use App\StockMovement;
use App\Supplier;
use App\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists() || Customer::query()->exists()) {
            $this->command?->warn('Demo data already present, skipping.');

            return;
        }

        $adminId = User::query()->where('email', 'admin@mail.com')->value('id')
            ?? User::query()->value('id');

        $categories = collect([
            'Electronics', 'Furniture', 'Office Supplies', 'Accessories',
        ])->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])->id]);

        $suppliers = collect([
            ['Northstar Electronics Supply', '500 Industrial Parkway, Dallas, TX', 'sales@northstar-electronics.test', '(214) 555-0101'],
            ['Summit Office Furniture Co.', '18 Commerce Court, Columbus, OH', 'orders@summitfurniture.test', '(614) 555-0202'],
            ['Brightline Stationery', '230 Paper Mill Road, Atlanta, GA', 'hello@brightlinestationery.test', '(404) 555-0303'],
            ['ClearPath Accessories', '76 Tech Park Drive, San Jose, CA', 'info@clearpathaccessories.test', '(408) 555-0404'],
        ])->map(fn ($row) => Supplier::create([
            'name' => $row[0],
            'address' => $row[1],
            'email' => $row[2],
            'phone' => $row[3],
        ]));

        $customers = collect([
            ['Meridian Trading Co.', '1200 Market Street, Philadelphia, PA', 'procurement@meridiantrading.test', '(215) 555-0101'],
            ['Bluewave Digital', '88 Riverside Avenue, Austin, TX', 'purchasing@bluewavedigital.test', '(512) 555-0202'],
            ['Lakeside University', '45 Harbor Drive, Seattle, WA', 'logistics@lakesideuniversity.test', '(206) 555-0303'],
            ['Sunset Coffee House', '700 Sunset Boulevard, Los Angeles, CA', 'owner@sunsetcoffee.test', '(213) 555-0404'],
            ['Lucky Source Retail', '210 Oak Street, Denver, CO', 'orders@luckysource.test', '(303) 555-0505'],
            ['Crossline Data Systems', '55 Madison Avenue, New York, NY', 'it@crosslinedata.test', '(212) 555-0606'],
        ])->map(fn ($row) => Customer::create([
            'name' => $row[0],
            'address' => $row[1],
            'email' => $row[2],
            'phone' => $row[3],
        ]));

        collect([
            ['Emily Carter', '310 Chestnut Street, Boston, MA', 'emily@ims-demo.test', '(617) 555-0101'],
            ['Daniel Brooks', '92 Lakeview Drive, Chicago, IL', 'daniel@ims-demo.test', '(312) 555-0202'],
            ['Sophia Reed', '14 Garden Way, Portland, OR', 'sophia@ims-demo.test', '(503) 555-0303'],
        ])->each(fn ($row) => Sale::create([
            'name' => $row[0],
            'address' => $row[1],
            'email' => $row[2],
            'phone' => $row[3],
        ]));

        $imagePath = function (string $key): ?string {
            foreach (glob(public_path("upload/products/{$key}.*")) ?: [] as $file) {
                return '/upload/products/'.basename($file);
            }

            return null;
        };

        $products = collect([
            ['laptop', 'ELC-001', 'Laptop Pro 14', 'Electronics', 14500000, 'demo-laptop', 'pcs', 3, 15],
            ['monitor', 'ELC-002', '27" LED Monitor', 'Electronics', 3250000, 'demo-monitor', 'pcs', 4, 20],
            ['mouse', 'ACC-001', 'Wireless Mouse', 'Accessories', 249000, 'demo-mouse', 'pcs', 10, 60],
            ['keyboard', 'ACC-002', 'Mechanical Keyboard', 'Accessories', 899000, 'demo-keyboard', 'pcs', 8, 35],
            ['chair', 'FUR-001', 'Ergonomic Office Chair', 'Furniture', 2750000, 'demo-chair', 'pcs', 3, 12],
            ['desk', 'FUR-002', 'Standing Desk', 'Furniture', 4100000, 'demo-desk', 'pcs', 2, 5],
            ['paper', 'SUP-001', 'A4 Paper (Ream)', 'Office Supplies', 55000, 'demo-paper', 'ream', 30, 120],
            ['pens', 'SUP-002', 'Gel Pen Pack', 'Office Supplies', 35000, 'demo-pens', 'pack', 25, 40],
        ])->mapWithKeys(function ($row) use ($categories, $imagePath, $adminId) {
            [$key, $sku, $name, $category, $price, $image, $unit, $reorder, $opening] = $row;

            $product = Product::create([
                'category_id' => $categories[$category],
                'sku' => $sku,
                'name' => $name,
                'price' => $price,
                'image' => $imagePath($image),
                'qty' => $opening,
                'unit' => $unit,
                'reorder_level' => $reorder,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $adminId,
                'type' => 'adjustment',
                'qty_change' => $opening,
                'qty_before' => 0,
                'qty_after' => $opening,
                'reason' => 'Initial opening stock',
                'reference_type' => 'manual',
                'reference_id' => null,
                'occurred_at' => now()->subDays(60)->toDateString(),
            ]);

            return [$key => $product];
        });

        $events = [
            ['purchase', 45, 'laptop', 0, 10, 12000000, 'Annual laptop refresh'],
            ['purchase', 43, 'monitor', 0, 15, 2600000, 'Monitor restock'],
            ['purchase', 40, 'mouse', 3, 50, 150000, 'Accessory restock'],
            ['purchase', 38, 'keyboard', 3, 25, 650000, 'Accessory restock'],
            ['purchase', 35, 'chair', 1, 10, 2100000, 'Office seating order'],
            ['purchase', 33, 'desk', 1, 6, 3300000, 'Height-adjustable desks'],
            ['purchase', 30, 'paper', 2, 100, 42000, 'Monthly paper supply'],
            ['purchase', 27, 'pens', 2, 60, 18000, 'Stationery supply'],
            ['purchase', 14, 'laptop', 0, 5, 12200000, 'Laptop top-up'],
            ['purchase', 12, 'monitor', 0, 10, 2650000, 'Monitor top-up'],
            ['purchase', 9, 'mouse', 3, 40, 155000, 'Accessory top-up'],
            ['purchase', 4, 'paper', 2, 50, 43000, 'Paper top-up'],
            ['outgoing', 42, 'laptop', 0, 4, 14500000, 'Office workstation order'],
            ['outgoing', 39, 'monitor', 1, 6, 3250000, 'Workstation order'],
            ['outgoing', 36, 'mouse', 2, 20, 249000, 'Campus lab order'],
            ['outgoing', 32, 'keyboard', 3, 10, 899000, 'Cafe POS setup'],
            ['outgoing', 28, 'chair', 4, 4, 2750000, 'Store furniture order'],
            ['outgoing', 25, 'desk', 5, 3, 4100000, 'Office expansion'],
            ['outgoing', 22, 'paper', 2, 60, 55000, 'Monthly paper delivery'],
            ['outgoing', 19, 'pens', 0, 25, 35000, 'Stationery order'],
            ['outgoing', 8, 'laptop', 1, 6, 14500000, 'Branch office rollout'],
            ['outgoing', 6, 'monitor', 3, 8, 3250000, 'Meeting room setup'],
            ['outgoing', 3, 'mouse', 4, 35, 249000, 'Accessory bundle order'],
            ['outgoing', 2, 'keyboard', 5, 12, 899000, 'Workstation refresh'],
            ['outgoing', 1, 'desk', 4, 6, 4100000, 'Coworking space order'],
            ['outgoing', 1, 'pens', 2, 75, 35000, 'Bulk stationery order'],
            ['outgoing', 1, 'paper', 0, 90, 55000, 'Bulk paper delivery'],
        ];

        usort($events, fn ($a, $b) => $b[1] <=> $a[1]);

        foreach ($events as [$type, $daysAgo, $key, $partyIndex, $qty, $unitPrice, $notes]) {
            $product = $products[$key];
            $date = now()->subDays($daysAgo)->toDateString();
            $before = (int) $product->qty;

            if ($type === 'purchase') {
                $record = Purchase::create([
                    'reference_no' => null,
                    'product_id' => $product->id,
                    'supplier_id' => $suppliers[$partyIndex]->id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $qty * $unitPrice,
                    'date' => $date,
                    'notes' => $notes,
                ]);

                $record->reference_no = 'PO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT);
                $record->save();

                $after = $before + $qty;
                $product->update(['qty' => $after]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $adminId,
                    'type' => 'purchase',
                    'qty_change' => $qty,
                    'qty_before' => $before,
                    'qty_after' => $after,
                    'reason' => "Purchase {$record->reference_no}",
                    'reference_type' => 'purchase',
                    'reference_id' => $record->id,
                    'occurred_at' => $date,
                ]);
            } else {
                if ($before < $qty) {
                    throw new RuntimeException("Demo data would make stock negative for {$product->name}.");
                }

                $record = OutgoingProduct::create([
                    'reference_no' => null,
                    'product_id' => $product->id,
                    'customer_id' => $customers[$partyIndex]->id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $qty * $unitPrice,
                    'date' => $date,
                    'notes' => $notes,
                ]);

                $record->reference_no = 'SO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT);
                $record->save();

                $after = $before - $qty;
                $product->update(['qty' => $after]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $adminId,
                    'type' => 'outgoing',
                    'qty_change' => -$qty,
                    'qty_before' => $before,
                    'qty_after' => $after,
                    'reason' => "Outgoing {$record->reference_no}",
                    'reference_type' => 'outgoing',
                    'reference_id' => $record->id,
                    'occurred_at' => $date,
                ]);
            }
        }
    }
}
