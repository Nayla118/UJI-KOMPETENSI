package com.naylaaisyah.traveloapp.data.booking

import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * The booking screen previews the party price locally; it must agree with the
 * server rules: children fall back to the adult price when no child rate is
 * set, infants are free unless a rate is configured.
 */
class PartyPricingTest {

    @Test
    fun `adults children and infants each use their own rate`() {
        val total = PartyPricing.total(
            adultPrice = 500_000,
            childPrice = 300_000,
            infantPrice = 0,
            adults = 2,
            children = 1,
            infants = 1
        )

        assertEquals(1_300_000L, total)
    }

    @Test
    fun `children pay the adult price when no child rate is configured`() {
        assertEquals(500_000, PartyPricing.childUnit(500_000, null))
        assertEquals(
            1_000_000L,
            PartyPricing.total(500_000, null, null, adults = 1, children = 1, infants = 0)
        )
    }

    @Test
    fun `infants are free unless a rate is configured`() {
        assertEquals(0, PartyPricing.infantUnit(null))
        assertEquals(50_000, PartyPricing.infantUnit(50_000))
        assertEquals(
            550_000L,
            PartyPricing.total(500_000, null, 50_000, adults = 1, children = 0, infants = 1)
        )
    }

    @Test
    fun `negative counts never produce a negative total`() {
        assertEquals(
            0L,
            PartyPricing.total(500_000, null, null, adults = -1, children = -1, infants = -1)
        )
    }

    @Test
    fun `a split is valid when it has an adult and fits the package capacity`() {
        assertTrue(PartyPricing.isValid(adults = 1, children = 0, infants = 0, maxPeople = 1))
        assertTrue(PartyPricing.isValid(adults = 2, children = 1, infants = 1, maxPeople = 10))
    }

    @Test
    fun `a split without an adult or over capacity is invalid`() {
        assertFalse(PartyPricing.isValid(adults = 0, children = 1, infants = 0, maxPeople = 10))
        assertFalse(PartyPricing.isValid(adults = 3, children = 0, infants = 0, maxPeople = 2))
        assertFalse(PartyPricing.isValid(adults = 1, children = 0, infants = 0, maxPeople = 0))
    }
}
