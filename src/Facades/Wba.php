<?php

namespace Asimnet\WbaFilament\Facades;

use Asimnet\WbaFilament\Services\WbaService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Asimnet\WbaFilament\Models\WbaMessage send(string $phone, int $templateId, array $parameters = [], ?\DateTimeInterface $scheduledAt = null, ?object $messageable = null, array $metadata = [])
 * @method static \Asimnet\WbaFilament\Models\WbaMessage dispatchToConnection(\Asimnet\WbaFilament\Models\WbaConnection $connection, string $phone, int $templateId, array $parameters = [], ?\DateTimeInterface $scheduledAt = null, ?\Illuminate\Database\Eloquent\Model $messageable = null, ?\Asimnet\WbaFilament\Models\WbaCampaign $campaign = null, array $metadata = [], bool $sendInline = false)
 * @method static \Asimnet\WbaFilament\Models\WbaCampaign createCampaign(string $name, \Asimnet\WbaFilament\Models\WbaConnection $connection, ?int $templateId = null, ?\DateTimeInterface $scheduledAt = null, ?array $filtersSnapshot = null, ?int $createdBy = null)
 * @method static \Asimnet\WbaFilament\Models\WbaMessage sendByTemplateName(string $phone, string $templateName, string $language, array $parameters = [], ?\DateTimeInterface $scheduledAt = null)
 * @method static string preview(int $templateId, array $parameters = [])
 * @method static \Asimnet\WbaFilament\Models\WbaMessage retry(\Asimnet\WbaFilament\Models\WbaMessage $message)
 * @method static bool cancel(\Asimnet\WbaFilament\Models\WbaMessage $message)
 * @method static int syncTemplates()
 * @method static array getTemplateOptions()
 * @method static array testConnection(?\Asimnet\WbaFilament\Models\WbaConnection $connection = null)
 * @method static bool isConfigured(?\Asimnet\WbaFilament\Models\WbaConnection $connection = null)
 *
 * @see WbaService
 */
class Wba extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WbaService::class;
    }
}
