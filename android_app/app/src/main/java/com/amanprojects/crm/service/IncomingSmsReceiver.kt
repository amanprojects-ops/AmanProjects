package com.amanprojects.crm.service

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.provider.Telephony
import com.amanprojects.crm.core.CallerIdCache

/**
 * Reads incoming client SMS sender numbers and instantly displays business name + details.
 */
class IncomingSmsReceiver : BroadcastReceiver() {

    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != Telephony.Sms.Intents.SMS_RECEIVED_ACTION) return
        val messages = Telephony.Sms.Intents.getMessagesFromIntent(intent) ?: return
        if (messages.isEmpty()) return

        val sender = messages[0].originatingAddress?.trim().orEmpty()
        if (sender.isEmpty()) return
        val preview = messages.joinToString("") { it.messageBody.orEmpty() }

        val pending = goAsync()
        CallerIdCache.resolve(context.applicationContext, sender) { match ->
            try {
                if (match != null) {
                    CallerIdNotifier.show(
                        context.applicationContext,
                        match,
                        isSms = true,
                        rawNumber = sender,
                        preview = preview
                    )
                }
            } finally {
                pending.finish()
            }
        }
    }
}
