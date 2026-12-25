package com.amanprojects.crm.core

import android.content.Context
import com.amanprojects.crm.AppConfig
import org.json.JSONArray
import org.json.JSONObject

class SessionManager(context: Context) {
    private val appCtx = context.applicationContext
    private val prefs = appCtx.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)

    companion object {
        private const val PREFS_NAME = "aman_crm_session"
        private const val KEY_TOKEN = "token"
        private const val KEY_USER_ID = "user_id"
        private const val KEY_USER_NAME = "user_name"
        private const val KEY_USER_EMAIL = "user_email"
        private const val KEY_USER_PHONE = "user_phone"
        private const val KEY_ROLES = "roles"
        private const val KEY_PERMISSIONS = "permissions"
        private const val KEY_IS_ADMIN = "is_admin"
    }

    fun saveSession(token: String, userJson: JSONObject) {
        val roles = parseStringList(userJson.optJSONArray("roles"))
        val perms = parseStringList(userJson.optJSONArray("permissions"))
        prefs.edit()
            .putString(KEY_TOKEN, token)
            .putInt(KEY_USER_ID, userJson.optInt("id", userJson.optInt("user_id", 0)))
            .putString(KEY_USER_NAME, userJson.optString("name", "User"))
            .putString(KEY_USER_EMAIL, userJson.optString("email", ""))
            .putString(KEY_USER_PHONE, userJson.optString("phone", ""))
            .putString(KEY_ROLES, JSONArray(roles).toString())
            .putString(KEY_PERMISSIONS, JSONArray(perms).toString())
            .putBoolean(KEY_IS_ADMIN, userJson.optBoolean("is_admin", false) || roles.contains("super-admin") || roles.contains("admin"))
            .apply()
    }

    fun updateUser(userJson: JSONObject) {
        val roles = if (userJson.has("roles")) parseStringList(userJson.optJSONArray("roles")) else getRoles()
        val perms = if (userJson.has("permissions")) parseStringList(userJson.optJSONArray("permissions")) else getPermissions()
        prefs.edit()
            .putString(KEY_USER_NAME, userJson.optString("name", getUserName()))
            .putString(KEY_USER_EMAIL, userJson.optString("email", getUserEmail()))
            .putString(KEY_USER_PHONE, userJson.optString("phone", getUserPhone()))
            .putString(KEY_ROLES, JSONArray(roles).toString())
            .putString(KEY_PERMISSIONS, JSONArray(perms).toString())
            .putBoolean(KEY_IS_ADMIN, userJson.optBoolean("is_admin", isAdmin()) || roles.contains("super-admin") || roles.contains("admin"))
            .apply()
    }

    fun getToken(): String? {
        val runtime = prefs.getString(KEY_TOKEN, null)?.takeIf { it.isNotBlank() }
        if (runtime != null) return runtime
        return AppConfig.getApiToken(appCtx).takeIf { it.isNotBlank() }
    }

    fun hasRuntimeToken(): Boolean = !prefs.getString(KEY_TOKEN, null).isNullOrBlank()

    fun isLoggedIn(): Boolean = hasRuntimeToken()

    fun getUserId(): Int = prefs.getInt(KEY_USER_ID, 0)

    fun getUserName(): String = prefs.getString(KEY_USER_NAME, "User") ?: "User"

    fun getUserEmail(): String = prefs.getString(KEY_USER_EMAIL, "") ?: ""

    fun getUserPhone(): String = prefs.getString(KEY_USER_PHONE, "") ?: ""

    fun getRoles(): List<String> = parseStoredList(KEY_ROLES)

    fun getPermissions(): List<String> = parseStoredList(KEY_PERMISSIONS)

    fun getPrimaryRoleLabel(): String {
        val role = getRoles().firstOrNull() ?: if (isAdmin()) "admin" else "staff"
        return role.replace('-', ' ').split(' ').joinToString(" ") { w ->
            w.replaceFirstChar { if (it.isLowerCase()) it.titlecase() else it.toString() }
        }
    }

    fun isAdmin(): Boolean = prefs.getBoolean(KEY_IS_ADMIN, false)

    fun hasPermission(permission: String): Boolean {
        if (isAdmin()) return true
        val perms = getPermissions()
        return perms.contains("all") || perms.contains(permission)
    }

    fun clear() {
        prefs.edit().clear().apply()
    }

    private fun parseStringList(arr: JSONArray?): List<String> {
        if (arr == null) return emptyList()
        val list = mutableListOf<String>()
        for (i in 0 until arr.length()) {
            val s = arr.optString(i)
            if (s.isNotBlank()) list.add(s)
        }
        return list
    }

    private fun parseStoredList(key: String): List<String> {
        val raw = prefs.getString(key, "[]") ?: "[]"
        return try {
            parseStringList(JSONArray(raw))
        } catch (_: Exception) {
            emptyList()
        }
    }
}
