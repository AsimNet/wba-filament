# WBA Filament

إضافة شاملة لـ WhatsApp Business API لـ Filament 4.x مع دعم التعدد المستأجرين.

## المميزات

- **إدارة القوالب**: مزامنة وعرض وإدارة قوالب رسائل واتساب من Meta
- **إرسال الرسائل**: إرسال رسائل مجدولة مع إمكانية الإلغاء
- **مركز المحادثات**: واجهة محادثة لعرض والرد على جميع رسائل واتساب الواردة
- **تكامل النماذج**: تكامل سهل مع نماذج Eloquent
- **إجراءات Filament**: إجراءات جاهزة للجداول والإجراءات الجماعية
- **دعم Webhook**: استقبال وتخزين جميع الرسائل الواردة وتحديثات الحالة
- **متعدد المستأجرين**: دعم كامل للتطبيقات متعددة المستأجرين
- **دعم اللغة العربية**: دعم مدمج للعربية مع محولات التاريخ الهجري
- **دعم الطوابير**: إرسال غير متزامن مع سياسات إعادة المحاولة

## المتطلبات

- PHP 8.2+
- Laravel 11.x
- Filament 4.x
- Redis (مُوصى به للطوابير)

## التثبيت

```bash
composer require asimnet/wba-filament
```

نشر وتشغيل الترحيلات:

```bash
php artisan vendor:publish --tag="wba-filament-migrations"
php artisan migrate
```

نشر ملف الإعدادات:

```bash
php artisan vendor:publish --tag="wba-filament-config"
```

## الإعدادات

أضف بيانات اعتماد WhatsApp Business API إلى ملف `.env`:

```env
WBA_BUSINESS_ACCOUNT_ID=your_business_account_id
WBA_PHONE_NUMBER_ID=your_phone_number_id
WBA_ACCESS_TOKEN=your_access_token
WBA_WEBHOOK_VERIFY_TOKEN=your_webhook_verify_token
```

## تسجيل الإضافة

سجّل الإضافة في لوحة Filament:

```php
use Asimnet\WbaFilament\WbaPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            WbaPlugin::make()
                ->navigationGroup('واتساب')
                ->navigationSort(100),
        ]);
}
```

### خيارات تهيئة الإضافة

```php
WbaPlugin::make()
    ->templateResource(true)     // تفعيل إدارة القوالب
    ->messageResource(true)      // تفعيل سجل الرسائل
    ->sendMessagePage(true)      // تفعيل صفحة إرسال الرسائل
    ->chatCenterPage(true)       // تفعيل مركز المحادثات للعرض والرد
    ->statsWidget(true)          // تفعيل ودجت الإحصائيات
    ->analyticsWidget(true)      // تفعيل ودجت تحليلات Meta API
    ->navigationGroup('واتساب')
    ->navigationSort(100)
    ->cancellationWindow(5)      // دقائق قبل إرسال الرسالة
    ->defaultQueue('whatsapp')
    ->credentialsResolver(MyCredentialsResolver::class);
```

## الاستخدام الأساسي

### استخدام الـ Facade

```php
use Asimnet\WbaFilament\Facades\Wba;

// إرسال رسالة
$message = Wba::send(
    phone: '966501234567',
    templateId: 1,
    parameters: ['محمد أحمد', 'طلب #12345'],
);

// إرسال مع جدولة
$message = Wba::send(
    phone: '966501234567',
    templateId: 1,
    parameters: ['محمد أحمد'],
    scheduledAt: now()->addHours(2),
);

// إرسال باسم القالب
$message = Wba::sendByTemplateName(
    phone: '966501234567',
    templateName: 'order_confirmation',
    language: 'ar',
    parameters: ['محمد أحمد', 'طلب #12345'],
);

// معاينة رسالة
$preview = Wba::preview(templateId: 1, parameters: ['محمد أحمد']);

// مزامنة القوالب من Meta
$count = Wba::syncTemplates();

// إلغاء رسالة معلقة
Wba::cancel($message);

// إعادة محاولة رسالة فاشلة
Wba::retry($message);
```

