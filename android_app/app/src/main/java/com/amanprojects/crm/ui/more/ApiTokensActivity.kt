package com.amanprojects.crm.ui.more

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.EditText
import android.widget.LinearLayout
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
import com.amanprojects.crm.data.ApiTokenItem
import com.amanprojects.crm.databinding.ActivityListCrudBinding
import com.google.android.material.button.MaterialButton
import org.json.JSONArray
import org.json.JSONObject

class ApiTokensActivity : AppCompatActivity() {

    private lateinit var binding: ActivityListCrudBinding
    private val tokens = mutableListOf<ApiTokenItem>()
    private lateinit var adapter: TokensAdapter

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListCrudBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.tvTitle.text = "Sanctum API Tokens"
        binding.fabAdd.text = "Generate Token"
        binding.btnBack.setOnClickListener { finish() }

        adapter = TokensAdapter()
        binding.rvItems.layoutManager = GridLayoutManager(this, UiUtils.gridSpan(this, 2))
        binding.rvItems.adapter = adapter

        binding.swipeRefresh.setOnRefreshListener { loadTokens() }
        binding.fabAdd.setOnClickListener { showCreateDialog() }

        loadTokens()
    }

    private var isFirstLoad = true

    private fun loadTokens() {
        if (isFirstLoad) LoadingHelper.show(binding.pageLoader.root, "Loading API tokens...")
        else binding.swipeRefresh.isRefreshing = true
        ApiClient.get(this, AppConfig.API_TOKENS) { res ->
            isFirstLoad = false
            LoadingHelper.hide(binding.pageLoader.root)
            binding.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(this, "Access Denied", res.message) { finish() }
                return@get
            }
            tokens.clear()
            val arr = res.json?.optJSONArray("data") ?: JSONArray()
            for (i in 0 until arr.length()) {
                val t = arr.optJSONObject(i) ?: continue
                tokens.add(
                    ApiTokenItem(
                        id = t.optInt("id"),
                        name = t.optString("name"),
                        lastUsedAt = t.optString("last_used_at", "Never").takeIf { it != "null" } ?: "Never",
                        createdAt = t.optString("created_at", ""),
                        isCurrent = t.optBoolean("is_current", false)
                    )
                )
            }
            binding.tvEmpty.visibility = if (tokens.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private fun showCreateDialog() {
        val pad = UiUtils.dpToPx(this, 20)
        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(pad, pad / 2, pad, 0)
        }
        val et = EditText(this).apply { hint = "Token Name (e.g. LeadHarvest Chrome)" }
        container.addView(et)

        val dialog = AlertDialog.Builder(this)
            .setTitle("Generate API Token")
            .setView(container)
            .setNegativeButton("Cancel", null)
            .setPositiveButton("Generate") { _, _ ->
                val name = et.text.toString().trim()
                if (name.isEmpty()) return@setPositiveButton
                val body = JSONObject().put("name", name)
                ApiClient.post(this, AppConfig.API_TOKENS, body) { res ->
                    if (!res.ok) {
                        SweetDialog.error(this, "Error", res.message)
                        return@post
                    }
                    val tokenVal = res.json?.optJSONObject("data")?.optString("plain_text_token").orEmpty()
                    UiUtils.copyToClipboard(this, "API Token", tokenVal)
                    SweetDialog.success(this, "Token Copied!", "Save this token safely:\n\n$tokenVal") {
                        loadTokens()
                    }
                }
            }
            .create()
        dialog.show()
        UiUtils.applyResponsiveDialogWidth(dialog, maxWidthDp = 460, widthFraction = 0.92f)
    }

    private inner class TokensAdapter : RecyclerView.Adapter<TokensAdapter.VH>() {
        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvTitle: TextView = v.findViewById(R.id.tvRowTitle)
            val tvBadge: TextView = v.findViewById(R.id.tvRowBadge)
            val tvSub: TextView = v.findViewById(R.id.tvRowSubtitle)
            val actions: LinearLayout = v.findViewById(R.id.rowActions)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
            VH(LayoutInflater.from(parent.context).inflate(R.layout.item_simple_row, parent, false))

        override fun getItemCount() = tokens.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val t = tokens[position]
            h.tvTitle.text = t.name
            h.tvBadge.text = if (t.isCurrent) "This Device" else "Active"
            h.tvSub.text = "Created: ${t.createdAt} · Last Used: ${t.lastUsedAt}"
            h.actions.visibility = View.VISIBLE
            h.actions.removeAllViews()
            if (!t.isCurrent) {
                h.actions.addView(MaterialButton(this@ApiTokensActivity, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                    text = "Revoke Token"
                    isAllCaps = false
                    setTextColor(ContextCompat.getColor(this@ApiTokensActivity, R.color.status_danger))
                    setOnClickListener {
                        SweetDialog.confirm(this@ApiTokensActivity, "Revoke Token?", "Revoke \"${t.name}\"?", "Revoke", isDestructive = true) {
                            ApiClient.delete(this@ApiTokensActivity, "${AppConfig.API_TOKENS}/${t.id}") { res ->
                                if (res.ok) loadTokens() else SweetDialog.error(this@ApiTokensActivity, "Error", res.message)
                            }
                        }
                    }
                })
            }
        }
    }
}
