@echo off
echo 🚀 Setting up SaquePix...
echo.

REM Copy .env file
if not exist .env (
    echo 📝 Creating .env file...
    copy .env.example .env
)

REM Start containers
echo 🐳 Starting Docker containers...
docker-compose up -d

REM Wait for MySQL to be ready
echo ⏳ Waiting for MySQL to be ready...
timeout /t 15 /nobreak > nul

REM Install dependencies
echo 📦 Installing dependencies...
docker-compose exec -T hyperf composer install

REM Run migrations
echo 🗄️ Running migrations...
docker-compose exec -T hyperf php bin/hyperf.php migrate

REM Create test account
echo 👤 Creating test account...
docker-compose exec -T mysql mysql -uhyperf -phyperf123 saque_pix -e "INSERT INTO account (id, name, balance, created_at, updated_at) VALUES ('550e8400-e29b-41d4-a716-446655440000', 'João Silva', 1000.00, NOW(), NOW()) ON DUPLICATE KEY UPDATE name=name;"

echo.
echo ✅ Setup completed!
echo.
echo 📍 Access points:
echo    - API: http://localhost:9501
echo    - Mailhog: http://localhost:8025
echo.
echo 🧪 Test account created:
echo    - ID: 550e8400-e29b-41d4-a716-446655440000
echo    - Name: João Silva
echo    - Balance: R$ 1000.00
echo.
pause
