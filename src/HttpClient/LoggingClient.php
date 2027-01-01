<?php

namespace SumUp\HttpClient;

use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Throwable;

/** @internal */
final class LoggingClient implements HttpClientInterface
{
    public function __construct(private HttpClientInterface $client, private LoggerInterface $logger)
    {
    }

    public function send(string $method, string $url, array $body, array $headers, ?RequestOptions $options = null): Response
    {
        $response = $this->client->send($method, $url, $body, $headers, $options);
        try {
            $this->logDeprecation($response);
        } catch (Throwable) {
            // Diagnostics must not interrupt payments or mask API errors.
        }
        return $response;
    }

    private function logDeprecation(Response $response): void
    {
        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $name = strtolower($name);
            $headers[$name] = array_merge($headers[$name] ?? [], $values);
        }

        $date = $headers['deprecation'][0] ?? '';
        $deprecatedAt = preg_match('/^@-?[0-9]{1,15}$/D', $date) ? new DateTimeImmutable($date) : null;
        $sunset = $headers['sunset'][0] ?? '';
        $sunsetAt = null;
        if (str_ends_with($sunset, ' GMT') && !str_contains($sunset, "\0")) {
            $parsed = DateTimeImmutable::createFromFormat('D, d M Y H:i:s T', $sunset);
            if ($parsed && $parsed->format('D, d M Y H:i:s T') === $sunset) {
                $sunsetAt = $parsed;
            }
        }
        if (!$deprecatedAt && !$sunsetAt) {
            return;
        }

        $links = [];
        foreach ($headers['link'] ?? [] as $link) {
            preg_match_all('/<([^<>\s]+)>\s*;\s*rel="(successor-version|deprecation)"/', $link, $matches, PREG_SET_ORDER);
            foreach ($matches as [, $target, $rel]) {
                $links[$rel] = $target;
            }
        }
        $this->logger->warning('SumUp API deprecation notice', [
            'deprecated_at' => $deprecatedAt?->format(DATE_ATOM),
            'sunset_at' => $sunsetAt?->format(DATE_ATOM),
            'successor_version' => $links['successor-version'] ?? null,
            'documentation' => $links['deprecation'] ?? null,
        ]);
    }
}
