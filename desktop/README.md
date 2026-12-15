# ByahengPabama Admin for Windows

A small Electron window that opens `/admin` of the website (live or demo).
It stores nothing but the sign-in cookie; links to other sites open in the
normal browser; no internet shows a "Try again" page.

Build (Linux, no Wine): `KEEP=1 build.sh <folder> "<app name>" <site url> <app id>`, then
`makensis -DNAME=... -DSRC=<folder> -DOUT=<Setup.exe> -DREGKEY=<app id> installer.nsi`
(installer.nsi: per-user install, Desktop + Start menu shortcuts, uninstaller).
It needs Electron's win32-x64 zip at /tmp/ew.zip (checksum-checked against
the official SHASUMS256.txt), and `resedit` + `pe-library` from npm for the
icon and version info. `icon.png` is public/images/icon-v2-512.png.

The .exe is not code-signed, so Windows shows "Windows protected your PC"
the first time: More info, then Run anyway.
