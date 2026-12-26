package com.amanprojects.crm.ui.team

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.CheckBox
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.data.RoleItem
import com.amanprojects.crm.data.TeamUser
import com.amanprojects.crm.databinding.ActivityListCrudBinding
import com.google.android.material.button.MaterialButton
import org.json.JSONArray
import org.json.JSONObject

class UsersActivity : AppCompatActivity() {

    private lateinit var binding: ActivityListCrudBinding
    private val users = mutableListOf<TeamUser>()
    private val availableRoles = mutableListOf<RoleItem>()
    private lateinit var adapter: UsersAdapter

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListCrudBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.tvTitle.text = "Team Members & Staff"
        binding.fabAdd.text = "Add Member"
        binding.btnBack.setOnClickListener { finish() }

        adapter = UsersAdapter()
        binding.rvItems.layoutManager = GridLayoutManager(this, UiUtils.gridSpan(this, 2))
        binding.rvItems.adapter = adapter

        binding.swipeRefresh.setOnRefreshListener { loadUsers() }
        binding.fabAdd.setOnClickListener { showUserDialog(null) }

        loadUsers()
    }

    private var isFirstLoad = true

    private fun loadUsers() {
        if (isFirstLoad) LoadingHelper.show(binding.pageLoader.root, "Loading team members...")
        else binding.swipeRefresh.isRefreshing = true
        ApiClient.get(this, AppConfig.API_USERS) { res ->
            isFirstLoad = false
            LoadingHelper.hide(binding.pageLoader.root)
            binding.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(this, "Access Denied", res.message) { finish() }
                return@get
            }
            val data = res.json?.optJSONObject("data") ?: return@get
            users.clear()
            val uArr = data.optJSONArray("users") ?: JSONArray()
            for (i in 0 until uArr.length()) {
                uArr.optJSONObject(i)?.let { users.add(TeamUser.fromJson(it)) }
            }
            availableRoles.clear()
            val rArr = data.optJSONArray("roles") ?: JSONArray()
            for (i in 0 until rArr.length()) {
                rArr.optJSONObject(i)?.let { availableRoles.add(RoleItem.fromJson(it)) }
            }
            binding.tvEmpty.visibility = if (users.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun showUserDialog(existing: TeamUser?) {
        val scroll = ScrollView(this)
        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            val pad = (20 * resources.displayMetrics.density).toInt()
            setPadding(pad, pad / 2, pad, pad / 2)
        }
        val etName = EditText(this).apply { hint = "Full Name"; setText(existing?.name ?: "") }
        val etEmail = EditText(this).apply {
            hint = "Email Address"
            inputType = android.text.InputType.TYPE_CLASS_TEXT or android.text.InputType.TYPE_TEXT_VARIATION_EMAIL_ADDRESS
            setText(existing?.email ?: "")
        }
        val etPhone = EditText(this).apply {
            hint = "Phone (optional)"
            inputType = android.text.InputType.TYPE_CLASS_PHONE
            setText(existing?.phone ?: "")
        }
        val etPass = EditText(this).apply {
            hint = if (existing == null) "Password (min 6 chars)" else "New Password (leave blank to keep)"
            inputType = android.text.InputType.TYPE_CLASS_TEXT or android.text.InputType.TYPE_TEXT_VARIATION_PASSWORD
        }
        val cbActive = CheckBox(this).apply {
            text = "Account Active (can login)"
            isChecked = existing?.isActive ?: true
        }
        container.addView(etName)
        container.addView(etEmail)
        container.addView(etPhone)
        container.addView(etPass)
        container.addView(cbActive)

        container.addView(TextView(this).apply {
            text = "Assign Role(s)"
            textSize = 13f
            setPadding(0, 18, 0, 6)
            setTypeface(null, android.graphics.Typeface.BOLD)
        })

        val roleBoxes = availableRoles.map { r ->
            CheckBox(this).apply {
                text = UiUtils.prettyLabel(r.name)
                isChecked = existing?.roleIds?.contains(r.id) == true
                tag = r.id
            }.also { container.addView(it) }
        }
        scroll.addView(container)

        val dialog = AlertDialog.Builder(this)
            .setTitle(if (existing == null) "Create Team Member" else "Edit ${existing.name}")
            .setView(scroll)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Save") { _, _ ->
                val pickedRoleIds = roleBoxes.filter { it.isChecked }.map { it.tag as Int }
                if (pickedRoleIds.isEmpty()) {
                    SweetDialog.warning(this, "Role Required", "Select at least one role.")
                    return@setPositiveButton
                }
                val body = JSONObject().apply {
                    put("name", etName.text.toString().trim())
                    put("email", etEmail.text.toString().trim().lowercase())
                    put("phone", etPhone.text.toString().trim())
                    put("is_active", cbActive.isChecked)
                    put("role_ids", JSONArray(pickedRoleIds))
                    etPass.text.toString().takeIf { it.isNotBlank() }?.let { put("password", it) }
                }
                val loading = SweetDialog.loading(this, "Saving...")
                val cb: (com.amanprojects.crm.core.ApiResult) -> Unit = { res ->
                    loading.dismiss()
                    if (res.ok) SweetDialog.success(this, "Saved!", res.message) { loadUsers() }
                    else SweetDialog.error(this, "Error", res.message)
                }
                if (existing == null) ApiClient.post(this, AppConfig.API_USERS, body, cb)
                else ApiClient.put(this, "${AppConfig.API_USERS}/${existing.id}", body, cb)
            }
            .create()
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 520, widthFraction = 0.94f)
    }

    private inner class UsersAdapter : RecyclerView.Adapter<UsersAdapter.VH>() {
        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvTitle: TextView = v.findViewById(R.id.tvRowTitle)
            val tvBadge: TextView = v.findViewById(R.id.tvRowBadge)
            val tvSub: TextView = v.findViewById(R.id.tvRowSubtitle)
            val tvMeta: TextView = v.findViewById(R.id.tvRowMeta)
            val actions: LinearLayout = v.findViewById(R.id.rowActions)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
            VH(LayoutInflater.from(parent.context).inflate(R.layout.item_simple_row, parent, false))

        override fun getItemCount() = users.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val u = users[position]
            h.tvTitle.text = u.name
            h.tvBadge.text = if (u.isActive) "Active" else "Inactive"
            h.tvBadge.setTextColor(ContextCompat.getColor(this@UsersActivity, if (u.isActive) R.color.status_success else R.color.status_danger))
            h.tvSub.text = "${u.email} · Roles: ${u.roleNames.joinToString { UiUtils.prettyLabel(it) }}"
            h.tvMeta.visibility = View.VISIBLE
            h.tvMeta.text = "Assigned Leads: ${u.assignedLeadsCount} · Calls: ${u.callSchedulesCount}"

            h.actions.visibility = View.VISIBLE
            h.actions.removeAllViews()
            h.actions.addView(MaterialButton(this@UsersActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Edit"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(this@UsersActivity, R.color.brand_primary_soft))
                setTextColor(ContextCompat.getColor(this@UsersActivity, R.color.brand_primary))
                setOnClickListener { showUserDialog(u) }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })

            h.actions.addView(MaterialButton(this@UsersActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = if (u.isActive) "Disable" else "Enable"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(this@UsersActivity, R.color.status_warning_soft))
                setTextColor(ContextCompat.getColor(this@UsersActivity, R.color.status_warning))
                setOnClickListener {
                    ApiClient.patch(this@UsersActivity, "${AppConfig.API_USERS}/${u.id}/toggle-active") { res ->
                        if (res.ok) loadUsers() else SweetDialog.error(this@UsersActivity, "Error", res.message)
                    }
                }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })

            h.actions.addView(MaterialButton(this@UsersActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Del"
                isAllCaps = false
                setTextColor(ContextCompat.getColor(this@UsersActivity, R.color.status_danger))
                setOnClickListener {
                    SweetDialog.confirm(this@UsersActivity, "Delete User?", "Remove ${u.name} from team?", "Delete", isDestructive = true) {
                        ApiClient.delete(this@UsersActivity, "${AppConfig.API_USERS}/${u.id}") { res ->
                            if (res.ok) loadUsers() else SweetDialog.error(this@UsersActivity, "Error", res.message)
                        }
                    }
                }
            })
        }
    }
}
