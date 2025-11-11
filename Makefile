.PHONY: help setup up down restart logs shell migrate migrate-rollback seed test

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  %-20s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

setup: ## Setup the project (first time)
	@echo "🚀 Setting up SaquePix..."
	@cp -n .env.example .env || true
	@docker-compose up -d
	@echo "⏳ Waiting for services to be ready..."
	@sleep 10
	@docker-compose exec -T hyperf composer install
	@docker-compose exec -T hyperf php bin/hyperf.php migrate
	@echo "✅ Setup completed!"
	@echo ""
	@echo "📍 Access points:"
	@echo "   - API: http://localhost:9501"
	@echo "   - Mailhog: http://localhost:8025"

up: ## Start all containers
	@docker-compose up -d
	@echo "✅ Containers started"

down: ## Stop all containers
	@docker-compose down
	@echo "✅ Containers stopped"

restart: ## Restart all containers
	@docker-compose restart
	@echo "✅ Containers restarted"

logs: ## Show logs from all containers
	@docker-compose logs -f

logs-app: ## Show logs from application
	@docker-compose logs -f hyperf

logs-cron: ## Show logs from cron
	@docker-compose logs -f cron

shell: ## Access application shell
	@docker-compose exec hyperf sh

mysql: ## Access MySQL shell
	@docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix

migrate: ## Run database migrations
	@docker-compose exec hyperf php bin/hyperf.php migrate
	@echo "✅ Migrations completed"

migrate-rollback: ## Rollback database migrations
	@docker-compose exec hyperf php bin/hyperf.php migrate:rollback
	@echo "✅ Migrations rolled back"

seed: ## Seed database with test data
	@docker-compose exec hyperf php bin/hyperf.php db:seed AccountSeeder
	@echo "✅ Database seeded"

test: ## Run tests
	@docker-compose exec hyperf composer test

test-withdraw: ## Test withdrawal endpoint
	@echo "🧪 Testing immediate withdrawal..."
	@curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
		-H "Content-Type: application/json" \
		-d '{"method":"PIX","pix":{"type":"email","key":"test@email.com"},"amount":50.00,"schedule":null}'
	@echo ""

create-account: ## Create a test account
	@docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e \
		"INSERT INTO account (id, name, balance, created_at, updated_at) \
		VALUES ('550e8400-e29b-41d4-a716-446655440000', 'João Silva', 1000.00, NOW(), NOW()) \
		ON DUPLICATE KEY UPDATE name=name;"
	@echo "✅ Test account created (ID: 550e8400-e29b-41d4-a716-446655440000)"

check-balance: ## Check test account balance
	@docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e \
		"SELECT id, name, balance FROM account WHERE id = '550e8400-e29b-41d4-a716-446655440000';"

check-withdraws: ## Check all withdrawals
	@docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e \
		"SELECT w.id, w.account_id, w.amount, w.scheduled, w.done, w.error, p.type, p.key \
		FROM account_withdraw w \
		LEFT JOIN account_withdraw_pix p ON w.id = p.account_withdraw_id \
		ORDER BY w.created_at DESC LIMIT 10;"

clean: ## Clean all containers and volumes
	@docker-compose down -v
	@echo "✅ Cleaned all containers and volumes"

rebuild: ## Rebuild containers
	@docker-compose down
	@docker-compose build --no-cache
	@docker-compose up -d
	@echo "✅ Containers rebuilt"
