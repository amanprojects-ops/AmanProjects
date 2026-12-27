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
        val statusText = if (grantedCount == results.size) {
            "Permission enabled successfully."
        } else {
            "$grantedCount / ${results.size} permission(s) enabled. You can enable or change this anytime in App Settings."
        }
        SweetDialog.info(requireContext(), "Optional Permission", statusText)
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
        binding.tvAppVersion.text = "AmanProjects CRM · v${BuildConfig.VERSION_NAME} (${BuildConfig.APP_EDITION})"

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

        // Official Caller ID (works in BOTH standard & full editions without READ_CALL_LOG/RECEIVE_SMS)
        val cached = CallerIdCache.getCachedCount(requireContext())
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            val notifGranted = isPermGranted(Manifest.permission.POST_NOTIFICATIONS)
            addMenuItem(
                "Notifications (Optional)",
                if (notifGranted) "Enabled — call reminders & Caller ID alerts active" else "Tap to allow call reminders & Caller ID notifications",
                R.drawable.ic_bell,
                R.drawable.bg_circle_indigo_soft,
                R.color.brand_primary
            ) {
                requestOptionalPermissions(
                    "Notifications",
                    listOf(Manifest.permission.POST_NOTIFICATIONS),
                    "Notifications are already enabled."
                )
            }
        }
        addMenuItem(
            "Caller ID Service (Optional)",
            "Official Android 10+ client identification (no SMS or Call Log access needed)",
            R.drawable.ic_phone,
            R.drawable.bg_circle_emerald_soft,
            R.color.status_success
        ) {
            openCallScreeningRole()
        }

        // Separate optional advanced telephony toggles (compiled ONLY in the 'full' flavor)
        if (BuildConfig.HAS_ADVANCED_TELEPHONY) {
            addMenuItem(
                "Direct 1-Tap Calling (Optional)",
                if (isPermGranted(Manifest.permission.CALL_PHONE))
                    "Enabled — calls start directly without opening dialer"
                else
                    "Tap to allow direct calling (falls back to dialer if off)",
                R.drawable.ic_phone,
                R.drawable.bg_circle_emerald_soft,
                R.color.status_success
            ) {
                requestOptionalPermissions(
                    "Direct 1-Tap Calling",
                    listOf(Manifest.permission.CALL_PHONE),
                    "Direct 1-tap calling permission is already active."
                )
            }
            addMenuItem(
                "Incoming Call Log ID (Optional)",
                if (isPermGranted(Manifest.permission.READ_PHONE_STATE) && isPermGranted(Manifest.permission.READ_CALL_LOG))
                    "Enabled — fallback Caller ID active on incoming calls"
                else
                    "Tap to allow fallback Caller ID (Android 7–14+)",
                R.drawable.ic_phone,
                R.drawable.bg_circle_amber_soft,
                R.color.status_warning
            ) {
                requestOptionalPermissions(
                    "Incoming Call Log ID",
                    listOf(Manifest.permission.READ_PHONE_STATE, Manifest.permission.READ_CALL_LOG),
                    "Incoming Call ID fallback permissions are already active."
                )
            }
            addMenuItem(
                "Incoming SMS Caller ID (Optional)",
                if (isPermGranted(Manifest.permission.RECEIVE_SMS))
                    "Enabled — identifies client SMS sender names"
                else
                    "Tap to allow SMS sender identification",
                R.drawable.ic_mail,
                R.drawable.bg_circle_indigo_soft,
                R.color.brand_primary
            ) {
                requestOptionalPermissions(
                    "Incoming SMS Caller ID",
                    listOf(Manifest.permission.RECEIVE_SMS),
                    "Incoming SMS Caller ID permission is already active."
                )
            }
            addMenuItem(
                "Floating Caller Popup (Optional)",
                if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M || Settings.canDrawOverlays(requireContext()))
                    "Enabled — shows business name card over ringing screen"
                else
                    "Tap to allow 'Display over other apps' popup on incoming calls",
                R.drawable.ic_bell,
                R.drawable.bg_circle_rose_soft,
                R.color.status_danger
            ) {
                openOverlayPermission()
            }
        } else {
            addMenuItem(
                "Edition: Standard (Safe Download)",
                "SMS, Call Log & Popup overlay are optional features in the Full edition APK",
                R.drawable.ic_shield,
                R.drawable.bg_circle_indigo_soft,
                R.color.brand_primary
            ) {
                SweetDialog.info(
                    requireContext(),
                    "Standard Edition",
                    "This APK is built for maximum compatibility with Android Play Protect.\n\nDirect dialer, WhatsApp, Call Reminders, and official Android 10+ Caller ID Service work right here.\n\nIf your team needs SMS Caller ID, Call Log fallback, Direct 1-Tap Calling, or Floating Popup overlays, install the Full edition APK."
                )
            }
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

        addMenuItem(
            "Check for App Updates",
            "Current version: v${BuildConfig.VERSION_NAME} (Build #${BuildConfig.VERSION_CODE}) — updates preserve permissions",
            R.drawable.ic_check_circle,
            R.drawable.bg_circle_emerald_soft,
            R.color.status_success
        ) {
            activity?.let { com.amanprojects.crm.core.AppUpdater.checkForUpdate(it, silent = false) }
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

    private fun isPermGranted(permission: String): Boolean =
        ContextCompat.checkSelfPermission(requireContext(), permission) == PackageManager.PERMISSION_GRANTED

    private fun requestOptionalPermissions(title: String, permissions: List<String>, alreadyGrantedMsg: String) {
        val missing = permissions.filter { !isPermGranted(it) }
        if (missing.isNotEmpty()) {
            permLauncher.launch(missing.toTypedArray())
        } else {
            SweetDialog.success(requireContext(), title, alreadyGrantedMsg)
        }
    }

    private fun openCallScreeningRole() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val rm = requireContext().getSystemService(RoleManager::class.java)
            if (rm != null && rm.isRoleAvailable(RoleManager.ROLE_CALL_SCREENING) && !rm.isRoleHeld(RoleManager.ROLE_CALL_SCREENING)) {
                roleLauncher.launch(rm.createRequestRoleIntent(RoleManager.ROLE_CALL_SCREENING))
            } else {
                SweetDialog.success(requireContext(), "Caller ID Active", "Official Android Caller ID Service is already enabled.")
            }
        } else {
            SweetDialog.info(
                requireContext(),
                "Android 10+ Required",
                "Official Call Screening Caller ID requires Android 10 or newer."
            )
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
        CallerIdCache.syncFromServer(ctx) { ok, _, msg ->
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
