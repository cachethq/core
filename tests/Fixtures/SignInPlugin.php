<?php

declare(strict_types=1);

namespace Cachet\Tests\Fixtures;

use Cachet\Plugin\Auth\CredentialsHandler;
use Cachet\Plugin\Auth\IdentityLink;
use Cachet\Plugin\Auth\IdentityLinkResolver;
use Cachet\Plugin\Auth\Interaction;
use Cachet\Plugin\Auth\Method;
use Cachet\Plugin\Auth\RedirectHandler;
use Cachet\Plugin\Auth\VerifiedIdentity;
use Cachet\Plugin\AuthenticationPlugin;
use SensitiveParameter;

final class SignInPlugin implements AuthenticationPlugin, CredentialsHandler, IdentityLinkResolver, RedirectHandler
{
    public ?IdentityLink $link = null;

    public bool $available = true;

    public function id(): string
    {
        return 'staff';
    }

    public function methods(): array
    {
        return $this->available ? [
            new Method('directory', 'Staff <directory>', Interaction::Credentials, self::class),
            new Method('office', 'Office', Interaction::Redirect, self::class, 'GET'),
            new Method('partners', 'Partners', Interaction::Redirect, self::class, 'POST'),
        ] : [];
    }

    public function links(): IdentityLinkResolver
    {
        return $this;
    }

    public function authenticate(string $connection, string $username, #[SensitiveParameter] string $password): ?VerifiedIdentity
    {
        return $password === 'valid' ? new VerifiedIdentity($connection, 'staff', $username) : null;
    }

    public function start(string $connection, string $callbackUrl): string
    {
        return 'https://provider.example/?return='.urlencode($callbackUrl);
    }

    public function callback(string $connection, #[SensitiveParameter] array $parameters): ?VerifiedIdentity
    {
        return new VerifiedIdentity($parameters['connection'] ?? $connection, 'staff', $parameters['code'] ?? 'unknown');
    }

    public function resolve(VerifiedIdentity $identity): ?IdentityLink
    {
        return $identity->subject === 'linked' ? $this->link : null;
    }

    public function find(string $connection, string $linkId): ?IdentityLink
    {
        return $this->link;
    }
}
