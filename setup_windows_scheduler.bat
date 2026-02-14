@echo off
echo Setting up Windows Task Scheduler for Email Processing...
echo.

REM Get the current directory
set "CURRENT_DIR=%~dp0"
set "CRON_SCRIPT=%CURRENT_DIR%cron_script.php"

echo Current directory: %CURRENT_DIR%
echo Cron script path: %CRON_SCRIPT%
echo.

REM Check if PHP is available
php --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ERROR: PHP is not found in PATH
    echo Please install PHP and add it to your system PATH
    echo.
    echo You can download PHP from: https://windows.php.net/download/
    pause
    exit /b 1
)

echo PHP is available. Creating scheduled task...
echo.

REM Create the scheduled task using schtasks command
schtasks /create /tn "EmailScheduler" /tr "php \"%CRON_SCRIPT%\"" /sc minute /mo 1 /f

if %errorlevel% equ 0 (
    echo SUCCESS: Task "EmailScheduler" created successfully!
    echo.
    echo The task will run every minute to process scheduled emails.
    echo.
    echo To view the task:
    echo - Open Task Scheduler
    echo - Look for "EmailScheduler" in the Task Scheduler Library
    echo.
    echo To test the task manually:
    echo - Right-click on "EmailScheduler" in Task Scheduler
    echo - Select "Run"
    echo.
    echo To delete the task later:
    echo - Right-click on "EmailScheduler" in Task Scheduler
    echo - Select "Delete"
) else (
    echo ERROR: Failed to create scheduled task
    echo Please run this script as Administrator
    echo.
    echo Manual setup instructions:
    echo 1. Open Task Scheduler
    echo 2. Create Basic Task
    echo 3. Name: EmailScheduler
    echo 4. Trigger: Daily, repeat every 1 minute
    echo 5. Action: Start a program
    echo 6. Program: php
    echo 7. Arguments: "%CRON_SCRIPT%"
    echo 8. Start in: "%CURRENT_DIR%"
)

echo.
echo Testing the cron script...
php "%CRON_SCRIPT%"

if %errorlevel% equ 0 (
    echo SUCCESS: Cron script executed successfully!
) else (
    echo WARNING: Cron script had issues, but the task was still created
    echo Check the cron_log.txt file for details
)

echo.
echo Setup complete! Press any key to exit.
pause >nul
