package com.naylaaisyah.traveloapp.data.ticket

import com.google.gson.Gson
import com.naylaaisyah.traveloapp.data.models.ETicket

/**
 * Offline copy of an e-ticket.
 *
 * The QR token is signed and single-use, so caching it does not create a new
 * entry right: the gate still validates the token. The cache only keeps the
 * last successfully loaded ticket so the traveller can show it when the
 * network is down at the meeting point.
 */
data class OfflineTicketEnvelope(
    val savedAtMillis: Long,
    val bookingId: Int,
    val ticket: ETicket
)

object OfflineTicketCodec {

    /** Cached tickets older than this are ignored: prices/rules may have changed. */
    const val MAX_AGE_DAYS = 30

    private val gson = Gson()

    fun encode(ticket: ETicket, bookingId: Int, nowMillis: Long): String {
        return gson.toJson(
            OfflineTicketEnvelope(
                savedAtMillis = nowMillis,
                bookingId = bookingId,
                ticket = ticket
            )
        )
    }

    /** Returns null when the payload is corrupt or was written by another version. */
    fun decode(json: String?): OfflineTicketEnvelope? {
        if (json.isNullOrBlank()) return null

        return try {
            val envelope = gson.fromJson(json, OfflineTicketEnvelope::class.java)
            if (envelope?.bookingId == null || envelope.ticket == null) null else envelope
        } catch (e: Exception) {
            null
        }
    }

    fun isUsable(envelope: OfflineTicketEnvelope?, nowMillis: Long): Boolean {
        if (envelope == null) return false

        val age = nowMillis - envelope.savedAtMillis
        val maxAge = MAX_AGE_DAYS.toLong() * 24 * 60 * 60 * 1000

        return age >= 0 && age <= maxAge
    }
}
