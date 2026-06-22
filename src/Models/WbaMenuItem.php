<?php

namespace Asimnet\WbaFilament\Models;

use Asimnet\WbaFilament\Contracts\InteractiveMenuHandler;
use Asimnet\WbaFilament\Support\InteractiveMenuHandlerRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WbaMenuItem extends Model
{
    protected $table = 'wba_menu_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'action_payload' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the menu this item belongs to
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(WbaInteractiveMenu::class, 'menu_id');
    }

    /**
     * Scope ordered by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Check if action is text type
     */
    public function isTextAction(): bool
    {
        return $this->action_type === 'text';
    }

    /**
     * Check if action is URL type
     */
    public function isUrlAction(): bool
    {
        return $this->action_type === 'url';
    }

    /**
     * Check if action is WhatsApp redirect type
     */
    public function isWhatsappAction(): bool
    {
        return $this->action_type === 'whatsapp';
    }

    /**
     * Check if action is callback type
     */
    public function isCallbackAction(): bool
    {
        return $this->action_type === 'callback';
    }

    /**
     * Get the formatted WhatsApp payload for this item
     */
    public function toWhatsAppFormat(): array
    {
        return [
            'id' => $this->item_id,
            'title' => $this->title,
            'description' => $this->description,
        ];
    }

    /**
     * Get the formatted button payload for Reply Buttons
     */
    public function toButtonFormat(): array
    {
        return [
            'type' => 'reply',
            'reply' => [
                'id' => $this->item_id,
                'title' => $this->title,
            ],
        ];
    }

    /**
     * Get the formatted row payload for List Messages
     */
    public function toListRowFormat(): array
    {
        $row = [
            'id' => $this->item_id,
            'title' => $this->title,
        ];

        if ($this->description) {
            $row['description'] = $this->description;
        }

        return $row;
    }

    /**
     * Check if this item has a handler configured
     */
    public function hasHandler(): bool
    {
        return $this->isCallbackAction() && ! empty($this->action_handler);
    }

    /**
     * Get the handler instance for this item
     */
    public function getHandler(): ?InteractiveMenuHandler
    {
        if (! $this->hasHandler()) {
            return null;
        }

        /** @var InteractiveMenuHandlerRegistry $registry */
        $registry = app(InteractiveMenuHandlerRegistry::class);

        return $registry->getByClass($this->action_handler);
    }

    /**
     * Get context array for handler calls
     */
    public function getHandlerContext(): array
    {
        return [
            'menu_id' => $this->menu_id,
            'item_id' => $this->item_id,
            'action_payload' => $this->action_payload,
        ];
    }
}
