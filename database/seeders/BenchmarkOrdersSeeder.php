<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Customer\Models\Customer;
use Webkul\Product\Models\Product;
use Webkul\Sales\Tests\Concerns\OrderTestBench;

class BenchmarkOrdersSeeder extends Seeder
{
    use OrderTestBench;

    public function run(): void
    {
        $customers = Customer::factory()->count(500)->create();

        $products = Product::query()->where('type', 'simple')->limit(200)->get();

        foreach (range(1, 100000) as $i) {
            $date = now()->subMinutes(random_int(0, 60 * 24 * 730));

            $order = $this->createOrder(
                ['created_at' => $date],
                [['created_at' => $date, 'product' => $products->random(), 'qty_ordered' => random_int(1, 3)]],
                $customers->random(),
            );

            if ($i % 10 !== 0) {
                $this->invoiceOrder($order);
            }
        }
    }
}
