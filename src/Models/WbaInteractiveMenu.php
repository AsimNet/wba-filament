<?php

namespace Asimnet\WbaFilament\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WbaInteractiveMenu extends Model
{
    protected $table = 'wba_interactive_menus';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_welcome_menu' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the menu items
     */
    public function items(): HasMany
    {
        return $this->hasMany(WbaMenuItem::class, 'menu_id')->orderBy('sort_order');
    }

    /**
     * Scope for active menus
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for welcome menus
     */
    public function scopeWelcome($query)
    {
        return $query->where('is_welcome_menu', true);
    }

    /**
     * Scope for button type menus
     */
    public function scopeButtons($query)
    {
        return $query->where('type', 'buttons');
    }

    /**
     * Scope for list type menus
     */
    public function scopeList($query)
    {
        return $query->where('type', 'list');
    }

    /**
     * Scope ordered by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Get the active welcome menu
     */
    public static function getWelcomeMenu(): ?self
    {
        return self::active()
            ->welcome()
            ->with('items')
            ->first();
    }

    /**
     * Check if menu is active
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Check if menu is buttons type
     */
    public function isButtonsType(): bool
    {
        return $this->type === 'buttons';
    }

    /**
     * Check if menu is list type
     */
    public function isListType(): bool
    {
        return $this->type === 'list';
    }

    /**
     * Get menu items count limit based on type
     */
    public function getItemsLimit(): int
    {
        return $this->isButtonsType() ? 3 : 10;
    }

    /**
     * Check if menu can accept more items
     */
    public function canAddMoreItems(): bool
    {
        return $this->items()->count() < $this->getItemsLimit();
    }
}
