package com.amanprojects.crm.core

import android.graphics.Color

data class LeadLabelMeta(
    val code: String,
    val stageName: String,
    val stageKey: String,
    val badgeText: String,
    val pickerText: String,
    val textColor: Int,
    val strokeColor: Int,
    val softBgColor: Int,
    val stageBgColor: Int,
    val stageTextColor: Int
)

/**
 * Single source of truth for professional CRM lifecycle stages (New Lead, Active Lead, Won, Dead Lead),
 * sub-labels, card accent colors, and duration formatting.
 */
object LeadLabelHelper {

    val allLabels: List<LeadLabelMeta> = listOf(
        // New Lead (Indigo / Sky)
        LeadLabelMeta(
            code = "new_unseen",
            stageName = "New Lead",
            stageKey = "stage_new",
            badgeText = "First Time",
            pickerText = "New Lead — First Time (Unseen)",
            textColor = Color.parseColor("#4338CA"),
            strokeColor = Color.parseColor("#6366F1"),
            softBgColor = Color.parseColor("#EEF2FF"),
            stageBgColor = Color.parseColor("#E0E7FF"),
            stageTextColor = Color.parseColor("#3730A3")
        ),
        LeadLabelMeta(
            code = "viewed_not_called",
            stageName = "New Lead",
            stageKey = "stage_new",
            badgeText = "Not Called",
            pickerText = "New Lead — Viewed (Not Called)",
            textColor = Color.parseColor("#0369A1"),
            strokeColor = Color.parseColor("#0EA5E9"),
            softBgColor = Color.parseColor("#F0F9FF"),
            stageBgColor = Color.parseColor("#E0F2FE"),
            stageTextColor = Color.parseColor("#075985")
        ),

        // Active Lead (Teal / Emerald / Purple / Amber)
        LeadLabelMeta(
            code = "called_talked",
            stageName = "Active Lead",
            stageKey = "stage_active",
            badgeText = "Talked",
            pickerText = "Active Lead — Connected / Talked",
            textColor = Color.parseColor("#0F766E"),
            strokeColor = Color.parseColor("#14B8A6"),
            softBgColor = Color.parseColor("#F0FDFA"),
            stageBgColor = Color.parseColor("#CCFBF1"),
            stageTextColor = Color.parseColor("#115E59")
        ),
        LeadLabelMeta(
            code = "interested",
            stageName = "Active Lead",
            stageKey = "stage_active",
            badgeText = "Interested",
            pickerText = "Active Lead — Interested / Hot",
            textColor = Color.parseColor("#047857"),
            strokeColor = Color.parseColor("#10B981"),
            softBgColor = Color.parseColor("#ECFDF5"),
            stageBgColor = Color.parseColor("#D1FAE5"),
            stageTextColor = Color.parseColor("#065F46")
        ),
        LeadLabelMeta(
            code = "callback_scheduled",
            stageName = "Active Lead",
            stageKey = "stage_active",
            badgeText = "Callback",
            pickerText = "Active Lead — Callback Scheduled",
            textColor = Color.parseColor("#6D28D9"),
            strokeColor = Color.parseColor("#8B5CF6"),
            softBgColor = Color.parseColor("#F5F3FF"),
            stageBgColor = Color.parseColor("#EDE9FE"),
            stageTextColor = Color.parseColor("#5B21B6")
        ),
        LeadLabelMeta(
            code = "on_hold",
            stageName = "Active Lead",
            stageKey = "stage_active",
            badgeText = "On Hold",
            pickerText = "Active Lead — On Hold",
            textColor = Color.parseColor("#B45309"),
            strokeColor = Color.parseColor("#F59E0B"),
            softBgColor = Color.parseColor("#FFFBEB"),
            stageBgColor = Color.parseColor("#FEF3C7"),
            stageTextColor = Color.parseColor("#92400E")
        ),
        LeadLabelMeta(
            code = "no_answer",
            stageName = "Active Lead",
            stageKey = "stage_active",
            badgeText = "No Answer",
            pickerText = "Active Lead — No Answer / Busy",
            textColor = Color.parseColor("#C2410C"),
            strokeColor = Color.parseColor("#F97316"),
            softBgColor = Color.parseColor("#FFF7ED"),
            stageBgColor = Color.parseColor("#FFEDD5"),
            stageTextColor = Color.parseColor("#9A3412")
        ),

        // Won / Converted (Green)
        LeadLabelMeta(
            code = "work_done",
            stageName = "Won",
            stageKey = "stage_won",
            badgeText = "Converted",
            pickerText = "Won — Deal Closed / Converted",
            textColor = Color.parseColor("#15803D"),
            strokeColor = Color.parseColor("#16A34A"),
            softBgColor = Color.parseColor("#F0FDF4"),
            stageBgColor = Color.parseColor("#DCFCE7"),
            stageTextColor = Color.parseColor("#166534")
        ),

        // Dead Lead (Red / Crimson)
        LeadLabelMeta(
            code = "not_interested",
            stageName = "Dead Lead",
            stageKey = "stage_dead",
            badgeText = "Not Interested",
            pickerText = "Dead Lead — Not Interested (Saved)",
            textColor = Color.parseColor("#B91C1C"),
            strokeColor = Color.parseColor("#EF4444"),
            softBgColor = Color.parseColor("#FEF2F2"),
            stageBgColor = Color.parseColor("#FEE2E2"),
            stageTextColor = Color.parseColor("#991B1B")
        ),
        LeadLabelMeta(
            code = "dnc",
            stageName = "Dead Lead",
            stageKey = "stage_dead",
            badgeText = "DNC",
            pickerText = "Dead Lead — Do Not Contact (Saved)",
            textColor = Color.parseColor("#7F1D1D"),
            strokeColor = Color.parseColor("#B91C1C"),
            softBgColor = Color.parseColor("#FEE2E2"),
            stageBgColor = Color.parseColor("#FECACA"),
            stageTextColor = Color.parseColor("#7F1D1D")
        )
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
