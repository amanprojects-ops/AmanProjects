package com.amanprojects.crm.ui.dashboard

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.GridLayout
import android.widget.LinearLayout
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.databinding.FragmentDashboardBinding
import com.amanprojects.crm.ui.leads.LeadDetailActivity
import com.google.android.material.card.MaterialCardView
import org.json.JSONArray
import org.json.JSONObject

class DashboardFragment : Fragment() {

    private var _binding: FragmentDashboardBinding? = null
    private val binding get() = _binding!!
    private lateinit var session: SessionManager

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentDashboardBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        session = SessionManager(requireContext())
        binding.tvWelcome.text = "Hello, ${session.getUserName().substringBefore(' ')}!"
        binding.tvSubtitle.text = "${session.getPrimaryRoleLabel()} · ${AppConfig.getBaseUrl(requireContext())}"

        val cols = if (UiUtils.isTablet(requireContext())) 4 else 2
        binding.kpiGrid.columnCount = cols

        binding.btnQuickLeads.setOnClickListener {
            (activity as? MainActivity)?.selectNavTab(R.id.nav_leads)
        }
        binding.btnQuickCalls.setOnClickListener {
            (activity as? MainActivity)?.selectNavTab(R.id.nav_calls)
        }

        binding.swipeRefresh.setOnRefreshListener { loadDashboard() }
        loadDashboard()
    }

    private fun loadDashboard() {
        val ctx = context ?: return
        binding.swipeRefresh.isRefreshing = true
        ApiClient.get(ctx, AppConfig.API_DASHBOARD) { res ->
            val b = _binding ?: return@get
            b.swipeRefresh.isRefreshing = false
            if (!res.ok) return@get
            val data = res.json?.optJSONObject("data") ?: return@get
            renderKpis(data.optJSONObject("kpis") ?: JSONObject())
            renderDueCalls(data.optJSONArray("due_reminders") ?: JSONArray())
            renderRecentLeads(data.optJSONArray("recent_leads") ?: JSONArray())
        }
    }

    private fun renderKpis(k: JSONObject) {
        val ctx = context ?: return
        binding.kpiGrid.removeAllViews()
        val items = mutableListOf(
            Triple("Total Leads", k.optInt("total_leads").toString(), R.color.brand_primary),
            Triple("Hot Opp (No Web)", k.optInt("hot_opportunities").toString(), R.color.status_warning),
            Triple("Overdue Calls", k.optInt("overdue_calls").toString(), R.color.status_danger),
            Triple("Today Calls", k.optInt("today_calls").toString(), R.color.status_info),
            Triple("Audited Leads", k.optInt("audited_leads").toString(), R.color.status_success),
            Triple("Unread Inquiries", k.optInt("unread_contacts").toString(), R.color.brand_accent)
        )
        if (k.has("team_users") && !k.isNull("team_users")) {
            items.add(Triple("Team Users", k.optInt("team_users").toString(), R.color.brand_primary_dark))
            items.add(Triple("Projects / Posts", "${k.optInt("projects")} / ${k.optInt("posts")}", R.color.text_primary))
        }

        val cols = binding.kpiGrid.columnCount
        val pad = (12 * resources.displayMetrics.density).toInt()
        val margin = (5 * resources.displayMetrics.density).toInt()

        items.forEachIndexed { idx, (label, value, colorRes) ->
            val card = MaterialCardView(ctx).apply {
                radius = 14f * resources.displayMetrics.density
                cardElevation = 2f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
            }
            val inner = LinearLayout(ctx).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(pad, pad, pad, pad)
            }
            val tvVal = TextView(ctx).apply {
                text = value
                textSize = if (UiUtils.isTablet(ctx)) 24f else 21f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(ctx, colorRes))
            }
            val tvLbl = TextView(ctx).apply {
                text = label
                textSize = 11.5f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            }
            inner.addView(tvVal)
            inner.addView(tvLbl)
            card.addView(inner)

            val lp = GridLayout.LayoutParams(
                GridLayout.spec(idx / cols),
                GridLayout.spec(idx % cols, 1f)
            ).apply {
                width = 0
                setMargins(margin, margin, margin, margin)
            }
            binding.kpiGrid.addView(card, lp)
        }
    }

    private fun renderDueCalls(arr: JSONArray) {
        val ctx = context ?: return
        binding.dueCallsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.dueCallsContainer.addView(emptyCard("All caught up! No overdue or due calls right now."))
            return
        }
        val pad = (12 * resources.displayMetrics.density).toInt()
        val mb = (8 * resources.displayMetrics.density).toInt()
        for (i in 0 until arr.length()) {
            val s = arr.optJSONObject(i) ?: continue
            val isOverdue = s.optBoolean("is_overdue")
            val leadId = s.optInt("lead_id")
            val card = MaterialCardView(ctx).apply {
                radius = 14f * resources.displayMetrics.density
                cardElevation = 1.5f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
                setOnClickListener {
                    startActivity(Intent(ctx, LeadDetailActivity::class.java).putExtra("lead_id", leadId))
                }
            }
            val inner = LinearLayout(ctx).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(pad, pad, pad, pad)
            }
            inner.addView(TextView(ctx).apply {
                text = "${if (isOverdue) "OVERDUE · " else "TODAY · "}${s.optString("scheduled_at")}"
                textSize = 11f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(ctx, if (isOverdue) R.color.status_danger else R.color.status_warning))
            })
            inner.addView(TextView(ctx).apply {
                text = s.optString("business_name")
                textSize = 15f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(ctx, R.color.text_primary))
            })
            inner.addView(TextView(ctx).apply {
                text = s.optString("phone").ifBlank { "Tap to open lead profile" }
                textSize = 12f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            })
            card.addView(inner)
            val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                bottomMargin = mb
            }
            binding.dueCallsContainer.addView(card, lp)
        }
    }

    private fun renderRecentLeads(arr: JSONArray) {
        val ctx = context ?: return
        binding.recentLeadsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.recentLeadsContainer.addView(emptyCard("No leads available yet."))
            return
        }
        val pad = (12 * resources.displayMetrics.density).toInt()
        val mb = (8 * resources.displayMetrics.density).toInt()
        for (i in 0 until arr.length()) {
            val l = arr.optJSONObject(i) ?: continue
            val leadId = l.optInt("id")
            val card = MaterialCardView(ctx).apply {
                radius = 14f * resources.displayMetrics.density
                cardElevation = 1.5f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
                setOnClickListener {
                    startActivity(Intent(ctx, LeadDetailActivity::class.java).putExtra("lead_id", leadId))
                }
            }
            val inner = LinearLayout(ctx).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(pad, pad, pad, pad)
            }
            inner.addView(TextView(ctx).apply {
                text = l.optString("business_name")
                textSize = 15f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(ctx, R.color.text_primary))
            })
            val meta = listOfNotNull(
                l.optString("category").takeIf { it.isNotBlank() && it != "null" },
                "★ ${l.optDouble("rating", 0.0)} (${l.optInt("review_count", 0)})",
                UiUtils.prettyLabel(l.optString("status"))
            ).joinToString(" · ")
            inner.addView(TextView(ctx).apply {
                text = meta
                textSize = 12f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            })
            card.addView(inner)
            val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                bottomMargin = mb
            }
            binding.recentLeadsContainer.addView(card, lp)
        }
    }

    private fun emptyCard(message: String): View {
        val ctx = requireContext()
        val pad = (14 * resources.displayMetrics.density).toInt()
        return TextView(ctx).apply {
            text = message
            textSize = 13f
            setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            setPadding(pad, pad, pad, pad)
            setBackgroundResource(R.drawable.bg_input_box)
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
