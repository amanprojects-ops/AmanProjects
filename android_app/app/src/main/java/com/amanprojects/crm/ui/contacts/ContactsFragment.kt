package com.amanprojects.crm.ui.contacts

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.LinearLayout
import android.widget.TextView
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.R
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.LoadingHelper
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.core.UiUtils
import com.amanprojects.crm.data.ContactInquiry
import com.amanprojects.crm.databinding.FragmentContactsBinding
import com.google.android.material.button.MaterialButton
import com.google.android.material.chip.Chip
import org.json.JSONArray

class ContactsFragment : Fragment() {

    private var _binding: FragmentContactsBinding? = null
    private val binding get() = _binding!!
    private val items = mutableListOf<ContactInquiry>()
    private var currentFilter = "all"
    private lateinit var adapter: ContactsAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentContactsBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        adapter = ContactsAdapter()
        binding.rvContacts.layoutManager = GridLayoutManager(requireContext(), UiUtils.gridSpan(requireContext(), 2))
        binding.rvContacts.adapter = adapter

        listOf("all" to "All", "unread" to "Unread", "replied" to "Replied").forEachIndexed { idx, (k, label) ->
            binding.chipGroupContacts.addView(Chip(requireContext()).apply {
                id = View.generateViewId()
                text = label
                isCheckable = true
                isChecked = idx == 0
                setOnClickListener {
                    currentFilter = k
                    loadContacts()
                }
            })
        }

        binding.swipeRefresh.setOnRefreshListener { loadContacts() }
        loadContacts()
    }

    private var isFirstLoad = true

    private fun loadContacts() {
        val ctx = context ?: return
        if (isFirstLoad) {
            LoadingHelper.show(binding.pageLoader.root, "Loading inquiries...")
        } else {
            binding.swipeRefresh.isRefreshing = true
        }
        ApiClient.get(ctx, "${AppConfig.API_CONTACTS}?filter=$currentFilter") { res ->
            val b = _binding ?: return@get
            isFirstLoad = false
            LoadingHelper.hide(b.pageLoader.root)
            b.swipeRefresh.isRefreshing = false
            if (!res.ok) {
                SweetDialog.error(ctx, "Access Denied", res.message)
                return@get
            }
            items.clear()
            val arr = res.json?.optJSONObject("data")?.optJSONArray("items") ?: JSONArray()
            for (i in 0 until arr.length()) {
                arr.optJSONObject(i)?.let { items.add(ContactInquiry.fromJson(it)) }
            }
            b.tvEmpty.visibility = if (items.isEmpty()) View.VISIBLE else View.GONE
            adapter.notifyDataSetChanged()
        }
    }

    private inner class ContactsAdapter : RecyclerView.Adapter<ContactsAdapter.VH>() {

        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvTitle: TextView = v.findViewById(R.id.tvRowTitle)
            val tvBadge: TextView = v.findViewById(R.id.tvRowBadge)
            val tvSub: TextView = v.findViewById(R.id.tvRowSubtitle)
            val tvMeta: TextView = v.findViewById(R.id.tvRowMeta)
            val actions: LinearLayout = v.findViewById(R.id.rowActions)
        }

        override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): VH {
            return VH(LayoutInflater.from(parent.context).inflate(R.layout.item_simple_row, parent, false))
        }

        override fun getItemCount(): Int = items.size

        override fun onBindViewHolder(h: VH, position: Int) {
            val ctx = h.itemView.context
            val c = items[position]
            h.tvTitle.text = c.name
            h.tvBadge.text = when {
                c.repliedAt.isNotBlank() -> "Replied"
                !c.isRead -> "Unread"
                else -> "Read"
            }
            h.tvBadge.setTextColor(
                ContextCompat.getColor(
                    ctx,
                    if (c.repliedAt.isNotBlank()) R.color.status_success else if (!c.isRead) R.color.status_danger else R.color.text_secondary
                )
            )
            h.tvSub.text = "${c.subject}\n${c.message}"
            h.tvMeta.visibility = View.VISIBLE
            h.tvMeta.text = listOfNotNull(c.email.takeIf { it.isNotBlank() }, c.phone.takeIf { it.isNotBlank() }, c.createdAt).joinToString(" · ")

            h.actions.visibility = View.VISIBLE
            h.actions.removeAllViews()
            h.actions.addView(MaterialButton(ctx, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Reply"
                isAllCaps = false
                setBackgroundColor(ContextCompat.getColor(ctx, R.color.brand_primary_soft))
                setTextColor(ContextCompat.getColor(ctx, R.color.brand_primary))
                setOnClickListener { UiUtils.sendEmail(ctx, c.email, "Re: ${c.subject}") }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })

            h.actions.addView(MaterialButton(ctx, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Mark Replied"
                isAllCaps = false
                isEnabled = c.repliedAt.isBlank()
                setBackgroundColor(ContextCompat.getColor(ctx, R.color.status_success_soft))
                setTextColor(ContextCompat.getColor(ctx, R.color.status_success))
                setOnClickListener {
                    ApiClient.post(ctx, "${AppConfig.API_CONTACTS}/${c.id}/mark-replied") { res ->
                        if (res.ok) loadContacts() else SweetDialog.error(ctx, "Error", res.message)
                    }
                }
            }, LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply { marginEnd = 6 })

            h.actions.addView(MaterialButton(ctx, null, com.google.android.material.R.attr.materialButtonOutlinedStyle).apply {
                text = "Del"
                isAllCaps = false
                setTextColor(ContextCompat.getColor(ctx, R.color.status_danger))
                setOnClickListener {
                    SweetDialog.confirm(ctx, "Delete Inquiry?", "Remove inquiry from ${c.name}?", "Delete", isDestructive = true) {
                        ApiClient.delete(ctx, "${AppConfig.API_CONTACTS}/${c.id}") { res ->
                            if (res.ok) loadContacts() else SweetDialog.error(ctx, "Error", res.message)
                        }
                    }
                }
            })
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
