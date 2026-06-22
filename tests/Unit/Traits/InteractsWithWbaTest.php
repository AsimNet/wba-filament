<?php

namespace Asimnet\WbaFilament\Tests\Unit\Traits;

use Asimnet\WbaFilament\Attributes\WbaParameter;
use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\Traits\InteractsWithWba;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class InteractsWithWbaTest extends TestCase
{
    public function test_returns_empty_array_for_template_without_parameters(): void
    {
        // Create a template with no parameters (like hello_world)
        $template = WbaTemplate::create([
            'name' => 'Hello World',
            'meta_template_name' => 'hello_world',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [], // No parameters expected
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello World! This is a simple message.'],
            ],
        ]);

        // Create a model with WbaParameter attributes
        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        // Even though the model has parameters, template expects none
        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertEmpty($params);
    }

    public function test_returns_empty_array_for_template_with_null_parameters(): void
    {
        // Create a template with null parameters
        $template = WbaTemplate::create([
            'name' => 'Simple Template',
            'meta_template_name' => 'simple_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => null, // Null parameters
            'components' => [
                ['type' => 'BODY', 'text' => 'No parameters needed.'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'phone' => '966501234567',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertEmpty($params);
    }

    public function test_extracts_parameters_for_template_with_parameters(): void
    {
        // Create a template that expects parameters
        $template = WbaTemplate::create([
            'name' => 'Greeting Template',
            'meta_template_name' => 'greeting',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                ['name' => 'customer_name', 'position' => 1],
                ['name' => 'customer_email', 'position' => 2],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{customer_name}}, your email is {{customer_email}}'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(2, $params);
        $this->assertEquals('John Doe', $params[0]);
        $this->assertEquals('john@example.com', $params[1]);
    }

    public function test_extracts_parameters_by_position(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Positional Template',
            'meta_template_name' => 'positional',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                ['position' => 1],
                ['position' => 2],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your email is {{2}}'],
            ],
        ]);

        $model = new TestModelWithPositionalParameters([
            'first_param' => 'First Value',
            'second_param' => 'Second Value',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(2, $params);
        $this->assertEquals('First Value', $params[0]);
        $this->assertEquals('Second Value', $params[1]);
    }

    public function test_extracts_parameters_without_template(): void
    {
        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        // Without a template, just extract and sort by key
        $params = $model->getWbaParameters();

        $this->assertIsArray($params);
        $this->assertCount(2, $params); // name and email have WbaParameter
    }

    public function test_extracts_parameters_from_methods(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Method Template',
            'meta_template_name' => 'method_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                ['name' => 'greeting', 'position' => 1],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => '{{greeting}}'],
            ],
        ]);

        $model = new TestModelWithMethodParameter;

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(1, $params);
        $this->assertEquals('Hello from method!', $params[0]);
    }

    public function test_uses_default_value_when_property_is_null(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Default Value Template',
            'meta_template_name' => 'default_value',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                ['name' => 'optional_field', 'position' => 1],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Value: {{optional_field}}'],
            ],
        ]);

        $model = new TestModelWithDefaultParameter([
            'optional_field' => null,
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(1, $params);
        $this->assertEquals('N/A', $params[0]); // Default value
    }

    public function test_uses_example_value_when_parameter_not_found(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Example Value Template',
            'meta_template_name' => 'example_value',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                ['name' => 'unknown_param', 'position' => 1, 'example' => 'Example Value'],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Value: {{unknown_param}}'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'John',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        // Model doesn't have 'unknown_param', should use example
        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(1, $params);
        $this->assertEquals('Example Value', $params[0]);
    }

    public function test_wba_parameter_options_returns_flat_array(): void
    {
        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        // Use reflection to get WBA parameter options (simulating bulk action behavior)
        $options = [];
        $reflection = new \ReflectionClass($model);

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(WbaParameter::class);
            if (! empty($attributes)) {
                $wbaParam = $attributes[0]->newInstance();
                $key = $wbaParam->getKey();
                $options[$key] = $wbaParam->name ?? $property->getName();
            }
        }

        // Options should be a flat array (not nested/grouped)
        $this->assertIsArray($options);
        $this->assertNotEmpty($options);

        // All values should be strings (not arrays - which would indicate grouping)
        foreach ($options as $key => $value) {
            $this->assertIsString($value, "Option value for key '{$key}' should be a string, not an array");
        }

        // Should contain the expected parameter names
        $this->assertArrayHasKey('customer_name', $options);
        $this->assertArrayHasKey('customer_email', $options);
    }

    public function test_merged_options_is_flat_array_for_select_validation(): void
    {
        $model = new TestModelWithParameters([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '966501234567',
        ]);

        // Simulate WBA parameter options
        $wbaParams = [];
        $reflection = new \ReflectionClass($model);
        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(WbaParameter::class);
            if (! empty($attributes)) {
                $wbaParam = $attributes[0]->newInstance();
                $key = $wbaParam->getKey();
                $wbaParams[$key] = $wbaParam->name ?? $property->getName();
            }
        }

        // Simulate model field options
        $fieldOptions = [
            'id' => 'id',
            'name' => 'name',
            'email' => 'email',
            'phone' => 'phone',
        ];

        // The fix: merge options as flat array (not grouped)
        $allOptions = array_merge($wbaParams, $fieldOptions);

        // Verify the merged result is flat
        $this->assertIsArray($allOptions);

        // All values should be strings (flat structure works with Select validation)
        foreach ($allOptions as $key => $value) {
            $this->assertIsString($value, "Merged option value for key '{$key}' should be a string for Select validation to work");
        }

        // WBA params should be present
        $this->assertArrayHasKey('customer_name', $allOptions);

        // Model fields should also be present
        $this->assertArrayHasKey('id', $allOptions);
        $this->assertArrayHasKey('phone', $allOptions);
    }

    public function test_uses_fixed_parameter_value_from_template(): void
    {
        // Create a template with a fixed parameter value
        $template = WbaTemplate::create([
            'name' => 'Fixed Value Template',
            'meta_template_name' => 'fixed_value_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                [
                    'name' => 'greeting',
                    'position' => 1,
                    'source' => 'fixed',
                    'fixed_value' => 'مرحباً بك!',
                ],
                [
                    'name' => 'customer_name',
                    'position' => 2,
                    'source' => 'dynamic',
                ],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => '{{greeting}} {{customer_name}}'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'Ahmad',
            'email' => 'ahmad@example.com',
            'phone' => '966501234567',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(2, $params);
        // First param should be the fixed value
        $this->assertEquals('مرحباً بك!', $params[0]);
        // Second param should be from the model
        $this->assertEquals('Ahmad', $params[1]);
    }

    public function test_uses_only_fixed_parameters_when_all_are_fixed(): void
    {
        // Create a template where ALL parameters are fixed
        $template = WbaTemplate::create([
            'name' => 'All Fixed Template',
            'meta_template_name' => 'all_fixed',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                [
                    'name' => 'company_name',
                    'position' => 1,
                    'source' => 'fixed',
                    'fixed_value' => 'شركة الأنظمة المتقدمة',
                ],
                [
                    'name' => 'phone',
                    'position' => 2,
                    'source' => 'fixed',
                    'fixed_value' => '920000000',
                ],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'اتصل بـ {{company_name}} على {{phone}}'],
            ],
        ]);

        // Model data should be ignored since all params are fixed
        $model = new TestModelWithParameters([
            'name' => 'Ignored Name',
            'email' => 'ignored@example.com',
            'phone' => '966500000000',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(2, $params);
        $this->assertEquals('شركة الأنظمة المتقدمة', $params[0]);
        $this->assertEquals('920000000', $params[1]);
    }

    public function test_mixed_fixed_and_dynamic_parameters(): void
    {
        // Create a template with mixed parameter sources
        $template = WbaTemplate::create([
            'name' => 'Mixed Parameters Template',
            'meta_template_name' => 'mixed_params',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                [
                    'name' => 'customer_name',
                    'position' => 1,
                    'source' => 'dynamic',
                ],
                [
                    'name' => 'event_name',
                    'position' => 2,
                    'source' => 'fixed',
                    'fixed_value' => 'ملتقى الابتكار 2024',
                ],
                [
                    'name' => 'customer_email',
                    'position' => 3,
                    'source' => 'dynamic',
                ],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'مرحباً {{customer_name}}، تم تسجيلك في {{event_name}}. سنرسل التفاصيل إلى {{customer_email}}'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'محمد',
            'email' => 'mohammed@example.com',
            'phone' => '966501234567',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(3, $params);
        $this->assertEquals('محمد', $params[0]); // Dynamic from model
        $this->assertEquals('ملتقى الابتكار 2024', $params[1]); // Fixed
        $this->assertEquals('mohammed@example.com', $params[2]); // Dynamic from model
    }

    public function test_fixed_parameter_defaults_to_empty_string_when_not_set(): void
    {
        // Create a template with fixed source but no fixed_value
        $template = WbaTemplate::create([
            'name' => 'Empty Fixed Template',
            'meta_template_name' => 'empty_fixed',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameters' => [
                [
                    'name' => 'missing_value',
                    'position' => 1,
                    'source' => 'fixed',
                    // No fixed_value set
                ],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Value: {{missing_value}}'],
            ],
        ]);

        $model = new TestModelWithParameters([
            'name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '966501234567',
        ]);

        $params = $model->getWbaParameters($template);

        $this->assertIsArray($params);
        $this->assertCount(1, $params);
        $this->assertEquals('', $params[0]); // Should default to empty string
    }
}

/**
 * Test model with named WbaParameter attributes.
 */
class TestModelWithParameters extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    protected $guarded = [];

    protected $table = 'test_models';

    public $incrementing = false;

    #[WbaParameter(name: 'customer_name')]
    protected $name;

    #[WbaParameter(name: 'customer_email')]
    protected $email;

    // No WbaParameter - should not be extracted
    protected $phone;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->exists = true; // Simulate existing model
    }

    public function getWbaPhone(): ?string
    {
        return $this->getAttribute('phone');
    }

    public function wbaMessages(): MorphMany
    {
        return $this->morphMany(\Asimnet\WbaFilament\Models\WbaMessage::class, 'messageable');
    }
}

