<?php

namespace SumUp\HttpClient;

use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Throwable;

/** @internal */
final class Deprecations
{
    public static function log(?LoggerInterface $logger, string $operationId, Response $response): void
    {
        if ($logger === null) {
            return;
        }

        $headers = array_change_key_case($response->getHeaders());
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
        try {
            $logger->warning('sumup.api.deprecation', [
                'operation_id' => $operationId,
                'deprecated_at' => $deprecatedAt?->format(DATE_ATOM),
                'sunset_at' => $sunsetAt?->format(DATE_ATOM),
                'successor_version' => $links['successor-version'] ?? null,
                'documentation' => $links['deprecation'] ?? null,
            ]);
        } catch (Throwable) {
            // Diagnostics must not interrupt payments or mask API errors.
        }
    }
}
