package com.amanprojects.crm.ui.dashboard

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.FrameLayout
import android.widget.GridLayout
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.databinding.FragmentDashboardBinding
import com.amanprojects.crm.ui.leads.LeadDetailActivity
import com.amanprojects.crm.ui.more.ApiTokensActivity
import com.amanprojects.crm.ui.team.RolesActivity
import com.amanprojects.crm.ui.team.UsersActivity
import com.google.android.material.button.MaterialButton
import com.google.android.material.card.MaterialCardView
import org.json.JSONArray
import org.json.JSONObject

class DashboardFragment : Fragment() {

    private var _binding: FragmentDashboardBinding? = null
    private val binding get() = _binding!!
    private lateinit var session: SessionManager

    private data class KpiSpec(
        val label: String,
        val value: String,
        val sub: String,
        val iconRes: Int,
        val bgRes: Int,
        val tintRes: Int,
        val onClick: (() -> Unit)? = null
    )

    private data class FeatureSpec(
        val title: String,
        val sub: String,
        val iconRes: Int,
        val bgRes: Int,
        val tintRes: Int,
        val onClick: () -> Unit
    )

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentDashboardBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        session = SessionManager(requireContext())
        val firstName = session.getUserName().substringBefore(' ')
        binding.tvWelcome.text = "Hello, $firstName!"
        binding.tvSubtitle.text = "${session.getPrimaryRoleLabel()} · AmanProjects Workspace"

        val isTab = UiUtils.isTablet(requireContext())
        binding.kpiGrid.columnCount = if (isTab) 4 else 2
        binding.featuresGrid.columnCount = if (isTab) 3 else 2
        binding.servicesGrid.columnCount = if (isTab) 2 else 1
        binding.contentGrid.columnCount = if (isTab) 4 else 2

        binding.btnQuickLeads.setOnClickListener { (activity as? MainActivity)?.selectNavTab(R.id.nav_leads) }
        binding.btnQuickCalls.setOnClickListener { (activity as? MainActivity)?.selectNavTab(R.id.nav_calls) }

        binding.tvSeeAllCalls.setOnClickListener { (activity as? MainActivity)?.selectNavTab(R.id.nav_calls) }
        binding.tvSeeAllLeads.setOnClickListener { (activity as? MainActivity)?.selectNavTab(R.id.nav_leads) }
        binding.tvSeeAllInquiries.setOnClickListener { (activity as? MainActivity)?.selectNavTab(R.id.nav_contacts) }

        renderFeatureCards()

