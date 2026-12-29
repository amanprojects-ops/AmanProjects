package com.amanprojects.crm.ui.leads

import android.os.Bundle
import android.view.View
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.databinding.ActivityLeadDetailBinding
import com.amanprojects.crm.ui.calls.CallScheduleDialogHelper
import com.google.android.material.button.MaterialButton
import org.json.JSONArray
import org.json.JSONObject

class LeadDetailActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLeadDetailBinding
    private lateinit var session: SessionManager
    private var leadId: Int = 0
    private var currentLead: JSONObject? = null

    private val statuses = listOf("new", "analyzed", "verified", "contacted", "proposal_sent", "won", "lost", "disqualified")

    private fun statusDisplayLabel(code: String): String = when (code.lowercase()) {
        "won" -> "✓ Work Done (Won)"
        "lost" -> "✕ Not Interested (Lost)"
        "disqualified" -> "⛔ Do Not Contact (DNC)"
        else -> UiUtils.prettyLabel(code)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityLeadDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)
        session = SessionManager(this)

        leadId = intent.getIntExtra("lead_id", 0)
        if (leadId <= 0) {
            finish()
            return
        }

        binding.btnBack.setOnClickListener { finish() }
        binding.btnDeleteLead.visibility = if (session.hasPermission("leads.delete")) View.VISIBLE else View.GONE
        binding.btnDeleteLead.setOnClickListener { confirmDelete() }

        binding.btnChangeStatus.setOnClickListener { showStatusPicker() }
        binding.btnRunAudit.setOnClickListener { runDigitalAudit() }
        binding.btnDownloadPdf.setOnClickListener { downloadAuditPdf() }
        binding.btnCreateProposal.setOnClickListener { showProposalDialog() }
        binding.btnScheduleCall.setOnClickListener {
            val name = currentLead?.optString("business_name") ?: "Lead #$leadId"
            CallScheduleDialogHelper.showCreate(this, leadId, name) { loadLead() }
        }
        binding.btnLogCall.setOnClickListener {
            val d = currentLead ?: return@setOnClickListener
            val name = d.optString("business_name", "Lead #$leadId")
            val phone = d.optString("primary_phone", "").takeIf { it != "null" } ?: ""
            val label = d.optString("crm_label", "").takeIf { it != "null" && it.isNotBlank() }
            com.amanprojects.crm.core.CallWrapUpDialog.show(
                context = this,
                leadId = leadId,
                businessName = name,
                phone = phone,
                currentLabel = label,
                isPostCall = false
            ) { loadLead() }
        }

        // Mark first-time unseen leads as "viewed_not_called" when opened
        ApiClient.post(this, "${AppConfig.API_LEADS}/$leadId/mark-viewed") { /* silent */ }

        loadLead()
    }

    override fun onResume() {
        super.onResume()
        val pendingCall = com.amanprojects.crm.core.CallSessionTracker.consumeIfReady(this)
        if (pendingCall != null) {
            val durationSec = ((System.currentTimeMillis() - pendingCall.startedAtMs) / 1000L).toInt().coerceAtLeast(0)
            com.amanprojects.crm.core.CallWrapUpDialog.show(
                context = this,
                leadId = pendingCall.leadId,
                businessName = pendingCall.businessName,
                phone = pendingCall.phone,
                initialDurationSec = durationSec,
                direction = pendingCall.direction,
                isPostCall = true
            ) { loadLead() }
        }
    }

    private fun loadLead() {
        LoadingHelper.show(binding.pageLoader.root, "Loading profile...")
        ApiClient.get(this, "${AppConfig.API_LEADS}/$leadId") { res ->
            LoadingHelper.hide(binding.pageLoader.root)
            if (!res.ok) {
                SweetDialog.error(this, "Error", res.message) { finish() }
                return@get
            }
            val data = res.json?.optJSONObject("data") ?: return@get
            currentLead = data
            bindLead(data)
        }
    }

    private fun bindLead(d: JSONObject) {
        val name = d.optString("business_name", "Lead")
        val phone = d.optString("primary_phone", "").takeIf { it != "null" } ?: ""
        val email = d.optString("primary_email", "").takeIf { it != "null" } ?: ""
        val website = d.optString("website", "").takeIf { it != "null" } ?: ""
        val mapsUrl = d.optString("maps_url", "")
        val waUrl = d.optString("whatsapp_url", "")
        val status = d.optString("status", "new")
        val crmLabel = d.optString("crm_label", "").takeIf { it != "null" && it.isNotBlank() }
        val labelMeta = com.amanprojects.crm.core.LeadLabelHelper.metaFor(crmLabel, status)
        val callCount = d.optInt("call_count", 0)
        val lastDur = if (d.isNull("last_call_duration_sec")) null else d.optInt("last_call_duration_sec")
        val lastCalled = d.optString("last_called_label", "").takeIf { it != "null" } ?: ""
        val lastRemark = d.optString("last_remark", "").takeIf { it != "null" } ?: ""

        binding.tvHeaderTitle.text = name
        binding.tvName.text = name
        binding.tvMeta.text = "${d.optString("category", "Business").takeIf { it != "null" && it.isNotBlank() } ?: "Business"} · ★ ${d.optDouble("rating", 0.0)} (${d.optInt("review_count", 0)} reviews)"
        binding.tvAddress.text = d.optString("address", "Address not provided").takeIf { it != "null" } ?: "Address not provided"

        binding.btnChangeStatus.text = "${labelMeta.stageName} · ${labelMeta.badgeText}"
        binding.btnChangeStatus.setTextColor(labelMeta.stageTextColor)
        binding.btnChangeStatus.backgroundTintList = android.content.res.ColorStateList.valueOf(labelMeta.stageBgColor)
        binding.tvContactLines.text = buildString {
            append("Phone: ${phone.ifBlank { "N/A" }}\n")
            append("Email: ${email.ifBlank { "N/A" }}\n")
            append("Website: ${website.ifBlank { "None (Hot Opportunity!)" }}\n")
            append("Assigned: ${d.optString("assigned_name", "Unassigned").takeIf { it != "null" && it.isNotBlank() } ?: "Unassigned"}")
            if (callCount > 0 || lastCalled.isNotBlank()) {
                append("\nCalls: $callCount")
                if (lastDur != null && lastDur > 0) append(" · Last: ${com.amanprojects.crm.core.LeadLabelHelper.formatDuration(lastDur)}")
                if (lastCalled.isNotBlank()) append(" ($lastCalled)")
            }
            if (lastRemark.isNotBlank()) {
                append("\nLast Note: $lastRemark")
            }
        }

        binding.btnCall.setOnClickListener { UiUtils.dial(this, phone, leadId, name) }
        binding.btnWhatsApp.setOnClickListener { UiUtils.openWhatsApp(this, waUrl, phone) }
        binding.btnMaps.setOnClickListener { UiUtils.openUrl(this, mapsUrl) }
        binding.btnEmail.setOnClickListener { UiUtils.sendEmail(this, email, "Digital Growth Proposal for $name") }
        binding.btnWebsite.setOnClickListener { UiUtils.openUrl(this, website) }

        bindAudit(d.optJSONObject("latest_analysis") ?: d.optJSONArray("opportunity_analyses")?.optJSONObject(0))
        bindProposals(d.optJSONArray("proposals") ?: JSONArray())
        bindCallLogs(d.optJSONArray("call_logs") ?: JSONArray())
        bindCalls(d.optJSONArray("call_schedules") ?: JSONArray())
    }

    private fun bindAudit(a: JSONObject?) {
        binding.auditScoresContainer.removeAllViews()
        if (a == null) {
            binding.tvAuditSummary.text = "No digital opportunity audit generated yet. Tap 'Run Audit' to score this business."
            return
        }
        binding.tvAuditSummary.text = a.optString("executive_summary", "Digital audit ready.").takeIf { it != "null" } ?: "Digital audit ready."

        val scores = listOf(
            "Overall Opportunity" to a.optInt("overall_score", 0),
            "Website Health" to a.optInt("web_score", 0),
            "Mobile Readiness" to a.optInt("mobile_score", 0),
            "SEO Strength" to a.optInt("seo_score", 0),
            "Reputation Score" to a.optInt("reputation_score", 0)
        )
        scores.forEach { (label, score) ->
            val tv = TextView(this).apply {
                text = "$label: $score / 100"
                textSize = 12f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_primary))
            }
            val bar = ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal).apply {
                max = 100
                progress = score.coerceIn(0, 100)
                setPadding(0, 4, 0, 12)
            }
            binding.auditScoresContainer.addView(tv)
            binding.auditScoresContainer.addView(bar)
        }
    }

    private fun bindProposals(arr: JSONArray) {
        binding.proposalsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.proposalsContainer.addView(TextView(this).apply {
                text = "No proposals yet. Tap '+ Draft' to generate one."
                textSize = 12f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_muted))
            })
            return
        }
        val canApprove = session.hasPermission("leads.proposals.approve")
        for (i in 0 until arr.length()) {
            val p = arr.optJSONObject(i) ?: continue
            val pId = p.optInt("id")
            val pStatus = p.optString("status", "draft")
            val row = LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                setBackgroundResource(R.drawable.bg_input_box)
                val pad = (12 * resources.displayMetrics.density).toInt()
                setPadding(pad, pad, pad, pad)
            }
            row.addView(TextView(this).apply {
                text = "${p.optString("proposal_number", "#$pId")} · ${UiUtils.prettyLabel(pStatus)}"
                textSize = 12f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(UiUtils.statusColor(this@LeadDetailActivity, pStatus))
            })
            row.addView(TextView(this).apply {
                text = "${p.optString("title", "Proposal")} — ${p.optString("currency", "INR")} ${p.optString("total_amount", "0")}"
                textSize = 13f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_primary))
            })
            if (canApprove && pStatus != "approved") {
                val btn = MaterialButton(this).apply {
                    text = "Approve Proposal"
                    isAllCaps = false
                    setOnClickListener { approveProposal(pId) }
                }
                row.addView(btn)
            }
            val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                bottomMargin = (8 * resources.displayMetrics.density).toInt()
            }
            binding.proposalsContainer.addView(row, lp)
        }
    }

    private fun bindCalls(arr: JSONArray) {
        binding.callsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.callsContainer.addView(TextView(this).apply {
                text = "No follow-up calls scheduled."
                textSize = 12f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_muted))
            })
            return
        }
        for (i in 0 until arr.length()) {
            val s = arr.optJSONObject(i) ?: continue
            val row = LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                setBackgroundResource(R.drawable.bg_input_box)
                val pad = (10 * resources.displayMetrics.density).toInt()
                setPadding(pad, pad, pad, pad)
            }
            val status = s.optString("status", "pending")
            row.addView(TextView(this).apply {
                text = "${s.optString("scheduled_at_label")} · ${UiUtils.prettyLabel(status)}"
                textSize = 12f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(UiUtils.statusColor(this@LeadDetailActivity, status))
            })
            val notes = s.optString("notes", "")
            if (notes.isNotBlank()) {
                row.addView(TextView(this).apply {
                    text = notes
                    textSize = 12f
                    setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_secondary))
                })
            }
            val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                bottomMargin = (8 * resources.displayMetrics.density).toInt()
            }
            binding.callsContainer.addView(row, lp)
        }
    }

    private fun bindCallLogs(arr: JSONArray) {
        binding.callLogsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.callLogsContainer.addView(TextView(this).apply {
                text = "No calls or remark notes logged yet. Tap '+ Log / Note' or call this lead."
                textSize = 12f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_muted))
            })
            return
        }
        for (i in 0 until arr.length()) {
            val log = arr.optJSONObject(i) ?: continue
            val meta = com.amanprojects.crm.core.LeadLabelHelper.metaFor(log.optString("label"))
            val row = LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                setBackgroundResource(R.drawable.bg_input_box)
                val pad = UiUtils.dpToPx(this@LeadDetailActivity, 10)
                setPadding(pad, pad, pad, pad)
            }
            val dir = if (log.optString("direction") == "inbound") "↙ Incoming" else "↗ Outgoing"
            val dur = log.optString("duration_formatted", com.amanprojects.crm.core.LeadLabelHelper.formatDuration(log.optInt("duration_seconds", 0)))
            row.addView(TextView(this).apply {
                text = "${meta.badgeText} · $dir ($dur)"
                textSize = 12f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(meta.textColor)
            })
            row.addView(TextView(this).apply {
                text = "${log.optString("started_at_label")} · by ${log.optString("user_name", "Team")}"
                textSize = 11f
                setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_muted))
            })
            val remark = log.optString("remark", "").takeIf { it != "null" } ?: ""
            if (remark.isNotBlank()) {
                row.addView(TextView(this).apply {
                    text = "📝 $remark"
                    textSize = 12.5f
                    setTextColor(ContextCompat.getColor(this@LeadDetailActivity, R.color.text_primary))
                    setPadding(0, UiUtils.dpToPx(this@LeadDetailActivity, 4), 0, 0)
                })
            }
            val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                bottomMargin = UiUtils.dpToPx(this@LeadDetailActivity, 8)
            }
            binding.callLogsContainer.addView(row, lp)
        }
    }

    private fun showStatusPicker() {
        val d = currentLead ?: return
        val name = d.optString("business_name", "Lead #$leadId")
        val phone = d.optString("primary_phone", "").takeIf { it != "null" } ?: ""
        val label = d.optString("crm_label", "").takeIf { it != "null" && it.isNotBlank() }
        com.amanprojects.crm.core.CallWrapUpDialog.show(
            context = this,
            leadId = leadId,
            businessName = name,
            phone = phone,
            currentLabel = label,
            isPostCall = false
        ) { loadLead() }
    }

    private fun runDigitalAudit() {
        val loading = SweetDialog.loading(this, "Running digital audit...")
        ApiClient.post(this, "${AppConfig.API_LEADS}/$leadId/analyze") { res ->
            loading.dismiss()
            if (res.ok) {
                SweetDialog.success(this, "Audit Complete!", "Digital opportunity score refreshed.") { loadLead() }
            } else {
                SweetDialog.error(this, "Audit Failed", res.message)
            }
        }
    }

    private fun downloadAuditPdf() {
        val loading = SweetDialog.loading(this, "Generating Audit PDF...")
        ApiClient.downloadFile(this, "${AppConfig.API_LEADS}/$leadId/audit/pdf", "audit-lead-$leadId.pdf") { ok, file, msg ->
            loading.dismiss()
            if (ok && file != null) {
                UiUtils.openPdf(this, file)
            } else {
                SweetDialog.error(this, "PDF Error", msg)
            }
        }
    }

    private fun showProposalDialog() {
        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            val pad = (20 * resources.displayMetrics.density).toInt()
            setPadding(pad, pad / 2, pad, 0)
        }
        val etTitle = EditText(this).apply {
            hint = "Proposal Title (optional)"
        }
        val etDiscount = EditText(this).apply {
            hint = "Discount amount (e.g. 0)"
            inputType = android.text.InputType.TYPE_CLASS_NUMBER or android.text.InputType.TYPE_NUMBER_FLAG_DECIMAL
        }
        container.addView(etTitle)
        container.addView(etDiscount)

        val dialog = AlertDialog.Builder(this)
            .setTitle("Create Proposal Draft")
            .setView(container)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Generate Draft") { _, _ ->
                val body = JSONObject().apply {
                    etTitle.text?.toString()?.trim()?.takeIf { it.isNotEmpty() }?.let { put("title", it) }
                    put("currency", "INR")
                    put("discount_amount", etDiscount.text?.toString()?.toDoubleOrNull() ?: 0.0)
                }
                val loading = SweetDialog.loading(this, "Generating proposal...")
                ApiClient.post(this, "${AppConfig.API_LEADS}/$leadId/proposals", body) { res ->
                    loading.dismiss()
                    if (res.ok) {
                        SweetDialog.success(this, "Proposal Created!", "Draft proposal generated successfully.") { loadLead() }
                    } else {
                        SweetDialog.error(this, "Failed", res.message)
                    }
                }
            }
            .create()
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 480, widthFraction = 0.92f)
    }

    private fun approveProposal(proposalId: Int) {
        SweetDialog.confirm(this, "Approve Proposal?", "Mark this proposal as approved for client delivery.", "Approve") {
            ApiClient.post(this, "${AppConfig.API_LEADS}/$leadId/proposals/$proposalId/approve") { res ->
                if (res.ok) {
                    SweetDialog.success(this, "Approved!", res.message) { loadLead() }
                } else {
                    SweetDialog.error(this, "Failed", res.message)
                }
            }
        }
    }

    private fun confirmDelete() {
        SweetDialog.confirm(this, "Delete Lead?", "This lead will be archived from your active pipeline.", "Delete", isDestructive = true) {
            ApiClient.delete(this, "${AppConfig.API_LEADS}/$leadId") { res ->
                if (res.ok) {
                    SweetDialog.success(this, "Deleted", res.message) { finish() }
                } else {
                    SweetDialog.error(this, "Error", res.message)
                }
            }
        }
    }
}
