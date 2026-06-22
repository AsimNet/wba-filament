<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;
use Illuminate\Notifications\Notifiable;

/**
 * Lightweight notifiable for channel tests. Carries a phone and name so the
 * default {@see DefaultContactResolver} can read
 * them, and pulls in the {@see Notifiable} trait so `notify()` works.
 */
class FakeNotifiable
{
    use Notifiable;

    public ?int $id = 1;

    public function __construct(
        public ?string $phone = '966500000000',
        public ?string $name = 'Tester',
    ) {}

    public function getKey(): ?int
    {
        return $this->id;
    }
}
