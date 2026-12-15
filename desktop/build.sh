#!/bin/bash
# build.sh <folder-name> <app name> <site url> <app id>
set -e
OUT=/home/claude/exe/out; mkdir -p "$OUT"
D="$OUT/$1"; rm -rf "$D"; mkdir -p "$D"
python3 -c "import zipfile,sys; zipfile.ZipFile('/tmp/ew.zip').extractall(sys.argv[1])" "$D"
rm -f "$D/resources/default_app.asar"
# English only: other Chromium languages are not used (saves ~40 MB).
find "$D/locales" -type f ! -name "en-US.pak" -delete
mv "$D/electron.exe" "$D/$2.exe"
mkdir -p "$D/resources/app"
cp /home/claude/exe/src/{main.js,offline.html,icon.png} "$D/resources/app/"
printf '{"name":"%s","version":"1.0.0","main":"main.js","private":true}\n' "$1" > "$D/resources/app/package.json"
python3 -c "import json,sys; print(json.dumps({'name':sys.argv[1],'url':sys.argv[2],'id':sys.argv[3]}))" "$2" "$3" "$4" > "$D/resources/app/config.json"
node /home/claude/exe/tools/seticon.mjs "$D/$2.exe" /home/claude/exe/tools/app.ico "$2" "$2"
cat > "$D/READ ME FIRST.txt" <<TXT
$2
Opens the admin pages of $3 in its own window.

1. Unzip this whole folder (right-click > Extract All). Keep every file together.
2. Open "$2.exe".
3. If Windows says "Windows protected your PC": click More info, then Run anyway.
   (It shows this for apps without a paid signing certificate.)
4. Sign in with your admin account. You stay signed in, like in a browser.

Tip: right-click the .exe > Send to > Desktop (create shortcut).
Updates come from the website itself, so there is nothing to reinstall.
TXT
[ -n "$KEEP" ] && exit 0
(cd "$OUT" && rm -f "$1.zip" && zip -qr9 "$1.zip" "$1")
rm -rf "$D"
ls -la "$OUT/$1.zip"
