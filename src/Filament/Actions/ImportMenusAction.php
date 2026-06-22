<?php

namespace Asimnet\WbaFilament\Filament\Actions;

use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Asimnet\WbaFilament\Models\WbaMenuItem;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportMenusAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->name('import_menus');

        $this->label(__('wba-filament::interactive_menus.actions.import'));

        $this->icon('heroicon-o-arrow-up-tray');

        $this->color('gray');

        $this->form([
            FileUpload::make('file')
                ->label(__('wba-filament::interactive_menus.import.file'))
                ->acceptedFileTypes(['application/json'])
                ->required()
                ->disk('local')
                ->directory('imports')
                ->visibility('private'),

            Select::make('mode')
                ->label(__('wba-filament::interactive_menus.import.mode'))
                ->options([
                    'skip' => __('wba-filament::interactive_menus.import.skip_duplicates'),
                    'overwrite' => __('wba-filament::interactive_menus.import.overwrite_duplicates'),
                ])
                ->default('skip')
                ->required(),
        ]);

        $this->action(function (array $data): void {
            $filePath = $data['file'];
            $mode = $data['mode'];

            // Read and parse JSON file
            $content = Storage::disk('local')->get($filePath);
            $importData = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Notification::make()
                    ->title(__('wba-filament::interactive_menus.import.invalid_json'))
                    ->danger()
                    ->send();

                return;
            }

            if (! isset($importData['menus']) || ! is_array($importData['menus'])) {
                Notification::make()
                    ->title(__('wba-filament::interactive_menus.import.invalid_structure'))
                    ->danger()
                    ->send();

                return;
            }

            $importedCount = 0;
            $skippedCount = 0;

            DB::transaction(function () use ($importData, $mode, &$importedCount, &$skippedCount) {
                foreach ($importData['menus'] as $menuData) {
                    $existingMenu = WbaInteractiveMenu::where('name', $menuData['name'])->first();

                    if ($existingMenu) {
                        if ($mode === 'skip') {
                            $skippedCount++;

                            continue;
                        }

                        // Overwrite mode - delete existing items and update menu
                        $existingMenu->items()->delete();
                        $menu = $existingMenu;
                        $menu->update([
                            'type' => $menuData['type'],
                            'body_text' => $menuData['body_text'],
                            'header_text' => $menuData['header_text'] ?? null,
                            'footer_text' => $menuData['footer_text'] ?? null,
                            'button_text' => $menuData['button_text'] ?? null,
                            'is_welcome_menu' => $menuData['is_welcome_menu'] ?? false,
                            'is_active' => $menuData['is_active'] ?? true,
                            'sort_order' => $menuData['sort_order'] ?? 0,
                        ]);
                    } else {
                        // Create new menu
                        $menu = WbaInteractiveMenu::create([
                            'name' => $menuData['name'],
                            'type' => $menuData['type'],
                            'body_text' => $menuData['body_text'],
                            'header_text' => $menuData['header_text'] ?? null,
                            'footer_text' => $menuData['footer_text'] ?? null,
                            'button_text' => $menuData['button_text'] ?? null,
                            'is_welcome_menu' => $menuData['is_welcome_menu'] ?? false,
                            'is_active' => $menuData['is_active'] ?? true,
                            'sort_order' => $menuData['sort_order'] ?? 0,
                        ]);
                    }

                    // Create menu items
                    if (isset($menuData['items']) && is_array($menuData['items'])) {
                        foreach ($menuData['items'] as $itemData) {
                            WbaMenuItem::create([
                                'menu_id' => $menu->id,
                                'item_id' => $itemData['item_id'],
                                'title' => $itemData['title'],
                                'description' => $itemData['description'] ?? null,
                                'action_type' => $itemData['action_type'],
                                'action_value' => $itemData['action_value'] ?? null,
                                'action_handler' => $itemData['action_handler'] ?? null,
                                'action_payload' => $itemData['action_payload'] ?? null,
                                'sort_order' => $itemData['sort_order'] ?? 0,
                            ]);
                        }
                    }

                    $importedCount++;
                }
            });

            // Clean up uploaded file
            Storage::disk('local')->delete($filePath);

            $message = __('wba-filament::interactive_menus.import.success', ['count' => $importedCount]);
            if ($skippedCount > 0) {
                $message .= ' '.__('wba-filament::interactive_menus.import.skipped', ['count' => $skippedCount]);
            }

            Notification::make()
                ->title($message)
                ->success()
                ->send();
        });
    }

    public static function getDefaultName(): ?string
    {
        return 'import_menus';
    }
}
