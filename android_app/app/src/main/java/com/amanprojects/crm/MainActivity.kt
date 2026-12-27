package com.amanprojects.crm

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.View
import android.widget.FrameLayout
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.CallerIdCache
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.ui.auth.LoginActivity
import com.amanprojects.crm.ui.calls.CallsFragment
import com.amanprojects.crm.ui.contacts.ContactsFragment
import com.amanprojects.crm.ui.dashboard.DashboardFragment
import com.amanprojects.crm.ui.leads.LeadsFragment
import com.amanprojects.crm.ui.more.MoreFragment
import com.google.android.material.bottomnavigation.BottomNavigationView
import com.google.android.material.navigationrail.NavigationRailView

class MainActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var tvTopTitle: TextView
    private lateinit var tvTopSubtitle: TextView
    private lateinit var tvRoleChip: TextView
    private lateinit var tvBellBadge: TextView
    private var bottomNav: BottomNavigationView? = null
    private var navRail: NavigationRailView? = null

    private val reminderHandler = Handler(Looper.getMainLooper())
    private val notifiedIds = mutableSetOf<Int>()
    private val reminderRunnable = object : Runnable {
        override fun run() {
            pollDueReminders()
            reminderHandler.postDelayed(this, 60_000L)
        }
    }

    private val notifPermLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { /* optional permission */ }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        session = SessionManager(this)

        if (!session.isLoggedIn()) {
            redirectToLogin()
            return
        }

        setContentView(R.layout.activity_main)

        tvTopTitle = findViewById(R.id.tvTopTitle)
        tvTopSubtitle = findViewById(R.id.tvTopSubtitle)
        tvRoleChip = findViewById(R.id.tvRoleChip)
        tvBellBadge = findViewById(R.id.tvBellBadge)
        bottomNav = findViewById(R.id.bottomNav)
        navRail = findViewById(R.id.navRail)

        tvRoleChip.text = session.getPrimaryRoleLabel()
        tvTopSubtitle.text = session.getUserName()

        findViewById<FrameLayout>(R.id.btnReminders).setOnClickListener {
            selectNavTab(R.id.nav_calls)
        }

        // Apply RBAC visibility to navigation tabs
        val canContacts = session.hasPermission("contacts.manage")
        bottomNav?.menu?.findItem(R.id.nav_contacts)?.isVisible = canContacts
        navRail?.menu?.findItem(R.id.nav_contacts)?.isVisible = canContacts

        val canCalls = session.hasPermission("calls.view")
        bottomNav?.menu?.findItem(R.id.nav_calls)?.isVisible = canCalls
        navRail?.menu?.findItem(R.id.nav_calls)?.isVisible = canCalls

        val canLeads = session.hasPermission("leads.view")
        bottomNav?.menu?.findItem(R.id.nav_leads)?.isVisible = canLeads
        navRail?.menu?.findItem(R.id.nav_leads)?.isVisible = canLeads

        bottomNav?.setOnItemSelectedListener { item ->
            openTab(item.itemId)
            true
        }
        navRail?.setOnItemSelectedListener { item ->
            openTab(item.itemId)
            true
        }

        ensureNotificationChannel()
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            notifPermLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
        }

        refreshUserProfile()
        CallerIdCache.syncFromServer(this)
        com.amanprojects.crm.core.AppUpdater.checkForUpdate(this, silent = true)

        if (savedInstanceState == null) {
            val startTab = when (intent?.getStringExtra("open_tab")) {
                "leads" -> if (canLeads) R.id.nav_leads else R.id.nav_dashboard
                "calls" -> if (canCalls) R.id.nav_calls else R.id.nav_dashboard
                else -> R.id.nav_dashboard
            }
            selectNavTab(startTab)
        }
    }

    override fun onNewIntent(intent: Intent?) {
        super.onNewIntent(intent)
        setIntent(intent)
        when (intent?.getStringExtra("open_tab")) {
            "leads" -> if (session.hasPermission("leads.view")) selectNavTab(R.id.nav_leads)
            "calls" -> if (session.hasPermission("calls.view")) selectNavTab(R.id.nav_calls)
        }
    }

    override fun onResume() {
        super.onResume()
        reminderHandler.removeCallbacks(reminderRunnable)
        reminderHandler.post(reminderRunnable)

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
            ) {
                val activeFrag = supportFragmentManager.findFragmentById(R.id.fragmentContainer)
                if (activeFrag is LeadsFragment) {
                    activeFrag.refreshFromWrapUp()
                }
            }
        }
    }

    override fun onPause() {
        super.onPause()
        reminderHandler.removeCallbacks(reminderRunnable)
    }

    fun selectNavTab(itemId: Int) {
        bottomNav?.selectedItemId = itemId
        navRail?.selectedItemId = itemId
        openTab(itemId)
    }

    private fun openTab(itemId: Int) {
        val (title, fragment: Fragment) = when (itemId) {
            R.id.nav_leads -> "Leads Manager" to LeadsFragment()
            R.id.nav_calls -> "Call Reminders" to CallsFragment()
            R.id.nav_contacts -> "Contact Inquiries" to ContactsFragment()
            R.id.nav_more -> "More & Controls" to MoreFragment()
            else -> "Dashboard" to DashboardFragment()
        }
        tvTopTitle.text = title
        supportFragmentManager.beginTransaction()
            .replace(R.id.fragmentContainer, fragment)
            .commit()
    }

    private fun refreshUserProfile() {
        ApiClient.get(this, AppConfig.API_AUTH_ME) { res ->
            if (res.statusCode == 401) {
                session.clear()
                SweetDialog.warning(this, "Session Expired", "Please sign in again.") {
                    redirectToLogin()
                }
                return@get
            }
            if (res.ok) {
                val data = res.json?.optJSONObject("data") ?: return@get
                session.updateUser(data)
                tvRoleChip.text = session.getPrimaryRoleLabel()
                tvTopSubtitle.text = session.getUserName()
            }
        }
    }

    private fun pollDueReminders() {
        if (!session.hasPermission("calls.view")) return
        ApiClient.get(this, AppConfig.API_CALL_DUE_REMINDERS) { res ->
            if (!res.ok) return@get
            val data = res.json?.optJSONObject("data") ?: return@get
            val badge = data.optInt("badge_count", 0)
            if (badge > 0) {
                tvBellBadge.visibility = View.VISIBLE
                tvBellBadge.text = if (badge > 99) "99+" else badge.toString()
            } else {
                tvBellBadge.visibility = View.GONE
            }

            val arr = data.optJSONArray("reminders") ?: return@get
            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                val id = item.optInt("id")
                if (id > 0 && notifiedIds.add(id)) {
                    val name = item.optString("business_name", "Lead")
                    val whenText = item.optString("scheduled_at_label", "Now")
                    val isOverdue = item.optBoolean("is_overdue", false)
                    showLocalNotification(
                        id,
                        if (isOverdue) "Overdue Call: $name" else "Upcoming Call: $name",
                        "Scheduled: $whenText · ${item.optString("phone")}"
                    )
                }
            }
        }
    }

    private fun ensureNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                CHANNEL_ID,
                "CRM Call Reminders",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Due and overdue customer follow-up call reminders"
            }
            getSystemService(NotificationManager::class.java)?.createNotificationChannel(channel)
        }
    }

    private fun showLocalNotification(notifId: Int, title: String, body: String) {
        val manager = getSystemService(NotificationManager::class.java) ?: return
        val notif = NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_bell)
            .setContentTitle(title)
            .setContentText(body)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .build()
        manager.notify(notifId, notif)
    }

    fun logoutNow() {
        val wasStaticOnly = session.getToken() == AppConfig.getApiToken() && AppConfig.hasStaticToken()
        if (wasStaticOnly) {
            // Do not revoke the shared static API token from the server on logout
            session.clear()
            redirectToLogin(skipAutoToken = true)
            return
        }
        ApiClient.post(this, AppConfig.API_AUTH_REVOKE) {
            session.clear()
            redirectToLogin(skipAutoToken = true)
        }
    }

    private fun redirectToLogin(skipAutoToken: Boolean = false) {
        val intent = Intent(this, LoginActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            if (skipAutoToken) putExtra("skip_auto_token", true)
        }
        startActivity(intent)
        finish()
    }

    companion object {
        private const val CHANNEL_ID = "crm_call_reminders"
    }
}
