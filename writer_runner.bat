@echo off
set "PHP=D:\C\phpstudy_pro\Extensions\php\php8.4.4\php.exe"
set "APP_DIR=%~dp0"
cd /d "%APP_DIR%"
echo Starting writer API (PHP built-in server) on port 8082 ...
start "writer-server" /MIN "%PHP%" -S 0.0.0.0:8082 -t "%APP_DIR%public"
