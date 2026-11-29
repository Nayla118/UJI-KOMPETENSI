package com.naylaaisyah.traveloapp.data.ticket

import com.naylaaisyah.traveloapp.data.models.ETicket
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * The offline ticket cache must round-trip the ticket, reject corrupt payloads
 * and expire old copies — but never create a new entry right: the QR token is
 * still validated by the server.
 */
class OfflineTicketCodecTest {

    private fun ticket() = ETicket(
        reference = "TRV-123",
        ticketToken = "signed-token",
        bookingId = 130,
        tourTitle = "Bali Escape",
        bookingDate = "2026-12-10",
        peopleCount = 2,
        holderName = "Nayla"
    )

    private val now = 1_800_000_000_000L

    @Test
    fun `a ticket survives encode and decode`() {
        val json = OfflineTicketCodec.encode(ticket(), bookingId = 130, nowMillis = now)
        val decoded = OfflineTicketCodec.decode(json)

        assertNotNull(decoded)
        assertEquals(130, decoded!!.bookingId)
        assertEquals("signed-token", decoded.ticket.ticketToken)
        assertEquals("TRV-123", decoded.ticket.reference)
        assertEquals(now, decoded.savedAtMillis)
    }

    @Test
    fun `corrupt or empty payloads decode to null`() {
        assertNull(OfflineTicketCodec.decode(null))
        assertNull(OfflineTicketCodec.decode(""))
        assertNull(OfflineTicketCodec.decode("{not json"))
        assertNull(OfflineTicketCodec.decode("{}"))
    }

    @Test
    fun `a fresh copy is usable`() {
        val envelope = OfflineTicketCodec.decode(
            OfflineTicketCodec.encode(ticket(), 130, now)
        )

        assertTrue(OfflineTicketCodec.isUsable(envelope, now + 60_000))
    }

    @Test
    fun `a copy older than thirty days is ignored`() {
        val envelope = OfflineTicketCodec.decode(
            OfflineTicketCodec.encode(ticket(), 130, now)
        )

        val tooOld = now + (OfflineTicketCodec.MAX_AGE_DAYS + 1).toLong() * 24 * 60 * 60 * 1000

        assertFalse(OfflineTicketCodec.isUsable(envelope, tooOld))
    }

    @Test
    fun `a copy saved in the future is ignored`() {
        val envelope = OfflineTicketCodec.decode(
            OfflineTicketCodec.encode(ticket(), 130, now)
        )

        assertFalse(OfflineTicketCodec.isUsable(envelope, now - 1))
    }
}
