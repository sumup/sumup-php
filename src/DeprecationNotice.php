<?php

namespace SumUp;

use DateTimeImmutable;

/** Dates and links advertised by an API operation. */
final readonly class DeprecationNotice
{
    public function __construct(
        public string $operationId,
        public ?DateTimeImmutable $deprecatedAt,
        public ?DateTimeImmutable $sunsetAt,
        public ?string $successorVersion,
        public ?string $documentation,
    ) {
    }

    public function __toString(): string
    {
        $parts = ["SumUp API deprecation: $this->operationId"];
        if ($this->deprecatedAt) {
            $parts[] = 'deprecation=' . $this->deprecatedAt->format(DATE_ATOM);
        }
        if ($this->sunsetAt) {
            $parts[] = 'sunset=' . $this->sunsetAt->format(DATE_ATOM);
        }
        if ($this->successorVersion) {
            $parts[] = 'successor=' . $this->successorVersion;
        }
        if ($this->documentation) {
            $parts[] = 'documentation=' . $this->documentation;
        }
        return implode(' ', $parts);
    }
}
