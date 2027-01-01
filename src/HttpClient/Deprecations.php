<?php

namespace SumUp\HttpClient;

use Closure;
use DateTimeImmutable;
use SumUp\DeprecationNotice;
use Throwable;

/** @internal */
final class Deprecations
{
    /** @var array<string, DeprecationNotice> */
    private array $last = [];

    /** @var (Closure(DeprecationNotice): void)|null */
    private ?Closure $handler;

    /** @param (callable(DeprecationNotice): void)|false|null $handler */
    public function __construct(callable|false|null $handler = null)
    {
        $handler ??= static function (DeprecationNotice $notice): void {
            error_log((string) $notice);
        };
        $this->handler = $handler === false ? null : Closure::fromCallable($handler);
    }

    public function report(string $operationId, Response $response): void
    {
        if ($this->handler === null) {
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
        $notice = new DeprecationNotice($operationId, $deprecatedAt, $sunsetAt, $links['successor-version'] ?? null, $links['deprecation'] ?? null);
        if (($this->last[$operationId] ?? null) == $notice) {
            return;
        }
        $this->last[$operationId] = $notice;
        try {
            ($this->handler)($notice);
        } catch (Throwable) {
            // Diagnostics must not interrupt payments or mask API errors.
        }
    }
}
