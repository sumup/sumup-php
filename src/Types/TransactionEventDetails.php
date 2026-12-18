<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Detailed information about a transaction event.
 */
class TransactionEventDetails
{
    /**
     * Numeric identifier of a transaction event. Use it as `tx_event_id` when requesting receipt details for a specific event. This is separate from the transaction ID and the transaction history pagination references.
     *
     * @var int|null
     */
    public ?int $id = null;

    /**
     * Financial event associated with a transaction.
     * - `PAYOUT`: Funds from the transaction being prepared for or included in a merchant payout. Check the event status to determine whether they have been paid out.
     * - `REFUND`: Money returned to the payer.
     * - `CHARGE_BACK`: A reversal of the payment following a chargeback.
     * - `PAYOUT_DEDUCTION`: An amount deducted from a merchant payout, for example to cover a refund or chargeback.
     *
     * @var TransactionEventDetailsEventType|null
     */
    public ?TransactionEventDetailsEventType $eventType = null;

    /**
     * Status of a detailed transaction event in `transaction_events`.
     * For example, a payout can have status `PAYOUT_CREATED` here while its status in `events` is `SCHEDULED`.
     *
     * @var TransactionEventDetailsStatus|null
     */
    public ?TransactionEventDetailsStatus $status = null;

    /**
     * Amount of the event in major units of the associated transaction's currency.
     *
     * @var float|null
     */
    public ?float $amount = null;

    /**
     * Date when the transaction event is due to occur.
     *
     * @var string|null
     */
    public ?string $dueDate = null;

    /**
     * Date when the transaction event occurred.
     *
     * @var string|null
     */
    public ?string $date = null;

    /**
     * Consecutive number of the installment that is paid. Applicable only to payout events, i.e. `event_type = PAYOUT`.
     *
     * @var int|null
     */
    public ?int $installmentNumber = null;

    /**
     * Date and time of the transaction event.
     *
     * @var string|null
     */
    public ?string $timestamp = null;

}
