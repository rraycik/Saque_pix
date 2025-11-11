@echo off
set ACCOUNT_ID=550e8400-e29b-41d4-a716-446655440000

echo 🧪 Testing immediate withdrawal...
curl -X POST http://localhost:9501/account/%ACCOUNT_ID%/balance/withdraw -H "Content-Type: application/json" -d "{\"method\":\"PIX\",\"pix\":{\"type\":\"email\",\"key\":\"joao@email.com\"},\"amount\":50.00,\"schedule\":null}"

echo.
echo.

echo 🧪 Testing scheduled withdrawal...
REM Get future date (1 hour from now)
for /f "tokens=1-3 delims=/ " %%a in ('date /t') do (set mydate=%%c-%%a-%%b)
for /f "tokens=1-2 delims=: " %%a in ('time /t') do (set mytime=%%a:%%b:00)
set FUTURE_DATE=%mydate% %mytime%

curl -X POST http://localhost:9501/account/%ACCOUNT_ID%/balance/withdraw -H "Content-Type: application/json" -d "{\"method\":\"PIX\",\"pix\":{\"type\":\"email\",\"key\":\"joao@email.com\"},\"amount\":25.00,\"schedule\":\"%FUTURE_DATE%\"}"

echo.
echo.
echo ✅ Tests completed!
echo 📧 Check emails at: http://localhost:8025
echo.
pause
