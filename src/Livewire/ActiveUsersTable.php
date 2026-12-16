<?php

namespace Edwink\FilamentUserActivity\Livewire;

use Carbon\Carbon;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Attributes\Url;
use Livewire\Component;

class ActiveUsersTable extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithForms, InteractsWithTable, InteractsWithActions;

    #[Url]
    public int $minutes = 30;

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Select::make('minutes')
                    ->options(config('filament-user-activity.table.active-users.timeframe-selection'))
                    ->label('Active in last ')
                    ->live(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                config('filament-user-activity.model')::whereHas('activities', function ($query) {
                    $query->where('created_at', '>', Carbon::now()->subMinutes($this->minutes)->format('Y-m-d H:i:s'));
                })
                    ->with('activities', function ($query) {
                        $query->where('created_at', '>', Carbon::now()->subMinutes($this->minutes)->format('Y-m-d H:i:s'));
                    })
            )
            ->columns([
                // TextColumn::make('id'),
                TextColumn::make('name'),
                TextColumn::make('id')
                    ->formatStateUsing(function ($record) {
                        
                        $timestamp = last(explode(', ', $record->activities()->latest()->first()->created_at));

                        return Carbon::create($timestamp)->diffForHumans();
                    })->label(__('filament-user-activity::user-activity.active-users-table.column.last_action_time')),

                TextColumn::make('created_at')
                    ->formatStateUsing(function ($record) {
                        return count($record->activities);
                    })->label(__('filament-user-activity::user-activity.active-users-table.column.last_action_count')),

            ])
            ->filters([
                // ...
            ])
            ->recordActions([
                // ...
            ])
            ->toolbarActions([
                // ...
            ])
            ->paginationPageOptions([50, 100]);
    }

    public function render()
    {
        return view('filament-user-activity::livewire.active-users-table');
    }
}
