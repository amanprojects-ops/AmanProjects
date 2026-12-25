package com.amanprojects.crm

import android.content.Context
import android.net.Uri
import java.net.HttpURLConnection
import java.net.URL

/**
 * Single centralized configuration for ALL API v1 URLs.
 * Change DEFAULT_BASE_URL in app/build.gradle.kts (or via SetupActivity inside the app)
 * and every native API call across the entire app updates automatically.
 */
object AppConfig {
    private const val PREFS_NAME = "aman_crm_prefs"
    private const val KEY_BASE_URL = "base_url"

    const val DEFAULT_BASE_URL = BuildConfig.DEFAULT_BASE_URL
    const val EMULATOR_BASE_URL = "http://172.23.175.19/AmanProjects"
    const val ADMIN_PREFIX = "/admin"
    const val API_PREFIX = "/api/v1"

    // Common API v1 endpoints
    const val API_PING = "/ping"
    const val API_AUTH_TOKEN = "/auth/token"
    const val API_AUTH_ME = "/auth/me"
    const val API_AUTH_REVOKE = "/auth/revoke"
    const val API_PROFILE = "/profile"
    const val API_DASHBOARD = "/dashboard"
    const val API_SERVICES = "/services"
    const val API_LEADS = "/leads"
    const val API_LEADS_SYNC = "/leads/sync"
    const val API_LEADS_BULK_ASSIGN = "/leads/bulk-assign"
    const val API_LEADS_BULK_DELETE = "/leads/bulk-delete"
    const val API_CALL_SCHEDULES = "/call-schedules"
    const val API_CALL_DUE_REMINDERS = "/call-schedules/due-reminders"
    const val API_CONTACTS = "/contacts"
    const val API_USERS = "/users"
    const val API_ROLES = "/roles"
    const val API_TOKENS = "/api-tokens"
    const val API_CONTENT_SUMMARY = "/content/summary"

    fun normalizeBaseUrl(raw: String): String {
        var cleaned = raw.trim().trimEnd('/')
        if (cleaned.endsWith(API_PREFIX, ignoreCase = true)) {
            cleaned = cleaned.dropLast(API_PREFIX.length).trimEnd('/')
        }
        if (cleaned.endsWith(ADMIN_PREFIX, ignoreCase = true)) {
            cleaned = cleaned.dropLast(ADMIN_PREFIX.length).trimEnd('/')
        }
        return cleaned
    }

    fun isValidBaseUrl(raw: String): Boolean {
        val normalized = normalizeBaseUrl(raw)
        if (normalized.isEmpty()) return false
        val uri = Uri.parse(normalized)
        val scheme = uri.scheme?.lowercase() ?: return false
        if (scheme != "http" && scheme != "https") return false
        return !uri.host.isNullOrBlank()
    }

    fun getBaseUrl(context: Context): String {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val saved = prefs.getString(KEY_BASE_URL, null)
        return if (!saved.isNullOrBlank()) normalizeBaseUrl(saved) else normalizeBaseUrl(DEFAULT_BASE_URL)
    }

    fun setBaseUrl(context: Context, url: String) {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        prefs.edit().putString(KEY_BASE_URL, normalizeBaseUrl(url)).apply()
    }

    fun apiBaseUrl(context: Context): String = "${getBaseUrl(context)}$API_PREFIX"

    fun apiUrl(context: Context, endpoint: String): String {
        val path = if (endpoint.startsWith("/")) endpoint else "/$endpoint"
        return "${apiBaseUrl(context)}$path"
    }

    fun pingServer(rawBaseUrl: String): Pair<Boolean, String> {
        val clean = normalizeBaseUrl(rawBaseUrl)
        if (!isValidBaseUrl(clean)) {
            return false to "Invalid URL format"
        }
        val pingUrl = "$clean$API_PREFIX$API_PING"
        return try {
            val conn = (URL(pingUrl).openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 7000
                readTimeout = 7000
                setRequestProperty("Accept", "application/json")
            }
            val code = conn.responseCode
            conn.disconnect()
            if (code in 200..299) {
                true to "Connected to $clean ($API_PREFIX/ping OK)"
            } else {
                false to "Server responded with HTTP $code"
            }
        } catch (e: Exception) {
            false to "Cannot reach server: ${e.message ?: "network error"}"
        }
    }
}
