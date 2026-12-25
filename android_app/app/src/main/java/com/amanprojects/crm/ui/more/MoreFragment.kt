package com.amanprojects.crm.ui.more

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.LinearLayout
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.R
import com.amanprojects.crm.SetupActivity
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.databinding.FragmentMoreBinding
import com.amanprojects.crm.ui.team.RolesActivity
import com.amanprojects.crm.ui.team.UsersActivity
import com.google.android.material.card.MaterialCardView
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
        binding.tvServerInfo.text = "Connected API: ${AppConfig.apiBaseUrl(requireContext())}"

        if (session.hasPermission("users.manage")) {
            addMenuItem("Team Members & Staff", "Create users, assign roles & control active status") {
                startActivity(Intent(requireContext(), UsersActivity::class.java))
            }
        }
        if (session.hasPermission("roles.manage")) {
            addMenuItem("Roles & Permissions Matrix", "Manage granular access controls for Admin & Staff") {
                startActivity(Intent(requireContext(), RolesActivity::class.java))
            }
        }
        if (session.hasPermission("api_tokens.manage")) {
            addMenuItem("API Tokens (Sanctum)", "Generate & revoke LeadHarvest Chrome Extension tokens") {
                startActivity(Intent(requireContext(), ApiTokensActivity::class.java))
            }
        }
        addMenuItem("Portfolio & Content Summary", "Projects, Blogs, Services, Plans, Testimonials & Media counts") {
            showContentSummary()
        }
        addMenuItem("Server & API URL Settings", "Switch between live domain & local XAMPP server") {
            startActivity(Intent(requireContext(), SetupActivity::class.java))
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

    private fun addMenuItem(title: String, subtitle: String, onClick: () -> Unit) {
        val ctx = requireContext()
        val card = MaterialCardView(ctx).apply {
            radius = 14f * resources.displayMetrics.density
            cardElevation = 1.5f * resources.displayMetrics.density
            setCardBackgroundColor(ContextCompat.getColor(ctx, R.color.surface_card))
            setOnClickListener { onClick() }
        }
        val pad = (14 * resources.displayMetrics.density).toInt()
        val inner = LinearLayout(ctx).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(pad, pad, pad, pad)
        }
        inner.addView(TextView(ctx).apply {
            text = title
            textSize = 15f
            setTypeface(null, android.graphics.Typeface.BOLD)
            setTextColor(ContextCompat.getColor(ctx, R.color.text_primary))
        })
        inner.addView(TextView(ctx).apply {
            text = subtitle
            textSize = 12f
            setTextColor(ContextCompat.getColor(ctx, R.color.text_secondary))
        })
        card.addView(inner)

        val lp = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
            bottomMargin = (9 * resources.displayMetrics.density).toInt()
        }
        binding.menuContainer.addView(card, lp)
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
