<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Who initiates the payment. Use `customer` when the customer is present and starts the payment, for example by paying with a saved card at checkout. The payment then goes through 3D Secure and can return a `next_step` challenge. Use `merchant` when you charge the saved card without the customer taking part, for example for a subscription.
 */
enum CredentialsOnFileInitiator: string
{
    case CUSTOMER = 'customer';
    case MERCHANT = 'merchant';
}
