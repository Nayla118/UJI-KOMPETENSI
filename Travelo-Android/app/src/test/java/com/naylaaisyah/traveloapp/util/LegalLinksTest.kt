package com.naylaaisyah.traveloapp.util

import com.naylaaisyah.traveloapp.BuildConfig
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * The legal links must always point at the configured backend host, with no
 * duplicated slash and an optional language switch.
 */
class LegalLinksTest {

    @Test
    fun `terms and privacy point at their own paths`() {
        assertTrue(LegalLinks.terms().endsWith("/terms"))
        assertTrue(LegalLinks.privacy().endsWith("/privacy"))
    }

    @Test
    fun `a trailing slash on the base url is normalised`() {
        assertFalse(LegalLinks.terms().contains("//terms"))
        assertEquals("${BuildConfig.BASE_URL.trimEnd('/')}/terms", LegalLinks.terms())
    }

    @Test
    fun `the language switch is appended only when present`() {
        assertTrue(LegalLinks.privacy("id").endsWith("/privacy?lang=id"))
        assertFalse(LegalLinks.privacy("").contains("lang="))
        assertFalse(LegalLinks.privacy("   ").contains("lang="))
        assertFalse(LegalLinks.privacy(null).contains("lang="))
    }
}
