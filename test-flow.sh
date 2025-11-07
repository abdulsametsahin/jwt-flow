#!/bin/bash

GREEN='\033[0;32m'
BLUE='\033[0;34m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${BLUE}=== JWT Authentication Flow Test ===${NC}\n"

echo -e "${BLUE}1. Testing health endpoints...${NC}"
echo "Auth Server:"
curl -s http://localhost:8001/health | jq '.'
echo -e "\nMicroservice:"
curl -s http://localhost:8002/health | jq '.'
echo ""

echo -e "${BLUE}2. Logging in...${NC}"
LOGIN_RESPONSE=$(curl -s -X POST http://localhost:8001/login \
  -H "Content-Type: application/json" \
  -d '{"username":"john","password":"password123"}')

echo "$LOGIN_RESPONSE" | jq '.'

TOKEN=$(echo "$LOGIN_RESPONSE" | jq -r '.token')

if [ "$TOKEN" = "null" ] || [ -z "$TOKEN" ]; then
    echo -e "${RED}Failed to get token!${NC}"
    exit 1
fi

echo -e "${GREEN}Token received!${NC}\n"

echo -e "${BLUE}3. Accessing protected resource...${NC}"
curl -s http://localhost:8002/protected \
  -H "Authorization: Bearer $TOKEN" | jq '.'
echo ""

echo -e "${BLUE}4. Getting user info...${NC}"
curl -s http://localhost:8002/user \
  -H "Authorization: Bearer $TOKEN" | jq '.'
echo ""

echo -e "${BLUE}5. Logging out...${NC}"
curl -s -X POST http://localhost:8001/logout \
  -H "Authorization: Bearer $TOKEN" | jq '.'
echo ""

echo -e "${BLUE}6. Trying to access protected resource after logout (should fail)...${NC}"
RESPONSE=$(curl -s http://localhost:8002/protected \
  -H "Authorization: Bearer $TOKEN")

echo "$RESPONSE" | jq '.'

if echo "$RESPONSE" | grep -q "revoked"; then
    echo -e "${GREEN}✓ Token correctly blacklisted!${NC}"
else
    echo -e "${RED}✗ Token should have been revoked!${NC}"
fi

echo -e "\n${BLUE}=== Test Complete ===${NC}"
