<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * A Merchant's _public_ profile intended to be used for their customers. The information has no regulatory relevance and is voluntarily provided by Users for their Merchant.
 *
 */
class BusinessProfile
{
    /**
     * The customer-facing business name.
     *
     * @var string|null
     */
    public ?string $name = null;

    /**
     * The descriptor is the text that your customer sees on their bank account statement.
     * The more recognisable your descriptor is, the less risk you have of receiving disputes (e.g. chargebacks).
     *
     * @var string|null
     */
    public ?string $dynamicDescriptor = null;

    /**
     * The business's publicly available website.
     *
     * @var string|null
     */
    public ?string $website = null;

    /**
     * A publicly available email address.
     *
     * @var string|null
     */
    public ?string $email = null;

    /**
     * A public phone number that customers can call.
     *
     * @var string|null
     */
    public ?string $phoneNumber = null;

    /**
     * An address somewhere in the world. The address fields used depend on the country conventions. For example, in Great Britain, `city` is `post_town`. In the United States, the top-level administrative unit used in addresses is `state`, whereas in Chile it's `region`.
     * Whether an address is valid or not depends on whether the locally required fields are present. Fields not supported in a country will be ignored.
     * The street can be given either as free-form `street_address` lines or as structured `street_name`, `building_number` and `additional_address_lines`. If both are given, they must agree. At most two street lines are supported in total. Addresses written with structured street fields are returned with both the structured fields and the composed `street_address`. Addresses written with only `street_address` are returned without structured fields.
     * Locations don't support the structured street fields yet and reject them.
     *
     * @var Address|null
     */
    public ?Address $address = null;

    /**
     * Settings used to apply the Merchant's branding to email receipts, invoices, checkouts, and other products.
     *
     * @var Branding|null
     */
    public ?Branding $branding = null;

}
