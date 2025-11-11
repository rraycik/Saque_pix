#!/bin/bash

ACCOUNT_ID="550e8400-e29b-41d4-a716-446655440000"

echo "🧪 Testing immediate withdrawal..."
curl -X POST http://localhost:9501/account/$ACCOUNT_ID/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    },
    "amount": 50.00,
    "schedule": null
  }'

echo -e "\n\n"

echo "🧪 Testing scheduled withdrawal..."
FUTURE_DATE=$(date -d "+1 hour" "+%Y-%m-%d %H:%M:%S")
curl -X POST http://localhost:9501/account/$ACCOUNT_ID/balance/withdraw \
  -H "Content-Type: application/json" \
  -d "{
    \"method\": \"PIX\",
    \"pix\": {
      \"type\": \"email\",
      \"key\": \"joao@email.com\"
    },
    \"amount\": 25.00,
    \"schedule\": \"$FUTURE_DATE\"
  }"

echo -e "\n\n"
echo "✅ Tests completed!"
echo "📧 Check emails at: http://localhost:8025"
