@echo off
setlocal EnableExtensions EnableDelayedExpansion

cd /d "%~dp0"
set "ROOT=%~dp0"

echo ============================================================================
echo   Smart Member Directory APTIKOM - Local Launcher
echo ============================================================================
echo.

:: 1. Resolve PHP executable
set "PHP_EXE="
if exist "D:\Programs\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" (
    set "PHP_EXE=D:\Programs\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
) else (
    for /d %%D in ("D:\Programs\laragon\bin\php\php-*") do (
        if exist "%%~fD\php.exe" set "PHP_EXE=%%~fD\php.exe"
    )
)
if not defined PHP_EXE (
    for /f "delims=" %%P in ('where php 2^>nul') do (
        if not defined PHP_EXE set "PHP_EXE=%%P"
    )
)
if not defined PHP_EXE (
    echo [ERROR] PHP executable tidak ditemukan. Pastikan PHP terpasang di PATH atau Laragon.
    pause
    exit /b 1
)
echo [OK] PHP ditemukan: "%PHP_EXE%"

:: 2. Resolve MySQL daemon if port 3306 is not listening yet
"%PHP_EXE%" -r "$fp = @fsockopen('127.0.0.1', 3306, $e, $s, 1); if ($fp) { fclose($fp); exit(0); } exit(1);"
if errorlevel 1 (
    echo [INFO] MySQL di port 3306 belum aktif. Mencoba menyalakan MySQL Laragon...
    set "MYSQLD_EXE="
    set "MYSQL_INI="
    if exist "D:\Programs\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe" (
        set "MYSQLD_EXE=D:\Programs\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe"
        set "MYSQL_INI=D:\Programs\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini"
    ) else (
        for /d %%D in ("D:\Programs\laragon\bin\mysql\mysql-*") do (
            if exist "%%~fD\bin\mysqld.exe" (
                set "MYSQLD_EXE=%%~fD\bin\mysqld.exe"
                set "MYSQL_INI=%%~fD\my.ini"
            )
        )
    )

    if not defined MYSQLD_EXE (
        echo [ERROR] mysqld.exe tidak ditemukan. Silakan nyalakan MySQL dari Laragon terlebih dahulu.
        pause
        exit /b 1
    )

    if exist "!MYSQL_INI!" (
        start "APTIKOM MySQL" /MIN "!MYSQLD_EXE!" --defaults-file="!MYSQL_INI!" --innodb-buffer-pool-size=32M --key-buffer-size=16M --performance-schema=OFF
    ) else (
        start "APTIKOM MySQL" /MIN "!MYSQLD_EXE!" --innodb-buffer-pool-size=32M --key-buffer-size=16M --performance-schema=OFF
    )

    set "MYSQL_READY=0"
    for /L %%I in (1,1,15) do (
        if "!MYSQL_READY!"=="0" (
            "%PHP_EXE%" -r "$fp = @fsockopen('127.0.0.1', 3306, $e, $s, 1); if ($fp) { fclose($fp); exit(0); } exit(1);"
            if not errorlevel 1 (
                set "MYSQL_READY=1"
            ) else (
                ping -n 2 127.0.0.1 >nul
            )
        )
    )

    if "!MYSQL_READY!"=="0" (
        echo [ERROR] MySQL gagal aktif pada port 3306. Periksa Laragon atau file error log MySQL.
        pause
        exit /b 1
    )
    echo [OK] MySQL berhasil dijalankan pada 127.0.0.1:3306
) else (
    echo [OK] MySQL sudah aktif pada 127.0.0.1:3306
)

:: 3. Ensure schema & seed exist in aptikom_directory (without wiping existing data if already migrated)
"%PHP_EXE%" -r "require 'config/database.php'; try { $pdo = Database::connection(); $cnt = (int)$pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn(); exit($cnt > 0 ? 0 : 1); } catch (Throwable $e) { exit(1); }"
if errorlevel 1 (
    echo [INFO] Database belum diinisialisasi. Menjalankan migrasi dan seeder...
    "%PHP_EXE%" "%ROOT%database\migrate.php"
    if errorlevel 1 (
        echo [ERROR] Migrasi database gagal.
        pause
        exit /b 1
    )
) else (
    echo [OK] Database aptikom_directory siap digunakan.
)

:: 4. Pick available HTTP port starting from 8080
set "APP_PORT="
for %%P in (8080 8081 8082 8085 8090) do (
    if not defined APP_PORT (
        "%PHP_EXE%" -r "$fp = @fsockopen('127.0.0.1', %%P, $e, $s, 1); if ($fp) { fclose($fp); exit(1); } exit(0);"
        if not errorlevel 1 set "APP_PORT=%%P"
    )
)
if not defined APP_PORT set "APP_PORT=8080"

set "APP_URL=http://127.0.0.1:%APP_PORT%/"
echo.
echo ============================================================================
echo   Website berjalan di : %APP_URL%
echo   Document Root       : %ROOT%public
echo.
echo   Akun Demo (Password : Password123!)
echo   - SUPER_ADMIN       : superadmin@aptikom.example
echo   - APTIKOM_ADMIN     : admin@aptikom.example
echo   - VERIFIER          : verifikator@aptikom.example
echo   - CAMPUS_OPERATOR   : operator.ucs@aptikom.example
echo   - MEMBER            : anggota@aptikom.example
echo.
echo   Tekan Ctrl+C atau tutup jendela ini untuk menghentikan server web.
echo ============================================================================
echo.

:: 5. Open browser shortly after server starts, then run PHP built-in server in foreground
start "" /B cmd /c "ping -n 3 127.0.0.1 >nul && start %APP_URL%"
"%PHP_EXE%" -S 127.0.0.1:%APP_PORT% -t "%ROOT%public"

endlocal
