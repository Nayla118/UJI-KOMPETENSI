package com.naylaaisyah.traveloapp.data.booking

import java.time.LocalDate
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

/**
 * The date-change window mirrored from the backend. These tests pin the rules
 * the dialog uses, so a refusal is explained before the request is sent.
 */
class RescheduleRulesTest {

    private val today: LocalDate = LocalDate.of(2026, 11, 10)

    @Test
    fun `a date inside the window is accepted`() {
        assertNull(
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "2026-12-01",
                today = today
            )
        )
    }

    @Test
    fun `the current date is refused`() {
        assertEquals(
            RescheduleRules.Issue.SAME_DATE,
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "2026-11-20",
                today = today
            )
        )
    }

    @Test
    fun `a date before the notice window is refused`() {
        assertEquals(
            RescheduleRules.Issue.TOO_SOON,
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "2026-11-11",
                today = today
            )
        )
    }

    @Test
    fun `the first allowed day is accepted`() {
        assertNull(
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "2026-11-12",
                today = today
            )
        )
    }

    @Test
    fun `a date beyond the booking window is refused`() {
        assertEquals(
            RescheduleRules.Issue.TOO_FAR,
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "2028-01-01",
                today = today
            )
        )
    }

    @Test
    fun `malformed dates are refused`() {
        assertEquals(
            RescheduleRules.Issue.INVALID_DATE,
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = "01-12-2026",
                today = today
            )
        )

        assertEquals(
            RescheduleRules.Issue.INVALID_DATE,
            RescheduleRules.validate(
                currentDate = "2026-11-20",
                requestedDate = null,
                today = today
            )
        )
    }

    @Test
    fun `date picker bounds follow the configured window`() {
        assertEquals(LocalDate.of(2026, 11, 12), RescheduleRules.earliestDate(today))
        assertEquals(LocalDate.of(2027, 11, 10), RescheduleRules.latestDate(today))
    }

    @Test
    fun `messages explain each refusal`() {
        assertEquals(
            "A date change must be made at least 2 days before the new visit date.",
            RescheduleRules.message(RescheduleRules.Issue.TOO_SOON)
        )
        assertEquals(
            "Pick a different date from your current visit date.",
            RescheduleRules.message(RescheduleRules.Issue.SAME_DATE)
        )
    }
}