        binding.swipeRefresh.setOnRefreshListener { loadAll(fromSwipe = true) }
        loadAll(fromSwipe = false)
    }

    private var pendingDashboardCalls = 0

    private fun loadAll(fromSwipe: Boolean = false) {
        val ctx = context ?: return
        pendingDashboardCalls = 2
        if (!fromSwipe) {
            LoadingHelper.show(binding.pageLoader.root, "Loading dashboard...")
        }

        val finishOne = {
            val b = _binding
            if (b != null) {
                pendingDashboardCalls = (pendingDashboardCalls - 1).coerceAtLeast(0)
                if (pendingDashboardCalls == 0) {
                    LoadingHelper.hide(b.pageLoader.root)
                    b.swipeRefresh.isRefreshing = false
                }
            }
        }

        ApiClient.get(ctx, AppConfig.API_DASHBOARD) { res ->
            val b = _binding ?: return@get
            if (!res.ok) {
                b.tvOnlineBadge.text = "● OFFLINE"
                b.tvOnlineBadge.setBackgroundResource(R.drawable.bg_circle_rose_soft)
                b.tvOnlineBadge.setTextColor(ContextCompat.getColor(ctx, R.color.status_danger))
                finishOne()
                return@get
            }
            b.tvOnlineBadge.text = "● LIVE"
            b.tvOnlineBadge.setBackgroundResource(R.drawable.bg_circle_emerald_soft)
            b.tvOnlineBadge.setTextColor(ContextCompat.getColor(ctx, R.color.status_success))

            val data = res.json?.optJSONObject("data")
            if (data != null) {
                renderKpis(data.optJSONObject("kpis") ?: JSONObject())
                renderDueCalls(data.optJSONArray("due_reminders") ?: JSONArray())
                renderContentCounts(data.optJSONObject("content_counts") ?: JSONObject())
                renderRecentLeads(data.optJSONArray("recent_leads") ?: JSONArray())
                renderRecentContacts(data.optJSONArray("recent_contacts") ?: JSONArray())
            }
            finishOne()
        }

        ApiClient.get(ctx, AppConfig.API_SERVICES) { res ->
            if (_binding != null && res.ok) {
                val services = res.json?.optJSONObject("data")?.optJSONArray("services") ?: JSONArray()
                renderServices(services)
            }
            finishOne()
        }
    }

    private fun renderKpis(k: JSONObject) {
        val main = activity as? MainActivity
        val specs = mutableListOf(
            KpiSpec("Total Leads", k.optInt("total_leads").toString(), "${k.optInt("new_leads")} new", R.drawable.ic_leads, R.drawable.bg_circle_indigo_soft, R.color.brand_primary) {
                main?.selectNavTab(R.id.nav_leads)
            },
            KpiSpec("Hot Opportunities", k.optInt("hot_opportunities").toString(), "No website", R.drawable.ic_warning, R.drawable.bg_circle_amber_soft, R.color.status_warning) {
                main?.selectNavTab(R.id.nav_leads)
            },
            KpiSpec("Overdue Calls", k.optInt("overdue_calls").toString(), "Needs follow-up", R.drawable.ic_phone, R.drawable.bg_circle_rose_soft, R.color.status_danger) {
                main?.selectNavTab(R.id.nav_calls)
            },
            KpiSpec("Today's Calls", k.optInt("today_calls").toString(), "${k.optInt("completed_today")} done today", R.drawable.ic_bell, R.drawable.bg_circle_indigo_soft, R.color.status_info) {
                main?.selectNavTab(R.id.nav_calls)
            },
            KpiSpec("Audited Leads", k.optInt("audited_leads").toString(), "Score ready", R.drawable.ic_check_circle, R.drawable.bg_circle_emerald_soft, R.color.status_success) {
                main?.selectNavTab(R.id.nav_leads)
            },
            KpiSpec("Unread Inquiries", k.optInt("unread_contacts").toString(), "Website contact", R.drawable.ic_mail, R.drawable.bg_circle_amber_soft, R.color.brand_accent) {
                if (session.hasPermission("contacts.manage")) main?.selectNavTab(R.id.nav_contacts)
            }
        )
        if (!k.isNull("team_users") && k.has("team_users")) {
            specs.add(KpiSpec("Team Users", k.optInt("team_users").toString(), "Active staff", R.drawable.ic_shield, R.drawable.bg_circle_indigo_soft, R.color.brand_primary_dark) {
                startActivity(Intent(requireContext(), UsersActivity::class.java))
            })
            specs.add(KpiSpec("Upcoming Calls", k.optInt("upcoming_calls").toString(), "Scheduled ahead", R.drawable.ic_chart, R.drawable.bg_circle_emerald_soft, R.color.status_success) {
                main?.selectNavTab(R.id.nav_calls)
            })
        }
        populateKpiGrid(binding.kpiGrid, specs)
    }

    private fun renderFeatureCards() {
        val ctx = requireContext()
        val main = activity as? MainActivity
        val features = mutableListOf<FeatureSpec>()

        if (session.hasPermission("leads.view")) {
            features.add(FeatureSpec("Leads Pipeline", "Filters, Audit & PDF", R.drawable.ic_leads, R.drawable.bg_circle_indigo_soft, R.color.brand_primary) {
                main?.selectNavTab(R.id.nav_leads)
            })
        }
        if (session.hasPermission("calls.view")) {
            features.add(FeatureSpec("Call Reminders", "Multi-call schedule", R.drawable.ic_phone, R.drawable.bg_circle_emerald_soft, R.color.status_success) {
                main?.selectNavTab(R.id.nav_calls)
            })
        }
        if (session.hasPermission("contacts.manage")) {
            features.add(FeatureSpec("Inquiries Inbox", "Reply & track status", R.drawable.ic_mail, R.drawable.bg_circle_amber_soft, R.color.status_warning) {
                main?.selectNavTab(R.id.nav_contacts)
            })
        }
        if (session.hasPermission("users.manage")) {
            features.add(FeatureSpec("Team Members", "Admin & Staff CRUD", R.drawable.ic_users, R.drawable.bg_circle_indigo_soft, R.color.brand_primary_dark) {
                startActivity(Intent(ctx, UsersActivity::class.java))
            })
        }
        if (session.hasPermission("roles.manage")) {
            features.add(FeatureSpec("Roles & RBAC", "Permission matrix", R.drawable.ic_shield, R.drawable.bg_circle_rose_soft, R.color.status_danger) {
                startActivity(Intent(ctx, RolesActivity::class.java))
            })
        }
        if (session.hasPermission("api_tokens.manage")) {
            features.add(FeatureSpec("API Tokens", "Sanctum & Extension", R.drawable.ic_key, R.drawable.bg_circle_emerald_soft, R.color.brand_accent) {
                startActivity(Intent(ctx, ApiTokensActivity::class.java))
            })
        }

        binding.featuresGrid.removeAllViews()
        val cols = binding.featuresGrid.columnCount
        val margin = (5 * resources.displayMetrics.density).toInt()
        val inflater = LayoutInflater.from(ctx)

        features.forEachIndexed { idx, f ->
            val card = inflater.inflate(R.layout.item_dashboard_feature, binding.featuresGrid, false)
            card.findViewById<FrameLayout>(R.id.featureIconBg).setBackgroundResource(f.bgRes)
            card.findViewById<ImageView>(R.id.ivFeatureIcon).apply {
                setImageResource(f.iconRes)
                setColorFilter(ContextCompat.getColor(ctx, f.tintRes))
            }
            card.findViewById<TextView>(R.id.tvFeatureTitle).text = f.title
            card.findViewById<TextView>(R.id.tvFeatureSub).text = f.sub
            card.setOnClickListener { f.onClick() }

            val lp = GridLayout.LayoutParams(
                GridLayout.spec(idx / cols),
                GridLayout.spec(idx % cols, 1f)
            ).apply {
                width = 0
                setGravity(android.view.Gravity.FILL_HORIZONTAL)
                setMargins(margin, margin, margin, margin)
            }
            binding.featuresGrid.addView(card, lp)
        }
    }

    private fun renderServices(arr: JSONArray) {
        val ctx = context ?: return
        binding.servicesGrid.removeAllViews()
        if (arr.length() == 0) {
            val tv = emptyNotice("No active services found in catalog.")
            binding.servicesGrid.addView(tv, GridLayout.LayoutParams().apply { width = GridLayout.LayoutParams.MATCH_PARENT })
            return
        }

        val cols = binding.servicesGrid.columnCount
        val margin = (5 * resources.displayMetrics.density).toInt()
        val inflater = LayoutInflater.from(ctx)

        for (i in 0 until arr.length()) {
            val s = arr.optJSONObject(i) ?: continue
            val title = s.optString("title", "Service")
            val desc = s.optString("desc", "").takeIf { it != "null" && it.isNotBlank() } ?: "Professional digital solution."
            val featuresArr = s.optJSONArray("features") ?: JSONArray()
            val tiersArr = s.optJSONArray("pricing_tiers") ?: JSONArray()
            val active = s.optBoolean("is_active", true)

            val card = inflater.inflate(R.layout.item_dashboard_service, binding.servicesGrid, false)
            card.findViewById<TextView>(R.id.tvServiceTitle).text = title
            card.findViewById<TextView>(R.id.tvServiceDesc).text = desc
            card.findViewById<TextView>(R.id.tvServiceStatus).apply {
                text = if (active) "Active" else "Hidden"
                setTextColor(ContextCompat.getColor(ctx, if (active) R.color.status_success else R.color.status_danger))
            }
            card.findViewById<TextView>(R.id.tvServiceMeta).text =
                "${featuresArr.length()} features · ${tiersArr.length()} pricing tiers · View"

            card.setOnClickListener {
                val featList = buildString {
                    append(desc)
                    if (featuresArr.length() > 0) {
                        append("\n\nKey Features:")
                        for (j in 0 until minOf(featuresArr.length(), 8)) {
                            val item = featuresArr.optString(j)
                            if (item.isNotBlank()) append("\n• $item")
                        }
                    }
                }
                SweetDialog.info(ctx, title, featList)
            }

            val lp = GridLayout.LayoutParams(
                GridLayout.spec(i / cols),
                GridLayout.spec(i % cols, 1f)
            ).apply {
                width = 0
                setGravity(android.view.Gravity.FILL_HORIZONTAL)
                setMargins(margin, margin, margin, margin)
            }
            binding.servicesGrid.addView(card, lp)
        }
    }

    private fun renderContentCounts(c: JSONObject) {
        val specs = listOf(
            KpiSpec("Projects", c.optInt("projects").toString(), "Portfolio showcase", R.drawable.ic_briefcase, R.drawable.bg_circle_indigo_soft, R.color.brand_primary),
            KpiSpec("Blog Posts", c.optInt("posts").toString(), "Published articles", R.drawable.ic_article, R.drawable.bg_circle_amber_soft, R.color.status_warning),
            KpiSpec("Services", c.optInt("services").toString(), "Live catalog", R.drawable.ic_layers, R.drawable.bg_circle_emerald_soft, R.color.status_success),
            KpiSpec("Pricing Plans", c.optInt("plans").toString(), "Active packages", R.drawable.ic_star, R.drawable.bg_circle_indigo_soft, R.color.brand_accent),
            KpiSpec("Testimonials", c.optInt("testimonials").toString(), "Client reviews", R.drawable.ic_check_circle, R.drawable.bg_circle_emerald_soft, R.color.status_success),
            KpiSpec("Videos", c.optInt("videos").toString(), "Media reels", R.drawable.ic_video, R.drawable.bg_circle_rose_soft, R.color.status_danger),
            KpiSpec("Skills", c.optInt("skills").toString(), "Tech stack", R.drawable.ic_code, R.drawable.bg_circle_indigo_soft, R.color.brand_primary_dark),
            KpiSpec("Albums", c.optInt("albums").toString(), "Gallery sets", R.drawable.ic_gallery, R.drawable.bg_circle_amber_soft, R.color.status_warning)
        )
        populateKpiGrid(binding.contentGrid, specs)
    }

    private fun populateKpiGrid(grid: GridLayout, specs: List<KpiSpec>) {
        val ctx = context ?: return
        grid.removeAllViews()
        val cols = grid.columnCount
        val margin = (5 * resources.displayMetrics.density).toInt()
        val inflater = LayoutInflater.from(ctx)

        specs.forEachIndexed { idx, s ->
            val card = inflater.inflate(R.layout.item_dashboard_kpi, grid, false)
            card.findViewById<FrameLayout>(R.id.iconBg).setBackgroundResource(s.bgRes)
            card.findViewById<ImageView>(R.id.ivIcon).apply {
                setImageResource(s.iconRes)
                setColorFilter(ContextCompat.getColor(ctx, s.tintRes))
            }
            card.findViewById<TextView>(R.id.tvValue).apply {
                text = s.value
                setTextColor(ContextCompat.getColor(ctx, s.tintRes))
            }
            card.findViewById<TextView>(R.id.tvLabel).text = s.label
            card.findViewById<TextView>(R.id.tvSub).text = s.sub
            s.onClick?.let { fn -> card.setOnClickListener { fn() } }

            val lp = GridLayout.LayoutParams(
                GridLayout.spec(idx / cols),
                GridLayout.spec(idx % cols, 1f)
            ).apply {
                width = 0
                setGravity(android.view.Gravity.FILL_HORIZONTAL)
                setMargins(margin, margin, margin, margin)
            }
            grid.addView(card, lp)
        }
    }

    private fun renderDueCalls(arr: JSONArray) {
        val ctx = context ?: return
        binding.dueCallsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.dueCallsContainer.addView(emptyNotice("All caught up! No overdue or due calls right now."))
            return
        }
        val pad = (13 * resources.displayMetrics.density).toInt()
        val mb = (8 * resources.displayMetrics.density).toInt()
        for (i in 0 until arr.length()) {
            val s = arr.optJSONObject(i) ?: continue
            val isOverdue = s.optBoolean("is_overdue")
            val leadId = s.optInt("lead_id")
            val phone = s.optString("phone")
            val waUrl = s.optString("whatsapp_url")

            val card = MaterialCardView(ctx).apply {
                radius = 15f * resources.displayMetrics.density
                cardElevation = 2f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
                strokeColor = ContextCompat.getColor(ctx, R.color.divider_color)
                strokeWidth = (1 * resources.displayMetrics.density).toInt()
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
                text = phone.ifBlank { "No phone number" }
                textSize = 12f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            })

            val row = LinearLayout(ctx).apply {
                orientation = LinearLayout.HORIZONTAL
                setPadding(0, (8 * resources.displayMetrics.density).toInt(), 0, 0)
            }
            row.addView(MaterialButton(ctx, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Call"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(ctx, R.color.brand_primary_soft))
                setTextColor(ContextCompat.getColor(ctx, R.color.brand_primary))
                setOnClickListener { UiUtils.dial(ctx, phone, leadId, s.optString("business_name")) }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })
            row.addView(MaterialButton(ctx, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "WhatsApp"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(ctx, R.color.whatsapp_soft))
                setTextColor(ContextCompat.getColor(ctx, R.color.whatsapp_green))
                setOnClickListener { UiUtils.openWhatsApp(ctx, waUrl, phone) }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f))
            inner.addView(row)

            card.addView(inner)
            binding.dueCallsContainer.addView(card, LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply { bottomMargin = mb })
        }
    }

    private fun renderRecentLeads(arr: JSONArray) {
        val ctx = context ?: return
        binding.recentLeadsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.recentLeadsContainer.addView(emptyNotice("No leads synced yet. Sync from LeadHarvest Chrome Extension."))
            return
        }
        val pad = (13 * resources.displayMetrics.density).toInt()
        val mb = (8 * resources.displayMetrics.density).toInt()
        for (i in 0 until arr.length()) {
            val l = arr.optJSONObject(i) ?: continue
            val leadId = l.optInt("id")
            val card = MaterialCardView(ctx).apply {
                radius = 15f * resources.displayMetrics.density
                cardElevation = 2f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
                strokeColor = ContextCompat.getColor(ctx, R.color.divider_color)
                strokeWidth = (1 * resources.displayMetrics.density).toInt()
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
            val hasWeb = l.optString("website").takeIf { it != "null" && it.isNotBlank() } != null
            val meta = listOfNotNull(
                l.optString("category").takeIf { it.isNotBlank() && it != "null" },
                "★ ${l.optDouble("rating", 0.0)} (${l.optInt("review_count", 0)})",
                if (hasWeb) "Has Website" else "Hot: No Web",
                UiUtils.prettyLabel(l.optString("status"))
            ).joinToString(" · ")
            inner.addView(TextView(ctx).apply {
                text = meta
                textSize = 12f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            })
            card.addView(inner)
            binding.recentLeadsContainer.addView(card, LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply { bottomMargin = mb })
        }
    }

    private fun renderRecentContacts(arr: JSONArray) {
        val ctx = context ?: return
        val canManage = session.hasPermission("contacts.manage")
        binding.recentInquiriesHeader.visibility = if (canManage) View.VISIBLE else View.GONE
        binding.recentContactsContainer.visibility = if (canManage) View.VISIBLE else View.GONE
        if (!canManage) return

        binding.recentContactsContainer.removeAllViews()
        if (arr.length() == 0) {
            binding.recentContactsContainer.addView(emptyNotice("No recent contact inquiries."))
            return
        }
        val pad = (13 * resources.displayMetrics.density).toInt()
        val mb = (8 * resources.displayMetrics.density).toInt()
        for (i in 0 until arr.length()) {
            val c = arr.optJSONObject(i) ?: continue
            val isRead = c.optBoolean("read", false)
            val card = MaterialCardView(ctx).apply {
                radius = 15f * resources.displayMetrics.density
                cardElevation = 2f * resources.displayMetrics.density
                setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
                strokeColor = ContextCompat.getColor(ctx, R.color.divider_color)
                strokeWidth = (1 * resources.displayMetrics.density).toInt()
                setOnClickListener {
                    (activity as? MainActivity)?.selectNavTab(R.id.nav_contacts)
                }
            }
            val inner = LinearLayout(ctx).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(pad, pad, pad, pad)
            }
            inner.addView(TextView(ctx).apply {
                text = "${if (!isRead) "● UNREAD · " else ""}${c.optString("name", "Visitor")}"
                textSize = 14f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(ctx, if (!isRead) R.color.status_danger else R.color.text_primary))
            })
            inner.addView(TextView(ctx).apply {
                text = c.optString("subject", "General Inquiry").takeIf { it != "null" && it.isNotBlank() } ?: "General Inquiry"
                textSize = 12.5f
                setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
            })
            card.addView(inner)
            binding.recentContactsContainer.addView(card, LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply { bottomMargin = mb })
        }
    }

    private fun emptyNotice(message: String): View {
        val ctx = requireContext()
        val pad = (14 * resources.displayMetrics.density).toInt()
        return TextView(ctx).apply {
            text = message
            textSize = 12.5f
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
