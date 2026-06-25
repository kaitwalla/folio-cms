<?php

namespace App\Filament\Pages;

use App\Support\SiteSettings as SiteSettingsStore;
use App\Theming\ThemeManager;
use Filament\Actions\Action;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\Page;
use Illuminate\Validation\Rule;

class SiteSettings extends Page
{
    use InteractsWithFormActions;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?int $navigationSort = 100;

    protected static string $view = 'filament.pages.site-settings';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'active_theme' => app(SiteSettingsStore::class)->activeTheme((string) config('folio.themes.active', 'app')),
        ]);
    }

    public function form(Form $form): Form
    {
        $themeOptions = app(ThemeManager::class)->options();

        return $form
            ->schema([
                Section::make('Theme')
                    ->schema([
                        Select::make('active_theme')
                            ->label('Active theme')
                            ->options($themeOptions)
                            ->required()
                            ->rules([Rule::in(array_keys($themeOptions))])
                            ->native(false),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        app(SiteSettingsStore::class)->set(SiteSettingsStore::ACTIVE_THEME, $data['active_theme']);

        Notification::make()
            ->success()
            ->title('Site settings saved')
            ->send();
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }
}
