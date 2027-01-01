<?php

declare(strict_types=1);

namespace SumUp\Sales;

namespace SumUp\Services;

use Psr\Log\LoggerInterface;
use SumUp\HttpClient\Deprecations;
use SumUp\HttpClient\HttpClientInterface;
use SumUp\HttpClient\RequestHeaders;
use SumUp\HttpClient\RequestOptions;
use SumUp\RequestEncoder;
use SumUp\ResponseDecoder;

/**
 * Query parameters for SalesListParams.
 *
 * @package SumUp\Services
 */
class SalesListParams
{
    /**
     * Opaque token from the previous list response. Omit it on the first request. To load
     * the next page, pass the returned token unchanged. Not interchangeable with tokens
     * from `POST /sales/search`.
     *
     * @var string|null
     */
    public ?string $paginationToken = null;

    /**
     * Maximum number of results per page.
     *
     * @var int|null
     */
    public ?int $paginationLimit = null;

}

/**
 * Class Sales
 *
 * Read a merchant's fully-paid, closed sales, including item lines, taxes, discounts, and payments.
 *
 * List sales to retrieve full `Sale` objects, or search by date, payment status, and sales channel
 * to retrieve summaries. Use a summary's `id` to get the full sale.
 *
 * For integration patterns, authentication, sync, and how the Sales API relates to other SumUp APIs, see the
 * [Sales API integrator guide](https://developer.sumup.com/tools/sales-api-guide/).
 *
 * Amounts are expressed in minor units according to each sale's `currency.scale`.
 *
 * Current limitation: In most countries, sales created via the Invoices product are only included when
 * the transaction happened through SumUp payments. This means invoices paid via cash or bank transfer
 * won’t be listed. Sales made in the UK are an exception to this limitation; all sales will be shown there.
 *
 * @package SumUp\Services
 */
class Sales implements SumUpService
{
    /**
     * The client for the http communication.
     *
     * @var HttpClientInterface
     */
    protected HttpClientInterface $client;

    /**
     * The access token needed for authentication for the services.
     *
     * @var string
     */
    protected string $accessToken;

    /**
     * Sales constructor.
     *
     * @param HttpClientInterface $client
     * @param string $accessToken
     */
    public function __construct(HttpClientInterface $client, string $accessToken, private ?LoggerInterface $logger = null)
    {
        $this->client = $client;
        $this->accessToken = $accessToken;
    }

    /**
     * Get a sale
     *
     * @param string $merchantCode The merchant code.
     * @param string $saleId The sale ID.
     * @param RequestOptions|null $requestOptions Optional typed request options
     *
     * @return \SumUp\Types\Sale
     * @throws \SumUp\Exception\ApiException
     * @throws \SumUp\Exception\UnexpectedApiException
     * @throws \SumUp\Exception\ConnectionException
     * @throws \SumUp\Exception\SDKException
     */
    public function get(string $merchantCode, string $saleId, ?RequestOptions $requestOptions = null): \SumUp\Types\Sale
    {
        $path = sprintf('/v1.0/merchants/%s/sales/%s', rawurlencode((string) $merchantCode), rawurlencode((string) $saleId));
        $payload = [];
        $headers = RequestHeaders::build($this->accessToken, $requestOptions);

        $response = $this->client->send('GET', $path, $payload, $headers, $requestOptions);

        Deprecations::log($this->logger, 'GetSaleV10', $response);
        return ResponseDecoder::decodeOrThrow($response, \SumUp\Types\Sale::class, [
            '401' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '403' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '404' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '412' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
        ], 'GET', $path);
    }

    /**
     * List sales
     *
     * @param string $merchantCode The merchant code.
     * @param SalesListParams|null $queryParams Optional query string parameters
     * @param RequestOptions|null $requestOptions Optional typed request options
     *
     * @return \SumUp\Types\SalePage
     * @throws \SumUp\Exception\ApiException
     * @throws \SumUp\Exception\UnexpectedApiException
     * @throws \SumUp\Exception\ConnectionException
     * @throws \SumUp\Exception\SDKException
     */
    public function list(string $merchantCode, ?SalesListParams $queryParams = null, ?RequestOptions $requestOptions = null): \SumUp\Types\SalePage
    {
        $path = sprintf('/v1.0/merchants/%s/sales', rawurlencode((string) $merchantCode));
        if ($queryParams !== null) {
            $queryParamsData = [];
            if (isset($queryParams->paginationToken)) {
                $queryParamsData['pagination_token'] = $queryParams->paginationToken;
            }
            if (isset($queryParams->paginationLimit)) {
                $queryParamsData['pagination_limit'] = $queryParams->paginationLimit;
            }
            if (!empty($queryParamsData)) {
                $queryString = http_build_query($queryParamsData);
                if (!empty($queryString)) {
                    $path .= '?' . $queryString;
                }
            }
        }
        $payload = [];
        $headers = RequestHeaders::build($this->accessToken, $requestOptions);

        $response = $this->client->send('GET', $path, $payload, $headers, $requestOptions);

        Deprecations::log($this->logger, 'ListSalesV10', $response);
        return ResponseDecoder::decodeOrThrow($response, \SumUp\Types\SalePage::class, [
            '400' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '401' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '403' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '412' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
        ], 'GET', $path);
    }

    /**
     * Search sales
     *
     * @param string $merchantCode The merchant code.
     * @param \SumUp\Types\SaleSearchRequest|array<string, mixed> $body Required request payload
     * @param RequestOptions|null $requestOptions Optional typed request options
     *
     * @return \SumUp\Types\SaleSearchResponse
     * @throws \SumUp\Exception\ApiException
     * @throws \SumUp\Exception\UnexpectedApiException
     * @throws \SumUp\Exception\ConnectionException
     * @throws \SumUp\Exception\SDKException
     */
    public function search(string $merchantCode, \SumUp\Types\SaleSearchRequest|array $body, ?RequestOptions $requestOptions = null): \SumUp\Types\SaleSearchResponse
    {
        $path = sprintf('/v1.0/merchants/%s/sales/search', rawurlencode((string) $merchantCode));
        $payload = [];
        $requestBody = $body;
        if (is_array($requestBody)) {
            $requestBody = \SumUp\Types\SaleSearchRequest::fromArray($requestBody);
        }
        $payload = RequestEncoder::encode($requestBody);
        $headers = RequestHeaders::build($this->accessToken, $requestOptions);

        $response = $this->client->send('POST', $path, $payload, $headers, $requestOptions);

        Deprecations::log($this->logger, 'SearchSalesV10', $response);
        return ResponseDecoder::decodeOrThrow($response, \SumUp\Types\SaleSearchResponse::class, [
            '400' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '401' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '403' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
            '412' => ['type' => 'class', 'class' => \SumUp\Types\Problem::class],
        ], 'POST', $path);
    }
}
