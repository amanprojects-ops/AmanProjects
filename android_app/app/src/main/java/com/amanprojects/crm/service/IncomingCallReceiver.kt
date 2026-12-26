package com.amanprojects.crm.service

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.telephony.TelephonyManager
import com.amanprojects.crm.core.CallerIdCache

/**
 * Identifies incoming client phone calls on Android 7 - 14+ when READ_PHONE_STATE
 * & READ_CALL_LOG are granted (works even without setting app as Default Caller ID app).
 */
class IncomingCallReceiver : BroadcastReceiver() {

    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != TelephonyManager.ACTION_PHONE_STATE_CHANGED) return
        val state = intent.getStringExtra(TelephonyManager.EXTRA_STATE) ?: return

        if (state == TelephonyManager.EXTRA_STATE_IDLE) {
            CallerIdNotifier.dismissOverlay(context)
            return
        }

        if (state != TelephonyManager.EXTRA_STATE_RINGING) return

        @Suppress("DEPRECATION")
        val number = intent.getStringExtra(TelephonyManager.EXTRA_INCOMING_NUMBER)?.trim().orEmpty()
        if (number.isEmpty()) return

        val pending = goAsync()
        CallerIdCache.resolve(context.applicationContext, number) { match ->
            try {
                if (match != null) {
                    CallerIdNotifier.show(context.applicationContext, match, isSms = false, rawNumber = number)
                }
            } finally {
                pending.finish()
            }
        }
    }
}
