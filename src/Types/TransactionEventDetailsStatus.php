<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Status of a detailed transaction event in `transaction_events`.
 * For example, a payout can have status `PAYOUT_CREATED` here while its status in `events` is `SCHEDULED`.
 */
enum TransactionEventDetailsStatus: string
{
    case AUTH = 'AUTH';
    case CHARGEBACK_COLLECTED = 'CHARGEBACK_COLLECTED';
    case CHARGEBACK_REVERSAL = 'CHARGEBACK_REVERSAL';
    case CHARGE_BACK = 'CHARGE_BACK';
    case MISMATCHED = 'MISMATCHED';
    case NON_COLLECTION = 'NON_COLLECTION';
    case PAID_OUT = 'PAID_OUT';
    case PAYOUT_CALCULATED = 'PAYOUT_CALCULATED';
    case PAYOUT_CREATED = 'PAYOUT_CREATED';
    case PAYOUT_FAILED = 'PAYOUT_FAILED';
    case PENDING = 'PENDING';
    case RECONCILED = 'RECONCILED';
    case REFUNDED = 'REFUNDED';
    case REFUND_PENDING = 'REFUND_PENDING';
    case REPORTED_FRAUD = 'REPORTED_FRAUD';
    case RETRIEVAL_REQUEST = 'RETRIEVAL_REQUEST';
    case SETTLED = 'SETTLED';
    case SETTLED_FOR_DECLINED = 'SETTLED_FOR_DECLINED';
    case WITHHELD = 'WITHHELD';
}
