<?php

namespace App\Filament\Resources\Messages;

use App\Filament\Resources\Messages\Pages\ManageMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/** Contact messages, complaints and listing reports in one inbox. */
class MessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Inbox (contact & complaints)';

    protected static ?string $modelLabel = 'message';

    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        $new = ContactMessage::query()->where('status', 'new')->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('type')->disabled(),
            TextInput::make('subject')->disabled(),
            TextInput::make('name')->disabled(),
            TextInput::make('email')->disabled(),
            TextInput::make('phone')->disabled(),
            TextInput::make('listing_id')->label('Listing #')->disabled(),
            Textarea::make('message')->disabled()->rows(7)->columnSpanFull(),
            Select::make('status')->options(array_combine(ContactMessage::STATUSES, array_map('ucfirst', ContactMessage::STATUSES)))->required(),
            Textarea::make('admin_note')->label('Internal note')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('type')->badge()->color(fn ($state) => match ($state) {
                    'report' => 'danger', 'complaint' => 'warning', default => 'gray'
                }),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) {
                    'new' => 'danger', 'open' => 'warning', 'resolved' => 'success', default => 'gray'
                }),
                TextColumn::make('subject')->limit(30),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('listing_id')->label('Listing #')->placeholder('—'),
                TextColumn::make('message')->limit(60)->wrap(),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(array_combine(ContactMessage::STATUSES, array_map('ucfirst', ContactMessage::STATUSES)))->default('new'),
                SelectFilter::make('type')->options(array_combine(ContactMessage::TYPES, array_map('ucfirst', ContactMessage::TYPES))),
            ])
            ->recordActions([
                Action::make('reply')->icon(Heroicon::OutlinedEnvelope)
                    ->url(fn (ContactMessage $r) => 'mailto:'.$r->email.'?subject='.rawurlencode('Re: '.($r->subject ?: 'Your message'))),
                EditAction::make()->label('Open'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('resolve')->icon(Heroicon::OutlinedCheckCircle)->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'resolved', 'handled_at' => now()]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('spam')->icon(Heroicon::OutlinedNoSymbol)->color('danger')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'spam', 'handled_at' => now()]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessages::route('/')];
    }
}
