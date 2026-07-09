<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Contracts\CredentialsResolverContract;

class FakeCredentialsResolver implements CredentialsResolverContract
{
    public function resolve(): array
    {
        return [
            'business_account_id' => 'resolver-waba-id',
            'phone_number_id' => 'resolver-phone-id',
            'access_token' => 'resolver-access-token',
        ];
    }
}
