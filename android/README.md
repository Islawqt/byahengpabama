# ByahengPabama for Android

A Trusted Web Activity: the app opens https://byahengpabama.site/?source=app
full screen in Chrome, with its own icon and splash screen. There is no app
code to maintain: when the site changes, the app changes with it. Bus times,
Ally and the saved pages (sw.js) all work the same inside the app.

## Build the APK (Android Studio)

1. **Open** this `android` folder in Android Studio (File → Open). Let Gradle
   sync finish; it downloads Gradle and Google's helper library. If it offers
   to upgrade the Android Gradle Plugin, that is fine.
2. **Make the signing key, once:** Build → Generate Signed App Bundle or APK →
   **APK** → Create new…
   - Key store path: somewhere outside this folder, e.g.
     `Documents\ByahengPabama\byahengpabama-release.jks`
   - Alias: `byahengpabama`
   - Choose your own passwords. Keep the `.jks` file and the passwords safe
     and backed up. Never share them or put them in the repository. Without
     them you can't make an update that installs over the old app.
3. Pick **release**, then Create. The APK is
   `app/release/app-release.apk`.
4. **Copy the key's fingerprint** (public, safe to share). In Android
   Studio's Terminal:

   ```
   keytool -list -v -keystore "PATH\TO\byahengpabama-release.jks" -alias byahengpabama
   ```

   Copy the line that starts with `SHA256:` (only the value after it).

## Put it on the site

1. **Server**: add the fingerprint to `.env` with nano, as one line
   (`ANDROID_SHA256=AB:CD:...`), then `php artisan optimize`.
2. Rename the APK to `ByahengPabama.apk` and upload it to
   `~/byahengpabama/public/downloads/`. The Home card, the hint under the
   bus times, the footer link and Ally's "Get the app" chip appear on
   Android phones as soon as the file is there.
3. **Check:** https://byahengpabama.site/.well-known/assetlinks.json shows
   the fingerprint. Install the APK on a phone: it should open full screen,
   with no address bar. (An address bar at the top means the fingerprint and
   the app don't match yet: check step 1, then clear Chrome's data or
   reinstall the app.)

## A new version

Raise `versionCode` and `versionName` in `app/build.gradle.kts`, build with
the **same** key, and upload over the old `ByahengPabama.apk`. Only needed
when the icon, name or splash changes: site changes reach the app by
themselves.
