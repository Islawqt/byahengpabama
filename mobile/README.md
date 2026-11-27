# ByahengPabama app (Flutter)

A native passenger app: Home, Track a bus, Fares and News, in English,
Tagalog and Bisaya, light and dark. It reads the Laravel API
(`docs/mobile-api.md`) and keeps the last answers on the phone, so it opens
at once and still shows bus times, fares and news with no signal.

- Tabs never reload: the bottom bar stays put and each screen keeps its place.
- Bus times refresh quietly every 30 seconds while Track a bus is open, and
  when you pull down (no spinner; the numbers change in place).
- Fares are worked out on the phone from the saved fare table.
- It talks to the **demo** site until built for the live one (below).

## First time on a laptop

Needs Flutter 3.27 or newer and Android Studio.

1. In a terminal, in this `mobile` folder, make the Android project files
   (this adds an `android` folder and leaves `lib/` alone):

   ```
   flutter create --platforms=android --org site.byahengpabama --project-name byahengpabama .
   flutter pub get
   ```

1. **Internet permission (important).** Open `android/app/src/main/AndroidManifest.xml`
   and add this line just above `<application`:

   ```xml
   <uses-permission android:name="android.permission.INTERNET" />
   ```

   Without it the app works when run from Android Studio but shows
   "Can't load this right now" in the release APK.

2. **App icon.** Run once (the demo icon has a small "demo" tag):

   ```
   dart run flutter_launcher_icons
   ```

   For the live app: `dart run flutter_launcher_icons -f flutter_launcher_icons_live.yaml`.

3. **App name.** In the same file, set `android:label="ByahengPabama"`.

4. **Same app as the current APK.** In `android/app/build.gradle.kts`, set
   `applicationId = "site.byahengpabama.app"` (leave `namespace` as it is).
   With the same signing key, this app installs over the web-wrapper APK
   (version 1) as an update.

5. **Signing with the existing key** (`byahengpabama-release.jks`, never in git):
   make `android/key.properties` (it is git-ignored):

   ```
   storePassword=YOUR_STORE_PASSWORD
   keyPassword=YOUR_KEY_PASSWORD
   keyAlias=byahengpabama
   storeFile=C:\\path\\to\\byahengpabama-release.jks
   ```

   and in `android/app/build.gradle.kts`, above `android {`:

   ```kotlin
   val keyProps = java.util.Properties().apply {
       val f = rootProject.file("key.properties")
       if (f.exists()) load(f.inputStream())
   }
   ```

   inside `android { }`:

   ```kotlin
   signingConfigs {
       create("release") {
           keyAlias = keyProps["keyAlias"] as String?
           keyPassword = keyProps["keyPassword"] as String?
           storeFile = (keyProps["storeFile"] as String?)?.let { file(it) }
           storePassword = keyProps["storePassword"] as String?
       }
   }
   ```

   and in `buildTypes { release { ... } }` replace the debug signing line with
   `signingConfig = signingConfigs.getByName("release")`.

## Run and build

```
flutter test                 # quick checks
flutter run                  # on a phone plugged in with USB debugging
flutter build apk --release  # demo site: build/app/outputs/flutter-apk/app-release.apk
flutter build apk --release --dart-define=API_BASE=https://byahengpabama.site/api/v1   # live site
```

Raise `version:` in `pubspec.yaml` (2.0.0+2 → 2.0.1+3 ...) for every APK you share.

## Words to check

`lib/strings.dart`: the lines under "new: written for the app" are first
drafts in Tagalog and Bisaya. Please have a native speaker check them.
