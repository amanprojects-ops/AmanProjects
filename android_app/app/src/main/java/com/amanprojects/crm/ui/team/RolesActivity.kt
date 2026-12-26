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
                permissions.add(PermissionItem(p.optInt("id"), p.optString("name"), p.optString("description")))
            }
            binding.tvEmpty.visibility = if (roles.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun showRoleDialog(existing: RoleItem?) {
        val scroll = ScrollView(this)
        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            val pad = (20 * resources.displayMetrics.density).toInt()
            setPadding(pad, pad / 2, pad, pad / 2)
        }
        val etName = EditText(this).apply {
            hint = "Role Name (e.g. Support Agent)"
            setText(existing?.name ?: "")
            isEnabled = existing == null
        }
        val etDesc = EditText(this).apply {
            hint = "Description"
            setText(existing?.description ?: "")
        }
        container.addView(etName)
        container.addView(etDesc)

        container.addView(TextView(this).apply {
            text = "Permissions Matrix"
            textSize = 13f
            setPadding(0, 18, 0, 6)
            setTypeface(null, android.graphics.Typeface.BOLD)
        })

        val boxes = permissions.map { p ->
            CheckBox(this).apply {
                text = "${p.name} — ${p.description}"
                isChecked = existing?.permissionIds?.contains(p.id) == true
                tag = p.id
            }.also { container.addView(it) }
        }
        scroll.addView(container)

        AlertDialog.Builder(this)
            .setTitle(if (existing == null) "Create Role" else "Permissions: ${UiUtils.prettyLabel(existing.name)}")
            .setView(scroll)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Save") { _, _ ->
                val pIds = boxes.filter { it.isChecked }.map { it.tag as Int }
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
            .show()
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
            h.tvBadge.text = "${r.permissionIds.size} perms"
            h.tvSub.text = r.description.ifBlank { "Custom role" }
            h.tvMeta.visibility = View.VISIBLE
            h.tvMeta.text = "Users: ${r.usersCount}${if (r.isSystem) " · System Role" else ""}"

            h.actions.visibility = View.VISIBLE
            h.actions.removeAllViews()
            h.actions.addView(MaterialButton(this@RolesActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Edit Permissions"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary_soft))
                setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.brand_primary))
                setOnClickListener { showRoleDialog(r) }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })

            if (!r.isSystem) {
                h.actions.addView(MaterialButton(this@RolesActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                    text = "Del"
                    isAllCaps = false
                    setTextColor(ContextCompat.getColor(this@RolesActivity, R.color.status_danger))
                    setOnClickListener {
                        SweetDialog.confirm(this@RolesActivity, "Delete Role?", "Delete \"${r.name}\"?", "Delete", isDestructive = true) {
                            ApiClient.delete(this@RolesActivity, "${AppConfig.API_ROLES}/${r.id}") { res ->
                                if (res.ok) loadRoles() else SweetDialog.error(this@RolesActivity, "Error", res.message)
                            }
                        }
                    }
                })
            }
        }
    }
}
