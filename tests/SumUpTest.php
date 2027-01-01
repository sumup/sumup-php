<?php

namespace SumUp\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use SumUp\Exception\ConfigurationException;
use SumUp\HttpClient\HttpClientInterface;
use SumUp\HttpClient\RequestOptions;
use SumUp\HttpClient\Response;
use SumUp\SumUp;
use SumUp\Tests\Doubles\FakeHttpClient;

class SumUpTest extends TestCase
{
    private $originalApiKey;
    private $originalAccessToken;

    public function testRejectsInvalidLogger(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage(LoggerInterface::class);
        new SumUp(['logger' => 'warning']);
    }

    public function testLogsEachResponseWhenConfigured(): void
    {
        $logs = [];
        $headers = [
            'Deprecation' => ['@1798761600'],
            'Link' => ['</next>; rel="next", </guide>; rel="deprecation"'],
            'link' => ['</v2>; rel="successor-version"'],
        ];
        $response = new Response(200, [], $headers);
        $http = $this->createStub(HttpClientInterface::class);
        $http->method('send')->willReturn(
            new Response(200, [], ['deprecation' => ['invalid']]),
            $response,
            $response,
            new Response(200, [], ['sunset' => ['Thu, 01 Jul 2027 00:00:00 GMT']]),
        );
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(3))->method('warning')->willReturnCallback(
            function ($message, array $context) use (&$logs): void {
                $logs[] = [$message, $context];
                throw new \RuntimeException('logger unavailable');
            }
        );
        $sdk = new SumUp(['api_key' => 'test', 'client' => $http, 'logger' => $logger]);

        $sdk->checkouts()->list();
        $sdk->checkouts()->list();
        $sdk->checkouts()->list();
        self::assertCount(2, $logs);
        self::assertSame($logs[0], $logs[1]);
        self::assertSame('SumUp API deprecation notice', $logs[0][0]);
        self::assertSame('2027-01-01T00:00:00+00:00', $logs[0][1]['deprecated_at']);
        self::assertSame('/v2', $logs[0][1]['successor_version']);
        self::assertSame('/guide', $logs[0][1]['documentation']);
        $sdk->checkouts()->list();
        self::assertSame('2027-07-01T00:00:00+00:00', $logs[2][1]['sunset_at']);
    }

    protected function setUp(): void
    {
        $this->originalApiKey = getenv('SUMUP_API_KEY');
        $this->originalAccessToken = getenv('SUMUP_ACCESS_TOKEN');
        putenv('SUMUP_API_KEY');
        putenv('SUMUP_ACCESS_TOKEN');
    }

    protected function tearDown(): void
    {
        if ($this->originalApiKey !== false && $this->originalApiKey !== null) {
            putenv('SUMUP_API_KEY=' . $this->originalApiKey);
        } else {
            putenv('SUMUP_API_KEY');
        }

        if ($this->originalAccessToken !== false && $this->originalAccessToken !== null) {
            putenv('SUMUP_ACCESS_TOKEN=' . $this->originalAccessToken);
        } else {
            putenv('SUMUP_ACCESS_TOKEN');
        }
    }

    public function testCanCreateWithApiKey()
    {
        $sumup = new SumUp('secret-api-key');

        $token = $sumup->getDefaultAccessToken();
        $this->assertIsString($token);
        $this->assertSame('secret-api-key', $token);
    }

    public function testCanCreateWithAccessToken()
    {
        $sumup = new SumUp([
            'access_token' => 'access-token-value',
        ]);

        $token = $sumup->getDefaultAccessToken();
        $this->assertIsString($token);
        $this->assertSame('access-token-value', $token);
    }

    public function testCanCreateWithoutToken()
    {
        $sumup = new SumUp();

        $this->assertNull($sumup->getDefaultAccessToken());
    }

    public function testCanSetDefaultAccessToken()
    {
        $sumup = new SumUp();
        $sumup->setDefaultAccessToken('new-token');

        $token = $sumup->getDefaultAccessToken();
        $this->assertIsString($token);
        $this->assertSame('new-token', $token);
    }

    public function testRawRequestDoesNotAuthenticateWhenNoAccessTokenIsSet()
    {
        $fakeClient = new FakeHttpClient(new Response(200, ['ok' => true]));
        $sumup = new SumUp(['client' => $fakeClient]);

        $response = $sumup->request('GET', '/ping');

        $requests = $fakeClient->getRequests();
        $this->assertCount(1, $requests);
        $this->assertSame('GET', $requests[0]['method']);
        $this->assertSame('/ping', $requests[0]['url']);
        $this->assertArrayNotHasKey('Authorization', $requests[0]['headers']);
        $this->assertSame(['ok' => true], $response->getBody());
    }

    public function testRawRequestAppliesAuthenticationAndAdditionalHeaders()
    {
        $fakeClient = new FakeHttpClient(new Response(200, ['ok' => true]));
        $sumup = new SumUp([
            'client' => $fakeClient,
            'access_token' => 'default-token',
        ]);

        $sumup->request('POST', '/custom', ['foo' => 'bar'], new RequestOptions(
            headers: [
                'X-Integrator' => 'example',
                'Authorization' => 'Bearer override-token',
            ]
        ));

        $requests = $fakeClient->getRequests();
        $this->assertCount(1, $requests);
        $this->assertSame(['foo' => 'bar'], $requests[0]['body']);
        $this->assertSame('example', $requests[0]['headers']['X-Integrator']);
        $this->assertSame('Bearer override-token', $requests[0]['headers']['Authorization']);
    }

    public function testServiceRequestsApplyAdditionalHeadersOnTopOfSdkHeaders()
    {
        $fakeClient = new FakeHttpClient(new Response(204, null));
        $sumup = new SumUp([
            'client' => $fakeClient,
            'access_token' => 'default-token',
        ]);

        $sumup->customers()->deactivatePaymentInstrument('customer-id', 'token-id', new RequestOptions(
            headers: [
                'X-Integrator' => 'example',
                'Authorization' => 'Bearer override-token',
            ]
        ));

        $requests = $fakeClient->getRequests();
        $this->assertCount(1, $requests);
        $this->assertSame('application/json', $requests[0]['headers']['Content-Type']);
        $this->assertSame('example', $requests[0]['headers']['X-Integrator']);
        $this->assertSame('Bearer override-token', $requests[0]['headers']['Authorization']);
    }

    public function testMethodAccessUsesDefaultToken()
    {
        $sumup = new SumUp('test-key');

        $checkouts = $sumup->checkouts();
        $this->assertInstanceOf(\SumUp\Services\Checkouts::class, $checkouts);
    }

    public function testSalesAndTokensUseTheConfiguredClientAndCurrentToken(): void
    {
        $http = new FakeHttpClient(new Response(200, []));
        $sumup = new SumUp(['client' => $http, 'api_key' => 'original-key']);
        $sumup->setDefaultAccessToken('updated-key');

        $sumup->sales()->get('merchant', 'sale');
        $sumup->tokens()->create('merchant', ['actions' => ['sales.read']]);

        $requests = $http->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('/v1.0/merchants/merchant/sales/sale', $requests[0]['url']);
        $this->assertSame('Bearer updated-key', $requests[0]['headers']['Authorization']);
        $this->assertSame('Bearer updated-key', $requests[1]['headers']['Authorization']);
    }

    public function testMagicPropertyAccessIsNotSupported()
    {
        $this->assertFalse(method_exists(SumUp::class, '__get'));
    }
}
