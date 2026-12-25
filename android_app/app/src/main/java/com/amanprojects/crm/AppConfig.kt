package com.amanprojects.crm

import android.content.Context
import android.net.Uri
import java.net.HttpURLConnection
import java.net.URL

/**
 * Single centralized configuration for ALL website & API v1 URLs.
 * Change DEFAULT_BASE_URL in app/build.gradle.kts (or via SetupActivity inside the app)
 * and every WebView route and API endpoint updates automatically.
 */
object AppConfig {
    private const val PREFS_NAME = "aman_crm_prefs"
    private const val KEY_BASE_URL = "base_url"

    // Common base URL constants (zero hardcoded URLs elsewhere in the app)
    const val DEFAULT_BASE_URL = BuildConfig.DEFAULT_BASE_URL
    const val EMULATOR_BASE_URL = "http://10.0.2.2/AmanProjects"
    const val ADMIN_PREFIX = "/admin"
    const val API_PREFIX = "/api/v1"

    // Common API v1 endpoints
    const val API_PING = "/ping"
    const val API_AUTH_TOKEN = "/auth/token"
    const val API_AUTH_ME = "/auth/me"
    const val API_AUTH_REVOKE = "/auth/revoke"
    const val API_SERVICES = "/services"
    const val API_LEADS = "/leads"
    const val API_LEADS_SYNC = "/leads/sync"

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

    fun adminUrl(context: Context, path: String = ""): String {
        val base = getBaseUrl(context)
        val suffix = path.trimStart('/')
        return if (suffix.isEmpty()) "$base$ADMIN_PREFIX" else "$base$ADMIN_PREFIX/$suffix"
    }

    fun apiBaseUrl(context: Context): String = "${getBaseUrl(context)}$API_PREFIX"

    fun apiUrl(context: Context, endpoint: String): String {
        val path = if (endpoint.startsWith("/")) endpoint else "/$endpoint"
        return "${apiBaseUrl(context)}$path"
    }

    fun getHost(context: Context): String? {
        return Uri.parse(getBaseUrl(context)).host?.lowercase()
    }

    /**
     * Lightweight blocking check against GET {baseUrl}/api/v1/ping.
     * Call from a background thread (e.g., Thread { ... }).
     */
    fun pingServer(rawBaseUrl: String): Pair<Boolean, String> {
        val clean = normalizeBaseUrl(rawBaseUrl)
        if (!isValidBaseUrl(clean)) {
            return false to "Invalid URL format"
        }
        val pingUrl = "$clean$API_PREFIX$API_PING"
        return try {
            val conn = (URL(pingUrl).openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 6000
                readTimeout = 6000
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
