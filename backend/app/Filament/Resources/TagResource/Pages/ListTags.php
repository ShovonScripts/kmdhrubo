<?php

declare(strict_types=1);

namespace App\Filament\Resources\TagResource\Pages;

use App\Filament\Resources\TagResource;
use App\Models\Tag;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class ListTags extends ListRecords
{
    protected static string $resource = TagResource::class;

    public function getSubheading(): ?string
    {
        $total = Tag::query()->count();
        $used = Tag::query()
            ->where(function ($query): void {
                $query
                    ->whereExists(fn (QueryBuilder $sub) => $sub
                        ->select(DB::raw(1))
                        ->from('post_tag')
                        ->whereColumn('post_tag.tag_id', 'tags.id'))
                    ->orWhereExists(fn (QueryBuilder $sub) => $sub
                        ->select(DB::raw(1))
                        ->from('taggables')
                        ->whereColumn('taggables.tag_id', 'tags.id'));
            })
            ->count();

        return "Reusable labels for articles and media — {$total} tags total, {$used} in use.";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Tag'),
        ];
    }
}
