package business.tenx.telesas

import android.Manifest
import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.ActivityNotFoundException
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.net.Uri
import android.print.PrintAttributes
import android.print.PrintManager
import android.util.Base64
import android.os.Bundle
import android.os.Environment
import android.view.View
import android.webkit.CookieManager
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.ProgressBar
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import org.json.JSONObject
import java.io.File
import kotlin.concurrent.thread
import android.widget.FrameLayout

class MainActivity : AppCompatActivity() {

    private lateinit var web: WebView
    private lateinit var swipe: SwipeRefreshLayout
    private lateinit var progress: ProgressBar
    private var fileCallback: ValueCallback<Array<Uri>>? = null
    private lateinit var offline: View
    private var loadFailed = false
    private var pendingTel: String? = null
    private val host = Uri.parse(BuildConfig.START_URL).host

    private val pickFiles = registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { res ->
        val uris = WebChromeClient.FileChooserParams.parseResult(res.resultCode, res.data)
        fileCallback?.onReceiveValue(uris)
        fileCallback = null
    }

    private val askCall = registerForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        pendingTel?.let { placeCall(it, granted) }
        pendingTel = null
    }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        web = WebView(this)
        progress = ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal).apply {
            isIndeterminate = false; max = 100; visibility = View.GONE
        }
        swipe = SwipeRefreshLayout(this).apply { addView(web) }
        val root = FrameLayout(this).apply {
            addView(swipe)
            offline = offlineView()
            addView(offline)
            addView(progress, FrameLayout.LayoutParams(FrameLayout.LayoutParams.MATCH_PARENT, 8))
        }
        setContentView(root)

        CookieManager.getInstance().setAcceptCookie(true)
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, true)

        web.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            loadWithOverviewMode = true
            useWideViewPort = true
            mediaPlaybackRequiresUserGesture = false
            cacheMode = WebSettings.LOAD_DEFAULT
            userAgentString = "$userAgentString TeleSASApp/${BuildConfig.VERSION_NAME}"
        }

        installBridge()

        // pull to refresh only when page is at the top
        swipe.setOnRefreshListener { web.reload() }
        swipe.setOnChildScrollUpCallback { _, _ -> web.scrollY > 0 }

        web.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, req: WebResourceRequest): Boolean =
                handleUrl(req.url)

            override fun onPageStarted(view: WebView, url: String?, favicon: Bitmap?) {
                progress.visibility = View.VISIBLE
                loadFailed = false
            }

            // no internet: our own Retry screen instead of the browser error page
            override fun onReceivedError(view: WebView, req: WebResourceRequest, err: WebResourceError) {
                if (!req.isForMainFrame) return
                loadFailed = true
                offline.visibility = View.VISIBLE
            }

            override fun onPageFinished(view: WebView, url: String?) {
                progress.visibility = View.GONE
                swipe.isRefreshing = false
                if (!loadFailed) offline.visibility = View.GONE
                CookieManager.getInstance().flush()
            }
        }

        web.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView, p: Int) { progress.progress = p }

            override fun onShowFileChooser(view: WebView, cb: ValueCallback<Array<Uri>>, params: FileChooserParams): Boolean {
                fileCallback?.onReceiveValue(null)
                fileCallback = cb
                return try {
                    pickFiles.launch(chooserIntent(params)); true
                } catch (e: ActivityNotFoundException) {
                    fileCallback = null; false
                }
            }
        }

        // CSV / file downloads keep the login cookie
        web.setDownloadListener { url, ua, cd, mime, _ ->
            try {
                val name = URLUtil.guessFileName(url, cd, mime)
                val req = DownloadManager.Request(Uri.parse(url)).apply {
                    addRequestHeader("Cookie", CookieManager.getInstance().getCookie(url))
                    addRequestHeader("User-Agent", ua)
                    setMimeType(mime)
                    setTitle(name)
                    setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, name)
                }
                (getSystemService(DOWNLOAD_SERVICE) as DownloadManager).enqueue(req)
                Toast.makeText(this, "Downloading $name…", Toast.LENGTH_SHORT).show()
            } catch (e: Exception) {
                openExternal(Uri.parse(url))
            }
        }

        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (web.canGoBack()) web.goBack() else finish()
            }
        })

        if (savedInstanceState != null) web.restoreState(savedInstanceState)
        else web.loadUrl(intent?.data?.takeIf { it.host == host }?.toString() ?: BuildConfig.START_URL)
    }

    /**
     * The default chooser intent uses the page's first accept value as a MIME type, so ".xlsx,.csv,.txt"
     * opens an empty or broken picker. Extensions can't be matched reliably on Android: show every file then.
     */
    private fun chooserIntent(params: WebChromeClient.FileChooserParams): Intent {
        val accept = params.acceptTypes.flatMap { it.split(",") }.map { it.trim() }.filter { it.isNotEmpty() }
        val mimes = if (accept.all { it.contains('/') }) accept else emptyList()
        return Intent(Intent.ACTION_GET_CONTENT).apply {
            addCategory(Intent.CATEGORY_OPENABLE)
            type = mimes.singleOrNull() ?: "*/*"
            if (mimes.size > 1) putExtra(Intent.EXTRA_MIME_TYPES, mimes.toTypedArray())
            if (params.mode == WebChromeClient.FileChooserParams.MODE_OPEN_MULTIPLE) putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true)
        }
    }

    /** Lets our own site (no other origin) share files and print; see assets/bridge.js */
    private fun installBridge() {
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER) ||
            !WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) return
        val start = Uri.parse(BuildConfig.START_URL)
        val origins = setOf("${start.scheme}://${start.authority}")
        WebViewCompat.addWebMessageListener(web, "TeleApp", origins) { _, message, _, isMainFrame, reply ->
            if (!isMainFrame) return@addWebMessageListener
            val msg = try { JSONObject(message.data ?: "") } catch (_: Exception) { return@addWebMessageListener }
            when (msg.optString("type")) {
                "print" -> printPage()
                "share" -> thread { // decoding a 16 MB video must not freeze the screen
                    val result = try {
                        val intent = shareIntent(msg)
                        runOnUiThread { if (!isFinishing) startActivity(Intent.createChooser(intent, null)) }
                        "ok"
                    } catch (e: Exception) { "share failed" }
                    runOnUiThread { reply.postMessage(result) }
                }
            }
        }
        val js = assets.open("bridge.js").bufferedReader().use { it.readText() }
        WebViewCompat.addDocumentStartJavaScript(web, js, origins)
    }

    private fun shareIntent(msg: JSONObject): Intent {
        val dir = File(cacheDir, "share").apply { deleteRecursively(); mkdirs() }
        val files = msg.getJSONArray("files")
        var mime = "text/plain"
        val uris = ArrayList<Uri>()
        for (i in 0 until files.length()) {
            val f = files.getJSONObject(i)
            val name = File(f.getString("name")).name.ifEmpty { "file$i" }
            val out = File(dir, name)
            out.writeBytes(Base64.decode(f.getString("data"), Base64.DEFAULT))
            uris += FileProvider.getUriForFile(this, "$packageName.files", out)
            val type = f.optString("type").ifEmpty { "*/*" }
            mime = if (i == 0 || mime == type) type else "*/*"
        }
        return Intent(if (uris.size > 1) Intent.ACTION_SEND_MULTIPLE else Intent.ACTION_SEND).apply {
            type = mime
            msg.optString("text").takeIf { it.isNotEmpty() }?.let { putExtra(Intent.EXTRA_TEXT, it) }
            if (uris.size == 1) putExtra(Intent.EXTRA_STREAM, uris[0])
            if (uris.size > 1) putParcelableArrayListExtra(Intent.EXTRA_STREAM, uris)
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
        }
    }

    private fun printPage() {
        val name = web.title?.takeIf { it.isNotBlank() } ?: getString(R.string.app_name)
        (getSystemService(PRINT_SERVICE) as PrintManager)
            .print(name, web.createPrintDocumentAdapter(name), PrintAttributes.Builder().build())
    }

    private fun offlineView(): View = LinearLayout(this).apply {
        orientation = LinearLayout.VERTICAL
        gravity = android.view.Gravity.CENTER
        setBackgroundColor(ContextCompat.getColor(context, R.color.bg))
        isClickable = true // keep taps away from the error page underneath
        visibility = View.GONE
        addView(TextView(context).apply {
            text = getString(R.string.offline_message)
            textSize = 17f
            gravity = android.view.Gravity.CENTER
            setPadding(48, 0, 48, 32)
        })
        addView(Button(context).apply {
            text = getString(R.string.offline_retry)
            setOnClickListener { web.reload() }
        }, LinearLayout.LayoutParams(LinearLayout.LayoutParams.WRAP_CONTENT, LinearLayout.LayoutParams.WRAP_CONTENT))
    }

    /** true = handled outside the WebView */
    private fun handleUrl(uri: Uri): Boolean {
        val scheme = uri.scheme?.lowercase() ?: return false
        return when {
            (scheme == "https" || scheme == "http") && uri.host == host -> false
            scheme == "tel" -> { dial(uri.schemeSpecificPart); true }
            scheme == "intent" -> {
                try {
                    startActivity(Intent.parseUri(uri.toString(), Intent.URI_INTENT_SCHEME))
                } catch (e: Exception) { toast("App not installed") }
                true
            }
            else -> { openExternal(uri); true } // sip:, callto:, wa.me, other sites
        }
    }

    /** tel: links start the call directly (no second tap) when allowed */
    private fun dial(number: String) {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CALL_PHONE) == PackageManager.PERMISSION_GRANTED) {
            placeCall(number, true)
        } else {
            pendingTel = number
            askCall.launch(Manifest.permission.CALL_PHONE)
        }
    }

    private fun placeCall(number: String, direct: Boolean) {
        val action = if (direct) Intent.ACTION_CALL else Intent.ACTION_DIAL
        try {
            startActivity(Intent(action, Uri.parse("tel:" + Uri.encode(number))))
        } catch (e: Exception) {
            try { startActivity(Intent(Intent.ACTION_DIAL, Uri.parse("tel:" + Uri.encode(number)))) } catch (_: Exception) { toast("No phone app found") }
        }
    }

    private fun openExternal(uri: Uri) {
        val scheme = uri.scheme?.lowercase()
        if (scheme == "sip" || scheme == "callto") { openSip(uri); return }
        try {
            startActivity(Intent(Intent.ACTION_VIEW, uri).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
        } catch (e: ActivityNotFoundException) {
            toast("No app can open this link")
        }
    }

    /** IP apps register in different ways: try VIEW / SENDTO sip:, then let the user pick a calling app for the number */
    private fun openSip(uri: Uri) {
        val tries = listOf(
            Intent(Intent.ACTION_VIEW, uri),
            Intent(Intent.ACTION_SENDTO, uri),
        )
        for (i in tries) {
            if (i.resolveActivity(packageManager) != null) {
                try { startActivity(i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)); return } catch (_: Exception) {}
            }
        }
        // fallback: plain number, Android shows every calling app (IP apps included) to choose from
        val number = uri.schemeSpecificPart.substringBefore('@').removePrefix("//")
        val pick = Intent(Intent.ACTION_DIAL, Uri.parse("tel:" + Uri.encode(number)))
        try {
            startActivity(Intent.createChooser(pick, "Call with…"))
        } catch (e: Exception) {
            toast("No calling app found. Install Zoiper / MizuDroid or change 'Call via'.")
        }
    }

    private fun toast(s: String) = Toast.makeText(this, s, Toast.LENGTH_LONG).show()

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        intent.data?.takeIf { it.host == host }?.let { web.loadUrl(it.toString()) }
    }

    override fun onResume() {
        super.onResume()
        web.onResume()
    }

    override fun onPause() {
        web.onPause()
        CookieManager.getInstance().flush()
        super.onPause()
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        web.saveState(outState)
    }
}
