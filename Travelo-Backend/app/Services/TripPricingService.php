<?php

namespace App\Services;

use App\Models\TourPackage;
use InvalidArgumentException;

/**
 * Party pricing: adults, children and infants.
 *
 * Rules (deliberately simple and predictable):
 * - adult pays `price`;
 * - child pays `child_price`, or the adult price when the package has no
 *   child rate configured;
 * - infant pays `infant_price`, or nothing when not configured.
 *
 * `people_count` remains the total number of travellers because it is what
 * consumes the date quota and what visitors are validated against. The split
 * only decides money, so a booking created before this feature (adult_count
 * backfilled to people_count) prices exactly as before.
 */
class TripPricingService
{
    public const MAX_TRAVELLERS = 50;

    /**
     * @return array{adult: float, child: float, infant: float}
     */
    public function unitPrices(TourPackage $package): array
    {
        $adult = round((float) $package->price, 2);

        return [
            'adult' => $adult,
            'child' => $package->child_price !== null
                ? round((float) $package->child_price, 2)
                : $adult,
            'infant' => $package->infant_price !== null
                ? round((float) $package->infant_price, 2)
                : 0.0,
        ];
    }

    public function subtotal(TourPackage $package, int $adults, int $children, int $infants): float
    {
        [$adults, $children, $infants] = $this->normalise($adults, $children, $infants);
        $prices = $this->unitPrices($package);

        return round(
            $adults * $prices['adult'] + $children * $prices['child'] + $infants * $prices['infant'],
            2
        );
    }

    /**
     * Per-category amounts (count, unit price, amount) for invoices.
     *
     * @return array<int, array{type: string, label: string, count: int, unit_price: float, amount: float}>
     */
    public function breakdown(TourPackage $package, int $adults, int $children, int $infants): array
    {
        [$adults, $children, $infants] = $this->normalise($adults, $children, $infants);
        $prices = $this->unitPrices($package);

        $rows = [];

        foreach ([
            ['adult', 'Dewasa', $adults, $prices['adult']],
            ['child', 'Anak', $children, $prices['child']],
            ['infant', 'Bayi', $infants, $prices['infant']],
        ] as [$type, $label, $count, $unit]) {
            if ($count < 1) {
                continue;
            }

            $rows[] = [
                'type' => $type,
                'label' => $label,
                'count' => $count,
                'unit_price' => $unit,
                'amount' => round($count * $unit, 2),
            ];
        }

        return $rows;
    }

    /**
     * Normalise a requested split. When the client sends no split at all the
     * whole party is treated as adults, which keeps older app versions and
     * legacy tests working unchanged.
     *
     * @param  array{adult_count?: int|string|null, child_count?: int|string|null, infant_count?: int|string|null}  $input
     * @return array{0: int, 1: int, 2: int}
     */
    public function countsFromInput(array $input, int $peopleCount): array
    {
        $hasSplit = array_key_exists('adult_count', $input)
            || array_key_exists('child_count', $input)
            || array_key_exists('infant_count', $input);

        // Empty strings and nulls (what a cleared form sends) mean "no split".
        $provided = array_filter(
            [
                'adult_count' => $input['adult_count'] ?? null,
                'child_count' => $input['child_count'] ?? null,
                'infant_count' => $input['infant_count'] ?? null,
            ],
            fn ($value) => $value !== null && $value !== ''
        );

        if (! $hasSplit || $provided === []) {
            return [max(1, $peopleCount), 0, 0];
        }

        $adults = (int) ($input['adult_count'] ?? 0);
        $children = (int) ($input['child_count'] ?? 0);
        $infants = (int) ($input['infant_count'] ?? 0);

        return $this->normalise($adults, $children, $infants);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public function normalise(int $adults, int $children, int $infants): array
    {
        $adults = max(0, $adults);
        $children = max(0, $children);
        $infants = max(0, $infants);

        if ($adults + $children + $infants === 0) {
            throw new InvalidArgumentException('A booking needs at least one traveller.');
        }

        return [$adults, $children, $infants];
    }

    /**
     * Validation messages for the requested split. Returns an empty array when
     * the split is consistent with people_count.
     *
     * @return array<string, array<int, string>>
     */
    public function validateSplit(int $peopleCount, int $adults, int $children, int $infants): array
    {
        $errors = [];

        if ($adults < 1) {
            $errors['adult_count'] = ['At least one adult is required.'];
        }

        if ($adults + $children + $infants !== $peopleCount) {
            $errors['people_count'] = [
                'The traveller split must add up to '.$peopleCount.' people.',
            ];
        }

        if ($peopleCount > self::MAX_TRAVELLERS) {
            $errors['people_count'] = [
                'A booking cannot exceed '.self::MAX_TRAVELLERS.' travellers.',
            ];
        }

        return $errors;
    }
}
