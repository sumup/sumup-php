<?php

/**
 * SumUp OAuth2 Provider
 *
 * A custom OAuth2 provider class specifically for SumUp that extends
 * the League OAuth2 Client with SumUp-specific defaults and endpoints.
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Token\AccessTokenInterface;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class SumUpProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    /**
     * SumUp's OAuth2 authorization endpoint
     */
    const AUTHORIZE_URL = 'https://api.sumup.com/authorize';

    /**
     * SumUp's OAuth2 token endpoint
     */
    const TOKEN_URL = 'https://api.sumup.com/token';

    /**
     * Default scopes for SumUp API
     */
    const DEFAULT_SCOPES = [
        'payments',
        'transactions.history',
        'user.profile_readonly',
        'user.app-settings'
    ];

    /**
     * @var string
     */
    protected $baseUrl = 'https://api.sumup.com';

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $collaborators
     */
    public function __construct(array $options = [], array $collaborators = [])
    {
        // Set default scopes if none provided
        if (!isset($options['scopes'])) {
            $options['scopes'] = self::DEFAULT_SCOPES;
        }

        parent::__construct($options, $collaborators);
    }

    public function getBaseAuthorizationUrl(): string
    {
        return self::AUTHORIZE_URL;
    }

    /** @param array<string, mixed> $params */
    public function getBaseAccessTokenUrl(array $params): string
    {
        return self::TOKEN_URL;
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        // SumUp doesn't have a dedicated user info endpoint in the public API
        // You would typically use the merchants or memberships endpoints
        return $this->baseUrl . '/v0.1/me/memberships';
    }

    /** @return list<string> */
    protected function getDefaultScopes(): array
    {
        return self::DEFAULT_SCOPES;
    }

    /** @param mixed $data */
    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() >= 400) {
            $message = 'OAuth2 error';
            
            if (isset($data['error'])) {
                $message = $data['error'];
                if (isset($data['error_description'])) {
                    $message .= ': ' . $data['error_description'];
                }
            }

            throw new IdentityProviderException(
                $message,
                $response->getStatusCode(),
                $response
            );
        }
    }

    /** @param array<array-key, mixed> $response */
    protected function createResourceOwner(array $response, AccessToken $token): SumUpResourceOwner
    {
        return new SumUpResourceOwner($response);
    }

    protected function getPkceMethod(): string
    {
        return self::PKCE_METHOD_S256;
    }

    /**
     * Get access token with PKCE verifier
     */
    public function getAccessTokenWithPKCE(string $code, string $verifier): AccessTokenInterface
    {
        $this->setPkceCode($verifier);
        return $this->getAccessToken('authorization_code', [
            'code' => $code,
        ]);
    }
}

/**
 * Resource owner class for SumUp users
 */
class SumUpResourceOwner implements \League\OAuth2\Client\Provider\ResourceOwnerInterface
{
    /** @var array<array-key, mixed> */
    protected array $response;

    /** @param array<array-key, mixed> $response */
    public function __construct(array $response = [])
    {
        $this->response = $response;
    }

    public function getId()
    {
        // SumUp doesn't return a user ID in the memberships endpoint
        // This would typically be available in a dedicated user info endpoint
        return $this->response['id'] ?? null;
    }

    /** @return array<array-key, mixed> */
    public function toArray(): array
    {
        return $this->response;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getMemberships(): array
    {
        return $this->response;
    }

    /**
     * Get the default merchant code
     */
    public function getDefaultMerchantCode(): ?string
    {
        if (!empty($this->response)) {
            $firstMembership = reset($this->response);
            return $firstMembership['merchant_code'] ?? null;
        }
        return null;
    }
}
