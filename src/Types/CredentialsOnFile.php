<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Describes how a saved card is charged. Use it together with `token` and `customer_id`. If omitted, the payment is processed as merchant-initiated with `unscheduled` usage.
 */
class CredentialsOnFile
{
    /**
     * Who initiates the payment. Use `customer` when the customer is present and starts the payment, for example by paying with a saved card at checkout. The payment then goes through 3D Secure and can return a `next_step` challenge. Use `merchant` when you charge the saved card without the customer taking part, for example for a subscription.
     *
     * @var CredentialsOnFileInitiator
     */
    public CredentialsOnFileInitiator $initiator;

    /**
     * Type of the stored-card payment. Use `recurring` for payments in a series on a fixed schedule, and `unscheduled` for payments at irregular times. Defaults to `unscheduled`.
     *
     * @var CredentialsOnFileUsage|null
     */
    public ?CredentialsOnFileUsage $usage = null;

}
