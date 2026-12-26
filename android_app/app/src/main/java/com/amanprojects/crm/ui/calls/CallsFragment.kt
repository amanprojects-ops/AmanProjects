package com.amanprojects.crm.ui.calls

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.data.CallScheduleItem
import com.amanprojects.crm.databinding.FragmentCallsBinding
import com.amanprojects.crm.ui.leads.LeadDetailActivity
import com.google.android.material.button.MaterialButton
import com.google.android.material.chip.Chip
import org.json.JSONArray
import org.json.JSONObject

class CallsFragment : Fragment() {

    private var _binding: FragmentCallsBinding? = null
    private val binding get() = _binding!!

    private val items = mutableListOf<CallScheduleItem>()
    private var currentFilter = "today_and_overdue"
    private lateinit var adapter: CallsAdapter

    private val filters = listOf(
        "today_and_overdue" to "Today & Overdue",
        "overdue" to "Overdue",
        "today" to "Today",
        "tomorrow" to "Tomorrow",
        "upcoming" to "Upcoming",
        "completed" to "Completed",
        "all" to "All"
    )

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentCallsBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        adapter = CallsAdapter()
        binding.rvCalls.layoutManager = GridLayoutManager(requireContext(), UiUtils.gridSpan(requireContext(), 2))
        binding.rvCalls.adapter = adapter

        filters.forEachIndexed { idx, (key, label) ->
            val chip = Chip(requireContext()).apply {
                id = View.generateViewId()
                text = label
                isCheckable = true
                isChecked = idx == 0
                setOnClickListener {
                    currentFilter = key
                    loadCalls()
                }
            }
            binding.chipGroupCalls.addView(chip)
        }

        binding.swipeRefresh.setOnRefreshListener { loadCalls() }
        binding.fabAddCall.setOnClickListener { loadLeadOptionsAndShowCreate() }

        loadCalls()
    }

    private var isFirstLoad = true

    private fun loadCalls() {
        val ctx = context ?: return
        if (isFirstLoad) {
            LoadingHelper.show(binding.pageLoader.root, "Loading call schedules...")
        } else {
            binding.swipeRefresh.isRefreshing = true
        }
        ApiClient.get(ctx, "${AppConfig.API_CALL_SCHEDULES}?filter=$currentFilter") { res ->
            val b = _binding ?: return@get
            isFirstLoad = false
            LoadingHelper.hide(b.pageLoader.root)
            b.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(ctx, "Error", res.message)
                return@get
            }
            val data = res.json?.optJSONObject("data") ?: return@get
            val s = data.optJSONObject("stats") ?: JSONObject()
            b.tvCallStatsLine.text = "Overdue: ${s.optInt("overdue")} · Today: ${s.optInt("today")} · Tomorrow: ${s.optInt("tomorrow")} · Upcoming: ${s.optInt("upcoming")} · Done: ${s.optInt("completed_today")}"

            items.clear()
            val arr = data.optJSONArray("schedules") ?: JSONArray()
            for (i in 0 until arr.length()) {
                arr.optJSONObject(i)?.let { items.add(CallScheduleItem.fromJson(it)) }
            }
            b.tvEmpty.visibility = if (items.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun loadLeadOptionsAndShowCreate() {
        val ctx = context ?: return
        val loading = SweetDialog.loading(ctx, "Loading leads...")
        ApiClient.get(ctx, "${AppConfig.API_LEADS}?per_page=100") { res ->
            loading.dismiss()
            if (!res.ok) {
                SweetDialog.error(ctx, "Error", res.message)
                return@get
            }
            val arr = res.json?.optJSONObject("data")?.optJSONArray("data") ?: JSONArray()
            val options = mutableListOf<LeadOption>()
            for (i in 0 until arr.length()) {
                val l = arr.optJSONObject(i) ?: continue
                options.add(LeadOption(l.optInt("id"), l.optString("business_name", "Lead")))
            }
            if (options.isEmpty()) {
                SweetDialog.warning(ctx, "No Leads", "No leads available to schedule a call for.")
                return@get
            }
            CallScheduleDialogHelper.showCreate(ctx, leadOptions = options) { loadCalls() }
        }
    }

    private fun markCompleted(item: CallScheduleItem) {
        val ctx = context ?: return
        val body = JSONObject().put("status", "completed")
        ApiClient.patch(ctx, "${AppConfig.API_CALL_SCHEDULES}/${item.id}/status", body) { res ->
            if (res.ok) {
                SweetDialog.success(ctx, "Completed!", "Call marked as completed.") { loadCalls() }
            } else {
                SweetDialog.error(ctx, "Error", res.message)
            }
        }
    }

    private inner class CallsAdapter : RecyclerView.Adapter<CallsAdapter.VH>() {

        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvWhen: TextView = v.findViewById(R.id.tvWhen)
            val tvStatus: TextView = v.findViewById(R.id.tvStatus)
            val tvBusiness: TextView = v.findViewById(R.id.tvBusiness)
            val tvMeta: TextView = v.findViewById(R.id.tvMeta)
            val tvNotes: TextView = v.findViewById(R.id.tvNotes)
            val btnCall: MaterialButton = v.findViewById(R.id.btnCall)
            val btnWA: MaterialButton = v.findViewById(R.id.btnWhatsApp)
            val btnDone: MaterialButton = v.findViewById(R.id.btnDone)
            val btnEdit: MaterialButton = v.findViewById(R.id.btnEdit)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): VH {
            val v = LayoutInflater.from(parent.context).inflate(R.layout.item_call_card, parent, false)
            return VH(v)
        }

        override fun getItemCount(): Int = items.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val ctx = h.itemView.context
            val item = items[position]

            h.tvWhen.text = "${if (item.isOverdue) "OVERDUE · " else ""}${item.scheduledDateLabel} · ${item.scheduledTimeLabel}"
            h.tvWhen.setTextColor(
                ContextCompat.getColor(ctx, if (item.isOverdue) R.color.status_danger else R.color.brand_primary)
            )
            h.tvStatus.text = UiUtils.prettyLabel(item.status)
            h.tvStatus.setTextColor(UiUtils.statusColor(ctx, item.status))
            h.tvBusiness.text = item.businessName
            h.tvBusiness.setOnClickListener {
                startActivity(Intent(ctx, LeadDetailActivity::class.java).putExtra("lead_id", item.leadId))
            }
            h.tvMeta.text = listOfNotNull(
                item.phone.takeIf { it.isNotBlank() },
                "Priority: ${UiUtils.prettyLabel(item.priority)}",
                UiUtils.prettyLabel(item.callType)
            ).joinToString(" · ")

            if (item.notes.isNotBlank()) {
                h.tvNotes.visibility = View.VISIBLE
                h.tvNotes.text = item.notes
            } else {
                h.tvNotes.visibility = View.GONE
            }

            h.btnCall.setOnClickListener { UiUtils.dial(ctx, item.phone) }
            h.btnWA.setOnClickListener { UiUtils.openWhatsApp(ctx, item.whatsappUrl, item.phone) }
            h.btnDone.isEnabled = item.status != "completed"
            h.btnDone.setOnClickListener { markCompleted(item) }
            h.btnEdit.setOnClickListener { CallScheduleDialogHelper.showEdit(ctx, item) { loadCalls() } }
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
