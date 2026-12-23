<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Product\Models\Product;

class BenchmarkOrdersSeeder extends Seeder
{
    use OrderTestBench;

    /**
     * Seed customers, orders, and invoices for benchmarking.
     */
    public function run(): void
    {
        $channel = core()->getDefaultChannel();

        $customerGroupId = CustomerGroup::query()
            ->where('code', 'general')
            ->value('id')
            ?? CustomerGroup::query()->value('id');

        if (
            ! $channel
            || ! $customerGroupId
        ) {
            throw new RuntimeException('Base Bagisto data is missing. Run "php artisan db:seed --force" before running BenchmarkOrdersSeeder.');
        }

        $customers = Customer::factory()
            ->count(500)
            ->state(fn (): array => [
                'email' => Str::uuid().'@example.net',
                'customer_group_id' => $customerGroupId,
                'channel_id' => $channel->id,
            ])
            ->create();

        $products = Product::query()
            ->where('type', 'simple')
            ->limit(200)
            ->get();

        foreach (range(1, 100000) as $i) {
            $date = now()->subMinutes(random_int(0, 60 * 24 * 730));

            $item = [
                'created_at' => $date,
                'qty_ordered' => random_int(1, 3),
            ];

            if ($products->isNotEmpty()) {
                $item['product'] = $products->random();
            }

            $order = $this->createOrder(
                ['created_at' => $date],
                [$item],
                $customers->random(),
            );

            $this->invoiceOrder($order);

            info('Finished creating order number: '.$i);
        }
    }
}
