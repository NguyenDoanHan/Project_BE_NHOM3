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
echo Bat MySQL trong XAMPP va sao luu database truoc khi cap nhat.
pause
"%PHP_EXE%" "%~dp0update_engagement.php"
if errorlevel 1 goto failed
echo.
echo CAP NHAT THANH CONG. Hay tai lai website.
pause
exit /b 0
:missing
echo Khong tim thay php.exe. Mo PowerShell va chay update_engagement.php bang PHP cua XAMPP.
pause
exit /b 1
:failed
echo CAP NHAT THAT BAI. Hay gui lai thong bao loi phia tren.
pause
exit /b 1
