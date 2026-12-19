<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ContactStatus;
use App\Filament\Resources\ContactResource\Pages;
use App\Models\Contact;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Audience & Analytics';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Name')->disabled(),
            TextInput::make('email')->label('Email')->disabled(),
            TextInput::make('category')->label('Category')->disabled(),
            TextInput::make('subject')->label('Subject')->disabled(),
            Textarea::make('message')->label('Message')->disabled()->rows(5)->columnSpanFull(),
            Select::make('status')
                ->label('Status')
                ->options(collect(ContactStatus::cases())->mapWithKeys(fn (ContactStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                ->required(),
            Textarea::make('admin_notes')->label('Admin Notes')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('From')->searchable(),
                TextColumn::make('subject')->label('Subject')->searchable()->limit(40),
                TextColumn::make('category')->label('Category')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Received')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContactStatus::cases())->mapWithKeys(fn (ContactStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContacts::route('/'),
            'edit' => Pages\EditContact::route('/{record}/edit'),
        ];
    }
}
