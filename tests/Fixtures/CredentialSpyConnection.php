<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Models\WbaConnection;

/**
 * A {@see WbaConnection} that counts how many times the `encrypted:array`
 * `credentials` attribute is actually read (decrypted).
 *
 * Lets a test prove the webhook verify/parse path performs ZERO credential
 * decrypts while an actual API call performs exactly one — the observable
 * signal behind the lazy-credential optimization.
 */
class CredentialSpyConnection extends WbaConnection
{
    protected $table = 'wba_connections';

    public int $credentialReads = 0;

    public function getAttribute($key)
    {
        if ($key === 'credentials') {
            $this->credentialReads++;
        }

        return parent::getAttribute($key);
    }
}
