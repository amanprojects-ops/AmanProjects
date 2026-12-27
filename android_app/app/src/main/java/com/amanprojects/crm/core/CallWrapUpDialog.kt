package com.amanprojects.crm.core

import android.content.Context
import android.text.InputType
import android.view.ViewGroup
import android.widget.ArrayAdapter
import android.widget.CheckBox
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.ui.calls.CallScheduleDialogHelper
import org.json.JSONObject

/**
 * Rich Post-Call Wrap-Up & Quick Mark dialog:
 * - Saves call duration, direction, lifecycle label, and remark note to backend.
 * - Never hides or wipes lead details when marked Not Interested / DNC.
 * - Optionally jumps straight to scheduling a follow-up callback.
 */
object CallWrapUpDialog {

    fun show(
        context: Context,
        leadId: Int,
        businessName: String,
        phone: String,
        currentLabel: String? = null,
        initialDurationSec: Int = 0,
        direction: String = "outbound",
        isPostCall: Boolean = false,
        onSaved: (() -> Unit)? = null
    ) {
        val pad = UiUtils.dpToPx(context, 18)
        val container = LinearLayout(context).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(pad, UiUtils.dpToPx(context, 10), pad, UiUtils.dpToPx(context, 6))
        }

        if (isPostCall || phone.isNotBlank()) {
            val subtitle = TextView(context).apply {
                text = buildString {
                    if (isPostCall) append("📞 Call finished — save outcome & notes\n")
                    if (phone.isNotBlank()) append("Phone: $phone")
                }.trim()
                textSize = 12.5f
                setTextColor(ContextCompat.getColor(context, R.color.text_secondary))
                setPadding(0, 0, 0, UiUtils.dpToPx(context, 10))
            }
            container.addView(subtitle)
        }

        // Label dropdown
        container.addView(TextView(context).apply {
            text = "Lead Label / Call Outcome"
            textSize = 12f
            setTypeface(null, android.graphics.Typeface.BOLD)
            setTextColor(ContextCompat.getColor(context, R.color.text_primary))
        })

        val labelOptions = LeadLabelHelper.allLabels
        val spinnerLabels = Spinner(context).apply {
            adapter = ArrayAdapter(
                context,
                android.R.layout.simple_spinner_dropdown_item,
                labelOptions.map { it.pickerText }
            )
            val preselected = labelOptions.indexOfFirst {
                it.code == (currentLabel ?: if (isPostCall) "called_talked" else "")
            }
            if (preselected >= 0) setSelection(preselected)
            else if (isPostCall) setSelection(labelOptions.indexOfFirst { it.code == "called_talked" }.coerceAtLeast(0))
        }
        container.addView(spinnerLabels, LinearLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.WRAP_CONTENT
        ).apply {
            topMargin = UiUtils.dpToPx(context, 4)
            bottomMargin = UiUtils.dpToPx(context, 10)
        })

        // Call duration (seconds)
        container.addView(TextView(context).apply {
            text = "Call Duration (seconds) — e.g. ${initialDurationSec.coerceAtLeast(0)} (${LeadLabelHelper.formatDuration(initialDurationSec)})"
            textSize = 12f
            setTypeface(null, android.graphics.Typeface.BOLD)
            setTextColor(ContextCompat.getColor(context, R.color.text_primary))
        })

        val etDuration = EditText(context).apply {
            hint = "0"
            inputType = InputType.TYPE_CLASS_NUMBER
            setText(initialDurationSec.coerceAtLeast(0).toString())
        }
        container.addView(etDuration, LinearLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.WRAP_CONTENT
        ).apply {
            bottomMargin = UiUtils.dpToPx(context, 10)
        })

        // Remark / Notes
        container.addView(TextView(context).apply {
            text = "Remark / Call Notes (Always saved with lead)"
            textSize = 12f
            setTypeface(null, android.graphics.Typeface.BOLD)
            setTextColor(ContextCompat.getColor(context, R.color.text_primary))
        })

        val etRemark = EditText(context).apply {
            hint = "Kya baat hui? Client ne kya time diya / hold reason / remark..."
            minLines = 3
            gravity = android.view.Gravity.TOP or android.view.Gravity.START
        }
        container.addView(etRemark, LinearLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.WRAP_CONTENT
        ).apply {
            bottomMargin = UiUtils.dpToPx(context, 8)
        })

        val cbSchedule = CheckBox(context).apply {
            text = "Schedule next follow-up call reminder right after saving"
            textSize = 12.5f
            isChecked = currentLabel == "callback_scheduled"
        }
        container.addView(cbSchedule)

        val dialog = AlertDialog.Builder(context)
            .setTitle(if (isPostCall) "Log Call: $businessName" else "Label & Note: $businessName")
            .setView(container)
            .setNegativeButton("Skip", null)
            .setPositiveButton("Save Call Log") { _, _ ->
                val picked = labelOptions[spinnerLabels.selectedItemPosition]
                val durationSec = etDuration.text?.toString()?.trim()?.toIntOrNull()?.coerceAtLeast(0) ?: 0
                val remark = etRemark.text?.toString()?.trim().orEmpty()
                val wantSchedule = cbSchedule.isChecked || picked.code == "callback_scheduled"

                val body = JSONObject().apply {
                    put("direction", direction)
                    put("label", picked.code)
                    put("duration_seconds", durationSec)
                    if (remark.isNotBlank()) put("remark", remark)
                }

                val loading = SweetDialog.loading(context, "Saving call log...")
                ApiClient.post(context, "${AppConfig.API_LEADS}/$leadId/call-logs", body) { res ->
                    loading.dismiss()
                    if (res.ok) {
                        val extra = if (picked.code == "dnc") {
                            "\n\nDetails & remark are preserved in DNC list and blocked from re-sync."
                        } else if (picked.code == "not_interested" || picked.code == "work_done") {
                            "\n\nFull details & remarks are preserved under All / Closed filters."
                        } else ""
                        if (wantSchedule) {
                            CallScheduleDialogHelper.showCreate(context, leadId, businessName) {
                                onSaved?.invoke()
                            }
                        } else {
                            SweetDialog.success(context, "Saved!", res.message + extra) {
                                onSaved?.invoke()
                            }
                        }
                    } else {
                        SweetDialog.error(context, "Failed to Save", res.message)
                    }
                }
            }
            .create()

        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 480, widthFraction = 0.94f)
    }
}
