@echo off
echo Starting Queue Worker for Log System...
echo.
echo Press Ctrl+C to stop the worker
echo.
php artisan queue:work --queue=default --tries=3 --timeout=60 --sleep=3
