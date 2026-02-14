@echo off
echo ========================================
echo Email Scheduling System - Windows Setup
echo ========================================
echo.

REM Get current directory
set CURRENT_DIR=%~dp0
set PHP_PATH=C:\xampp\php\php.exe
set SCRIPT_PATH=%CURRENT_DIR%process_scheduled_emails.php

echo Current directory: %CURRENT_DIR%
echo PHP path: %PHP_PATH%
echo Script path: %SCRIPT_PATH%
echo.

REM Check if PHP exists
if not exist "%PHP_PATH%" (
    echo ERROR: PHP not found at %PHP_PATH%
    echo Please update PHP_PATH in this script to match your XAMPP installation
    pause
    exit /b 1
)

REM Check if script exists
if not exist "%SCRIPT_PATH%" (
    echo ERROR: process_scheduled_emails.php not found
    echo Please ensure you're running this from the correct directory
    pause
    exit /b 1
)

echo Testing the email processor...
"%PHP_PATH%" "%SCRIPT_PATH%"
echo.

echo ========================================
echo WINDOWS TASK SCHEDULER SETUP
echo ========================================
echo.
echo To set up automatic email processing:
echo.
echo 1. Press Win+R, type 'taskschd.msc', press Enter
echo 2. Click 'Create Basic Task' in the right panel
echo 3. Name: Email Scheduler
echo 4. Description: Process scheduled emails every 5 minutes
echo 5. Trigger: Daily
echo 6. Start: Today
echo 7. Recur every: 1 days
echo 8. Action: Start a program
echo 9. Program/script: %PHP_PATH%
echo 10. Add arguments: "%SCRIPT_PATH%"
echo 11. Start in: %CURRENT_DIR%
echo 12. Click 'Open the Properties dialog' when finished
echo 13. In Properties, go to 'Triggers' tab, click 'Edit'
echo 14. Check 'Repeat task every' and set to '5 minutes'
echo 15. Set duration to 'Indefinitely'
echo 16. Click OK to save
echo.
echo ========================================
echo ALTERNATIVE: MANUAL PROCESSING
echo ========================================
echo.
echo You can also process emails manually by:
echo 1. Running this batch file
echo 2. Visiting: http://localhost/mail/mail/process_scheduled_emails.php
echo 3. Running: php "%SCRIPT_PATH%"
echo.
echo Setup complete!
pause
