package com.amanprojects.crm.data

import org.json.JSONArray
import org.json.JSONObject

data class StaffMember(val id: Int, val name: String, val email: String)

data class LeadSummary(
    val id: Int,
    val businessName: String,
    val category: String,
    val status: String,
    val crmLabel: String,
    val phone: String,
    val email: String,
    val website: String,
    val address: String,
    val rating: Double,
    val reviewCount: Int,
    val isIndianMobile: Boolean,
    val whatsappUrl: String,
    val mapsUrl: String,
    val overallScore: Int?,
    val assignedName: String,
    val nextCallLabel: String,
    val nextCallOverdue: Boolean,
    val proposalsCount: Int,
    val callCount: Int,
    val lastCalledLabel: String,
    val lastCallDurationSec: Int?,
    val lastRemark: String,
    val viewedAt: String
) {
    companion object {
        fun fromJson(o: JSONObject): LeadSummary {
            val score = if (o.isNull("overall_score")) {
                o.optJSONObject("latest_analysis")?.let { if (it.isNull("overall_score")) null else it.optInt("overall_score") }
            } else {
                o.optInt("overall_score")
            }
            val proposalsArr = o.optJSONArray("proposals")
            val rawStatus = o.optString("status", "new")
            return LeadSummary(
                id = o.optInt("id"),
                businessName = o.optString("business_name", "Unnamed Lead"),
                category = o.optString("category", "").takeIf { it != "null" } ?: "",
                status = rawStatus,
                crmLabel = o.optString("crm_label", "").takeIf { it != "null" && it.isNotBlank() } ?: "",
                phone = o.optString("primary_phone", "").takeIf { it != "null" } ?: "",
                email = o.optString("primary_email", "").takeIf { it != "null" } ?: "",
                website = o.optString("website", "").takeIf { it != "null" } ?: "",
                address = o.optString("address", "").takeIf { it != "null" } ?: "",
                rating = o.optDouble("rating", 0.0),
                reviewCount = o.optInt("review_count", 0),
                isIndianMobile = o.optBoolean("is_indian_mobile", false),
                whatsappUrl = o.optString("whatsapp_url", "").takeIf { it != "null" } ?: "",
                mapsUrl = o.optString("maps_url", "").takeIf { it != "null" } ?: "",
                overallScore = score,
                assignedName = o.optString("assigned_name", "").takeIf { it != "null" } ?: "",
                nextCallLabel = o.optString("next_call_label", "").takeIf { it != "null" } ?: "",
                nextCallOverdue = o.optBoolean("next_call_overdue", false),
                proposalsCount = proposalsArr?.length() ?: 0,
                callCount = o.optInt("call_count", 0),
                lastCalledLabel = o.optString("last_called_label", "").takeIf { it != "null" } ?: "",
                lastCallDurationSec = if (o.isNull("last_call_duration_sec")) null else o.optInt("last_call_duration_sec"),
                lastRemark = o.optString("last_remark", "").takeIf { it != "null" } ?: "",
                viewedAt = o.optString("viewed_at", "").takeIf { it != "null" } ?: ""
            )
        }
    }
}

