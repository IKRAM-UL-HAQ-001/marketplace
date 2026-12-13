<?php

namespace App\Filament\Resources\Listings;

use App\Filament\Resources\Listings\Pages\ManageListings;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;

/**
 * Moderation queue + catalogue management.
 * Note: number formatting uses PHP's number_format (not Filament's ->money()/->numeric(),
 * which need the optional PHP "intl" extension).
 */
class ListingResource extends Resource
{
    protected static ?string $model = Listing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'Listings';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = Listing::query()->where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(160)->columnSpanFull(),
            Textarea::make('description')->required()->rows(6)->columnSpanFull(),
            Select::make('category_id')->label('Category')->options(fn () => Category::query()->orderBy('sort_order')->pluck('name_en', 'id'))->required(),
            Select::make('city_id')->label('City')->options(fn () => City::query()->orderBy('sort_order')->pluck('name_en', 'id'))->required(),
            TextInput::make('price')->numeric()->required()->prefix('₼'),
            Toggle::make('is_negotiable'),
            Select::make('status')->options(array_combine(Listing::STATUSES, array_map('ucfirst', Listing::STATUSES)))->required(),
            TextInput::make('rejection_reason')->maxLength(255)->helperText('Shown to the seller when a listing is rejected.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_thumb_path')->label('')->disk(config('marketplace.upload_disk'))->square()->size(48),
                TextColumn::make('id')->sortable(),
                TextColumn::make('title')->searchable()->limit(40)->wrap(),
                TextColumn::make('contact_name')->label('Seller')->searchable(),
                TextColumn::make('category.name_en')->label('Category'),
                TextColumn::make('city.name_en')->label('City'),
                TextColumn::make('price')->formatStateUsing(fn ($state) => number_format((float) $state, 2, '.', ' ').' ₼')->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'active' => 'success', 'pending' => 'warning', 'rejected', 'removed' => 'danger', 'sold' => 'info', default => 'gray',
                })->sortable(),
                TextColumn::make('view_count')->label('Views')->sortable(),
                TextColumn::make('contact_count')->label('Contacts')->sortable(),
                TextColumn::make('published_at')->dateTime('d M Y H:i')->sortable()->toggleable(),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(array_combine(Listing::STATUSES, array_map('ucfirst', Listing::STATUSES)))->default('pending'),
                SelectFilter::make('category_id')->label('Category')->options(fn () => Category::query()->orderBy('sort_order')->pluck('name_en', 'id')),
                SelectFilter::make('city_id')->label('City')->options(fn () => City::query()->orderBy('sort_order')->pluck('name_en', 'id')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Listing $record) => in_array($record->status, ['pending', 'rejected'], true))
                    ->requiresConfirmation()
                    ->action(fn (Listing $record) => static::approve($record)),
                Action::make('reject')
                    ->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Listing $record) => in_array($record->status, ['pending', 'active'], true))
                    ->schema([Textarea::make('reason')->label('Reason shown to the seller')->required()->maxLength(255)])
                    ->action(fn (Listing $record, array $data) => $record->update(['status' => 'rejected', 'rejection_reason' => $data['reason']])),
                Action::make('view')->label('Open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Listing $record) => '/'.config('marketplace.default_locale').'/listings/'.$record->id.'-'.$record->slug)
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')->icon(Heroicon::OutlinedCheckCircle)->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each(fn (Listing $l) => static::approve($l)))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function approve(Listing $listing): void
    {
        $listing->update([
            'status' => 'active',
            'rejection_reason' => null,
            'published_at' => $listing->published_at ?? now(),
            'expires_at' => $listing->expires_at && $listing->expires_at->isFuture()
                ? $listing->expires_at
                : now()->addDays(config('marketplace.listing_lifetime_days')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageListings::route('/')];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
