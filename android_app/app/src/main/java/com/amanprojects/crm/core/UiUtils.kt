package com.amanprojects.crm.core

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.widget.Toast
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import com.amanprojects.crm.R
import java.io.File

object UiUtils {

    fun isTablet(context: Context): Boolean {
        return context.resources.configuration.smallestScreenWidthDp >= 600
    }

    fun gridSpan(context: Context, tabletSpan: Int = 2): Int {
        return if (isTablet(context)) tabletSpan else 1
    }

    fun dpToPx(context: Context, dp: Int): Int {
        return (dp * context.resources.displayMetrics.density).toInt()
    }

    /**
     * Ensures custom Dialog / AlertDialog windows never collapse to tiny WRAP_CONTENT widths
     * (fixes warped text, squished buttons, and narrow modal boxes across all phones & tablets).
     */
    fun applyResponsiveDialogWidth(dialog: android.app.Dialog, maxWidthDp: Int = 480, widthFraction: Float = 0.92f) {
        val window = dialog.window ?: return
        val dm = dialog.context.resources.displayMetrics
        val targetWidth = if (isTablet(dialog.context)) {
            minOf((dm.widthPixels * 0.80f).toInt(), dpToPx(dialog.context, maxWidthDp))
        } else {
            minOf((dm.widthPixels * widthFraction).toInt(), dpToPx(dialog.context, maxWidthDp))
        }
        window.setLayout(targetWidth, android.view.WindowManager.LayoutParams.WRAP_CONTENT)
    }

    /**
     * Directly places a phone call from inside the app using ACTION_CALL when CALL_PHONE
     * permission is granted; gracefully requests permission or falls back to ACTION_DIAL.
     */
    fun dial(context: Context, phone: String?, leadId: Int = 0, businessName: String = "") {
        val clean = phone?.trim().orEmpty()
        if (clean.isEmpty()) {
            Toast.makeText(context, "Phone number not available", Toast.LENGTH_SHORT).show()
            return
        }
        if (leadId > 0) {
            CallSessionTracker.startCall(context, leadId, businessName.ifBlank { "Lead #$leadId" }, clean, "outbound")
        }
        val telUri = Uri.parse("tel:${clean.replace(" ", "")}")
        if (com.amanprojects.crm.BuildConfig.HAS_ADVANCED_TELEPHONY) {
            val hasCallPerm = ContextCompat.checkSelfPermission(
                context,
                android.Manifest.permission.CALL_PHONE
            ) == android.content.pm.PackageManager.PERMISSION_GRANTED

            if (hasCallPerm) {
                try {
                    context.startActivity(Intent(Intent.ACTION_CALL, telUri))
                    return
                } catch (_: Exception) {
                    // fallback to dialer below
                }
            } else if (context is android.app.Activity) {
                androidx.core.app.ActivityCompat.requestPermissions(
                    context,
                    arrayOf(android.Manifest.permission.CALL_PHONE),
                    9001
                )
                Toast.makeText(context, "Allow 'Phone' permission for direct 1-tap calling", Toast.LENGTH_SHORT).show()
            }
        }

        try {
            context.startActivity(Intent(Intent.ACTION_DIAL, telUri))
        } catch (_: Exception) {
            Toast.makeText(context, "Calling app not found", Toast.LENGTH_SHORT).show()
        }
    }

    fun openWhatsApp(context: Context, whatsappUrl: String?, fallbackPhone: String? = null) {
        val target = when {
            !whatsappUrl.isNullOrBlank() -> whatsappUrl
            !fallbackPhone.isNullOrBlank() -> {
                val digits = fallbackPhone.filter { it.isDigit() }
                if (digits.length == 10) "https://wa.me/91$digits" else if (digits.length >= 11) "https://wa.me/$digits" else ""
            }
            else -> ""
        }
        if (target.isEmpty()) {
            Toast.makeText(context, "Valid WhatsApp number not available", Toast.LENGTH_SHORT).show()
            return
        }
        openUrl(context, target)
    }

    fun sendEmail(context: Context, email: String?, subject: String = "") {
        val clean = email?.trim().orEmpty()
        if (clean.isEmpty()) {
            Toast.makeText(context, "Email address not available", Toast.LENGTH_SHORT).show()
            return
        }
        try {
            val intent = Intent(Intent.ACTION_SENDTO, Uri.parse("mailto:$clean")).apply {
                if (subject.isNotBlank()) putExtra(Intent.EXTRA_SUBJECT, subject)
            }
            context.startActivity(intent)
        } catch (_: Exception) {
            Toast.makeText(context, "No email app found", Toast.LENGTH_SHORT).show()
        }
    }

    fun openUrl(context: Context, url: String?) {
        var clean = url?.trim().orEmpty()
        if (clean.isEmpty()) {
            Toast.makeText(context, "URL not available", Toast.LENGTH_SHORT).show()
            return
        }
        if (!clean.startsWith("http://") && !clean.startsWith("https://")) {
            clean = "https://$clean"
        }
        try {
            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(clean)))
        } catch (_: Exception) {
            Toast.makeText(context, "Cannot open link", Toast.LENGTH_SHORT).show()
        }
    }

    fun openPdf(context: Context, file: File) {
        try {
            val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
            val intent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(uri, "application/pdf")
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            context.startActivity(Intent.createChooser(intent, "Open Audit PDF"))
        } catch (_: Exception) {
            SweetDialog.warning(context, "No PDF Viewer", "Audit PDF saved at:\n${file.name}\n\nPlease install a PDF viewer app to open it.")
        }
    }

    fun copyToClipboard(context: Context, label: String, text: String) {
        val cm = context.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
        cm.setPrimaryClip(ClipData.newPlainText(label, text))
        Toast.makeText(context, "$label copied", Toast.LENGTH_SHORT).show()
    }

    fun statusColor(context: Context, status: String): Int {
        return when (status.lowercase()) {
            "won", "approved", "completed" -> ContextCompat.getColor(context, R.color.status_success)
            "lost", "missed", "cancelled", "disqualified", "urgent" -> ContextCompat.getColor(context, R.color.status_danger)
            "pending", "proposal_sent", "rescheduled", "high" -> ContextCompat.getColor(context, R.color.status_warning)
            "analyzed", "verified", "contacted" -> ContextCompat.getColor(context, R.color.brand_accent)
            else -> ContextCompat.getColor(context, R.color.brand_primary)
        }
    }

    fun prettyLabel(raw: String?): String {
        if (raw.isNullOrBlank()) return ""
        return raw.replace('_', ' ').replace('-', ' ')
            .split(' ')
            .filter { it.isNotBlank() }
            .joinToString(" ") { w -> w.replaceFirstChar { if (it.isLowerCase()) it.titlecase() else it.toString() } }
    }
}