/**
 * Test model with positional WbaParameter attributes.
 */
class TestModelWithPositionalParameters extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    protected $guarded = [];

    protected $table = 'test_models';

    public $incrementing = false;

    #[WbaParameter(position: 1)]
    protected $first_param;

    #[WbaParameter(position: 2)]
    protected $second_param;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->exists = true;
    }

    public function getWbaPhone(): ?string
    {
        return '966501234567';
    }

    public function wbaMessages(): MorphMany
    {
        return $this->morphMany(\Asimnet\WbaFilament\Models\WbaMessage::class, 'messageable');
    }
}

/**
 * Test model with WbaParameter on a method.
 */
class TestModelWithMethodParameter extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    protected $guarded = [];

    protected $table = 'test_models';

    public $incrementing = false;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->exists = true;
    }

    #[WbaParameter(name: 'greeting')]
    public function getGreeting(): string
    {
        return 'Hello from method!';
    }

    public function getWbaPhone(): ?string
    {
        return '966501234567';
    }

    public function wbaMessages(): MorphMany
    {
        return $this->morphMany(\Asimnet\WbaFilament\Models\WbaMessage::class, 'messageable');
    }
}

/**
 * Test model with default parameter value.
 */
class TestModelWithDefaultParameter extends Model implements HasWbaMessages
{
    use InteractsWithWba;

    protected $guarded = [];

    protected $table = 'test_models';

    public $incrementing = false;

    #[WbaParameter(name: 'optional_field', default: 'N/A')]
    protected $optional_field;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->exists = true;
    }

    public function getWbaPhone(): ?string
    {
        return '966501234567';
    }

    public function wbaMessages(): MorphMany
    {
        return $this->morphMany(\Asimnet\WbaFilament\Models\WbaMessage::class, 'messageable');
    }
}
