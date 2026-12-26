package com.amanprojects.crm.service

import android.os.Build
import android.telecom.Call
import android.telecom.CallScreeningService
import androidx.annotation.RequiresApi
import com.amanprojects.crm.core.CallerIdCache

/**
 * Official Android 10+ Caller ID service.
 * Identifies incoming client calls before staff picks up, without saving numbers to contacts.
 */
@RequiresApi(Build.VERSION_CODES.Q)
class CrmCallScreeningService : CallScreeningService() {

    override fun onScreenCall(callDetails: Call.Details) {
        // Always allow the call through — we only identify the client!
        respondToCall(callDetails, CallResponse.Builder().build())

        val number = callDetails.handle?.schemeSpecificPart?.trim().orEmpty()
        if (number.isEmpty()) return

        CallerIdCache.resolve(applicationContext, number) { match ->
            if (match != null) {
                CallerIdNotifier.show(applicationContext, match, isSms = false, rawNumber = number)
            }
        }
    }
}
