<?php

namespace Asimnet\WbaFilament\Filament\Actions;

use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportMenusAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->name('export_menus');

        $this->label(__('wba-filament::interactive_menus.actions.export'));

        $this->icon('heroicon-o-arrow-down-tray');

        $this->color('gray');

        $this->action(function (): StreamedResponse {
            $menus = WbaInteractiveMenu::with('items')
                ->orderBy('sort_order')
                ->get();

            $exportData = [
                'version' => '1.0',
                'exported_at' => now()->toIso8601String(),
                'menus' => $menus->map(function (WbaInteractiveMenu $menu) {
                    return [
                        'name' => $menu->name,
                        'type' => $menu->type,
                        'body_text' => $menu->body_text,
                        'header_text' => $menu->header_text,
                        'footer_text' => $menu->footer_text,
                        'button_text' => $menu->button_text,
                        'is_welcome_menu' => $menu->is_welcome_menu,
                        'is_active' => $menu->is_active,
                        'sort_order' => $menu->sort_order,
                        'items' => $menu->items->map(function ($item) {
                            return [
                                'item_id' => $item->item_id,
                                'title' => $item->title,
                                'description' => $item->description,
                                'action_type' => $item->action_type,
                                'action_value' => $item->action_value,
                                'action_handler' => $item->action_handler,
                                'action_payload' => $item->action_payload,
                                'sort_order' => $item->sort_order,
                            ];
                        })->toArray(),
                    ];
                })->toArray(),
            ];

            $filename = 'wba-menus-'.date('Y-m-d-His').'.json';

            return Response::streamDownload(function () use ($exportData) {
                echo json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }, $filename, [
                'Content-Type' => 'application/json',
            ]);
        });
    }

    public static function getDefaultName(): ?string
    {
        return 'export_menus';
    }
}
