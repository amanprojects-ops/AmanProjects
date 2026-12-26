package com.amanprojects.crm.ui.calls

import android.app.DatePickerDialog
import android.app.TimePickerDialog
import android.content.Context
import android.view.LayoutInflater
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Spinner
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.data.CallScheduleItem
import com.google.android.material.button.MaterialButton
import com.google.android.material.textfield.TextInputEditText
import org.json.JSONObject
import java.util.Calendar
import java.util.Locale

data class LeadOption(val id: Int, val label: String) {
    override fun toString(): String = label
}

object CallScheduleDialogHelper {

    private val PRIORITIES = listOf("normal", "high", "urgent", "low")
    private val CALL_TYPES = listOf("phone", "whatsapp", "video", "follow_up")
    private val STATUSES = listOf("pending", "completed", "missed", "rescheduled", "cancelled")

    fun showCreate(
        context: Context,
        fixedLeadId: Int? = null,
        fixedLeadName: String? = null,
        leadOptions: List<LeadOption> = emptyList(),
        onSaved: () -> Unit
    ) {
        showDialog(context, null, fixedLeadId, fixedLeadName, leadOptions, onSaved)
    }

    fun showEdit(
        context: Context,
        existing: CallScheduleItem,
        onSaved: () -> Unit
    ) {
        showDialog(context, existing, existing.leadId, existing.businessName, emptyList(), onSaved)
    }

    private fun showDialog(
        context: Context,
        existing: CallScheduleItem?,
        fixedLeadId: Int?,
        fixedLeadName: String?,
        leadOptions: List<LeadOption>,
        onSaved: () -> Unit
    ) {
        val view = LayoutInflater.from(context).inflate(R.layout.dialog_schedule_call, null)
        val tvTitle = view.findViewById<TextView>(R.id.tvDialogTitle)
        val tvLeadLabel = view.findViewById<TextView>(R.id.tvLeadLabel)
        val spLead = view.findViewById<Spinner>(R.id.spLead)
        val btnDate = view.findViewById<MaterialButton>(R.id.btnPickDate)
        val btnTime = view.findViewById<MaterialButton>(R.id.btnPickTime)
        val spPriority = view.findViewById<Spinner>(R.id.spPriority)
        val spCallType = view.findViewById<Spinner>(R.id.spCallType)
        val etNotes = view.findViewById<TextInputEditText>(R.id.etNotes)
        val tvStatusLabel = view.findViewById<TextView>(R.id.tvStatusLabel)
        val spStatus = view.findViewById<Spinner>(R.id.spStatus)

        tvTitle.text = if (existing == null) "Schedule Follow-Up Call" else "Edit Call Schedule"

        if (fixedLeadId != null) {
            spLead.visibility = View.GONE
            tvLeadLabel.text = "Lead: ${fixedLeadName ?: "#$fixedLeadId"}"
        } else {
            spLead.visibility = View.VISIBLE
            spLead.adapter = ArrayAdapter(context, android.R.layout.simple_spinner_dropdown_item, leadOptions)
        }

        spPriority.adapter = ArrayAdapter(context, android.R.layout.simple_spinner_dropdown_item, PRIORITIES)
        spCallType.adapter = ArrayAdapter(context, android.R.layout.simple_spinner_dropdown_item, CALL_TYPES)

        val cal = Calendar.getInstance()
        var pickedDate = existing?.scheduledDate?.takeIf { it.length >= 10 } ?: String.format(
            Locale.US, "%04d-%02d-%02d", cal.get(Calendar.YEAR), cal.get(Calendar.MONTH) + 1, cal.get(Calendar.DAY_OF_MONTH)
        )
        var pickedTime = existing?.scheduledTime?.takeIf { it.length >= 5 }?.take(5) ?: String.format(
            Locale.US, "%02d:%02d", (cal.get(Calendar.HOUR_OF_DAY) + 1) % 24, 0
        )

        btnDate.text = pickedDate
        btnTime.text = pickedTime

        btnDate.setOnClickListener {
            val parts = pickedDate.split("-")
            val y = parts.getOrNull(0)?.toIntOrNull() ?: cal.get(Calendar.YEAR)
            val m = (parts.getOrNull(1)?.toIntOrNull() ?: (cal.get(Calendar.MONTH) + 1)) - 1
            val d = parts.getOrNull(2)?.toIntOrNull() ?: cal.get(Calendar.DAY_OF_MONTH)
            DatePickerDialog(context, { _, ny, nm, nd ->
                pickedDate = String.format(Locale.US, "%04d-%02d-%02d", ny, nm + 1, nd)
                btnDate.text = pickedDate
            }, y, m, d).show()
        }

        btnTime.setOnClickListener {
            val parts = pickedTime.split(":")
            val h = parts.getOrNull(0)?.toIntOrNull() ?: cal.get(Calendar.HOUR_OF_DAY)
            val min = parts.getOrNull(1)?.toIntOrNull() ?: 0
            TimePickerDialog(context, { _, nh, nmin ->
                pickedTime = String.format(Locale.US, "%02d:%02d", nh, nmin)
                btnTime.text = pickedTime
            }, h, min, false).show()
        }

        if (existing != null) {
            spPriority.setSelection(PRIORITIES.indexOf(existing.priority).coerceAtLeast(0))
            spCallType.setSelection(CALL_TYPES.indexOf(existing.callType).coerceAtLeast(0))
            etNotes.setText(existing.notes)
            tvStatusLabel.visibility = View.VISIBLE
            spStatus.visibility = View.VISIBLE
            spStatus.adapter = ArrayAdapter(context, android.R.layout.simple_spinner_dropdown_item, STATUSES)
            spStatus.setSelection(STATUSES.indexOf(existing.status).coerceAtLeast(0))
        }

        val dialog = AlertDialog.Builder(context)
            .setView(view)
            .setNegativeButton("Cancel", null)
            .setPositiveButton(if (existing == null) "Schedule" else "Update") { _, _ ->
                val targetLeadId = fixedLeadId ?: (spLead.selectedItem as? LeadOption)?.id
                if (targetLeadId == null) {
                    SweetDialog.warning(context, "Lead Required", "Please select a lead first.")
                    return@setPositiveButton
                }
                val body = JSONObject().apply {
                    put("lead_id", targetLeadId)
                    put("scheduled_date", pickedDate)
                    put("scheduled_time", pickedTime)
                    put("remind_before_minutes", 15)
                    put("priority", spPriority.selectedItem?.toString() ?: "normal")
                    put("call_type", spCallType.selectedItem?.toString() ?: "phone")
                    put("notes", etNotes.text?.toString()?.trim().orEmpty())
                    if (existing != null) {
                        put("status", spStatus.selectedItem?.toString() ?: existing.status)
                    }
                }
                val loading = SweetDialog.loading(context, "Saving...")
                val cb: (com.amanprojects.crm.core.ApiResult) -> Unit = { res ->
                    loading.dismiss()
                    if (res.ok) {
                        SweetDialog.success(context, "Saved!", res.message) { onSaved() }
                    } else {
                        SweetDialog.error(context, "Error", res.message)
                    }
                }
                if (existing == null) {
                    ApiClient.post(context, AppConfig.API_CALL_SCHEDULES, body, cb)
                } else {
                    ApiClient.put(context, "${AppConfig.API_CALL_SCHEDULES}/${existing.id}", body, cb)
                }
            }
            .create()
        dialog.show()
        com.amanprojects.crm.core.UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 520, widthFraction = 0.94f)
    }
}
