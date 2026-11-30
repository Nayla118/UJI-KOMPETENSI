package com.naylaaisyah.traveloapp.ui.screens.profile

/**
 * The confirmation rule for deleting an account: the traveller has to type
 * their own email. Kept apart from the composable so it can be unit tested
 * without a UI, and so the dialog and any future screen share one rule.
 */
object AccountDeletionConfirmation {

    /**
     * True when [typed] matches [email], ignoring surrounding spaces and case
     * (addresses are not case sensitive in practice, and mobile keyboards love
     * to capitalise the first letter).
     */
    fun matches(email: String, typed: String): Boolean {
        val expected = email.trim()
        val entered = typed.trim()

        if (expected.isEmpty() || entered.isEmpty()) return false

        return entered.equals(expected, ignoreCase = true)
    }
}
