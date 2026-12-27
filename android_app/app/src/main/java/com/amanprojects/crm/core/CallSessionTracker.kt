package com.amanprojects.crm.core

import android.content.Context

data class PendingCallSession(
    val leadId: Int,
    val businessName: String,
    val phone: String,
    val direction: String,
    val startedAtMs: Long
)

/**
 * Remembers the active lead call so when the user returns to the app after calling
 * or receiving a call, we can instantly pop up the Post-Call Wrap-Up sheet with duration & notes.
 */
object CallSessionTracker {
    private const val PREFS = "aman_active_call_tracker"
    private const val KEY_LEAD_ID = "lead_id"
    private const val KEY_NAME = "business_name"
    private const val KEY_PHONE = "phone"
    private const val KEY_DIR = "direction"
    private const val KEY_START = "started_at_ms"

    fun startCall(
        context: Context,
        leadId: Int,
        businessName: String,
        phone: String,
        direction: String = "outbound"
    ) {
        if (leadId <= 0) return
        context.applicationContext.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit()
            .putInt(KEY_LEAD_ID, leadId)
            .putString(KEY_NAME, businessName)
            .putString(KEY_PHONE, phone)
            .putString(KEY_DIR, direction)
            .putLong(KEY_START, System.currentTimeMillis())
            .apply()
    }

    /**
     * Returns and clears the pending call session if at least 2 seconds have elapsed
     * (so returning from the phone app always triggers wrap-up once).
     */
    fun consumeIfReady(context: Context): PendingCallSession? {
        val prefs = context.applicationContext.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        val leadId = prefs.getInt(KEY_LEAD_ID, 0)
        val started = prefs.getLong(KEY_START, 0L)
        if (leadId <= 0 || started <= 0L) return null

        val elapsedMs = System.currentTimeMillis() - started
        // Ignore ultra-short accidental onResume ticks (< 2.5s) while dialer is launching
        if (elapsedMs < 2500L) return null

        // Ignore stale entries older than 6 hours
        if (elapsedMs > 6L * 60L * 60L * 1000L) {
            clear(context)
            return null
        }

        val session = PendingCallSession(
            leadId = leadId,
            businessName = prefs.getString(KEY_NAME, "Lead") ?: "Lead",
            phone = prefs.getString(KEY_PHONE, "") ?: "",
            direction = prefs.getString(KEY_DIR, "outbound") ?: "outbound",
            startedAtMs = started
        )
        clear(context)
        return session
    }

    fun clear(context: Context) {
        context.applicationContext.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().clear().apply()
    }
}
