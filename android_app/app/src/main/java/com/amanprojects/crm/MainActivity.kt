package com.amanprojects.crm

import android.Manifest
import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.ActivityNotFoundException
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.view.MenuItem
import android.view.View
import android.webkit.CookieManager
import android.webkit.DownloadListener
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.PopupMenu
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import com.amanprojects.crm.databinding.ActivityMainBinding
import com.google.android.material.dialog.MaterialAlertDialogBuilder

class MainActivity : AppCompatActivity() {

    companion object {
        const val EXTRA_OPEN_URL = "extra_open_url"
    }

    private lateinit var binding: ActivityMainBinding
    private var filePathCallback: ValueCallback<Array<Uri>>? = null
    private var lastLoadedUrl: String? = null
    private var pageHasError = false

    private val fileChooserLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val uris = WebChromeClient.FileChooserParams.parseResult(result.resultCode, result.data)
        filePathCallback?.onReceiveValue(uris)
        filePathCallback = null
    }

    private val notificationPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { /* Permission handled gracefully */ }

    private val setupLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        if (result.resultCode == RESULT_OK) {
            loadUrl(AppConfig.adminUrl(this))
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        requestNotificationPermissionIfNeeded()
        setupTopBar()
        setupWebView()
        setupSwipeRefresh()
        setupOfflineView()
        setupBackNavigation()

        val initialUrl = intent.getStringExtra(EXTRA_OPEN_URL) ?: AppConfig.adminUrl(this)
        loadUrl(initialUrl)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        intent.getStringExtra(EXTRA_OPEN_URL)?.let { target ->
            loadUrl(target)
        }
    }

    private fun requestNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            val granted = ContextCompat.checkSelfPermission(
                this,
                Manifest.permission.POST_NOTIFICATIONS
            ) == PackageManager.PERMISSION_GRANTED
            if (!granted) {
                notificationPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
        }
    }

    private fun setupTopBar() {
        binding.btnRefresh.setOnClickListener {
            pageHasError = false
            binding.offlineLayout.visibility = View.GONE
            binding.webView.reload()
        }

        binding.btnMenu.setOnClickListener { anchor ->
            val popup = PopupMenu(this, anchor)
            popup.menu.apply {
                add(0, 1, 0, "Dashboard")
                add(0, 2, 1, "Leads & Opportunities")
                add(0, 3, 2, "Call Reminders")
                add(0, 4, 3, "Team Users")
                add(0, 5, 4, "Roles & Permissions")
                add(0, 6, 5, "Server URL Settings")
                add(0, 7, 6, "Clear Cache & Reload")
            }
            popup.setOnMenuItemClickListener { item: MenuItem ->
                when (item.itemId) {
                    1 -> loadUrl(AppConfig.adminUrl(this))
                    2 -> loadUrl(AppConfig.adminUrl(this, "leads"))
                    3 -> loadUrl(AppConfig.adminUrl(this, "call-schedules"))
                    4 -> loadUrl(AppConfig.adminUrl(this, "users"))
                    5 -> loadUrl(AppConfig.adminUrl(this, "roles"))
                    6 -> setupLauncher.launch(Intent(this, SetupActivity::class.java))
                    7 -> {
                        binding.webView.clearCache(true)
                        binding.webView.reload()
                        Toast.makeText(this, "Cache cleared", Toast.LENGTH_SHORT).show()
                    }
                }
                true
            }
            popup.show()
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWebView() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.setAcceptCookie(true)
        cookieManager.setAcceptThirdPartyCookies(binding.webView, true)

        binding.webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            allowFileAccess = true
            useWideViewPort = true
            loadWithOverviewMode = true
            builtInZoomControls = false
            displayZoomControls = false
            // Keep responsive layout crisp on every phone & tablet regardless of system font scale
            textZoom = 100
            mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE
            cacheMode = WebSettings.LOAD_DEFAULT
            userAgentString = "$userAgentString AmanProjectsCRM-Android/${BuildConfig.VERSION_NAME}"
        }

        binding.webView.addJavascriptInterface(AndroidBridge(this), "AndroidCRM")

        binding.webView.webViewClient = object : WebViewClient() {
            override fun onPageStarted(view: WebView?, url: String?, favicon: Bitmap?) {
                pageHasError = false
                binding.progressBar.visibility = View.VISIBLE
                if (!url.isNullOrBlank()) lastLoadedUrl = url
            }

            override fun onPageFinished(view: WebView?, url: String?) {
                binding.progressBar.visibility = View.GONE
                binding.swipeRefresh.isRefreshing = false
                if (!pageHasError) {
                    binding.offlineLayout.visibility = View.GONE
                    binding.webView.visibility = View.VISIBLE
                }
                CookieManager.getInstance().flush()
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    pageHasError = true
                    binding.progressBar.visibility = View.GONE
                    binding.swipeRefresh.isRefreshing = false
                    binding.webView.visibility = View.GONE
                    binding.offlineLayout.visibility = View.VISIBLE
                    binding.offlineSubtitle.text =
                        "Could not connect to ${AppConfig.getBaseUrl(this@MainActivity)}.\nCheck internet or server URL."
                }
            }

            override fun shouldOverrideUrlLoading(
                view: WebView?,
                request: WebResourceRequest?
            ): Boolean {
                val uri = request?.url ?: return false
                val url = uri.toString()
                val scheme = uri.scheme?.lowercase() ?: ""
                val host = uri.host?.lowercase() ?: ""

                // Open phone dialer, email, SMS, WhatsApp externally
                if (scheme in listOf("tel", "mailto", "sms", "whatsapp", "geo")) {
                    openExternalUri(uri)
                    return true
                }
                if (host in listOf("wa.me", "api.whatsapp.com", "chat.whatsapp.com", "maps.app.goo.gl", "goo.gl")) {
                    openExternalUri(uri)
                    return true
                }
                if ((host.contains("google.") && (uri.path?.startsWith("/maps") == true)) || host.startsWith("maps.google.")) {
                    openExternalUri(uri)
                    return true
                }

                // Keep same-server admin/login pages inside the app
                val appHost = AppConfig.getHost(this@MainActivity)
                if (appHost != null && host == appHost) {
                    return false
                }

                // Open other external websites (e.g., lead websites, social profiles) in browser
                openExternalUri(uri)
                return true
            }
        }

        binding.webView.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                binding.progressBar.progress = newProgress
                binding.progressBar.visibility = if (newProgress in 1..99) View.VISIBLE else View.GONE
            }

            override fun onShowFileChooser(
                webView: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: FileChooserParams?
            ): Boolean {
                this@MainActivity.filePathCallback?.onReceiveValue(null)
                this@MainActivity.filePathCallback = filePathCallback

                return try {
                    val intent = fileChooserParams?.createIntent() ?: Intent(Intent.ACTION_GET_CONTENT).apply {
                        addCategory(Intent.CATEGORY_OPENABLE)
                        type = "*/*"
                    }
                    fileChooserLauncher.launch(intent)
                    true
                } catch (_: ActivityNotFoundException) {
                    this@MainActivity.filePathCallback = null
                    Toast.makeText(this@MainActivity, "No file picker found", Toast.LENGTH_SHORT).show()
                    false
                }
            }
        }

        // Download Digital Audit PDFs & exports cleanly into Android Downloads/
        binding.webView.setDownloadListener(DownloadListener { url, userAgent, contentDisposition, mimetype, _ ->
            try {
                val request = DownloadManager.Request(Uri.parse(url)).apply {
                    setMimeType(mimetype)
                    val cookies = CookieManager.getInstance().getCookie(url)
                    if (!cookies.isNullOrEmpty()) addRequestHeader("cookie", cookies)
                    addRequestHeader("User-Agent", userAgent)
                    val filename = URLUtil.guessFileName(url, contentDisposition, mimetype)
                    setTitle(filename)
                    setDescription("Downloading from AmanProjects CRM...")
                    setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, filename)
                }
                val dm = getSystemService(DOWNLOAD_SERVICE) as DownloadManager
                dm.enqueue(request)
                Toast.makeText(this, "Downloading file to Downloads folder...", Toast.LENGTH_SHORT).show()
            } catch (_: Exception) {
                openExternalUri(Uri.parse(url))
            }
        })
    }

    private fun setupSwipeRefresh() {
        binding.swipeRefresh.setColorSchemeResources(R.color.brand_primary, R.color.brand_accent)
        binding.swipeRefresh.setOnRefreshListener {
            binding.webView.reload()
        }
        // Only allow pull-to-refresh when WebView is scrolled to top
        binding.webView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            binding.swipeRefresh.isEnabled = scrollY == 0
        }
    }

    private fun setupOfflineView() {
        binding.btnRetry.setOnClickListener {
            pageHasError = false
            binding.offlineLayout.visibility = View.GONE
            binding.webView.visibility = View.VISIBLE
            loadUrl(lastLoadedUrl ?: AppConfig.adminUrl(this))
        }
        binding.btnServerSetup.setOnClickListener {
            setupLauncher.launch(Intent(this, SetupActivity::class.java))
        }
    }

    private fun setupBackNavigation() {
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (binding.webView.canGoBack()) {
                    binding.webView.goBack()
                } else {
                    MaterialAlertDialogBuilder(this@MainActivity)
                        .setTitle("Exit AmanProjects CRM?")
                        .setMessage("Do you want to close the app?")
                        .setNegativeButton("Cancel", null)
                        .setPositiveButton("Exit") { _, _ -> finish() }
                        .show()
                }
            }
        })
    }

    private fun loadUrl(url: String) {
        lastLoadedUrl = url
        binding.webView.loadUrl(url)
    }

    private fun openExternalUri(uri: Uri) {
        try {
            startActivity(Intent(Intent.ACTION_VIEW, uri))
        } catch (_: ActivityNotFoundException) {
            Toast.makeText(this, "No app available to open this link", Toast.LENGTH_SHORT).show()
        }
    }

    override fun onDestroy() {
        binding.webView.destroy()
        super.onDestroy()
    }
}