data class CallScheduleItem(
    val id: Int,
    val leadId: Int,
    val businessName: String,
    val category: String,
    val phone: String,
    val whatsappUrl: String,
    val assignedName: String,
    val scheduledDate: String,
    val scheduledDateLabel: String,
    val scheduledTime: String,
    val scheduledTimeLabel: String,
    val scheduledAtLabel: String,
    val remindBeforeMinutes: Int,
    val priority: String,
    val callType: String,
    val status: String,
    val notes: String,
    val outcome: String,
    val isOverdue: Boolean,
    val isDueSoon: Boolean
) {
    companion object {
        fun fromJson(o: JSONObject): CallScheduleItem = CallScheduleItem(
            id = o.optInt("id"),
            leadId = o.optInt("lead_id"),
            businessName = o.optString("business_name", "Lead"),
            category = o.optString("category", ""),
            phone = o.optString("phone", ""),
            whatsappUrl = o.optString("whatsapp_url", "").takeIf { it != "null" } ?: "",
            assignedName = o.optString("assigned_name", ""),
            scheduledDate = o.optString("scheduled_date", ""),
            scheduledDateLabel = o.optString("scheduled_date_label", ""),
            scheduledTime = o.optString("scheduled_time", ""),
            scheduledTimeLabel = o.optString("scheduled_time_label", ""),
            scheduledAtLabel = o.optString("scheduled_at_label", o.optString("scheduled_at", "")),
            remindBeforeMinutes = o.optInt("remind_before_minutes", 15),
            priority = o.optString("priority", "normal"),
            callType = o.optString("call_type", "phone"),
            status = o.optString("status", "pending"),
            notes = o.optString("notes", ""),
            outcome = o.optString("outcome", ""),
            isOverdue = o.optBoolean("is_overdue", false),
            isDueSoon = o.optBoolean("is_due_soon", false)
        )
    }
}

data class ContactInquiry(
    val id: Int,
    val name: String,
    val email: String,
    val phone: String,
    val subject: String,
    val message: String,
    val isRead: Boolean,
    val repliedAt: String,
    val createdAt: String
) {
    companion object {
        fun fromJson(o: JSONObject): ContactInquiry = ContactInquiry(
            id = o.optInt("id"),
            name = o.optString("name", "Visitor"),
            email = o.optString("email", ""),
            phone = o.optString("phone", "").takeIf { it != "null" } ?: "",
            subject = o.optString("subject", "").takeIf { it != "null" } ?: "General Inquiry",
            message = o.optString("message", ""),
            isRead = o.optBoolean("read", o.optBoolean("is_read", false)),
            repliedAt = o.optString("replied_at", "").takeIf { it != "null" } ?: "",
            createdAt = o.optString("created_at", "").take(10)
        )
    }
}

data class TeamUser(
    val id: Int,
    val name: String,
    val email: String,
    val phone: String,
    val isActive: Boolean,
    val assignedLeadsCount: Int,
    val callSchedulesCount: Int,
    val roleIds: List<Int>,
    val roleNames: List<String>
) {
    companion object {
        fun fromJson(o: JSONObject): TeamUser {
            val rolesArr = o.optJSONArray("roles") ?: JSONArray()
            val ids = mutableListOf<Int>()
            val names = mutableListOf<String>()
            for (i in 0 until rolesArr.length()) {
                val r = rolesArr.optJSONObject(i) ?: continue
                ids.add(r.optInt("id"))
                names.add(r.optString("name"))
            }
            return TeamUser(
                id = o.optInt("id"),
                name = o.optString("name"),
                email = o.optString("email"),
                phone = o.optString("phone", "").takeIf { it != "null" } ?: "",
                isActive = o.optBoolean("is_active", true),
                assignedLeadsCount = o.optInt("assigned_leads_count", 0),
                callSchedulesCount = o.optInt("call_schedules_count", 0),
                roleIds = ids,
                roleNames = names
            )
        }
    }
}

data class RoleItem(
    val id: Int,
    val name: String,
    val description: String,
    val usersCount: Int,
    val isSystem: Boolean,
    val permissionIds: List<Int>
) {
    companion object {
        fun fromJson(o: JSONObject): RoleItem {
            val pArr = o.optJSONArray("permissions") ?: JSONArray()
            val ids = mutableListOf<Int>()
            for (i in 0 until pArr.length()) {
                ids.add(pArr.optInt(i))
            }
            return RoleItem(
                id = o.optInt("id"),
                name = o.optString("name"),
                description = o.optString("description", "").takeIf { it != "null" } ?: "",
                usersCount = o.optInt("users_count", 0),
                isSystem = o.optBoolean("is_system", false),
                permissionIds = ids
            )
        }
    }
}

data class PermissionItem(val id: Int, val name: String, val description: String, val group: String = "General")

data class ApiTokenItem(
    val id: Int,
    val name: String,
    val lastUsedAt: String,
    val createdAt: String,
    val isCurrent: Boolean
)
