<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\PostStatus;
use App\Filament\Support\DeleteActions;
use App\Models\Post;
use App\Services\PostStatusService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'city', 'region']))
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Post $record) => $record->user->full_name),
                TextColumn::make('price')
                    ->money(fn (Post $record) => $record->currency->value)
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('city.name')
                    ->label('Location')
                    ->description(fn (Post $record) => $record->region->name),
                TextColumn::make('year')
                    ->sortable(),
                TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('user.email')
                    ->label('Author email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vin')
                    ->label('VIN')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(PostStatus::class)
                    ->multiple(),
                SelectFilter::make('vehicleType')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
                SelectFilter::make('brand')
                    ->relationship('brand', 'name', fn (Builder $query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('region')
                    ->relationship('region', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                self::approveAction(),
                ViewAction::make(),
                EditAction::make(),
                // Soft delete: the post can be restored from the "Deleted posts" filter.
                DeleteActions::row(),
                ActionGroup::make([
                    self::rejectAction(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteActions::bulk(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Moderation: publish a post that waits for review.
     */
    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Post $record) => $record->status === PostStatus::Pending && ! $record->trashed())
            ->action(fn (Post $record) => self::changeStatus($record, PostStatus::Active))
            ->successNotificationTitle('Post published');
    }

    /**
     * Moderation: hide a post from everyone; the author cannot republish it.
     */
    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The post will be hidden, and the author will not be able to publish it again.')
            ->visible(fn (Post $record) => $record->status !== PostStatus::Rejected && ! $record->trashed())
            ->action(fn (Post $record) => self::changeStatus($record, PostStatus::Rejected))
            ->successNotificationTitle('Post rejected');
    }

    private static function changeStatus(Post $post, PostStatus $status): void
    {
        app(PostStatusService::class)->apply($post, $status, auth()->user());
        $post->save();
    }
}
