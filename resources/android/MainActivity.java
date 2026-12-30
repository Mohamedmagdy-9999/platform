package app.studio.webview;

import android.app.Activity;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Bundle;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;

/** Opens the published project full screen. Other sites open in the phone's browser. */
public class MainActivity extends Activity {
    private WebView web;
    private String start;

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        try {
            start = getPackageManager().getApplicationInfo(getPackageName(), PackageManager.GET_META_DATA).metaData.getString("start_url");
        } catch (PackageManager.NameNotFoundException e) {
            finish();
            return;
        }

        web = new WebView(this);
        web.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                if (("http".equals(uri.getScheme()) || "https".equals(uri.getScheme()))
                        && Uri.parse(start).getHost().equals(uri.getHost())) {
                    return false;
                }
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (RuntimeException ignored) {
                }
                return true;
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    view.loadData("<meta charset='utf-8'><p style='font:18px sans-serif;text-align:center;margin-top:40vh'>"
                            + "No connection<br>\u0644\u0627 \u064a\u0648\u062c\u062f \u0627\u062a\u0635\u0627\u0644<br><br><a href='" + start + "'>\u21bb</a></p>",
                            "text/html; charset=utf-8", "utf-8");
                }
            }
        });
        setContentView(web);
        web.loadUrl(start);
    }

    @Override
    public void onBackPressed() {
        if (web != null && web.canGoBack()) {
            web.goBack();
        } else {
            super.onBackPressed();
        }
    }
}
