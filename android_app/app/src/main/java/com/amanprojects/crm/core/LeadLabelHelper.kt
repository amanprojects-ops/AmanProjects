package com.amanprojects.crm.core

import android.graphics.Color

data class LeadLabelMeta(
    val code: String,
    val badgeText: String,
    val pickerText: String,
    val textColor: Int,
    val strokeColor: Int,
    val softBgColor: Int
)

/**
 * Single source of truth for rich lead calling lifecycle labels, colors, and duration formatting.
 */
object LeadLabelHelper {

    val allLabels: List<LeadLabelMeta> = listOf(
        LeadLabelMeta("new_unseen", "★ First Time", "★ First Time (Not Viewed)", Color.parseColor("#4F46E5"), Color.parseColor("#818CF8"), Color.parseColor("#EEF2FF")),
        LeadLabelMeta("viewed_not_called", "👁 Seen · No Call", "👁 Seen (Not Called Yet)", Color.parseColor("#0284C7"), Color.parseColor("#38BDF8"), Color.parseColor("#F0F9FF")),
        LeadLabelMeta("called_talked", "📞 Baat Hui", "📞 Called / Talked (Baat Hui)", Color.parseColor("#0D9488"), Color.parseColor("#2DD4BF"), Color.parseColor("#F0FDFA")),
        LeadLabelMeta("callback_scheduled", "⏰ Time Diya", "⏰ Callback / Time Given", Color.parseColor("#7C3AED"), Color.parseColor("#A78BFA"), Color.parseColor("#F5F3FF")),
        LeadLabelMeta("on_hold", "⏸ On Hold", "⏸ On Hold (Later Follow-up)", Color.parseColor("#D97706"), Color.parseColor("#FBBF24"), Color.parseColor("#FFFBEB")),
        LeadLabelMeta("no_answer", "📵 No Answer", "📵 No Answer / Busy / Ringing", Color.parseColor("#EA580C"), Color.parseColor("#FB923C"), Color.parseColor("#FFF7ED")),
        LeadLabelMeta("interested", "👍 Interested", "👍 Interested / Proposal Ready", Color.parseColor("#059669"), Color.parseColor("#34D399"), Color.parseColor("#ECFDF5")),
        LeadLabelMeta("work_done", "✓ Work Done", "🎉 Work Done (Won)", Color.parseColor("#15803D"), Color.parseColor("#4ADE80"), Color.parseColor("#F0FDF4")),
        LeadLabelMeta("not_interested", "✕ Not Interested", "✕ Not Interested (Details Saved)", Color.parseColor("#DC2626"), Color.parseColor("#F87171"), Color.parseColor("#FEF2F2")),
        LeadLabelMeta("dnc", "⛔ DNC", "⛔ Do Not Contact (Details Saved)", Color.parseColor("#991B1B"), Color.parseColor("#EF4444"), Color.parseColor("#FEE2E2"))
    )

    fun metaFor(code: String?, fallbackStatus: String? = null): LeadLabelMeta {
        val norm = code?.trim()?.lowercase().orEmpty()
        allLabels.firstOrNull { it.code == norm }?.let { return it }

        return when (fallbackStatus?.trim()?.lowercase()) {
            "won" -> allLabels.first { it.code == "work_done" }
            "lost" -> allLabels.first { it.code == "not_interested" }
            "disqualified" -> allLabels.first { it.code == "dnc" }
            "contacted" -> allLabels.first { it.code == "called_talked" }
            "verified", "proposal_sent" -> allLabels.first { it.code == "interested" }
            else -> allLabels.first { it.code == "new_unseen" }
        }
    }

    fun formatDuration(seconds: Int?): String {
        val sec = (seconds ?: 0).coerceAtLeast(0)
        if (sec >= 3600) {
            val h = sec / 3600
            val m = (sec % 3600) / 60
            val s = sec % 60
            return "${h}h ${m}m ${s}s"
        }
        if (sec >= 60) {
            return "${sec / 60}m ${sec % 60}s"
        }
        return "${sec}s"
    }
}