## تكامل النماذج

توفر الإضافة نظام قوي قائم على السمات (Attributes) لتكامل رسائل واتساب مع نماذج Eloquent.

### الخطوة 1: تنفيذ الواجهة

```php
use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Traits\InteractsWithWba;
use Asimnet\WbaFilament\Attributes\WbaParameter;

class Order extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    public function getWbaPhone(): ?string
    {
        return $this->customer_phone;
    }
}
```

### الخطوة 2: ربط المتغيرات باستخدام السمات

استخدم سمة `#[WbaParameter]` لربط خصائص ودوال النموذج بمتغيرات القالب:

```php
class Order extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    // متغير مُسمى - يتوافق مع {{customer_name}} في القالب
    #[WbaParameter(name: 'customer_name')]
    protected $customer_name;

    // متغير موضعي - يتوافق مع {{1}}
    #[WbaParameter(position: 1)]
    protected $order_number;

    // مع محول - تحويل تلقائي للتاريخ الهجري
    #[WbaParameter(name: 'order_date', transformer: 'hijriDate')]
    protected $created_at;

    // مع خيارات المحول
    #[WbaParameter(name: 'total', transformer: 'currency', options: ['currency' => 'SAR'])]
    protected $total_amount;

    // على دالة - يستخرج القيمة المرجعة
    #[WbaParameter(name: 'greeting')]
    public function getCustomerGreeting(): string
    {
        return 'عزيزي ' . $this->customer_name;
    }

    public function getWbaPhone(): ?string
    {
        return $this->customer_phone;
    }
}
```

### الخطوة 3: إرسال الرسائل

```php
$order = Order::find(1);

// إرسال باستخدام دالة الـ trait (استخراج تلقائي للمتغيرات)
$message = $order->sendWbaMessage(
    templateId: 1,
    scheduledAt: now()->addMinutes(30),
    imageUrl: $order->getInvoiceImageUrl(),
);

// التحقق من حالة الرسالة
if ($order->wasWbaMessageDelivered()) {
    // تم تسليم الرسالة
}

if ($order->wasWbaMessageRead()) {
    // تم قراءة الرسالة
}

// الحصول على آخر رسالة
$latestMessage = $order->latestWbaMessage();

// الحصول على جميع الرسائل لهذا الطلب
$messages = $order->wbaMessages;
```

### المحولات المتوفرة

| المحول | الوصف | الخيارات |
|--------|-------|----------|
| `date` | تنسيق التاريخ | `format`, `timezone` |
| `datetime` | تنسيق التاريخ والوقت | `format`, `timezone` |
| `time` | تنسيق الوقت مع صباحاً/مساءً | `format`, `timezone`, `arabic_period` |
| `hijriDate` | تحويل للتقويم الهجري | `format`, `suffix` |
| `hijriDateTime` | التاريخ الهجري مع الوقت | `format`, `time_format`, `timezone` |
| `currency` | تنسيق مع رمز العملة | `currency`, `decimals`, `symbol_position` |
| `phone` | تنسيق رقم الهاتف | `format`, `country_code` |
| `number` | تنسيق الأرقام | `decimals`, `arabic_numerals` |
| `uppercase` | تحويل لأحرف كبيرة | - |
| `lowercase` | تحويل لأحرف صغيرة | - |

### المحولات المخصصة

أنشئ فئة محول مخصصة:

```php
class MyCustomTransformer
{
    public function transform(mixed $value, array $options = []): string
    {
        return strtoupper($value) . '!';
    }
}
```

استخدمها في السمة:

```php
#[WbaParameter(name: 'title', transformer: MyCustomTransformer::class)]
protected $title;
```

## إجراءات Filament

### إجراء الجدول (سجل واحد)

```php
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageAction;

public function table(Table $table): Table
{
    return $table
        ->actions([
            SendWbaMessageAction::make()
                ->template(1)  // اختيار القالب مسبقاً
                ->showPreview(true)
                ->allowScheduling(true)
                ->headerMediaUsing(fn ($record, $template) => ['type' => 'image', 'url' => $record->getImageUrl()]),
        ]);
}
```

