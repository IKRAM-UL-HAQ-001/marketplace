<?php

use App\Models\Listing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('listings:expire', function () {
    $count = 0;

    Listing::query()
        ->where('status', 'active')
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->chunkById(200, function ($listings) use (&$count) {
            foreach ($listings as $listing) {
                $listing->update(['status' => 'expired']); // observer refreshes the counters
                $count++;
            }
        });

    $this->info("Expired {$count} listing(s).");
})->purpose('Mark listings past their expiry date as expired');

Artisan::command('analytics:prune {--days=400 : Keep raw events this many days}', function () {
    $cutoff = now()->subDays((int) $this->option('days'));

    foreach (['listing_views', 'listing_contacts', 'search_events'] as $table) {
        $deleted = DB::table($table)->where('created_at', '<', $cutoff)->delete();
        $this->info("{$table}: pruned {$deleted} row(s) older than {$cutoff->toDateString()}");
    }
})->purpose('Delete old raw analytics events (daily roll-ups are kept)');

Schedule::command('listings:expire')->hourly();
Schedule::command('analytics:prune')->weekly();
