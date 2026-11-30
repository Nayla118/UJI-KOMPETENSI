package com.naylaaisyah.traveloapp.ui.screens.profile

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class AccountDeletionConfirmationTest {

    @Test
    fun `exact email matches`() {
        assertTrue(AccountDeletionConfirmation.matches("budi@example.com", "budi@example.com"))
    }

    @Test
    fun `surrounding spaces and capital letters are forgiven`() {
        assertTrue(AccountDeletionConfirmation.matches("Budi@Example.com", "  budi@example.COM "))
    }

    @Test
    fun `a different address never matches`() {
        assertFalse(AccountDeletionConfirmation.matches("budi@example.com", "budi@example.co"))
        assertFalse(AccountDeletionConfirmation.matches("budi@example.com", "orang.lain@example.com"))
    }

    @Test
    fun `empty input is never a confirmation`() {
        assertFalse(AccountDeletionConfirmation.matches("budi@example.com", ""))
        assertFalse(AccountDeletionConfirmation.matches("", ""))
        assertFalse(AccountDeletionConfirmation.matches("", "budi@example.com"))
    }
}
