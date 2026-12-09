<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Type of the stored-card payment. Use `recurring` for payments in a series on a fixed schedule, and `unscheduled` for payments at irregular times. Defaults to `unscheduled`.
 */
enum CredentialsOnFileUsage: string
{
    case RECURRING = 'recurring';
    case UNSCHEDULED = 'unscheduled';
}
