package com.amanprojects.crm.ui.more

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.FrameLayout
import android.widget.ImageView
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.BuildConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.databinding.FragmentMoreBinding
import com.amanprojects.crm.ui.team.RolesActivity
import com.amanprojects.crm.ui.team.UsersActivity
import org.json.JSONArray

class MoreFragment : Fragment() {

    private var _binding: FragmentMoreBinding? = null
    private val binding get() = _binding!!
    private lateinit var session: SessionManager

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentMoreBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        session = SessionManager(requireContext())
        binding.tvUserName.text = session.getUserName()
        binding.tvUserEmail.text = session.getUserEmail()
        binding.tvUserRole.text = session.getPrimaryRoleLabel()
        binding.tvAppVersion.text = "AmanProjects CRM · v${BuildConfig.VERSION_NAME}"

        if (session.hasPermission("users.manage")) {
            addMenuItem("Team Members & Staff", "Create users, assign roles & control active status", R.drawable.ic_users, R.drawable.bg_circle_indigo_soft, R.color.brand_primary) {
                startActivity(Intent(requireContext(), UsersActivity::class.java))
            }
        }
        if (session.hasPermission("roles.manage")) {
            addMenuItem("Roles & Permissions Matrix", "Manage granular access controls for Admin & Staff", R.drawable.ic_shield, R.drawable.bg_circle_rose_soft, R.color.status_danger) {
                startActivity(Intent(requireContext(), RolesActivity::class.java))
            }
        }
        if (session.hasPermission("api_tokens.manage")) {
            addMenuItem("Access Tokens", "Manage LeadHarvest & external integration keys", R.drawable.ic_key, R.drawable.bg_circle_emerald_soft, R.color.status_success) {
                startActivity(Intent(requireContext(), ApiTokensActivity::class.java))
            }
        }
        addMenuItem("Portfolio & Content Summary", "Projects, Blogs, Services, Plans, Testimonials & Media counts", R.drawable.ic_layers, R.drawable.bg_circle_amber_soft, R.color.status_warning) {
            showContentSummary()
        }

        binding.btnLogout.setOnClickListener {
            SweetDialog.confirm(
                requireContext(),
                "Logout?",
                "Your active session token will be revoked safely.",
                confirmText = "Logout",
                isDestructive = true
            ) {
                (activity as? MainActivity)?.logoutNow()
            }
        }
    }

    private fun addMenuItem(
        title: String,
        subtitle: String,
        iconRes: Int,
        bgRes: Int,
        tintRes: Int,
        onClick: () -> Unit
    ) {
        val ctx = requireContext()
        val card = LayoutInflater.from(ctx).inflate(R.layout.item_more_menu, binding.menuContainer, false)
        card.findViewById<FrameLayout>(R.id.menuIconBg).setBackgroundResource(bgRes)
        card.findViewById<ImageView>(R.id.ivMenuIcon).apply {
            setImageResource(iconRes)
            setColorFilter(ContextCompat.getColor(ctx, tintRes))
        }
        card.findViewById<TextView>(R.id.tvMenuTitle).text = title
        card.findViewById<TextView>(R.id.tvMenuSub).text = subtitle
        card.setOnClickListener { onClick() }
        binding.menuContainer.addView(card)
    }

    private fun showContentSummary() {
        val ctx = context ?: return
        val loading = SweetDialog.loading(ctx, "Loading summary...")
        ApiClient.get(ctx, AppConfig.API_CONTENT_SUMMARY) { res ->
            loading.dismiss()
            if (!res.ok) {
                SweetDialog.error(ctx, "Error", res.message)
                return@get
            }
            val arr = res.json?.optJSONArray("data") ?: JSONArray()
            val lines = buildString {
                for (i in 0 until arr.length()) {
                    val o = arr.optJSONObject(i) ?: continue
                    append("• ${o.optString("label")}: ${o.optInt("count")}\n")
                }
            }
            SweetDialog.info(ctx, "CMS & Portfolio Summary", lines.trim())
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
