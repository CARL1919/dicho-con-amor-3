@echo off
rem Dicho con Amor 3 - Inicia la tienda en Windows con XAMPP. La primera vez crea la base de datos.
cd /d "%~dp0"
set "XAMPP=C:\xampp"
set "BD=dicho_con_amor_ia"
if not exist "%XAMPP%\php\php.exe" (
  echo No se encontro XAMPP en C:\xampp. Instalalo desde https://www.apachefriends.org
  pause
  exit /b 1
)
"%XAMPP%\mysql\bin\mysql.exe" -u root -e "SELECT 1" >nul 2>&1
if errorlevel 1 (
  echo MySQL no responde. Abre el panel de XAMPP, pulsa Start en MySQL y vuelve a abrir este archivo.
  pause
  exit /b 1
)
"%XAMPP%\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS %BD% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
"%XAMPP%\mysql\bin\mysql.exe" -u root %BD% -e "SELECT id FROM productos LIMIT 1" >nul 2>&1
if errorlevel 1 (
  echo Primera vez: cargando los productos...
  "%XAMPP%\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 %BD% < config\dicho_con_amor.sql
  if errorlevel 1 (
    echo No se pudo importar config\dicho_con_amor.sql
    pause
    exit /b 1
  )
)
echo.
echo Tienda: http://127.0.0.1:8092/
echo Admin:  http://127.0.0.1:8092/admin/login.php
echo Deja esta ventana abierta. Para apagar: Ctrl + C
echo.
start "" http://127.0.0.1:8092/
"%XAMPP%\php\php.exe" -d display_errors=0 -S 127.0.0.1:8092 -t .
pause
