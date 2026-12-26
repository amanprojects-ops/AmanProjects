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
import com.amanprojects.crm.data.PermissionItem
import com.amanprojects.crm.data.RoleItem
import com.amanprojects.crm.databinding.ActivityListCrudBinding
import com.google.android.material.button.MaterialButton
import org.json.JSONArray
import org.json.JSONObject

class RolesActivity : AppCompatActivity() {

    private lateinit var binding: ActivityListCrudBinding
    private val roles = mutableListOf<RoleItem>()
    private val permissions = mutableListOf<PermissionItem>()
    private lateinit var adapter: RolesAdapter

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListCrudBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.tvTitle.text = "Roles & Permissions"
        binding.fabAdd.text = "New Role"
        binding.btnBack.setOnClickListener { finish() }

        adapter = RolesAdapter()
        binding.rvItems.layoutManager = GridLayoutManager(this, UiUtils.gridSpan(this, 2))
        binding.rvItems.adapter = adapter

        binding.swipeRefresh.setOnRefreshListener { loadRoles() }
        binding.fabAdd.setOnClickListener { showRoleDialog(null) }

        loadRoles()
    }

    private var isFirstLoad = true

    private fun loadRoles() {
        if (isFirstLoad) LoadingHelper.show(binding.pageLoader.root, "Loading roles & permissions...")
        else binding.swipeRefresh.isRefreshing = true
        ApiClient.get(this, AppConfig.API_ROLES) { res ->
            isFirstLoad = false
            LoadingHelper.hide(binding.pageLoader.root)
            binding.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(this, "Access Denied", res.message) { finish() }
                return@get
            }
            val data = res.json?.optJSONObject("data") ?: return@get
            roles.clear()
            val rArr = data.optJSONArray("roles") ?: JSONArray()
            for (i in 0 until rArr.length()) {
                rArr.optJSONObject(i)?.let { roles.add(RoleItem.fromJson(it)) }
            }
            permissions.clear()
            val pArr = data.optJSONArray("permissions") ?: JSONArray()
            for (i in 0 until pArr.length()) {
                val p = pArr.optJSONObject(i) ?: continue
                permissions.add(
                    PermissionItem(
                        id = p.optInt("id"),
                        name = p.optString("name"),
                        description = p.optString("description"),
                        group = p.optString("group", "General").ifBlank { "General" }
                    )
                )
            }
            binding.tvEmpty.visibility = if (roles.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun showRoleDialog(existing: RoleItem?) {
        val scroll = ScrollView(this)
        val pad = (18 * resources.displayMetrics.density).toInt()
        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(pad, pad / 2, pad, pad)
        }
        val etName = EditText(this).apply {
            hint = "Role Name (e.g. Support Agent)"
            setText(existing?.name ?: "")
            isEnabled = existing == null
        }
        val etDesc = EditText(this).apply {
            hint = "Short role description"
            setText(existing?.description ?: "")
        }
        container.addView(etName)
        container.addView(etDesc)

        container.addView(TextView(this).apply {
            text = "All Feature Permissions (${permissions.size})"
            textSize = 14f
            setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary_dark))
            setPadding(0, (14 * resources.displayMetrics.density).toInt(), 0, (4 * resources.displayMetrics.density).toInt())
            setTypeface(null, android.graphics.Typeface.BOLD)
        })

        val allBoxes = mutableListOf<CheckBox>()
        val grouped = permissions.groupBy { it.group }

        // Global select all / clear all bar
        val topActions = LinearLayout(this).apply { orientation = LinearLayout.HORIZONTAL }
        topActions.addView(MaterialButton(this, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
            text = "Select All"
            isAllCaps = false
            textSize = 11f
            setOnClickListener { allBoxes.forEach { it.isChecked = true } }
        }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 8 })
        topActions.addView(MaterialButton(this, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
            text = "Clear All"
            isAllCaps = false
            textSize = 11f
            setOnClickListener { allBoxes.forEach { it.isChecked = false } }
        }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f))
        container.addView(topActions)

        grouped.forEach { (groupName, groupPerms) ->
            val groupBoxes = mutableListOf<CheckBox>()
            val headerRow = LinearLayout(this).apply {
                orientation = LinearLayout.HORIZONTAL
                setBackgroundResource(R.drawable.bg_pill_soft)
                val p = (8 * resources.displayMetrics.density).toInt()
                setPadding(p * 2, p, p, p)
                gravity = android.view.Gravity.CENTER_VERTICAL
            }
            headerRow.addView(TextView(this).apply {
                text = "$groupName (${groupPerms.size})"
                textSize = 12.5f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary))
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f))

            headerRow.addView(TextView(this).apply {
                text = "Toggle"
                textSize = 11f
                setTypeface(null, android.graphics.Typeface.BOLD)
                setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary_dark))
                setPadding(12, 4, 12, 4)
                setOnClickListener {
                    val anyUnchecked = groupBoxes.any { !it.isChecked }
                    groupBoxes.forEach { it.isChecked = anyUnchecked }
                }
            })

            container.addView(headerRow, LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT).apply {
                topMargin = (12 * resources.displayMetrics.density).toInt()
                bottomMargin = (4 * resources.displayMetrics.density).toInt()
            })

            groupPerms.forEach { p ->
                val box = CheckBox(this).apply {
                    text = "${UiUtils.prettyLabel(p.name.replace('.', ' '))}\n${p.description}"
                    textSize = 12f
                    isChecked = existing?.permissionIds?.contains(p.id) == true || existing?.name == "super-admin"
                    tag = p.id
                    setPadding(8, 6, 8, 6)
                }
                groupBoxes.add(box)
                allBoxes.add(box)
                container.addView(box)
            }
        }
        scroll.addView(container)

        val dialog = AlertDialog.Builder(this)
            .setTitle(if (existing == null) "Create New Role" else "Permissions: ${UiUtils.prettyLabel(existing.name)}")
            .setView(scroll)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Save") { _, _ ->
                val pIds = allBoxes.filter { it.isChecked }.map { it.tag as Int }
                val body = JSONObject().apply {
                    if (existing == null) put("name", etName.text.toString().trim())
                    put("description", etDesc.text.toString().trim())
                    put("permission_ids", JSONArray(pIds))
                }
                val loading = SweetDialog.loading(this, "Saving...")
                val cb: (com.amanprojects.crm.core.ApiResult) -> Unit = { res ->
                    loading.dismiss()
                    if (res.ok) SweetDialog.success(this, "Saved!", res.message) { loadRoles() }
                    else SweetDialog.error(this, "Error", res.message)
                }
                if (existing == null) ApiClient.post(this, AppConfig.API_ROLES, body, cb)
                else ApiClient.put(this, "${AppConfig.API_ROLES}/${existing.id}/permissions", body, cb)
            }
            .create()
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 560, widthFraction = 0.94f)
    }

    private inner class RolesAdapter : RecyclerView.Adapter<RolesAdapter.VH>() {
        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvTitle: TextView = v.findViewById(R.id.tvRowTitle)
            val tvBadge: TextView = v.findViewById(R.id.tvRowBadge)
            val tvSub: TextView = v.findViewById(R.id.tvRowSubtitle)
            val tvMeta: TextView = v.findViewById(R.id.tvRowMeta)
            val actions: LinearLayout = v.findViewById(R.id.rowActions)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
            VH(LayoutInflater.from(parent.context).inflate(R.layout.item_simple_row, parent, false))

        override fun getItemCount() = roles.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val r = roles[position]
            h.tvTitle.text = UiUtils.prettyLabel(r.name)
            h.tvBadge.text = if (r.name == "super-admin") "All (${permissions.size})" else "${r.permissionIds.size} perms"
            h.tvSub.text = r.description.ifBlank { "Custom role" }
            h.tvMeta.visibility = View.VISIBLE
            h.tvMeta.text = "Users: ${r.usersCount}${if (r.isSystem) " · System Role" else ""}"

            h.actions.visibility = View.VISIBLE
            h.actions.removeAllViews()
            h.actions.addView(MaterialButton(this@RolesActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Edit Permissions"
                isAllCaps = false
                textSize = 12f
                minimumHeight = 0
                setBackgroundColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary_soft))
                setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary))
                setOnClickListener { showRoleDialog(r) }
            }, LinearLayout.LayoutParams(0, (38 * resources.displayMetrics.density).toInt(), 1f).apply { marginEnd = 6 })

            if (!r.isSystem) {
                h.actions.addView(MaterialButton(this@RolesActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                    text = "Del"
                    isAllCaps = false
                    textSize = 12f
                    minimumHeight = 0
                    setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.status_danger))
                    setOnClickListener {
                        SweetDialog.confirm(this@RolesActivity, "Delete Role?", "Delete \"${r.name}\"?", "Delete", isDestructive = true) {
                            ApiClient.delete(this@RolesActivity, "${AppConfig.API_ROLES}/${r.id}") { res ->
                                if (res.ok) loadRoles() else SweetDialog.error(this@RolesActivity, "Error", res.message)
                            }
                        }
                    }
                }, LinearLayout.LayoutParams(LinearLayout.LayoutParams.WRAP_CONTENT, (38 * resources.displayMetrics.density).toInt()))
            }
        }
    }
}
