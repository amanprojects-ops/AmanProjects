package com.amanprojects.crm.ui.more

import android.Manifest
import android.app.role.RoleManager
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.provider.Settings
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.FrameLayout
import android.widget.ImageView
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.BuildConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.CallerIdCache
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

    private val permLauncher = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { results ->
        val grantedCount = results.values.count { it }
        SweetDialog.info(
            requireContext(),
            "Calling & Caller ID Permissions",
            "$grantedCount / ${results.size} permission(s) enabled.\n\nDirect 1-tap calling & incoming Call/SMS identification are updated."
        )
    }

    private val roleLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { /* user completed system role prompt */ }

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

        // Smart Direct Calling & Client Caller ID setup (Problem #1 & #2)
        val cached = CallerIdCache.getCachedCount(requireContext())
        addMenuItem(
            "Enable Direct Call & Caller ID",
            "Allow 1-tap direct calling + auto-show client business name on incoming calls & SMS",
            R.drawable.ic_phone,
            R.drawable.bg_circle_emerald_soft,
            R.color.status_success
        ) {
            requestCallingPermissions()
        }
        addMenuItem(
            "Floating Caller Popup Banner",
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M || Settings.canDrawOverlays(requireContext()))
                "Enabled — shows business name card over ringing screen"
            else
                "Tap to allow 'Display over other apps' popup on incoming calls",
            R.drawable.ic_bell,
            R.drawable.bg_circle_indigo_soft,
            R.color.brand_primary
        ) {
            openOverlayPermission()
        }
        addMenuItem(
            "Sync Offline Caller Directory",
            "$cached client phone number(s) cached for instant offline lookup",
            R.drawable.ic_leads,
            R.drawable.bg_circle_amber_soft,
            R.color.status_warning
        ) {
            syncCallerDirectory()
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

    private fun requestCallingPermissions() {
        val perms = mutableListOf(
            Manifest.permission.CALL_PHONE,
            Manifest.permission.READ_PHONE_STATE,
            Manifest.permission.READ_CALL_LOG,
            Manifest.permission.RECEIVE_SMS
        )
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            perms.add(Manifest.permission.POST_NOTIFICATIONS)
        }
        val missing = perms.filter {
            ContextCompat.checkSelfPermission(requireContext(), it) != PackageManager.PERMISSION_GRANTED
        }
        if (missing.isNotEmpty()) {
            permLauncher.launch(missing.toTypedArray())
        } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val rm = requireContext().getSystemService(RoleManager::class.java)
            if (rm != null && rm.isRoleAvailable(RoleManager.ROLE_CALL_SCREENING) && !rm.isRoleHeld(RoleManager.ROLE_CALL_SCREENING)) {
                roleLauncher.launch(rm.createRequestRoleIntent(RoleManager.ROLE_CALL_SCREENING))
            } else {
                SweetDialog.success(requireContext(), "All Set!", "Direct 1-tap calling & Caller ID permissions are already active.")
            }
        } else {
            SweetDialog.success(requireContext(), "All Set!", "Direct 1-tap calling & Caller ID permissions are already active.")
        }
    }

    private fun openOverlayPermission() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M && !Settings.canDrawOverlays(requireContext())) {
            val intent = Intent(
                Settings.ACTION_MANAGE_OVERLAY_PERMISSION,
                Uri.parse("package:${requireContext().packageName}")
            )
            startActivity(intent)
        } else {
            SweetDialog.success(requireContext(), "Already Enabled", "Floating Caller ID popup banner is active.")
        }
    }

    private fun syncCallerDirectory() {
        val ctx = context ?: return
        val loading = SweetDialog.loading(ctx, "Syncing client directory...")
        CallerIdCache.syncFromServer(ctx) { ok, count, msg ->
            loading.dismiss()
            if (ok) {
                SweetDialog.success(ctx, "Directory Synced!", msg)
            } else {
                SweetDialog.error(ctx, "Sync Failed", msg)
            }
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
