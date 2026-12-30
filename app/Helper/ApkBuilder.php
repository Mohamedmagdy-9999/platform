<?php

namespace App\Helper;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Builds a signed Android APK that opens a published project full screen.
 * Uses the Android SDK command line tools directly (aapt2, d8, zipalign, apksigner), without Gradle.
 */
class ApkBuilder
{
    // What is still needed on the server; empty when APKs can be built
    public static function missing()
    {
        $tools = self::tools();
        $missing = [];
        foreach (['aapt2', 'zipalign', 'd8', 'apksigner', 'android_jar'] as $key) {
            if (empty($tools[$key])) {
                $missing[] = $key;
            }
        }
        foreach (['java' => '-version', 'javac' => '-version', 'keytool' => '-help'] as $key => $flag) {
            try {
                $process = new Process([config('platform.android.' . $key), $flag]);
                $process->run();
                if (!$process->isSuccessful()) {
                    $missing[] = $key;
                }
            } catch (\Throwable $e) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    private static function tools()
    {
        $sdk = rtrim((string) config('platform.android.sdk'), '/\\');
        if ($sdk === '') {
            return [];
        }

        $exe = DIRECTORY_SEPARATOR === '\\' ? '.exe' : '';
        $newest = function ($pattern) {
            $found = glob($pattern) ?: [];
            natsort($found);

            return $found ? end($found) : null;
        };
        $tools = $newest($sdk . '/build-tools/*');
        $jar = $newest($sdk . '/platforms/android-*/android.jar');
        $file = function ($path) use ($tools) { return $tools && is_file($tools . $path) ? $tools . $path : null; };

        return [
            'aapt2' => $file('/aapt2' . $exe),
            'zipalign' => $file('/zipalign' . $exe),
            'd8' => $file('/lib/d8.jar'),
            'apksigner' => $file('/lib/apksigner.jar'),
            'android_jar' => $jar,
            'api' => $jar ? (int) preg_replace('~^.*android-(\d+).*$~', '$1', str_replace('\\', '/', $jar)) : 0,
        ];
    }

    // Returns the path of the signed APK
    public function build(Project $project, $versionCode)
    {
        $tools = self::tools();
        $java = config('platform.android.java');
        $url = config('platform.public_url') . '/s/' . $project->slug;

        $output = storage_path('app/studio/apps/' . $project->id);
        $work = storage_path('app/studio/build/' . $project->id . '-' . $versionCode . '-' . bin2hex(random_bytes(4)));
        foreach ([$output, $work . '/res/values', $work . '/res/drawable', $work . '/res/mipmap-xxxhdpi', $work . '/src', $work . '/classes', $work . '/dex'] as $dir) {
            File::ensureDirectoryExists($dir);
        }

        try {
            $this->resources($project, $work);
            file_put_contents($work . '/AndroidManifest.xml', $this->manifest($project, $url));
            copy(resource_path('android/MainActivity.java'), $work . '/src/MainActivity.java');

            $this->run([$tools['aapt2'], 'compile', '--dir', $work . '/res', '-o', $work . '/res.zip']);
            $this->run([$tools['aapt2'], 'link', '-o', $work . '/app.apk', '-I', $tools['android_jar'],
                '--manifest', $work . '/AndroidManifest.xml',
                '--min-sdk-version', '23', '--target-sdk-version', (string) min($tools['api'], 34),
                '--version-code', (string) $versionCode, '--version-name', '1.' . $versionCode,
                $work . '/res.zip']);
            $this->run([config('platform.android.javac'), '-encoding', 'UTF-8', '-source', '1.8', '-target', '1.8',
                '-classpath', $tools['android_jar'], '-d', $work . '/classes', $work . '/src/MainActivity.java']);
            $this->run(array_merge([$java, '-cp', $tools['d8'], 'com.android.tools.r8.D8', '--min-api', '23',
                '--lib', $tools['android_jar'], '--output', $work . '/dex'], glob($work . '/classes/app/studio/webview/*.class')));

            $zip = new ZipArchive();
            $zip->open($work . '/app.apk');
            $zip->addFile($work . '/dex/classes.dex', 'classes.dex');
            $zip->close();

            $this->run([$tools['zipalign'], '-f', '4', $work . '/app.apk', $work . '/aligned.apk']);

            $apk = $output . '/' . $project->slug . '-' . $versionCode . '.apk';
            [$keystore, $password] = $this->keystore();
            $this->run([$java, '-jar', $tools['apksigner'], 'sign', '--ks', $keystore, '--ks-key-alias', 'studio',
                '--ks-pass', 'env:STUDIO_KS_PASS', '--out', $apk, $work . '/aligned.apk'], ['STUDIO_KS_PASS' => $password]);

            return $apk;
        } finally {
            File::deleteDirectory($work);
        }
    }

    private function resources(Project $project, $work)
    {
        // Android reads \' \" and \\ as escapes, and a leading @ or ? as a reference
        $name = addcslashes(preg_replace('~[\x00-\x1F]~', '', $project->name), "\\'\"@?");
        file_put_contents($work . '/res/values/strings.xml', '<?xml version="1.0" encoding="utf-8"?><resources><string name="app_name">'
            . htmlspecialchars($name, ENT_XML1 | ENT_NOQUOTES) . '</string></resources>');

        $icon = $project->icon ? public_path('studio/uploads/' . $project->id . '/' . $project->icon) : null;
        if ($icon && is_file($icon)) {
            copy($icon, $work . '/res/mipmap-xxxhdpi/icon.png');

            return;
        }

        // No icon uploaded: a plain one in the project's main colour
        $color = $project->theme['primary'] ?? '#4f46e5';
        file_put_contents($work . '/res/drawable/icon.xml', '<?xml version="1.0" encoding="utf-8"?>'
            . '<shape xmlns:android="http://schemas.android.com/apk/res/android" android:shape="oval">'
            . '<solid android:color="' . $color . '"/><size android:width="108dp" android:height="108dp"/></shape>');
    }

    private function manifest(Project $project, $url)
    {
        $package = config('platform.android.package_prefix') . '.app' . $project->id;
        $icon = $project->icon && is_file(public_path('studio/uploads/' . $project->id . '/' . $project->icon)) ? '@mipmap/icon' : '@drawable/icon';
        $cleartext = strpos($url, 'http://') === 0 ? 'true' : 'false';
        $url = htmlspecialchars($url, ENT_XML1 | ENT_QUOTES);

        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android" package="{$package}">
    <uses-permission android:name="android.permission.INTERNET"/>
    <application android:label="@string/app_name" android:icon="{$icon}" android:usesCleartextTraffic="{$cleartext}"
        android:theme="@android:style/Theme.Material.Light.NoActionBar">
        <meta-data android:name="start_url" android:value="{$url}"/>
        <activity android:name="app.studio.webview.MainActivity" android:exported="true"
            android:configChanges="orientation|screenSize|keyboardHidden">
            <intent-filter>
                <action android:name="android.intent.action.MAIN"/>
                <category android:name="android.intent.category.LAUNCHER"/>
            </intent-filter>
        </activity>
    </application>
</manifest>
XML;
    }

    private function keystore()
    {
        $path = storage_path('app/studio/platform.keystore');
        $password = config('platform.android.keystore_password') ?: substr(hash('sha256', (string) config('app.key')), 0, 32);

        if (!is_file($path)) {
            $this->run([config('platform.android.keytool'), '-genkeypair', '-keystore', $path, '-alias', 'studio',
                '-keyalg', 'RSA', '-keysize', '2048', '-validity', '10000', '-dname', 'CN=Studio',
                '-storepass:env', 'STUDIO_KS_PASS', '-keypass:env', 'STUDIO_KS_PASS'], ['STUDIO_KS_PASS' => $password]);
        }

        return [$path, $password];
    }

    private function run(array $command, array $env = null)
    {
        $process = new Process($command, null, $env, null, 180);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException(basename($command[0]) . ': ' . mb_substr($process->getErrorOutput() . $process->getOutput(), 0, 2000));
        }
    }
}
