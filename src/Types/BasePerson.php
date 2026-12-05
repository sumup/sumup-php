<?php

declare(strict_types=1);

namespace SumUp\Types;

/**
 * Base schema for a Person associated with a Merchant. This can be a legal representative, business owner (ultimate beneficial owner), or an officer. A legal representative is the Person who registered the Merchant with SumUp. They should always have a `user_id`.
 *
 */
class BasePerson
{
    /**
     * The unique identifier for the Person. This is a [typeid](https://github.com/sumup/typeid).
     *
     * @var string
     */
    public string $id;

    /**
     * A corresponding identity user ID for the Person, if they have a user account.
     *
     * @var string|null
     */
    public ?string $userId = null;

    /**
     * The date of birth of the individual as an ISO 8601 calendar date. Reduced precision is accepted: YYYY-MM-DD, YYYY-MM, or YYYY.
     *
     * @var string|null
     */
    public ?string $birthdate = null;

    /**
     * The first name(s) of the individual.
     *
     * @var string|null
     */
    public ?string $givenName = null;

    /**
     * The last name(s) of the individual.
     *
     * @var string|null
     */
    public ?string $familyName = null;

    /**
     * The (mobile) phone number of the individual (used for verification) in [E.164](https://en.wikipedia.org/wiki/E.164) format.
     *
     * @var string|null
     */
    public ?string $phoneNumber = null;

    /**
     * A list of roles the Person has in the Merchant or towards SumUp. A Merchant must have at least one Person with the relationship `representative`.
     *
     * @var string[]|null
     */
    public ?array $relationships = null;

    /**
     *
     * @var Ownership|null
     */
    public ?Ownership $ownership = null;

    /**
     * An address somewhere in the world. The address fields used depend on the country conventions. For example, in Great Britain, `city` is `post_town`. In the United States, the top-level administrative unit used in addresses is `state`, whereas in Chile it's `region`.
     * Whether an address is valid or not depends on whether the locally required fields are present. Fields not supported in a country will be ignored.
     * The street can be given either as free-form `street_address` lines or as structured `street_name`, `building_number` and `additional_address_lines`. If both are given, they must agree. At most two street lines are supported in total. Addresses written with structured street fields are returned with both the structured fields and the composed `street_address`. Addresses written with only `street_address` are returned without structured fields.
     * Locations don't support the structured street fields yet and reject them.
     *
     * @var MerchantsAddress|null
     */
    public ?MerchantsAddress $address = null;

    /**
     * A list of country-specific personal identifiers.
     *
     * @var MerchantsPersonalIdentifiersItem[]|null
     */
    public ?array $identifiers = null;

    /**
     * The Alpha-2 ISO code of the country where the Person is a citizen.
     *
     * @var string|null
     */
    public ?string $citizenship = null;

    /**
     * The Person's nationality. May be an [ISO3166-1 alpha-2](https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2) country code, but legacy data may not conform to this standard.
     *
     * @var string|null
     */
    public ?string $nationality = null;

    /**
     * An [ISO3166-1 alpha-2](https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2) country code representing the country where the Person resides.
     *
     * @var string|null
     */
    public ?string $countryOfResidence = null;

    /**
     * Object metadata of a Company or a Person, readable by all clients.
     * Updating Attributes only adds or replaces the keys included in the request. Keys that are not included are left unchanged.
     * The public Merchants API doesn't return the `business_explanation` Company attribute.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes = null;

    /**
     * The version of the resource. The version reflects a specific change submitted to the API via one of the `PATCH` endpoints.
     *
     * @var string|null
     */
    public ?string $version = null;

    /**
     * Reflects the status of changes submitted through the `PATCH` endpoints for the Merchant or Persons. If some changes have not been applied yet, the status will be `pending`. If all changes have been applied, the status `done`.
     * The status is only returned after write operations or on read endpoints when the `version` query parameter is provided.
     *
     * @var string|null
     */
    public ?string $changeStatus = null;

}
