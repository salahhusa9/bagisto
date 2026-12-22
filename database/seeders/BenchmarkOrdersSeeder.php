<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Customer\Models\Customer;
use Webkul\Product\Models\Product;
use Webkul\Sales\Tests\Concerns\OrderTestBench;
use Illuminate\Support\Facades\Event;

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

            //for base on sales.invoice.save.after event because checkout.order.save.after he don't triggered
            // if ($i % 10 !== 0) {
                $this->invoiceOrder($order);
            // }
            info('Finished creating order number: ' . $i);
        }
    }
}