### الإجراء الجماعي (سجلات متعددة)

```php
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageBulkAction;

public function table(Table $table): Table
{
    return $table
        ->bulkActions([
            SendWbaMessageBulkAction::make()
                ->template(1)
                ->allowScheduling(true),
        ]);
}
```

### المحللات المخصصة

```php
SendWbaMessageAction::make()
    ->phoneUsing(fn (Model $record) => $record->contact?->mobile)
    ->parametersUsing(fn (Model $record, WbaTemplate $template) => [
        $record->getName(),
        $record->getOrderNumber(),
    ])
    ->headerMediaUsing(fn (Model $record, ?WbaTemplate $template) => ['type' => 'image', 'url' => $record->getImageUrl()]);
```

## الأحداث

تُطلق الإضافة أحداثاً لدورة حياة الرسائل:

| الحدث | الوصف |
|-------|-------|
| `MessageQueued` | تمت إضافة الرسالة للطابور |
| `MessageSent` | تم إرسال الرسالة لواتساب |
| `MessageDelivered` | تم تسليم الرسالة للمستلم |
| `MessageRead` | تمت قراءة الرسالة من المستلم |
| `MessageFailed` | فشل إرسال الرسالة |
| `MessageCancelled` | تم إلغاء الرسالة قبل الإرسال |

```php
// الاستماع للأحداث
Event::listen(MessageDelivered::class, function ($event) {
    $message = $event->message;
    // معالجة الرسالة المُسلّمة
});
```

## مركز المحادثات

يوفر مركز المحادثات واجهة محادثة لعرض والرد على جميع رسائل واتساب الواردة.

### المميزات

- **قائمة المحادثات**: عرض جميع المحادثات مجمعة حسب رقم الهاتف
- **الرسائل الفورية**: مشاهدة الرسائل الواردة فور وصولها عبر webhook
- **إمكانية الرد**: إرسال ردود نصية مباشرة من لوحة الإدارة
- **حالة الرسائل**: تتبع حالة التسليم (مرسلة، مستلمة، مقروءة) للرسائل الصادرة
- **البحث**: البحث في المحادثات حسب رقم الهاتف أو اسم جهة الاتصال
- **شارات غير مقروءة**: مؤشرات مرئية للرسائل الواردة الجديدة

### كيف يعمل

1. **Webhook يستقبل الرسائل** ← تُخزن في جدول `wba_conversations`
2. **افتح مركز المحادثات** ← اعرض جميع المحادثات
3. **اختر محادثة** ← شاهد سجل الرسائل الكامل
4. **أرسل رداً** ← الرسالة تُرسل عبر Meta API وتُخزن

### تفعيل مركز المحادثات

مركز المحادثات مُفعّل افتراضياً. لتعطيله:

```php
WbaPlugin::make()
    ->chatCenterPage(false);
```

### جدول قاعدة البيانات

تُنشئ الإضافة جدول `wba_conversations` لتخزين جميع الرسائل:

| العمود | الوصف |
|--------|-------|
| `waba_message_id` | معرف الرسالة الفريد من Meta |
| `phone` | رقم الهاتف (المرسل/المستلم) |
| `contact_name` | اسم جهة الاتصال من ملف واتساب |
| `direction` | `incoming` أو `outgoing` |
| `type` | نوع الرسالة (نص، صورة، زر، إلخ) |
| `body` | محتوى الرسالة |
| `metadata` | بيانات JSON (روابط الوسائط، بيانات الأزرار، إلخ) |
| `status` | حالة الرسالة (مستلمة، مرسلة، تم التسليم، مقروءة، فاشلة) |
| `message_timestamp` | الطابع الزمني الأصلي للرسالة من Meta |

### أنواع الرسائل المدعومة

يعرض مركز المحادثات جميع أنواع رسائل واتساب:

