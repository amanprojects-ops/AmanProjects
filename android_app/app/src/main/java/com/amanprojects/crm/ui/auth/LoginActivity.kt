package com.amanprojects.crm.ui.auth

import android.content.Intent
import android.os.Build
import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.SetupActivity
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.databinding.ActivityLoginBinding
import org.json.JSONObject

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        session = SessionManager(this)

        if (session.isLoggedIn()) {
            startMain()
            return
        }

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.btnLogin.setOnClickListener { attemptLogin() }
        binding.btnServerSettings.setOnClickListener {
            startActivity(Intent(this, SetupActivity::class.java))
        }

        // If a static API token is configured (local.properties / SetupActivity), verify & auto-sign-in
        val staticToken = AppConfig.getApiToken(this)
        if (staticToken.isNotBlank() && !intent.getBooleanExtra("skip_auto_token", false)) {
            loginWithStaticToken(staticToken)
        }
    }

    private fun loginWithStaticToken(staticToken: String) {
        val loading = SweetDialog.loading(this, "Connecting with API token...")
        ApiClient.get(this, AppConfig.API_AUTH_ME) { res ->
            loading.dismiss()
            if (res.ok && res.json != null) {
                val userObj = res.json.optJSONObject("data")
                if (userObj != null) {
                    session.saveSession(staticToken, userObj)
                    startMain()
                    return@get
                }
            }
            SweetDialog.warning(
                this,
                "Static API Token Rejected",
                "Configured API token could not authenticate (${res.message}). Please check Server URL / Token or sign in below."
            )
        }
    }

    override fun onResume() {
        super.onResume()
        if (::binding.isInitialized) {
            binding.tvServerBadge.text = "Server: ${AppConfig.getBaseUrl(this)}"
        }
    }

    private fun attemptLogin() {
        val email = binding.etEmail.text?.toString()?.trim().orEmpty()
        val password = binding.etPassword.text?.toString().orEmpty()

        if (email.isEmpty() || password.isEmpty()) {
            SweetDialog.warning(this, "Missing Credentials", "Please enter both email and password.")
            return
        }

        val loading = SweetDialog.loading(this, "Signing in...")
        val body = JSONObject().apply {
            put("email", email)
            put("password", password)
            put("device_name", "AmanProjects_Android_${Build.MODEL}")
        }

        ApiClient.post(this, AppConfig.API_AUTH_TOKEN, body) { res ->
            loading.dismiss()
            if (res.ok && res.json != null) {
                val data = res.json.optJSONObject("data")
                val token = data?.optString("token").orEmpty()
                val userObj = data?.optJSONObject("user")
                if (token.isNotBlank() && userObj != null) {
                    session.saveSession(token, userObj)
                    startMain()
                    return@post
                }
            }
            SweetDialog.error(this, "Login Failed", res.message)
        }
    }

    private fun startMain() {
        val intent = Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
        }
        startActivity(intent)
        finish()
    }
}
