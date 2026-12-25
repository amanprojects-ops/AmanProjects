package com.amanprojects.crm

import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import com.amanprojects.crm.core.SweetDialog
import com.amanprojects.crm.databinding.ActivitySetupBinding

class SetupActivity : AppCompatActivity() {

    private lateinit var binding: ActivitySetupBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivitySetupBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.btnBack.setOnClickListener { finish() }

        val current = AppConfig.getBaseUrl(this)
        binding.etServerUrl.setText(current)
        binding.etApiToken.setText(AppConfig.getApiToken(this))
        updatePreview(current)

        binding.etServerUrl.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) = Unit
            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) = Unit
            override fun afterTextChanged(s: Editable?) {
                updatePreview(s?.toString().orEmpty())
            }
        })

        binding.btnPresetLive.setOnClickListener {
            binding.etServerUrl.setText(AppConfig.DEFAULT_BASE_URL)
        }
        binding.btnPresetLocal.setOnClickListener {
            binding.etServerUrl.setText(AppConfig.EMULATOR_BASE_URL)
        }

        binding.btnTestConnection.setOnClickListener {
            val raw = binding.etServerUrl.text?.toString().orEmpty()
            val token = binding.etApiToken.text?.toString().orEmpty()
            binding.tvPingResult.visibility = View.VISIBLE
            binding.tvPingResult.setTextColor(ContextCompat.getColor(this, R.color.text_secondary))
            binding.tvPingResult.text = "Testing API URL & token..."
            binding.btnTestConnection.isEnabled = false

            Thread {
                val (ok, msg) = AppConfig.pingServer(raw, token)
                runOnUiThread {
                    binding.btnTestConnection.isEnabled = true
                    binding.tvPingResult.setTextColor(
                        ContextCompat.getColor(this, if (ok) R.color.status_success else R.color.status_danger)
                    )
                    binding.tvPingResult.text = msg
                }
            }.start()
        }

        binding.btnSaveUrl.setOnClickListener {
            val raw = binding.etServerUrl.text?.toString().orEmpty()
            val token = binding.etApiToken.text?.toString().orEmpty().trim()
            if (!AppConfig.isValidBaseUrl(raw)) {
                SweetDialog.error(this, "Invalid URL", "Please enter a valid http:// or https:// base URL.")
                return@setOnClickListener
            }
            AppConfig.setBaseUrl(this, raw)
            AppConfig.setApiToken(this, token)
            val tokenMsg = if (token.isNotBlank()) "\nStatic API Token saved." else "\nNo static API token set (email/password login)."
            SweetDialog.success(this, "Saved!", "API Base URL:\n${AppConfig.apiBaseUrl(this)}$tokenMsg") {
                finish()
            }
        }
    }

    private fun updatePreview(raw: String) {
        val clean = AppConfig.normalizeBaseUrl(raw)
        binding.tvApiEndpointPreview.text = "API: ${if (clean.isEmpty()) "..." else "$clean${AppConfig.API_PREFIX}"}"
    }
}
