package com.amanprojects.crm.core

import android.content.Context
import android.os.Handler
import android.os.Looper
import com.amanprojects.crm.AppConfig
import org.json.JSONObject
import java.io.BufferedReader
import java.io.File
import java.io.FileOutputStream
import java.io.InputStreamReader
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors

data class ApiResult(
    val ok: Boolean,
    val statusCode: Int,
    val json: JSONObject?,
    val message: String
)

/**
 * Lightweight zero-dependency REST client backed by HttpURLConnection + ExecutorService.
 * Uses AppConfig.apiUrl() so every endpoint shares the single configured base URL.
 */
object ApiClient {
    private val executor = Executors.newFixedThreadPool(4)
    private val mainHandler = Handler(Looper.getMainLooper())

    fun get(context: Context, endpoint: String, callback: (ApiResult) -> Unit) {
        request(context, "GET", endpoint, null, callback)
    }

    fun post(context: Context, endpoint: String, body: JSONObject? = null, callback: (ApiResult) -> Unit) {
        request(context, "POST", endpoint, body, callback)
    }

    fun put(context: Context, endpoint: String, body: JSONObject? = null, callback: (ApiResult) -> Unit) {
        request(context, "PUT", endpoint, body, callback)
    }

    fun patch(context: Context, endpoint: String, body: JSONObject? = null, callback: (ApiResult) -> Unit) {
        request(context, "PATCH", endpoint, body, callback)
    }

    fun delete(context: Context, endpoint: String, body: JSONObject? = null, callback: (ApiResult) -> Unit) {
        request(context, "DELETE", endpoint, body, callback)
    }

    fun request(
        context: Context,
        method: String,
        endpoint: String,
        body: JSONObject?,
        callback: (ApiResult) -> Unit
    ) {
        val appCtx = context.applicationContext
        val fullUrl = AppConfig.apiUrl(appCtx, endpoint)
        val token = SessionManager(appCtx).getToken()

        executor.execute {
            val result = try {
                // Android HttpURLConnection can reject PATCH or DELETE-with-body on some OS versions.
                // Laravel natively supports POST + _method / X-HTTP-Method-Override.
                val useMethodOverride = method == "PATCH" || (method == "DELETE" && body != null)
                val wireMethod = if (useMethodOverride) "POST" else method
                val wireBody = if (useMethodOverride) {
                    (body?.let { JSONObject(it.toString()) } ?: JSONObject()).apply {
                        put("_method", method)
                    }
                } else {
                    body
                }

                val conn = (URL(fullUrl).openConnection() as HttpURLConnection).apply {
                    requestMethod = wireMethod
                    connectTimeout = 15000
                    readTimeout = 25000
                    setRequestProperty("Accept", "application/json")
                    if (useMethodOverride) {
                        setRequestProperty("X-HTTP-Method-Override", method)
                    }
                    if (!token.isNullOrBlank()) {
                        setRequestProperty("Authorization", "Bearer $token")
                    }
                    if (wireBody != null && wireMethod != "GET") {
                        doOutput = true
                        setRequestProperty("Content-Type", "application/json; charset=UTF-8")
                        outputStream.use { os ->
                            os.write(wireBody.toString().toByteArray(Charsets.UTF_8))
                        }
                    }
                }

                val code = conn.responseCode
                val stream = if (code in 200..299) conn.inputStream else conn.errorStream
                val raw = stream?.let {
                    BufferedReader(InputStreamReader(it, Charsets.UTF_8)).use { br -> br.readText() }
                } ?: ""
                conn.disconnect()

                val json = try {
                    if (raw.trim().startsWith("{")) JSONObject(raw) else null
                } catch (_: Exception) {
                    null
                }

                val ok = code in 200..299 && (json?.optString("status", "success") != "error")
                val message = extractMessage(json, code, raw)
                ApiResult(ok, code, json, message)
            } catch (e: Exception) {
                ApiResult(false, 0, null, "Network error: ${e.message ?: "Unable to connect to server"}")
            }

            mainHandler.post { callback(result) }
        }
    }

    fun downloadFile(
        context: Context,
        endpoint: String,
        fileName: String,
        callback: (Boolean, File?, String) -> Unit
    ) {
        val appCtx = context.applicationContext
        val fullUrl = AppConfig.apiUrl(appCtx, endpoint)
        val token = SessionManager(appCtx).getToken()

        executor.execute {
            try {
                val conn = (URL(fullUrl).openConnection() as HttpURLConnection).apply {
                    requestMethod = "GET"
                    connectTimeout = 20000
                    readTimeout = 45000
                    if (!token.isNullOrBlank()) {
                        setRequestProperty("Authorization", "Bearer $token")
                    }
                }
                val code = conn.responseCode
                if (code !in 200..299) {
                    conn.disconnect()
                    mainHandler.post { callback(false, null, "Failed to download PDF (HTTP $code)") }
                    return@execute
                }

                val dir = File(appCtx.cacheDir, "audits").apply { mkdirs() }
                val outFile = File(dir, fileName)
                conn.inputStream.use { input ->
                    FileOutputStream(outFile).use { output ->
                        input.copyTo(output)
                    }
                }
                conn.disconnect()
                mainHandler.post { callback(true, outFile, "PDF downloaded") }
            } catch (e: Exception) {
                mainHandler.post { callback(false, null, "Download failed: ${e.message ?: "error"}") }
            }
        }
    }

    private fun extractMessage(json: JSONObject?, code: Int, raw: String): String {
        if (json != null) {
            val msg = json.optString("message")
            if (msg.isNotBlank()) return msg
            val errors = json.optJSONObject("errors")
            if (errors != null) {
                val keys = errors.keys()
                if (keys.hasNext()) {
                    val arr = errors.optJSONArray(keys.next())
                    if (arr != null && arr.length() > 0) {
                        return arr.optString(0)
                    }
                }
            }
        }
        return when (code) {
            401 -> "Session expired or invalid credentials."
            403 -> "You do not have permission for this action."
            404 -> "Requested record not found."
            422 -> "Validation failed. Please check your input."
            in 500..599 -> "Server error ($code)."
            else -> if (raw.isNotBlank()) raw.take(140) else "Request failed ($code)"
        }
    }
}
