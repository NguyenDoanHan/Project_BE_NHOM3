@echo off
setlocal
cd /d "%~dp0"
set "PHP_EXE=%~dp0..\..\php\php.exe"
if exist "%PHP_EXE%" goto run
set "PHP_EXE=D:\Xampp control\php\php.exe"
if exist "%PHP_EXE%" goto run
set "PHP_EXE=C:\xampp\php\php.exe"
if exist "%PHP_EXE%" goto run
where php >nul 2>&1
if errorlevel 1 goto missing
set "PHP_EXE=php"
:run
echo LOCAL SAMPLE DATA - this adds simulated orders and accounts to the database in config.php.
echo Start MySQL in XAMPP. Back up your database first. Do not use a production database.
echo Press Ctrl+C to cancel, or any key to continue.
pause
"%PHP_EXE%" "%~dp0install.php"
if errorlevel 1 goto failed
"%PHP_EXE%" "%~dp0seed_data.php" %*
if errorlevel 1 goto failed
echo.
echo SUCCESS. Save the sample account password shown above, then log in to EduFlow.
pause
exit /b 0
:missing
echo Cannot locate PHP. Run install.php and seed_data.php with XAMPP php.exe.
pause
exit /b 1
:failed
echo FAILED. Check the error above. No sample transaction is committed on failure.
pause
exit /b 1
