<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Contact;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentContactsWidget extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Inquiries';

    public function table(Table $table): Table
    {
        return $table
            ->query(Contact::query()->latest('created_at')->limit(5))
            ->columns([
                TextColumn::make('name')->label('From')->searchable(),
                TextColumn::make('subject')->label('Subject')->limit(50),
                TextColumn::make('category')->label('Category')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Received')->since(),
            ])
            ->paginated(false);
    }
}
