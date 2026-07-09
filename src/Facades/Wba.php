<?php

namespace Asimnet\WbaFilament\Facades;

use Asimnet\WbaFilament\Services\WbaService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Asimnet\WbaFilament\Models\WbaMessage send(string $phone, int $templateId, array $parameters = [], ?\DateTimeInterface $scheduledAt = null, ?object $messageable = null)
 * @method static \Asimnet\WbaFilament\Models\WbaMessage sendByTemplateName(string $phone, string $templateName, string $language, array $parameters = [], ?\DateTimeInterface $scheduledAt = null)
 * @method static string preview(int $templateId, array $parameters = [])
 * @method static \Asimnet\WbaFilament\Models\WbaMessage retry(\Asimnet\WbaFilament\Models\WbaMessage $message)
 * @method static bool cancel(\Asimnet\WbaFilament\Models\WbaMessage $message)
 * @method static int syncTemplates()
 * @method static array getTemplateOptions()
 * @method static array testConnection()
 * @method static bool isConfigured()
 *
 * @see \Asimnet\WbaFilament\Services\WbaService
 */
class Wba extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WbaService::class;
    }
}
