package com.amanprojects.crm.service

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.graphics.PixelFormat
import android.os.Build
import android.os.Handler
import android.os.Looper
import android.provider.Settings
import android.view.Gravity
import android.view.LayoutInflater
import android.view.View
import android.view.WindowManager
import android.widget.TextView
import androidx.core.app.NotificationCompat
import com.amanprojects.crm.BuildConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.CallerMatch
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.ui.leads.LeadDetailActivity
import com.google.android.material.button.MaterialButton

/**
 * Displays a high-priority Caller ID notification AND (when overlay permission is enabled)
 * a floating Truecaller-style business popup card over incoming call/SMS screens.
 */
object CallerIdNotifier {
    private const val CHANNEL_ID = "crm_caller_id"
    private val mainHandler = Handler(Looper.getMainLooper())
    private var currentOverlay: View? = null

    fun show(context: Context, match: CallerMatch, isSms: Boolean, rawNumber: String, preview: String = "") {
        val appCtx = context.applicationContext
        showNotification(appCtx, match, isSms, rawNumber, preview)
        mainHandler.post { showOverlayIfAllowed(appCtx, match, isSms, rawNumber) }
    }

    fun dismissOverlay(context: Context) {
        mainHandler.post {
            val view = currentOverlay ?: return@post
            try {
                val wm = context.getSystemService(Context.WINDOW_SERVICE) as WindowManager
                wm.removeView(view)
            } catch (_: Exception) {
                // already removed
            }
            currentOverlay = null
        }
    }

    private fun showNotification(
        context: Context,
        match: CallerMatch,
        isSms: Boolean,
        rawNumber: String,
        preview: String
    ) {
        ensureChannel(context)
        val manager = context.getSystemService(NotificationManager::class.java) ?: return
        val openIntent = Intent(context, LeadDetailActivity::class.java).apply {
            putExtra("lead_id", match.leadId)
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
        }
        val pi = PendingIntent.getActivity(
            context,
            match.leadId + (if (isSms) 50000 else 0),
            openIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val labelMeta = com.amanprojects.crm.core.LeadLabelHelper.metaFor(match.crmLabel, match.status)
        val tag = if (isSms) "SMS" else "CALL"
        val details = buildString {
            append(rawNumber.ifBlank { match.phone })
            if (match.category.isNotBlank()) append(" · ${match.category}")
            append(" · ${labelMeta.stageName} (${labelMeta.badgeText})")
            if (match.callCount > 0) append(" · ${match.callCount} calls")
            if (match.assignedName.isNotBlank()) append("\nOwner: ${match.assignedName}")
            if (match.lastRemark.isNotBlank()) append("\nNote: ${match.lastRemark.take(110)}")
            if (preview.isNotBlank()) append("\n\"${preview.take(90)}\"")
        }

        val notif = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_phone)
            .setContentTitle("$tag: ${match.businessName}")
            .setContentText("${labelMeta.stageName} · ${labelMeta.badgeText} · ${rawNumber.ifBlank { match.phone }}")
            .setStyle(NotificationCompat.BigTextStyle().bigText(details))
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(NotificationCompat.CATEGORY_CALL)
            .setContentIntent(pi)
            .setAutoCancel(true)
            .build()

        manager.notify(7000 + (match.leadId % 1000) + (if (isSms) 2000 else 0), notif)
    }

    private fun showOverlayIfAllowed(context: Context, match: CallerMatch, isSms: Boolean, rawNumber: String) {
        if (!BuildConfig.HAS_ADVANCED_TELEPHONY) {
            return
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M && !Settings.canDrawOverlays(context)) {
            return
        }
        dismissOverlay(context)
        try {
            val wm = context.getSystemService(Context.WINDOW_SERVICE) as WindowManager
            val view = LayoutInflater.from(context).inflate(R.layout.overlay_caller_id, null)

            view.findViewById<TextView>(R.id.tvCallerTag).text =
                if (isSms) "INCOMING CLIENT SMS" else "INCOMING CLIENT CALL"
            view.findViewById<TextView>(R.id.tvCallerBusiness).text = match.businessName
            view.findViewById<TextView>(R.id.tvCallerPhone).text = rawNumber.ifBlank { match.phone }
            val labelMeta = com.amanprojects.crm.core.LeadLabelHelper.metaFor(match.crmLabel, match.status)
            view.findViewById<TextView>(R.id.tvCallerMeta).text = listOfNotNull(
                match.category.takeIf { it.isNotBlank() },
                "${labelMeta.stageName} (${labelMeta.badgeText})",
                match.callCount.takeIf { it > 0 }?.let { "$it calls" },
                match.assignedName.takeIf { it.isNotBlank() }?.let { "Owner: $it" },
                match.lastRemark.takeIf { it.isNotBlank() }?.let { "Note: ${it.take(80)}" }
            ).joinToString(" · ")

            view.findViewById<TextView>(R.id.btnCallerClose).setOnClickListener {
                dismissOverlay(context)
            }
            view.findViewById<MaterialButton>(R.id.btnCallerOpenLead).setOnClickListener {
                dismissOverlay(context)
                context.startActivity(Intent(context, LeadDetailActivity::class.java).apply {
                    putExtra("lead_id", match.leadId)
                    flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
                })
            }

            val type = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                WindowManager.LayoutParams.TYPE_APPLICATION_OVERLAY
            } else {
                @Suppress("DEPRECATION")
                WindowManager.LayoutParams.TYPE_PHONE
            }

            val params = WindowManager.LayoutParams(
                WindowManager.LayoutParams.MATCH_PARENT,
                WindowManager.LayoutParams.WRAP_CONTENT,
                type,
                WindowManager.LayoutParams.FLAG_NOT_FOCUSABLE,
                PixelFormat.TRANSLUCENT
            ).apply {
                gravity = Gravity.TOP or Gravity.CENTER_HORIZONTAL
                y = 140
            }

            wm.addView(view, params)
            currentOverlay = view

            // Auto-hide after 18 seconds so it never sticks permanently
            mainHandler.postDelayed({ dismissOverlay(context) }, 18_000L)
        } catch (_: Exception) {
            // Notification is already shown as guaranteed fallback
        }
    }

    private fun ensureChannel(context: Context) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val ch = NotificationChannel(
                CHANNEL_ID,
                "Client Caller ID & SMS Alerts",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Identifies incoming client calls and SMS with business name"
            }
            context.getSystemService(NotificationManager::class.java)?.createNotificationChannel(ch)
        }
    }
}
