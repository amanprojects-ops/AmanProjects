adpackage com.amanprojects.crm.ui.leads

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.inputmethod.EditorInfo
import android.widget.CheckBox
import android.widget.LinearLayout
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.data.LeadSummary
import com.amanprojects.crm.data.StaffMember
import com.amanprojects.crm.databinding.FragmentLeadsBinding
import com.amanprojects.crm.ui.calls.CallScheduleDialogHelper
import com.google.android.material.button.MaterialButton
import com.google.android.material.chip.Chip
import org.json.JSONArray
import org.json.JSONObject
import java.net.URLEncoder

class LeadsFragment : Fragment() {

    private var _binding: FragmentLeadsBinding? = null
    private val binding get() = _binding!!
    private lateinit var session: SessionManager

    private val leads = mutableListOf<LeadSummary>()
    private val selectedIds = mutableSetOf<Int>()
    private val expandedIds = mutableSetOf<Int>()
    private val staffList = mutableListOf<StaffMember>()

    private var currentGroup = "all"
    private var currentPage = 1
    private var lastPage = 1
    private var canAssign = false
    private var canDelete = false
    private lateinit var adapter: LeadsAdapter

    private val filterOptions = listOf(
        "all" to "Active Leads",
        "hot_opportunity" to "Hot (No Web)",
        "in_mobile" to "IN Mobile",
        "no_mobile" to "No Mobile",
        "no_email" to "No Email",
        "no_website" to "No Website",
        "audited" to "Audited",
        "not_audited" to "Not Audited",
        "won" to "✓ Work Done",
        "lost" to "✕ Not Interested",
        "do_not_contact" to "⛔ DNC / Blocked",
        "closed_dnc" to "All Closed / DNC"
    )

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentLeadsBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        session = SessionManager(requireContext())
        canAssign = session.hasPermission("leads.assign")
        canDelete = session.hasPermission("leads.delete")

        adapter = LeadsAdapter()
        binding.rvLeads.layoutManager = GridLayoutManager(requireContext(), UiUtils.gridSpan(requireContext(), 2))
        binding.rvLeads.adapter = adapter

        filterOptions.forEachIndexed { idx, (key, label) ->
            val chip = Chip(requireContext()).apply {
                id = View.generateViewId()
                text = label
                isCheckable = true
                isChecked = idx == 0
                setOnClickListener {
                    currentGroup = key
                    loadLeads(reset = true)
                }
            }
            binding.chipGroupFilters.addView(chip)
        }

        binding.etSearch.setOnEditorActionListener { _, actionId, _ ->
            if (actionId == EditorInfo.IME_ACTION_SEARCH) {
                loadLeads(reset = true)
                true
            } else false
        }

        binding.swipeRefresh.setOnRefreshListener { loadLeads(reset = true, fromSwipe = true) }
        binding.btnLoadMore.setOnClickListener {
            if (currentPage < lastPage) {
                currentPage++
                loadLeads(reset = false, fromSwipe = false)
            }
        }

        binding.btnBulkAssign.visibility = if (canAssign) View.VISIBLE else View.GONE
        binding.btnBulkDelete.visibility = if (canDelete) View.VISIBLE else View.GONE
        binding.btnBulkAssign.setOnClickListener { showBulkAssignDialog() }
        binding.btnBulkDelete.setOnClickListener { confirmBulkDelete() }

