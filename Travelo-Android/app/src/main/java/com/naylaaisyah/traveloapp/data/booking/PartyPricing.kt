package com.naylaaisyah.traveloapp.data.booking

/**
 * Local preview of the party price shown on the booking screen.
 *
 * The server is still the source of truth (the final total is computed inside
 * the booking transaction), but the preview must match it:
 * - adults pay the package price;
 * - children pay [childPrice], or the adult price when the package has no
 *   child rate;
 * - infants pay [infantPrice], or nothing when not configured.
 */
object PartyPricing {

    const val MAX_TRAVELLERS = 50

    fun childUnit(adultPrice: Int, childPrice: Int?): Int {
        return childPrice ?: adultPrice
    }

    fun infantUnit(infantPrice: Int?): Int {
        return infantPrice ?: 0
    }

    fun total(
        adultPrice: Int,
        childPrice: Int?,
        infantPrice: Int?,
        adults: Int,
        children: Int,
        infants: Int
    ): Long {
        val safeAdults = adults.coerceAtLeast(0)
        val safeChildren = children.coerceAtLeast(0)
        val safeInfants = infants.coerceAtLeast(0)

        return safeAdults.toLong() * adultPrice.coerceAtLeast(0) +
            safeChildren.toLong() * childUnit(adultPrice, childPrice) +
            safeInfants.toLong() * infantUnit(infantPrice)
    }

    /** True when the split can be submitted for a package of [maxPeople]. */
    fun isValid(adults: Int, children: Int, infants: Int, maxPeople: Int): Boolean {
        if (adults < 1 || children < 0 || infants < 0) return false

        val total = adults + children + infants

        return total in 1..MAX_TRAVELLERS && total <= maxPeople
    }
}
