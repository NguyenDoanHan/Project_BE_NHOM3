@echo off
setlocal
cd /d "%~dp0"
set "PHP_EXE=%~dp0..\..\php\php.exe"
if exist "%PHP_EXE%" goto run
set "PHP_EXE=C:\xampp\php\php.exe"
if exist "%PHP_EXE%" goto run
set "PHP_EXE=D:\Xampp control\php\php.exe"
if exist "%PHP_EXE%" goto run
where php >nul 2>&1
if errorlevel 1 goto missing
set "PHP_EXE=php"
:run
echo Bat MySQL trong XAMPP.
"%PHP_EXE%" "%~dp0email_worker.php"
if errorlevel 1 goto failed
echo.
echo DA XU LY HANG DOI EMAIL.
pause
exit /b 0
:missing
echo Khong tim thay php.exe. Mo PowerShell va chay email_worker.php bang PHP cua XAMPP.
pause
exit /b 1
:failed
echo CAP NHAT THAT BAI. Hay gui lai thong bao loi phia tren.
pause
exit /b 1
