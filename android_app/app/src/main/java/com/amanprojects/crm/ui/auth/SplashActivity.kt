package com.amanprojects.crm.ui.auth

import android.content.Intent
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.animation.OvershootInterpolator
import androidx.appcompat.app.AppCompatActivity
import com.amanprojects.crm.AppConfig
import com.amanprojects.crm.BuildConfig
import com.amanprojects.crm.MainActivity
import com.amanprojects.crm.core.ApiClient
import com.amanprojects.crm.core.SessionManager
import com.amanprojects.crm.databinding.ActivitySplashBinding

class SplashActivity : AppCompatActivity() {

    private lateinit var binding: ActivitySplashBinding
    private lateinit var session: SessionManager
    private val handler = Handler(Looper.getMainLooper())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivitySplashBinding.inflate(layoutInflater)
        setContentView(binding.root)
        session = SessionManager(this)

        binding.tvSplashVersion.text = "v${BuildConfig.VERSION_NAME}"
        binding.ivSplashLogo.scaleX = 0.7f
        binding.ivSplashLogo.scaleY = 0.7f
        binding.ivSplashLogo.animate()
            .scaleX(1f)
            .scaleY(1f)
            .setDuration(420)
            .setInterpolator(OvershootInterpolator(1.3f))
            .start()

        handler.postDelayed({ resolveNextScreen() }, 650L)
    }

    private fun resolveNextScreen() {
        if (session.isLoggedIn()) {
            goMain()
            return
        }
        val staticToken = AppConfig.getApiToken()
        if (staticToken.isNotBlank()) {
            binding.tvSplashStatus.text = "Verifying access..."
            ApiClient.get(this, AppConfig.API_AUTH_ME) { res ->
                val userObj = res.json?.optJSONObject("data")
                if (res.ok && userObj != null) {
                    session.saveSession(staticToken, userObj)
                    goMain()
                } else {
                    goLogin(skipAutoToken = true)
                }
            }
            return
        }
        goLogin(skipAutoToken = false)
    }

    private fun goMain() {
        startActivity(Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            intent?.getStringExtra("open_tab")?.let { putExtra("open_tab", it) }
        })
        finish()
    }

    private fun goLogin(skipAutoToken: Boolean) {
        startActivity(Intent(this, LoginActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            if (skipAutoToken) putExtra("skip_auto_token", true)
        })
        finish()
    }

    override fun onDestroy() {
        handler.removeCallbacksAndMessages(null)
        super.onDestroy()
    }
}
