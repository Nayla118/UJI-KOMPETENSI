package com.naylaaisyah.traveloapp.data.booking

import java.time.LocalDate
import java.time.format.DateTimeParseException

/**
 * Client-side window for a date change.
 *
 * This is a convenience gate only: the backend re-checks the same window plus
 * the seats left on the new date before accepting the request, and again when
 * an admin approves it. Keeping the numbers here means the app can explain a
 * refusal before a round trip, and the date picker opens on a valid day.
 */
object RescheduleRules {

    /** Matches config/travelo.php `reschedule.min_days_before` on the server. */
    const val MIN_DAYS_BEFORE = 2

    /** Matches config/travelo.php `reschedule.max_days_ahead` on the server. */
    const val MAX_DAYS_AHEAD = 365

    enum class Issue {
        INVALID_DATE,
        SAME_DATE,
        TOO_SOON,
        TOO_FAR
    }

    fun parse(date: String?): LocalDate? {
        val value = date?.trim().orEmpty()
        if (value.isEmpty()) return null

        return try {
            LocalDate.parse(value)
        } catch (e: DateTimeParseException) {
            null
        }
    }

    fun format(date: LocalDate): String = date.toString()

    fun earliestDate(
        today: LocalDate,
        minDaysBefore: Int = MIN_DAYS_BEFORE
    ): LocalDate = today.plusDays(minDaysBefore.coerceAtLeast(0).toLong())

    fun latestDate(
        today: LocalDate,
        maxDaysAhead: Int = MAX_DAYS_AHEAD
    ): LocalDate = today.plusDays(maxDaysAhead.coerceAtLeast(1).toLong())

    /**
     * Null means the request may be sent. The visit date itself is not
     * checked here because a past visit is caught earlier by the eligibility
     * rule on the booking card.
     */
    fun validate(
        currentDate: String?,
        requestedDate: String?,
        today: LocalDate,
        minDaysBefore: Int = MIN_DAYS_BEFORE,
        maxDaysAhead: Int = MAX_DAYS_AHEAD
    ): Issue? {
        val requested = parse(requestedDate) ?: return Issue.INVALID_DATE
        val current = parse(currentDate)

        if (current != null && current == requested) return Issue.SAME_DATE
        if (requested.isBefore(earliestDate(today, minDaysBefore))) return Issue.TOO_SOON
        if (requested.isAfter(latestDate(today, maxDaysAhead))) return Issue.TOO_FAR

        return null
    }

    fun message(issue: Issue, minDaysBefore: Int = MIN_DAYS_BEFORE): String {
        return when (issue) {
            Issue.INVALID_DATE -> "Choose a valid visit date."
            Issue.SAME_DATE -> "Pick a different date from your current visit date."
            Issue.TOO_SOON -> {
                val days = if (minDaysBefore == 1) "1 day" else "$minDaysBefore days"
                "A date change must be made at least $days before the new visit date."
            }
            Issue.TOO_FAR -> "The new date is too far ahead. Choose a closer date."
        }
    }
}
