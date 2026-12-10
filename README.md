# WBA Filament

A comprehensive WhatsApp Business API plugin for Filament 5.x — chat center, message templates, quick replies, and multi-tenant support.

WBA Filament is commercial software distributed through the private schemava.dev Composer registry. Get a license at [schemava.dev/wba](https://schemava.dev/wba).

## Features

- **Template Management**: Sync, view, and manage WhatsApp message templates from Meta
- **Message Sending**: Send templated messages with scheduling and cancellation support
- **Chat Center**: Real-time chat interface to view and reply to all incoming WhatsApp messages
- **Model Integration**: Easily integrate WhatsApp messaging with your Eloquent models
- **Filament Actions**: Ready-to-use table and bulk actions for sending messages
- **Webhook Support**: Receive and store all incoming messages and status updates
- **Quick Replies**: Canned responses for fast answers in the Chat Center
- **Simulation Mode**: Evaluate everything without a Meta account (`WBA_SIMULATE`)
- **Multi-Tenant**: Full support for multi-tenant applications
- **Arabic Support**: Built-in Arabic language support with Hijri date transformers
- **Queue Support**: Async message sending with configurable retry policies

## Requirements

- PHP 8.2+
- Laravel 11.x, 12.x or 13.x
- Filament 5.x
- Redis (optional — recommended for high-volume queues)

## Installation

WBA Filament is installed from the private schemava.dev registry using the license token you receive after purchase:

```bash
composer config repositories.schemava composer https://repo.schemava.dev/r/plugins
composer config bearer.repo.schemava.dev YOUR-LICENSE-TOKEN
composer require asimnet/wba-filament
```

For CI or Docker builds, pass the token through `COMPOSER_AUTH` instead of writing it to disk:

```bash
COMPOSER_AUTH='{"bearer":{"repo.schemava.dev":"YOUR-LICENSE-TOKEN"}}' composer install
```

Publish and run the migrations:

```bash
php artisan vendor:publish --tag="wba-filament-migrations"
php artisan migrate
```

Publish the config file:

```bash
php artisan vendor:publish --tag="wba-filament-config"
```

> **WBA Filament requires a running queue worker.** Incoming webhooks and outgoing messages are processed on the queue — without a worker, webhooks are accepted but never processed and the Chat Center inbox stays empty. In production, keep a worker running with [Laravel Horizon](https://laravel.com/docs/horizon) (Redis) or a process manager such as systemd:
>
> ```ini
> # /etc/systemd/system/queue-worker.service
> [Unit]
> Description=Laravel queue worker
> After=network.target
>
> [Service]
> User=www-data
> Restart=always
> ExecStart=/usr/bin/php /var/www/your-app/artisan queue:work --sleep=3 --tries=3
>
> [Install]
> WantedBy=multi-user.target
> ```
>
> Enable it with `systemctl enable --now queue-worker`. For local development, `php artisan queue:work` is enough.

## Configuration

Add your WhatsApp Business API credentials to your `.env` file. Full checklist:

```env
# Required — Meta API credentials
WBA_APP_ID=               # Meta App ID (App Dashboard → App settings → Basic)
WBA_BUSINESS_ACCOUNT_ID=  # WhatsApp Business Account (WABA) id — NOT the Business portfolio id!
WBA_PHONE_NUMBER_ID=      # Phone number id (WhatsApp Manager → Phone numbers)
WBA_ACCESS_TOKEN=         # Permanent access token (a System User token is recommended)

# Required for webhooks (incoming messages & status updates)
WBA_WEBHOOK_VERIFY_TOKEN= # any random string you choose — echoed back in Meta's verify handshake
WBA_WEBHOOK_SECRET=       # Meta App secret (App settings → Basic) — unsigned webhooks are rejected in production

# Optional
WBA_API_URL=https://graph.facebook.com/v24.0   # Graph API base URL (defaults to v24.0)
```

> **Warning: WABA id ≠ Business portfolio id.** Both are opaque numeric ids and are easy to confuse. `WBA_BUSINESS_ACCOUNT_ID` must be the **WhatsApp Business Account (WABA) id**, which you'll find in **WhatsApp Manager → Account overview** (or in the App Dashboard under **WhatsApp → API Setup** as "WhatsApp Business Account ID"). The **Business portfolio id** shown in Meta Business Suite settings is a different id — using it will make every API call fail.

After setting the credentials, configure the webhook in the Meta App Dashboard: point the **Callback URL** at `{APP_URL}/api/wba/webhook`, enter your `WBA_WEBHOOK_VERIFY_TOKEN` as the Verify Token, and — after verification succeeds — subscribe to the **messages** field. See the [Webhooks](#webhooks) section for the step-by-step flow.

> **Production note:** if your config is cached, changes to `.env` are not picked up until you run `php artisan config:cache` again. Run it after every credential change.

> **A running queue worker is required for incoming messages** — webhook payloads are processed asynchronously. See [Queue Configuration](#queue-configuration).

## Panel Registration

Register the plugin in your Filament panel:

```php
use Asimnet\WbaFilament\WbaPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            WbaPlugin::make()
                ->navigationGroup('WhatsApp')
                ->navigationSort(100),
        ]);
}
```

### Plugin Configuration Options

```php
WbaPlugin::make()
    ->templateResource(true)     // Enable template management resource
    ->messageResource(true)      // Enable message log resource
    ->sendMessagePage(true)      // Enable standalone send message page
    ->chatCenterPage(true)       // Enable Chat Center for viewing/replying to messages
    ->setupPage(true)            // Enable the guided Setup page (connection checks, webhook URL, test message)
    ->quickReplyResource(true)   // Enable quick replies management
    ->statsWidget(true)          // Enable dashboard stats widget
    ->analyticsWidget(true)      // Enable Meta API analytics widget
    ->navigationGroup('WhatsApp')
    ->navigationSort(100)
    ->cancellationWindow(5)      // Minutes before message is sent
    ->defaultQueue('whatsapp')
    ->credentialsResolver(MyCredentialsResolver::class)
    ->authorize(fn () => auth()->user()?->can('manage-whatsapp')); // Gate every WBA screen
```

## Basic Usage

### Using the Facade

```php
use Asimnet\WbaFilament\Facades\Wba;

// Send a message
$message = Wba::send(
    phone: '966501234567',
    templateId: 1,
    parameters: ['John Doe', 'Order #12345'],
);

// Send with scheduling
$message = Wba::send(
    phone: '966501234567',
    templateId: 1,
    parameters: ['John Doe'],
    scheduledAt: now()->addHours(2),
);

// Send by template name
$message = Wba::sendByTemplateName(
    phone: '966501234567',
    templateName: 'order_confirmation',
    language: 'ar',
    parameters: ['John Doe', 'Order #12345'],
);

// Preview a message
$preview = Wba::preview(templateId: 1, parameters: ['John Doe']);

// Sync templates from Meta
$count = Wba::syncTemplates();

// Cancel a pending message
Wba::cancel($message);

// Retry a failed message
Wba::retry($message);
```

## Model Integration

The plugin provides a powerful attribute-based system for integrating WhatsApp messaging with your Eloquent models.

### Step 1: Implement the Interface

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

### Step 2: Map Parameters with Attributes

Use the `#[WbaParameter]` attribute to map model properties and methods to template parameters:

```php
class Order extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    // Named parameter - maps to {{customer_name}} in template
    #[WbaParameter(name: 'customer_name')]
    protected $customer_name;

    // Positional parameter - maps to {{1}}
    #[WbaParameter(position: 1)]
    protected $order_number;

    // With transformer - auto-converts date to Hijri
    #[WbaParameter(name: 'order_date', transformer: 'hijriDate')]
    protected $created_at;

    // With transformer options
    #[WbaParameter(name: 'total', transformer: 'currency', options: ['currency' => 'SAR'])]
    protected $total_amount;

    // On a method - extracts return value
    #[WbaParameter(name: 'greeting')]
    public function getCustomerGreeting(): string
    {
        return 'Dear ' . $this->customer_name;
    }

    public function getWbaPhone(): ?string
    {
        return $this->customer_phone;
    }
}
```

### Step 3: Send Messages

```php
$order = Order::find(1);

// Send using the trait method (auto-extracts parameters)
$message = $order->sendWbaMessage(
    templateId: 1,
    scheduledAt: now()->addMinutes(30),
    imageUrl: $order->getInvoiceImageUrl(),
);

// Check message status
if ($order->wasWbaMessageDelivered()) {
    // Message was delivered
}

if ($order->wasWbaMessageRead()) {
    // Message was read
}

// Get latest message
$latestMessage = $order->latestWbaMessage();

// Get all messages for this order
$messages = $order->wbaMessages;
```

### Available Transformers

| Transformer | Description | Options |
|------------|-------------|---------|
| `date` | Format date | `format`, `timezone` |
| `datetime` | Format datetime | `format`, `timezone` |
| `time` | Format time with Arabic AM/PM | `format`, `timezone`, `arabic_period` |
| `hijriDate` | Convert to Hijri calendar | `format`, `suffix` |
| `hijriDateTime` | Hijri date with time | `format`, `time_format`, `timezone` |
| `currency` | Format with currency symbol | `currency`, `decimals`, `symbol_position` |
| `phone` | Format phone number | `format`, `country_code` |
| `number` | Format number | `decimals`, `arabic_numerals` |
| `uppercase` | Convert to uppercase | - |
| `lowercase` | Convert to lowercase | - |

### Custom Transformers

Create a custom transformer class:

```php
class MyCustomTransformer
{
    public function transform(mixed $value, array $options = []): string
    {
        return strtoupper($value) . '!';
    }
}
```

Use it in the attribute:

```php
#[WbaParameter(name: 'title', transformer: MyCustomTransformer::class)]
protected $title;
```

## Filament Actions

### Table Action (Single Record)

```php
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageAction;

public function table(Table $table): Table
{
    return $table
        ->actions([
            SendWbaMessageAction::make()
                ->template(1)  // Preselect template
                ->showPreview(true)
                ->allowScheduling(true)
                ->imageUrlUsing(fn ($record) => $record->getImageUrl()),
        ]);
}
```

### Bulk Action (Multiple Records)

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

### Bulk Action in Relation Managers (Multi-Model Parameters)

When using the bulk action in a relation manager, you can access parameters from **both** the owner model (e.g., Event) and the selected records (e.g., Users). This is powerful for scenarios like sending event invitations where you need both event details and user information.

#### Step 1: Implement HasWbaMessages on Both Models

**Owner Model (Event):**

```php
use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Traits\InteractsWithWba;
use Asimnet\WbaFilament\Attributes\WbaParameter;

class Event extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    // Events don't send messages directly, but provide parameters
    public function getWbaPhone(): ?string
    {
        return null;
    }

    #[WbaParameter(name: 'event_title')]
    public function getWbaEventTitle(): string
    {
        return $this->title ?? '';
    }

    #[WbaParameter(name: 'event_location')]
    public function getWbaEventLocation(): string
    {
        return $this->location_description ?? '';
    }

    #[WbaParameter(name: 'event_date')]
    public function getWbaEventDate(): string
    {
        return $this->start_at?->translatedFormat('l j F Y') ?? '';
    }

    #[WbaParameter(name: 'event_time')]
    public function getWbaEventTime(): string
    {
        return $this->start_at?->format('h:i A') ?? '';
    }
}
```

**Record Model (User):**

```php
class User extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    public function getWbaPhone(): ?string
    {
        return $this->international_phone;
    }

    #[WbaParameter(name: 'user_name')]
    public function getWbaUserName(): string
    {
        return $this->getFullName();
    }

    #[WbaParameter(name: 'user_first_name')]
    public function getWbaFirstName(): string
    {
        return $this->name;
    }
}
```

#### Step 2: Add Bulk Action to Relation Manager

```php
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageBulkAction;

class InvitationsRelationManager extends RelationManager
{
    public function table(Table $table): Table
    {
        return $table
            ->bulkActions([
                SendWbaMessageBulkAction::make()
                    ->ownerRecord(fn () => $this->ownerRecord),
            ]);
    }
}
```

#### How It Works

When you open the bulk action modal:

1. **Select a template** - The template's parameters are displayed
2. **Map each parameter** - Choose from fields of both models:
   - `📋 [الفعالية] ⚡ event_title` - Event's WBA parameter
   - `📋 [الفعالية] title` - Event's direct attribute
   - `👤 [المستخدم] ⚡ user_name` - User's WBA parameter
   - `👤 [المستخدم] name` - User's direct attribute

3. **Auto-matching** - If your template parameter names match WBA parameter names (e.g., template has `event_title` and model has `#[WbaParameter(name: 'event_title')]`), they auto-select

4. **Send messages** - Each selected user receives a message with:
   - Owner fields resolved once (same for all messages)
   - Record fields resolved per-user (personalized)

#### Visual Indicators

| Icon | Meaning |
|------|---------|
| 📋 | Field from owner model (e.g., Event) |
| 👤 | Field from selected record (e.g., User) |
| ⚡ | WBA Parameter (method with `#[WbaParameter]` attribute) |

#### Example Use Case: Event Invitations

Template: "مرحباً {{user_name}}، ندعوك لحضور {{event_title}} يوم {{event_date}} في {{event_location}}"

With multi-model mapping:
- `user_name` → `👤 [المستخدم] ⚡ user_name` (from each User)
- `event_title` → `📋 [الفعالية] ⚡ event_title` (from Event)
- `event_date` → `📋 [الفعالية] ⚡ event_date` (from Event)
- `event_location` → `📋 [الفعالية] ⚡ event_location` (from Event)

### One-Click Mode (Predefined Configuration)

For a streamlined admin experience, you can predefine both the template AND the parameter mappings. This turns the bulk action into a simple confirmation dialog - admins just click "Send".

```php
SendWbaMessageBulkAction::make('send_event_invitation')
    ->label('إرسال دعوة الفعالية')
    ->ownerRecord(fn () => $this->ownerRecord)
    ->template(3)  // Template ID
    ->parameterMappings([
        'record.user_name',      // First param: User's name
        'owner.event_title',     // Second param: Event's title
        'owner.event_date',      // Third param: Event's date
        'owner.event_location',  // Fourth param: Event's location
    ])
    ->imageUrl('https://example.com/invitation-header.jpg')  // Optional: predefined image
    ->allowScheduling(false),  // Optional: disable scheduling for simplicity
```

#### What Admins See

When both `template()` and `parameterMappings()` are set:

1. **Green confirmation box** showing:
   - "جاهز للإرسال" (Ready to Send)
   - Template name
   - Number of recipients

2. **Collapsible preview** showing a sample message (using first selected user)

3. **Optional scheduling** (if enabled)

4. **Send button** - One click to send!

#### Use Cases for One-Click Mode

- **Event Invitations**: Pre-configured button to send event invites
- **Activity Reminders**: Quick reminder sends with predefined template
- **Welcome Messages**: Instant welcome messages to new members
- **Notifications**: Standardized notifications without admin configuration

#### Multiple One-Click Actions

You can add multiple predefined actions for different scenarios:

```php
->bulkActions([
    // Dynamic action (admin chooses template & mapping)
    SendWbaMessageBulkAction::make()
        ->ownerRecord(fn () => $this->ownerRecord),

    // One-click: Send invitation
    SendWbaMessageBulkAction::make('send_invitation')
        ->label('إرسال دعوة')
        ->icon('heroicon-o-envelope')
        ->ownerRecord(fn () => $this->ownerRecord)
        ->template(3)
        ->parameterMappings([
            'record.user_name',
            'owner.event_title',
            'owner.event_date',
        ]),

    // One-click: Send reminder
    SendWbaMessageBulkAction::make('send_reminder')
        ->label('إرسال تذكير')
        ->icon('heroicon-o-bell')
        ->ownerRecord(fn () => $this->ownerRecord)
        ->template(5)
        ->parameterMappings([
            'record.user_first_name',
            'owner.event_title',
            'owner.event_time',
        ]),
])

### Custom Resolvers

```php
SendWbaMessageAction::make()
    ->phoneUsing(fn (Model $record) => $record->contact?->mobile)
    ->parametersUsing(fn (Model $record, WbaTemplate $template) => [
        $record->getName(),
        $record->getOrderNumber(),
    ])
    ->imageUrlUsing(fn (Model $record) => $record->getImageUrl());
```

## Events

The plugin dispatches events for message lifecycle:

| Event | Description |
|-------|-------------|
| `MessageQueued` | Message added to queue |
| `MessageSent` | Message sent to WhatsApp |
| `MessageDelivered` | Message delivered to recipient |
| `MessageRead` | Message read by recipient |
| `MessageFailed` | Message failed to send |
| `MessageCancelled` | Message cancelled before sending |

```php
// Listen for events
Event::listen(MessageDelivered::class, function ($event) {
    $message = $event->message;
    // Handle delivered message
});
```

## Chat Center

The Chat Center provides a real-time chat interface for viewing and replying to all incoming WhatsApp messages.

### Features

- **Conversation List**: View all conversations grouped by phone number
- **Real-time Messages**: See incoming messages as they arrive via webhook
- **Reply Capability**: Send text replies directly from the admin panel
- **Message Status**: Track delivery status (sent, delivered, read) for outgoing messages
- **Search**: Search conversations by phone number or contact name
- **Unread Badges**: Visual indicators for new incoming messages

### How It Works

1. **Webhook receives messages** → Stored in `wba_conversations` table
2. **Open Chat Center** → View all conversations
3. **Select a conversation** → See full message history
4. **Send reply** → Message sent via Meta API and stored

### Enabling Chat Center

Chat Center is enabled by default. To disable it:

```php
WbaPlugin::make()
    ->chatCenterPage(false);
```

### Real-time updates

Out of the box the Chat Center refreshes via lightweight polling — no extra setup needed. If your app runs Laravel Echo with Reverb or Pusher, switch to WebSockets:

```env
WBA_REALTIME_DRIVER=echo
```

### Database Table

The plugin creates a `wba_conversations` table to store all messages:

| Column | Description |
|--------|-------------|
| `waba_message_id` | Meta's unique message ID |
| `phone` | Phone number (sender/recipient) |
| `contact_name` | Contact name from WhatsApp profile |
| `direction` | `incoming` or `outgoing` |
| `type` | Message type (text, image, button, etc.) |
| `body` | Message content |
| `metadata` | JSON data (media URLs, button data, etc.) |
| `status` | Message status (received, sent, delivered, read, failed) |
| `message_timestamp` | Original message timestamp from Meta |

### Supported Message Types

The Chat Center displays all WhatsApp message types:

- **Text**: Plain text messages
- **Button**: Quick reply button responses
- **Interactive**: Button/list reply messages
- **Image/Video/Audio**: Media messages (with captions)
- **Document**: File attachments
- **Location**: Location shares
- **Contacts**: Contact cards

## Webhooks

The plugin automatically registers webhook routes for receiving incoming messages and status updates from Meta.

### Webhook URL

```
https://your-domain.com/api/wba/webhook
```

Configure this URL in your Meta WhatsApp Business account settings.

### What the Webhook Handles

| Event Type | Description |
|------------|-------------|
| **Incoming Messages** | All message types (text, image, button, etc.) are stored in `wba_conversations` for the Chat Center |
| **Status Updates** | Sent, delivered, read, and failed statuses update both `wba_messages` (templates) and `wba_conversations` (chat) |

### Meta Webhook Configuration

1. Go to your [Meta App Dashboard](https://developers.facebook.com/apps/)
2. Navigate to **WhatsApp** → **Configuration**
3. Under **Webhook**, click **Edit**
4. Set the **Callback URL** to: `https://your-domain.com/api/wba/webhook`
5. Set the **Verify Token** to match your `WBA_WEBHOOK_VERIFY_TOKEN` env variable
6. Subscribe to these webhook fields:
   - `messages` - For incoming messages and status updates

### Webhook Configuration

```php
// config/wba.php
'webhook' => [
    'enabled' => true,
    'verify_token' => env('WBA_WEBHOOK_VERIFY_TOKEN'),
    'secret' => env('WBA_WEBHOOK_SECRET'),  // App Secret for signature validation
    'middleware' => ['api'],
    'prefix' => 'api/wba',
],
```

### Environment Variables

```env
# Required for webhook
WBA_WEBHOOK_VERIFY_TOKEN=your_custom_verify_token
WBA_WEBHOOK_SECRET=your_meta_app_secret
```

> **Note**: The `WBA_WEBHOOK_SECRET` should be your Meta App Secret, used to validate webhook signatures. In development, signature validation is skipped if not configured. **In production, unsigned webhooks are rejected** unless you explicitly set `WBA_WEBHOOK_ALLOW_UNSIGNED=true`.

## Multi-Tenant Support

For multi-tenant applications, create a credentials resolver:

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

Register it in the plugin:

```php
WbaPlugin::make()
    ->credentialsResolver(TenantCredentialsResolver::class);
```

Or via config, so queue workers resolve tenant credentials without a panel:

```php
// config/wba.php
'tenant' => [
    'enabled' => true,
    'credentials_resolver' => \App\Wba\TenantCredentialsResolver::class,
],
```

Any keys you omit (or return as `null`) fall back to the package config and `.env` values. On [stancl/tenancy](https://tenancyforlaravel.com) apps, webhook jobs carry the current tenant id and re-initialize the tenant before processing.

## Queue Configuration

Configure queue settings in `config/wba.php`:

```php
'queue' => [
    'connection' => null, // null = your app's default queue connection
    'queue' => 'whatsapp',
    'retry_after' => 90,
    'max_tries' => 3,
    'backoff' => [60, 120, 300],
],
```

For high-volume production sending, set `WBA_QUEUE_CONNECTION=redis` and run the `whatsapp` queue under Horizon.

## Rate Limiting

The plugin includes built-in rate limiting to comply with Meta API limits:

```php
'rate_limit' => [
    'enabled' => true,
    'requests_per_second' => 30,
    'burst_limit' => 100,
],
```

## Simulation Mode

Evaluate the plugin — or run a demo — without a Meta Business account:

```env
WBA_SIMULATE=true
```

While enabled, no real Meta API calls are made: sends return fake `wamid.SIM…` ids, template sync returns sample templates, and analytics return sample data. Generate incoming chat activity through the real webhook pipeline with:

```bash
php artisan wba:simulate-activity --messages=10
```

Never enable simulation mode in production.

## Testing

```bash
composer test
```

## License

WBA Filament is commercial, proprietary software. See the [End-User License Agreement](LICENSE.md) and the [third-party notices](THIRD_PARTY_NOTICES.md). One purchase covers unlimited projects you own or build for clients, and includes one year of updates.

Support: [support@schemava.dev](mailto:support@schemava.dev)
