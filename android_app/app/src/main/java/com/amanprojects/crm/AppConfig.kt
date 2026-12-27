package com.amanprojects.crm

/**
 * Compile-time static backend configuration.
 * Values are injected strictly from gitignored `android_app/local.properties`
 * (or defaults in `android_app/app/build.gradle.kts`) and are never exposed
 * or editable inside the public app UI.
 */
object AppConfig {
    private const val API_PREFIX = "/api/v1"

    // Hidden static build-time constants
    private const val STATIC_BASE_URL = BuildConfig.DEFAULT_BASE_URL
    private const val STATIC_API_TOKEN = BuildConfig.DEFAULT_API_TOKEN

    // Internal endpoint paths
    const val API_AUTH_TOKEN = "/auth/token"
    const val API_AUTH_ME = "/auth/me"
    const val API_AUTH_REVOKE = "/auth/revoke"
    const val API_PROFILE = "/profile"
    const val API_DASHBOARD = "/dashboard"
    const val API_SERVICES = "/services"
    const val API_LEADS = "/leads"
    const val API_LEADS_SYNC = "/leads/sync"
    const val API_LEADS_CALLER_DIR = "/leads/caller-directory"
    const val API_LEADS_LOOKUP_PHONE = "/leads/lookup-phone"
    const val API_LEADS_BULK_ASSIGN = "/leads/bulk-assign"
    const val API_LEADS_BULK_DELETE = "/leads/bulk-delete"
    const val API_CALL_SCHEDULES = "/call-schedules"
    const val API_CALL_DUE_REMINDERS = "/call-schedules/due-reminders"
    const val API_CONTACTS = "/contacts"
    const val API_USERS = "/users"
    const val API_ROLES = "/roles"
    const val API_TOKENS = "/api-tokens"
    const val API_CONTENT_SUMMARY = "/content/summary"
    const val API_APP_LATEST = "/app/latest"

    private fun normalizedBase(): String {
        var cleaned = STATIC_BASE_URL.trim().trimEnd('/')
        if (cleaned.endsWith(API_PREFIX, ignoreCase = true)) {
            cleaned = cleaned.dropLast(API_PREFIX.length).trimEnd('/')
        }
        return cleaned
    }

    fun getApiToken(): String = STATIC_API_TOKEN.trim()

    fun hasStaticToken(): Boolean = getApiToken().isNotBlank()

    fun apiUrl(endpoint: String): String {
        val path = if (endpoint.startsWith("/")) endpoint else "/$endpoint"
        return "${normalizedBase()}$API_PREFIX$path"
    }
}