- **نص**: الرسائل النصية العادية
- **زر**: ردود أزرار الرد السريع
- **تفاعلي**: رسائل رد الأزرار/القوائم
- **صورة/فيديو/صوت**: رسائل الوسائط (مع التعليقات)
- **مستند**: المرفقات
- **موقع**: مشاركات الموقع
- **جهات اتصال**: بطاقات جهات الاتصال

## Webhooks

تسجّل الإضافة تلقائياً مسارات webhook لاستقبال الرسائل الواردة وتحديثات الحالة من Meta.

### رابط Webhook

```
https://your-domain.com/api/wba/webhook
```

قم بتهيئة هذا الرابط في إعدادات حساب WhatsApp Business في Meta.

### ما يعالجه الـ Webhook

| نوع الحدث | الوصف |
|-----------|-------|
| **الرسائل الواردة** | جميع أنواع الرسائل (نص، صورة، زر، إلخ) تُخزن في `wba_conversations` لمركز المحادثات |
| **تحديثات الحالة** | حالات الإرسال والتسليم والقراءة والفشل تُحدّث كلاً من `wba_messages` (القوالب) و`wba_conversations` (المحادثات) |

### تهيئة Webhook في Meta

1. اذهب إلى [لوحة تحكم تطبيق Meta](https://developers.facebook.com/apps/)
2. انتقل إلى **WhatsApp** → **Configuration**
3. تحت **Webhook**، اضغط **Edit**
4. عيّن **Callback URL** إلى: `https://your-domain.com/api/wba/webhook`
5. عيّن **Verify Token** ليطابق متغير البيئة `WBA_WEBHOOK_VERIFY_TOKEN`
6. اشترك في حقول webhook التالية:
   - `messages` - للرسائل الواردة وتحديثات الحالة

### تهيئة Webhook

```php
// config/wba.php
'webhook' => [
    'enabled' => true,
    'verify_token' => env('WBA_WEBHOOK_VERIFY_TOKEN'),
    'secret' => env('WBA_WEBHOOK_SECRET'),  // App Secret للتحقق من التوقيع
    'middleware' => ['api'],
    'prefix' => 'api/wba',
],
```

### متغيرات البيئة

```env
# مطلوب للـ webhook
WBA_WEBHOOK_VERIFY_TOKEN=your_custom_verify_token
WBA_WEBHOOK_SECRET=your_meta_app_secret
```

> **ملاحظة**: يجب أن يكون `WBA_WEBHOOK_SECRET` هو Meta App Secret الخاص بك، المستخدم للتحقق من توقيعات webhook. في بيئة التطوير، يُتخطى التحقق من التوقيع إذا لم يكن مُهيأً.

## دعم التعدد المستأجرين

للتطبيقات متعددة المستأجرين، أنشئ محلل بيانات اعتماد:

```php
use Asimnet\WbaFilament\Contracts\CredentialsResolverContract;

class TenantCredentialsResolver implements CredentialsResolverContract
{
    public function resolve(): array
    {
        $tenant = tenancy()->tenant;

        return [
            'business_account_id' => $tenant->wba_business_account_id,
            'phone_number_id' => $tenant->wba_phone_number_id,
            'access_token' => $tenant->wba_access_token,
        ];
    }
}
```

سجّله في الإضافة:

```php
WbaPlugin::make()
    ->credentialsResolver(TenantCredentialsResolver::class);
```

## تهيئة الطوابير

قم بتهيئة إعدادات الطابور في `config/wba.php`:

```php
'queue' => [
    'connection' => 'redis',
    'queue' => 'whatsapp',
    'retry_after' => 90,
    'max_tries' => 3,
    'backoff' => [60, 120, 300],
],
```

## تحديد المعدل

تتضمن الإضافة تحديد معدل مدمج للتوافق مع حدود Meta API:

```php
'rate_limit' => [
    'enabled' => true,
    'requests_per_second' => 10,
    'burst_limit' => 100,
],
```

## الاختبار

```bash
composer test
```

## الرخصة

رخصة MIT. يرجى مراجعة [ملف الرخصة](LICENSE.md) لمزيد من المعلومات.
