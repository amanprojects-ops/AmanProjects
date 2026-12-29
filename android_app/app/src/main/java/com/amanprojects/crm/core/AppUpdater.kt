package com.amanprojects.crm.core

import android.app.Activity
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.Handler
import android.os.Looper
import android.provider.Settings
import androidx.core.content.FileProvider
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.BuildConfig
import java.io.File
import java.io.FileOutputStream
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors

/**
 * Checks for newer APK releases published on the website Admin Panel and launches
 * an IN-PLACE update via FileProvider so user login & granted permissions stay intact.
 */
object AppUpdater {
    private val executor = Executors.newSingleThreadExecutor()
    private val mainHandler = Handler(Looper.getMainLooper())
    private var checkedThisSession = false

    fun checkForUpdate(activity: Activity, silent: Boolean = true) {
        if (silent && checkedThisSession) return
        checkedThisSession = true

        val loading = if (!silent) SweetDialog.loading(activity, "Checking for updates...") else null

        ApiClient.get(activity, AppConfig.API_APP_LATEST) { res ->
            loading?.dismiss()
            if (activity.isFinishing || activity.isDestroyed) return@get

            if (!res.ok) {
                if (!silent) SweetDialog.error(activity, "Update Check Failed", res.message)
                return@get
            }

            val data = res.json?.optJSONObject("data")
            if (data == null) {
                if (!silent) SweetDialog.info(activity, "Up to Date", "You are already on the latest version (v${BuildConfig.VERSION_NAME}).")
                return@get
            }

            val remoteCode = data.optInt("version_code", 0)
            val remoteName = data.optString("version_name", "")
            val sizeLabel = data.optString("formatted_size", "")
            val notes = data.optString("release_notes", "").trim()
            val downloadUrl = data.optString("download_url", "").trim()

            if (!isNewerVersion(remoteName, remoteCode, BuildConfig.VERSION_NAME, BuildConfig.VERSION_CODE) || downloadUrl.isBlank()) {
                if (!silent) {
                    SweetDialog.success(
                        activity,
                        "Already Up to Date",
                        "Current version: v${BuildConfig.VERSION_NAME} (Build #${BuildConfig.VERSION_CODE})"
                    )
                }
                return@get
            }

            val msg = buildString {
                append("New version v$remoteName (Build #$remoteCode)")
                if (sizeLabel.isNotBlank()) append(" · $sizeLabel")
                append(" is available.\n\n")
                if (notes.isNotBlank()) {
                    append("What's new:\n$notes\n\n")
                }
                append("Tip: Do NOT uninstall the old app — updating in-place keeps all permissions and your login session safe.")
            }

            SweetDialog.confirm(
                activity,
                "Update Available!",
                msg,
                confirmText = "Update Now",
                isDestructive = false
            ) {
                downloadAndInstall(activity, downloadUrl, remoteName)
            }
        }
    }

    private fun downloadAndInstall(activity: Activity, urlStr: String, versionName: String) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !activity.packageManager.canRequestPackageInstalls()) {
            SweetDialog.confirm(
                activity,
                "Allow App Updates",
                "Enable 'Install unknown apps' once for AmanProjects CRM so future updates install smoothly without resetting permissions.",
                confirmText = "Open Settings"
            ) {
                val settingsIntent = Intent(
                    Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                    Uri.parse("package:${activity.packageName}")
                )
                activity.startActivity(settingsIntent)
            }
            return
        }

        val loading = SweetDialog.loading(activity, "Downloading v$versionName...")
        val appCtx = activity.applicationContext

        executor.execute {
            try {
                val conn = (URL(urlStr).openConnection() as HttpURLConnection).apply {
                    requestMethod = "GET"
                    instanceFollowRedirects = true
                    connectTimeout = 20000
                    readTimeout = 60000
                }
                val code = conn.responseCode
                if (code !in 200..299) {
                    conn.disconnect()
                    mainHandler.post {
                        loading.dismiss()
                        if (!activity.isFinishing && !activity.isDestroyed) {
                            SweetDialog.error(activity, "Download Failed", "Server returned HTTP $code.")
                        }
                    }
                    return@execute
                }

                val dir = File(appCtx.cacheDir, "updates").apply { mkdirs() }
                // Clean old cached APKs
                dir.listFiles()?.forEach { runCatching { it.delete() } }

                val safeVer = versionName.filter { it.isLetterOrDigit() || it == '.' || it == '-' || it == '_' }.ifBlank { "latest" }
                val apkFile = File(dir, "AmanProjects-CRM-v$safeVer.apk")

                conn.inputStream.use { input ->
                    FileOutputStream(apkFile).use { output ->
                        input.copyTo(output)
                    }
                }
                conn.disconnect()

                mainHandler.post {
                    loading.dismiss()
                    if (!activity.isFinishing && !activity.isDestroyed) {
                        launchInstaller(activity, apkFile)
                    }
                }
            } catch (e: Exception) {
                mainHandler.post {
                    loading.dismiss()
                    if (!activity.isFinishing && !activity.isDestroyed) {
                        SweetDialog.error(activity, "Update Download Failed", e.message ?: "Network error while downloading APK.")
                    }
                }
            }
        }
    }

    private fun launchInstaller(activity: Activity, apkFile: File) {
        try {
            val uri = FileProvider.getUriForFile(activity, "${activity.packageName}.fileprovider", apkFile)
            val intent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(uri, "application/vnd.android.package-archive")
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            activity.startActivity(intent)
        } catch (e: Exception) {
            SweetDialog.error(activity, "Install Error", "Could not start APK installer: ${e.message}")
        }
    }

    /**
     * Prevents false "Update Available" popups when the user is already on the same versionName
     * (e.g. if an admin re-uploaded the same release and auto-incremented version_code).
     */
    internal fun isNewerVersion(remoteName: String, remoteCode: Int, localName: String, localCode: Int): Boolean {
        val remoteClean = remoteName.trim().removePrefix("v").removePrefix("V").substringBefore('-').substringBefore('+')
        val localClean = localName.trim().removePrefix("v").removePrefix("V").substringBefore('-').substringBefore('+')

        val remoteParts = remoteClean.split('.').map { it.toIntOrNull() }
        val localParts = localClean.split('.').map { it.toIntOrNull() }

        if (remoteParts.isNotEmpty() && localParts.isNotEmpty() && remoteParts.all { it != null } && localParts.all { it != null }) {
            val maxLen = maxOf(remoteParts.size, localParts.size)
            for (i in 0 until maxLen) {
                val r = remoteParts.getOrNull(i) ?: 0
                val l = localParts.getOrNull(i) ?: 0
                if (r > l) return true
                if (r < l) return false
            }
            // Exact same semantic version -> never nag as an update
            return false
        }

        // Fallback when version strings are non-numeric
        if (remoteClean.isNotBlank() && remoteClean.equals(localClean, ignoreCase = true)) {
            return false
        }
        return remoteCode > localCode
    }
}
