<?php

namespace App\Filament\Widgets;

use App\Models\ContactMessage;
use App\Models\Listing;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class MarketplaceStats extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected function getStats(): array
    {
        $views7 = (int) DB::table('listing_daily_stats')->where('stat_date', '>=', now()->subDays(6)->toDateString())->sum('views');
        $contacts7 = (int) DB::table('listing_daily_stats')->where('stat_date', '>=', now()->subDays(6)->toDateString())->sum('contacts');

        return [
            Stat::make('Live listings', (string) Listing::query()->live()->count())
                ->description(Listing::query()->where('status', 'pending')->count().' waiting for review'),
            Stat::make('Members', (string) User::query()->count())
                ->description(User::query()->where('created_at', '>=', now()->subDays(7))->count().' joined in the last 7 days'),
            Stat::make('Listing views (7 days)', (string) $views7)
                ->description($contacts7.' call / WhatsApp / e-mail taps'),
            Stat::make('Open messages', (string) ContactMessage::query()->whereIn('status', ['new', 'open'])->count())
                ->description('contact, complaints and reports'),
        ];
    }
}