        loadLeads(reset = true)
    }

    private fun loadLeads(reset: Boolean, fromSwipe: Boolean = false) {
        val ctx = context ?: return
        if (reset) {
            currentPage = 1
            selectedIds.clear()
            updateBulkBar()
        }
        if (!fromSwipe) {
            LoadingHelper.show(binding.pageLoader.root, if (reset) "Loading leads..." else "Loading more leads...")
        }

        val search = URLEncoder.encode(binding.etSearch.text?.toString()?.trim().orEmpty(), "UTF-8")
        val endpoint = "${AppConfig.API_LEADS}?quick_group=$currentGroup&search=$search&page=$currentPage&per_page=15"

        ApiClient.get(ctx, endpoint) { res ->
            val b = _binding ?: return@get
            LoadingHelper.hide(b.pageLoader.root)
            b.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(ctx, "Failed to Load Leads", res.message)
                return@get
            }
            val data = res.json?.optJSONObject("data") ?: return@get
            if (reset) leads.clear()

            val arr = data.optJSONArray("data") ?: JSONArray()
            for (i in 0 until arr.length()) {
                arr.optJSONObject(i)?.let { leads.add(LeadSummary.fromJson(it)) }
            }

            data.optJSONObject("permissions")?.let { p ->
                canAssign = p.optBoolean("can_assign", canAssign)
                canDelete = p.optBoolean("can_delete", canDelete)
                b.btnBulkAssign.visibility = if (canAssign) View.VISIBLE else View.GONE
                b.btnBulkDelete.visibility = if (canDelete) View.VISIBLE else View.GONE
            }

            val staffArr = data.optJSONArray("staff_list")
            if (staffArr != null) {
                staffList.clear()
                for (i in 0 until staffArr.length()) {
                    val s = staffArr.optJSONObject(i) ?: continue
                    staffList.add(StaffMember(s.optInt("id"), s.optString("name"), s.optString("email")))
                }
            }

            lastPage = data.optInt("last_page", 1)
            val total = data.optInt("total", leads.size)
            b.tvLeadCount.text = total.toString()
            b.tvEmpty.visibility = if (leads.isEmpty()) View.VISIBLE else View.GONE
            b.btnLoadMore.visibility = if (currentPage < lastPage) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun updateBulkBar() {
        val b = _binding ?: return
        if (selectedIds.isNotEmpty() && (canAssign || canDelete)) {
            b.bulkActionBar.visibility = View.VISIBLE
            b.tvSelectedCount.text = "${selectedIds.size} selected"
        } else {
            b.bulkActionBar.visibility = View.GONE
        }
    }

    private fun showBulkAssignDialog() {
        val ctx = context ?: return
        if (staffList.isEmpty()) {
            SweetDialog.warning(ctx, "No Staff", "No team members available to assign.")
            return
        }
        val names = (listOf("Unassign (No Owner)") + staffList.map { "${it.name} (${it.email})" }).toTypedArray()
        AlertDialog.Builder(ctx)
            .setTitle("Assign ${selectedIds.size} Lead(s)")
            .setItems(names) { _, which ->
                val userId: Any = if (which == 0) JSONObject.NULL else staffList[which - 1].id
                val body = JSONObject().apply {
                    put("lead_ids", JSONArray(selectedIds.toList()))
                    put("assigned_user_id", userId)
                }
                val loading = SweetDialog.loading(ctx, "Assigning...")
                ApiClient.post(ctx, AppConfig.API_LEADS_BULK_ASSIGN, body) { res ->
                    loading.dismiss()
                    if (res.ok) {
                        SweetDialog.success(ctx, "Assigned!", res.message) { loadLeads(reset = true) }
                    } else {
                        SweetDialog.error(ctx, "Failed", res.message)
                    }
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun confirmBulkDelete() {
        val ctx = context ?: return
        SweetDialog.confirm(
            ctx,
            "Delete ${selectedIds.size} Lead(s)?",
            "Selected leads will be moved to archive safely.",
            confirmText = "Delete",
            isDestructive = true
        ) {
            val body = JSONObject().apply {
                put("lead_ids", JSONArray(selectedIds.toList()))
            }
            val loading = SweetDialog.loading(ctx, "Deleting...")
            ApiClient.post(ctx, AppConfig.API_LEADS_BULK_DELETE, body) { res ->
                loading.dismiss()
                if (res.ok) {
                    SweetDialog.success(ctx, "Deleted!", res.message) { loadLeads(reset = true) }
                } else {
                    SweetDialog.error(ctx, "Failed", res.message)
                }
            }
        }
    }

    private inner class LeadsAdapter : RecyclerView.Adapter<LeadsAdapter.VH>() {

        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val cbSelect: CheckBox = v.findViewById(R.id.cbSelect)
            val headerRow: LinearLayout = v.findViewById(R.id.headerRow)
            val tvName: TextView = v.findViewById(R.id.tvBusinessName)
            val tvMeta: TextView = v.findViewById(R.id.tvCategoryMeta)
            val tvStatus: TextView = v.findViewById(R.id.tvStatusBadge)
            val tvBadgePhone: TextView = v.findViewById(R.id.tvBadgePhone)
            val tvBadgeWebsite: TextView = v.findViewById(R.id.tvBadgeWebsite)
            val tvBadgeScore: TextView = v.findViewById(R.id.tvBadgeScore)
            val tvNextCall: TextView = v.findViewById(R.id.tvNextCallPill)
            val expand: LinearLayout = v.findViewById(R.id.expandContainer)
            val tvPhone: TextView = v.findViewById(R.id.tvPhone)
            val tvEmail: TextView = v.findViewById(R.id.tvEmail)
            val tvAddress: TextView = v.findViewById(R.id.tvAddress)
            val tvAssigned: TextView = v.findViewById(R.id.tvAssigned)
            val btnCall: MaterialButton = v.findViewById(R.id.btnCall)
            val btnWA: MaterialButton = v.findViewById(R.id.btnWhatsApp)
            val btnMark: MaterialButton = v.findViewById(R.id.btnMarkStatus)
            val btnSchedule: MaterialButton = v.findViewById(R.id.btnSchedule)
            val btnProfile: MaterialButton = v.findViewById(R.id.btnProfile)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): VH {
            val v = LayoutInflater.from(parent.context).inflate(R.layout.item_lead_card, parent, false)
            return VH(v)
        }

        override fun getItemCount(): Int = leads.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val ctx = h.itemView.context
            val lead = leads[position]

            h.cbSelect.visibility = if (canAssign || canDelete) View.VISIBLE else View.GONE
            h.cbSelect.setOnCheckedChangeListener(null)
            h.cbSelect.isChecked = selectedIds.contains(lead.id)
            h.cbSelect.setOnCheckedChangeListener { _, checked ->
                if (checked) selectedIds.add(lead.id) else selectedIds.remove(lead.id)
                updateBulkBar()
            }

            h.tvName.text = lead.businessName
            h.tvMeta.text = listOfNotNull(
                lead.category.takeIf { it.isNotBlank() },
                "★ ${lead.rating} (${lead.reviewCount})"
            ).joinToString(" · ")

            h.tvStatus.text = when (lead.status.lowercase()) {
                "won" -> "✓ Work Done"
                "lost" -> "✕ Not Interested"
                "disqualified" -> "⛔ DNC"
                else -> UiUtils.prettyLabel(lead.status)
            }
            h.tvStatus.setTextColor(UiUtils.statusColor(ctx, lead.status))

            // Prominent effort-saving warning on closed / DNC leads
            val closedWarning = when (lead.status.lowercase()) {
                "disqualified" -> "⛔ DO NOT CONTACT — Skip this client"
                "lost" -> "✕ NOT INTERESTED — Closed (No follow-up)"
                "won" -> "✓ WORK DONE — Already converted"
                else -> null
            }

            h.tvBadgePhone.text = when {
                lead.isIndianMobile -> "IN Mobile"
                lead.phone.isNotBlank() -> "Landline"
                else -> "No Phone"
            }
            h.tvBadgePhone.setTextColor(
                ContextCompat.getColor(
                    ctx,
                    if (lead.isIndianMobile) R.color.status_success else if (lead.phone.isNotBlank()) R.color.status_info else R.color.status_danger
                )
            )

            h.tvBadgeWebsite.text = if (lead.website.isNotBlank()) "Has Website" else "No Website"
            h.tvBadgeWebsite.setTextColor(
                ContextCompat.getColor(ctx, if (lead.website.isNotBlank()) R.color.brand_primary else R.color.status_warning)
            )

            if (lead.overallScore != null) {
                h.tvBadgeScore.visibility = View.VISIBLE
                h.tvBadgeScore.text = "Score: ${lead.overallScore}"
                h.tvBadgeScore.setTextColor(ContextCompat.getColor(ctx, R.color.brand_primary_dark))
            } else {
                h.tvBadgeScore.visibility = View.GONE
            }

            if (closedWarning != null) {
                h.tvNextCall.visibility = View.VISIBLE
                h.tvNextCall.text = closedWarning
                h.tvNextCall.setTextColor(UiUtils.statusColor(ctx, lead.status))
            } else if (lead.nextCallLabel.isNotBlank()) {
                h.tvNextCall.visibility = View.VISIBLE
                h.tvNextCall.text = "${if (lead.nextCallOverdue) "OVERDUE" else "Call"}: ${lead.nextCallLabel}"
                h.tvNextCall.setTextColor(
                    ContextCompat.getColor(ctx, if (lead.nextCallOverdue) R.color.status_danger else R.color.status_warning)
                )
            } else {
                h.tvNextCall.visibility = View.GONE
            }

            val isExpanded = expandedIds.contains(lead.id)
            h.expand.visibility = if (isExpanded) View.VISIBLE else View.GONE
            h.headerRow.setOnClickListener {
                if (expandedIds.contains(lead.id)) expandedIds.remove(lead.id) else expandedIds.add(lead.id)
                val pos = h.bindingAdapterPosition
                if (pos != RecyclerView.NO_POSITION) notifyItemChanged(pos)
            }

            h.tvPhone.text = "Phone: ${lead.phone.ifBlank { "N/A" }}"
            h.tvEmail.text = "Email: ${lead.email.ifBlank { "N/A" }}"
            h.tvAddress.text = "Address: ${lead.address.ifBlank { "N/A" }}"
            h.tvAssigned.text = "Owner: ${lead.assignedName.ifBlank { "Unassigned" }}"

            h.btnCall.setOnClickListener { UiUtils.dial(ctx, lead.phone) }
            h.btnWA.setOnClickListener { UiUtils.openWhatsApp(ctx, lead.whatsappUrl, lead.phone) }
            h.btnMark.setOnClickListener { showQuickMarkDialog(ctx, lead) }
            h.btnSchedule.setOnClickListener {
                CallScheduleDialogHelper.showCreate(ctx, lead.id, lead.businessName) {
                    loadLeads(reset = true)
                }
            }
            h.btnProfile.setOnClickListener {
                startActivity(Intent(ctx, LeadDetailActivity::class.java).putExtra("lead_id", lead.id))
            }
        }
    }

    private fun showQuickMarkDialog(ctx: android.content.Context, lead: LeadSummary) {
        val options = listOf(
            "contacted" to "📞 Baat Hui (Contacted)",
            "verified" to "👍 Interested / Verified",
            "proposal_sent" to "📄 Proposal Sent",
            "won" to "🎉 Kaam Hua (Won)",
            "lost" to "✕ Baat Nahi Bani (Not Interested)",
            "disqualified" to "⛔ Do Not Contact (DNC & Block)",
            "new" to "↺ Reopen as New"
        )
        val labels = options.map { it.second }.toTypedArray()
        val dialog = AlertDialog.Builder(ctx)
            .setTitle("Mark Lead: ${lead.businessName}")
            .setItems(labels) { _, which ->
                val status = options[which].first
                val body = JSONObject().put("status", status)
                val loading = SweetDialog.loading(ctx, "Updating label...")
                ApiClient.patch(ctx, "${AppConfig.API_LEADS}/${lead.id}/status", body) { res ->
                    loading.dismiss()
                    if (res.ok) {
                        val note = when (status) {
                            "disqualified" -> "\n\nMoved to DNC & permanently blocked from future syncs."
                            "won", "lost" -> "\n\nMoved out of Active Leads queue."
                            else -> ""
                        }
                        SweetDialog.success(ctx, "Marked!", res.message + note) {
                            loadLeads(reset = true)
                        }
                    } else {
                        SweetDialog.error(ctx, "Error", res.message)
                    }
                }
            }
            .setNegativeButton("Cancel", null)
            .create()
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 440, widthFraction = 0.92f)
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
