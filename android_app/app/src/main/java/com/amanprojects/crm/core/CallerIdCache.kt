package com.amanprojects.crm.core

import android.content.Context
import com.amanprojects.crm.AppConfig
import org.json.JSONArray
import org.json.JSONObject
import java.net.URLEncoder

data class CallerMatch(
    val leadId: Int,
    val businessName: String,
    val category: String,
    val status: String,
    val phone: String,
    val assignedName: String,
    val crmLabel: String = "",
    val callCount: Int = 0,
    val lastRemark: String = ""
)

/**
 * Local instant offline phone-number -> client business directory for zero-latency Caller ID
 * during incoming calls and SMS messages. Falls back to live API lookup if not cached yet.
 */
object CallerIdCache {
    private const val PREFS_NAME = "aman_caller_id_cache"
    private const val KEY_MAP = "phone_map_json"
    private const val KEY_COUNT = "cached_count"
    private const val KEY_UPDATED = "updated_at_ms"

    fun normalizeKey(raw: String?): String {
        val digits = raw?.filter { it.isDigit() }.orEmpty()
        return if (digits.length >= 10) digits.takeLast(10) else digits
    }

    fun getCachedCount(context: Context): Int {
        return context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE).getInt(KEY_COUNT, 0)
    }

    fun lookupLocal(context: Context, rawPhone: String?): CallerMatch? {
        val key = normalizeKey(rawPhone)
        if (key.length < 7) return null
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val raw = prefs.getString(KEY_MAP, null) ?: return null
        return try {
            val map = JSONObject(raw)
            val o = map.optJSONObject(key) ?: return null
            CallerMatch(
                leadId = o.optInt("lead_id"),
                businessName = o.optString("business_name", "Client"),
                category = o.optString("category", ""),
                status = o.optString("status", "new"),
                phone = o.optString("phone", rawPhone.orEmpty()),
                assignedName = o.optString("assigned_name", ""),
                crmLabel = o.optString("crm_label", "").takeIf { it != "null" } ?: "",
                callCount = o.optInt("call_count", 0),
                lastRemark = o.optString("last_remark", "").takeIf { it != "null" } ?: ""
            )
        } catch (_: Exception) {
            null
        }
    }

    /**
     * Checks local offline cache first; if not found and user is authenticated, queries backend API.
     */
    fun resolve(context: Context, rawPhone: String?, callback: (CallerMatch?) -> Unit) {
        val local = lookupLocal(context, rawPhone)
        if (local != null) {
            callback(local)
            return
        }
        val key = normalizeKey(rawPhone)
        if (key.length < 7 || SessionManager(context).getToken().isNullOrBlank()) {
            callback(null)
            return
        }
        val encoded = URLEncoder.encode(rawPhone.orEmpty(), "UTF-8")
        ApiClient.get(context, "${AppConfig.API_LEADS_LOOKUP_PHONE}?phone=$encoded") { res ->
            if (!res.ok) {
                callback(null)
                return@get
            }
            val o = res.json?.optJSONObject("data")
            if (o == null || o.optInt("lead_id", 0) <= 0) {
                callback(null)
                return@get
            }
            val match = CallerMatch(
                leadId = o.optInt("lead_id"),
                businessName = o.optString("business_name", "Client"),
                category = o.optString("category", ""),
                status = o.optString("status", "new"),
                phone = o.optString("phone", rawPhone.orEmpty()),
                assignedName = o.optString("assigned_name", ""),
                crmLabel = o.optString("crm_label", "").takeIf { it != "null" } ?: "",
                callCount = o.optInt("call_count", 0),
                lastRemark = o.optString("last_remark", "").takeIf { it != "null" } ?: ""
            )
            saveSingle(context, key, o)
            callback(match)
        }
    }

    fun syncFromServer(context: Context, onComplete: ((Boolean, Int, String) -> Unit)? = null) {
        if (SessionManager(context).getToken().isNullOrBlank()) {
            onComplete?.invoke(false, 0, "Not signed in")
            return
        }
        ApiClient.get(context, AppConfig.API_LEADS_CALLER_DIR) { res ->
            if (!res.ok) {
                onComplete?.invoke(false, getCachedCount(context), res.message)
                return@get
            }
            val entries = res.json?.optJSONObject("data")?.optJSONArray("entries") ?: JSONArray()
            val map = JSONObject()
            var count = 0
            for (i in 0 until entries.length()) {
                val o = entries.optJSONObject(i) ?: continue
                val key = normalizeKey(o.optString("phone"))
                if (key.length >= 7) {
                    map.put(key, o)
                    count++
                }
            }
            context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE).edit()
                .putString(KEY_MAP, map.toString())
                .putInt(KEY_COUNT, count)
                .putLong(KEY_UPDATED, System.currentTimeMillis())
                .apply()
            onComplete?.invoke(true, count, "Synced $count client numbers for instant Caller ID.")
        }
    }

    private fun saveSingle(context: Context, key: String, obj: JSONObject) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val map = try {
            JSONObject(prefs.getString(KEY_MAP, "{}") ?: "{}")
        } catch (_: Exception) {
            JSONObject()
        }
        map.put(key, obj)
        prefs.edit()
            .putString(KEY_MAP, map.toString())
            .putInt(KEY_COUNT, map.length())
            .apply()
    }
}
