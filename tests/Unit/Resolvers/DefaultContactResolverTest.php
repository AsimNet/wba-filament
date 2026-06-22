<?php

namespace Asimnet\WbaFilament\Tests\Unit\Resolvers;

use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;
use PHPUnit\Framework\TestCase;

class DefaultContactResolverTest extends TestCase
{
    protected DefaultContactResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new DefaultContactResolver;
    }

    public function test_phone_for_prefers_route_notification_for_wba(): void
    {
        $notifiable = new class
        {
            public string $phone = '966500000000';

            public function routeNotificationFor(string $channel): ?string
            {
                return $channel === 'wba' ? '966555555555' : null;
            }
        };

        $this->assertSame('966555555555', $this->resolver->phoneFor($notifiable));
    }

    public function test_phone_for_falls_back_to_phone_property_when_route_is_empty(): void
    {
        $notifiable = new class
        {
            public string $phone = '966500000000';

            public function routeNotificationFor(string $channel): ?string
            {
                return null;
            }
        };

        $this->assertSame('966500000000', $this->resolver->phoneFor($notifiable));
    }

    public function test_phone_for_uses_phone_property_without_routing_method(): void
    {
        $notifiable = new class
        {
            public string $phone = '966512345678';
        };

        $this->assertSame('966512345678', $this->resolver->phoneFor($notifiable));
    }

    public function test_phone_for_returns_null_when_nothing_resolves(): void
    {
        $this->assertNull($this->resolver->phoneFor(new \stdClass));
    }

    public function test_name_for_reads_name_property(): void
    {
        $notifiable = new class
        {
            public string $name = 'Asim';
        };

        $this->assertSame('Asim', $this->resolver->nameFor($notifiable));
    }

    public function test_name_for_returns_null_when_absent(): void
    {
        $this->assertNull($this->resolver->nameFor(new \stdClass));
    }
}
