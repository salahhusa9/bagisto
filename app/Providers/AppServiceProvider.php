<?php

namespace App\Providers;

use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $allowedIPs = array_map('trim', explode(',', config('app.debug_allowed_ips', '')));

        $allowedIPs = array_filter($allowedIPs);

        if (empty($allowedIPs)) {
            return;
        }

        if (in_array(Request::ip(), $allowedIPs)) {
            Debugbar::enable();
        } else {
            Debugbar::disable();
        }
    }

    /**
     * Bootstrap any application services. Each parallel test database is seeded on a temporary
     * disk, so the seeders' theme images never land among the store's own files.
     */
    public function boot(): void
    {
        ParallelTesting::setUpTestDatabase(function (string $database, int $token): void {
            $disk = Storage::getDefaultDriver();

            Storage::fake($disk, config("filesystems.disks.{$disk}", []));

            Artisan::call('db:seed');
        });

        Event::listen('sales.invoice.save.after', function (\Webkul\Sales\Models\Invoice $data) {
            $total = $data->grand_total;

            $headers = [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIwMWEyOWRjNi0wZDI2LTcxNzgtYTcwNC1jYjdlY2I3YmJmMDEiLCJqdGkiOiI4ODI0MzMyNDNjYjgwNWIwNzlhZDEzZmY2YjZkMWVhN2YzMDc5ZjdlMjAyYTk0ZmQwMTJjNTY0Mzc5NmY4OGU1YTM0OGJlNTg1M2FiOTZlZSIsImlhdCI6MTc5Nzk0MzM1Ny41MzYwMzEsIm5iZiI6MTc5Nzk0MzM1Ny41MzYwMzIsImV4cCI6MTgxMzY2ODE1Ny41MTU2LCJzdWIiOiIxIiwic2NvcGVzIjpbInVzZXI6cmVhZCIsImV2ZW50OnJlY29yZCIsInF1ZXJ5OnJlYWQiXX0.BglZUXJehq6-Mf_L6OnRq7vwkKu9cwtmoclpGOwGioiekNw6ehiv9EE-nBukmGi8YlhMu55xuG3UeQHTJSmMpCTFvuJp44dfGlR-qzML9MSZSkXlaZOVxBvarDvPjoHJZeB9jDvy0MOvyqV4jeOnNOpW3hDSCxzgVypYMnss_VcZd9Wi_oZEOEAfmptTuFTOO6CFlS6LnSRvMiYR9v3HuHp-Mvnc_XYIqPJZeB55Aoz_sxeCIypSwRRfRmUjcpG3fdFMlS9djXX4SjO25J0Jdwvd3MiS8_s3EKkVba5joC8UIvQj2mRFl5_kxcHD0fYla1-OGoNma6gy5L_FjEhOrh1R7HgsyhN3xWsWxZ9n_ggD2f6Kva8oLnsafKEHShONn9egbrG6SrX0pL2l0bdsqB4pxR2GMFgiDZ6etAUj1wRA7nHaF3GC4QCsEW28xYAlb1rHGebTbs6m90gjQz6NMTLM9r4imbrS9MVJXfHenZly_NvaVow4mGoIrCNm7ZYlqJJpnzXIQ0Oo3tNOZ94N7x3voVvXkWX-_QyWspmqXOfsOLpwlDdiw8ZTEXpeswXrLbR973d4BYjzJIDqFzAibKuSm6UDhY8TykjMjJnFp4yIBci_w9kMwI4xudhXG_pnek0JFH5PYoixuDiMkWMbLrzq5BRe_h0R9OZ5JawArY8'
            ];
            $options = [
                'form_params' => [
                    'event_name' => 'sale_bagisto',
                    'value' => $total,
                    'timestamp' => Carbon::parse($data->created_at)->format('Y-m-d H:i:s'),
                    'scope_value' => '*'
                ]
            ];

            Http::withHeaders($headers)->post('https://fastchart-server-production-unfbh9.laravel.cloud/api/v1/events', $options['form_params']);
        });
    }
}
