@echo off
title SkillSwap Backend - Laravel API Server
echo ============================================================
echo   SkillSwap Backend API Server
echo ============================================================
echo   Endpoint API: http://192.168.1.7:8000/api/v1
echo   Listening pada 0.0.0.0:8000 (Siap diakses perangkat mobile)
echo ============================================================
echo.
php artisan serve --host=0.0.0.0 --port=8000
pause

