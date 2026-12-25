package com.amanprojects.crm

import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import com.amanprojects.crm.databinding.ActivitySetupBinding

class SetupActivity : AppCompatActivity() {

    private lateinit var binding: ActivitySetupBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivitySetupBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.etBaseUrl.setText(AppConfig.getBaseUrl(this))

        binding.btnPresetProd.setOnClickListener {
            binding.etBaseUrl.setText(AppConfig.DEFAULT_BASE_URL)
            binding.tvTestStatus.visibility = View.GONE
        }

        binding.btnPresetEmulator.setOnClickListener {
            binding.etBaseUrl.setText(AppConfig.EMULATOR_BASE_URL)
            binding.tvTestStatus.visibility = View.GONE
        }

        binding.btnTestConnection.setOnClickListener {
            val raw = binding.etBaseUrl.text?.toString()?.trim().orEmpty()
            if (!AppConfig.isValidBaseUrl(raw)) {
                binding.tilBaseUrl.error = "Enter a valid http:// or https:// URL"
                return@setOnClickListener
            }
            binding.tilBaseUrl.error = null
            binding.btnTestConnection.isEnabled = false
            binding.tvTestStatus.visibility = View.VISIBLE
            binding.tvTestStatus.setTextColor(ContextCompat.getColor(this, R.color.text_secondary))
            binding.tvTestStatus.text = "Testing ${AppConfig.normalizeBaseUrl(raw)}${AppConfig.API_PREFIX}${AppConfig.API_PING}..."

            Thread {
                val (ok, msg) = AppConfig.pingServer(raw)
                runOnUiThread {
                    binding.btnTestConnection.isEnabled = true
                    binding.tvTestStatus.text = if (ok) "✓ $msg" else "✕ $msg"
                    binding.tvTestStatus.setTextColor(
                        ContextCompat.getColor(
                            this,
                            if (ok) android.R.color.holo_green_dark else android.R.color.holo_red_dark
                        )
                    )
                }
            }.start()
        }

        binding.btnSaveUrl.setOnClickListener {
            val raw = binding.etBaseUrl.text?.toString()?.trim().orEmpty()
            if (!AppConfig.isValidBaseUrl(raw)) {
                binding.tilBaseUrl.error = "Enter a valid http:// or https:// URL"
                return@setOnClickListener
            }
            binding.tilBaseUrl.error = null
            AppConfig.setBaseUrl(this, raw)
            Toast.makeText(this, "Server URL saved!", Toast.LENGTH_SHORT).show()
            setResult(RESULT_OK)
            finish()
        }

        binding.btnCancel.setOnClickListener {
            finish()
        }
    }
}
