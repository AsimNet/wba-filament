<?php

namespace Asimnet\WbaFilament\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Contract for models that can send WhatsApp Business API messages.
 *
 * Implement this interface on any model that needs to send WhatsApp messages.
 * Use the InteractsWithWba trait to get default implementations for most methods.
 *
 * Example:
 *
 * class User extends Model implements HasWbaMessages
 * {
 *     use InteractsWithWba;
 *
 *     #[WbaParameter('name')]
 *     public string $full_name;
 *
 *     #[WbaParameter(position: 2, transformer: 'phone')]
 *     protected string $phone;
 *
 *     public function getWbaPhone(): ?string
 *     {
 *         return $this->phone;
 *     }
 * }
 */
interface HasWbaMessages
{
    /**
     * Get the recipient's phone number for WhatsApp messaging.
     *
     * The phone number should be in international format without the + sign.
     * Example: "966501234567"
     *
     * This is the only method you MUST implement - the trait provides everything else.
     *
     * @return string|null The phone number or null if not available
     */
    public function getWbaPhone(): ?string;

    /**
     * Get all WBA messages associated with this model.
     *
     * This relationship is provided by the InteractsWithWba trait.
     * It returns all WhatsApp messages linked to this model instance.
     */
    public function wbaMessages(): MorphMany;
}
