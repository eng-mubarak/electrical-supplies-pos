@echo off
title نظام إدارة المحل الكهربائي - جاري التشغيل
echo ========================================
echo   جاري تشغيل نظام إدارة المحل الكهربائي
echo ========================================
echo.

REM تشغيل الباك اند (Laravel) في نافذة منفصلة
echo [1/3] تشغيل السيرفر الخلفي...
start "POS - Backend Server" cmd /k "cd /d %~dp0backend && php artisan serve"

REM الانتظار 4 ثوانٍ عشان الباك اند يشتغل الأول
timeout /t 4 /nobreak >nul

REM تشغيل الفرونت اند (React) في نافذة منفصلة
echo [2/3] تشغيل الواجهة...
start "POS - Frontend Server" cmd /k "cd /d %~dp0frontend && npm run dev"

REM الانتظار 6 ثوانٍ عشان الفرونت اند يشتغل قبل فتح المتصفح
timeout /t 6 /nobreak >nul

REM فتح المتصفح تلقائيًا على النظام
echo [3/3] فتح النظام في المتصفح...
start http://localhost:5173

echo.
echo ========================================
echo   النظام شغال الآن! لو المتصفح ما فتحش
echo   تلقائيًا، افتحه يدويًا على:
echo   http://localhost:5173
echo.
echo   لإيقاف النظام: أغلق نافذتي السيرفر
echo   اللي فتحوا (Backend / Frontend)
echo ========================================
pause
