<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Forms\Components\MediaPicker;
use App\Models\Media;
use App\Services\Frontend\RevalidationClient;
use App\Services\SettingsService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class AnnouncementBanner extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'Site & Pages';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Popup Banner';

    protected static ?string $title = 'Announcement Popup Banner';

    protected string $view = 'filament.pages.announcement-banner';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('settings.manage');
    }

    public function mount(SettingsService $settings): void
    {
        $this->form->fill([
            'enabled' => (bool) $settings->get('announcement', 'enabled', false),
            'image_media_id' => $settings->get('announcement', 'image_media_id'),
            'link_url' => (string) $settings->get('announcement', 'link_url', ''),
            'alt_text' => (string) $settings->get('announcement', 'alt_text', ''),
            'open_in_new_tab' => (bool) $settings->get('announcement', 'open_in_new_tab', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Popup Banner Configuration')
                    ->description('Display a dismissible announcement image popup with an optional hyperlink to visitors on the public site.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Enable Popup Banner')
                            ->helperText('Turn on to display the announcement image popup to site visitors.')
                            ->columnSpanFull(),
                        MediaPicker::make('image_media_id')
                            ->label('Popup Banner Image')
                            ->helperText('Select or upload the announcement banner image.')
                            ->columnSpanFull(),
                        TextInput::make('link_url')
                            ->label('Hyperlink URL (Optional)')
                            ->maxLength(500)
                            ->placeholder('https://kmdhrubo.com/blog/announcement or /blog/announcement')
                            ->helperText('Visitors clicking the banner image will be taken to this URL.'),
                        TextInput::make('alt_text')
                            ->label('Image Alt / Label (Optional)')
                            ->maxLength(191)
                            ->placeholder('Special Announcement')
                            ->helperText('Accessible description for the banner image.'),
                        Toggle::make('open_in_new_tab')
                            ->label('Open Hyperlink in New Tab')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings, RevalidationClient $revalidation): void
    {
        $state = $this->form->getState();

        $imageId = is_numeric($state['image_media_id'] ?? null) ? (int) $state['image_media_id'] : null;
        $linkUrl = trim((string) ($state['link_url'] ?? ''));
        $enabled = (bool) ($state['enabled'] ?? false);

        $changed =
            $enabled !== (bool) $settings->get('announcement', 'enabled', false)
            || $imageId !== $settings->get('announcement', 'image_media_id')
            || $linkUrl !== (string) $settings->get('announcement', 'link_url', '');

        $settings->set('announcement', 'enabled', $enabled);
        $settings->set('announcement', 'image_media_id', $imageId);
        $settings->set('announcement', 'link_url', $linkUrl);
        $settings->set('announcement', 'alt_text', trim((string) ($state['alt_text'] ?? '')));
        $settings->set('announcement', 'open_in_new_tab', (bool) ($state['open_in_new_tab'] ?? true));

        if ($changed || ! $settings->get('announcement', 'version')) {
            $settings->set('announcement', 'version', (string) time());
        }

        $revalidation->revalidate(['settings', 'home', 'menus']);

        Notification::make()
            ->title('Popup banner saved')
            ->body('Announcement settings updated and frontend revalidation triggered.')
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    public function getStatusSummary(): array
    {
        $settings = app(SettingsService::class);
        $enabled = (bool) $settings->get('announcement', 'enabled', false);
        $imageId = $settings->get('announcement', 'image_media_id');
        $media = is_numeric($imageId) ? Media::query()->find((int) $imageId) : null;
        $linkUrl = trim((string) $settings->get('announcement', 'link_url', ''));

        return [
            'enabled' => $enabled,
            'has_image' => $media !== null,
            'image_url' => $media?->url('medium') ?? $media?->url(),
            'link_url' => $linkUrl,
            'open_in_new_tab' => (bool) $settings->get('announcement', 'open_in_new_tab', true),
            'version' => (string) $settings->get('announcement', 'version', '1'),
            'frontend_url' => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/'),
        ];
    }
}
