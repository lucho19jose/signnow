#!/bin/bash

###############################################################################
# SignNow Production Deployment Script
###############################################################################

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
ENVIRONMENT=${1:-production}
COMPOSE_FILE="docker-compose.production.yml"
BACKUP_DIR="./backups"

echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}SignNow Deployment Script${NC}"
echo -e "${GREEN}Environment: $ENVIRONMENT${NC}"
echo -e "${GREEN}========================================${NC}\n"

# Check if .env.production exists
if [ ! -f "backend/.env.production" ]; then
    echo -e "${RED}Error: backend/.env.production file not found!${NC}"
    echo "Please create it from backend/.env.production.example"
    exit 1
fi

# Step 1: Pre-deployment checks
echo -e "${YELLOW}[1/8] Running pre-deployment checks...${NC}"
if ! command -v docker &> /dev/null; then
    echo -e "${RED}Docker is not installed!${NC}"
    exit 1
fi

if ! command -v docker-compose &> /dev/null; then
    echo -e "${RED}Docker Compose is not installed!${NC}"
    exit 1
fi

# Step 2: Backup database
echo -e "${YELLOW}[2/8] Creating database backup...${NC}"
mkdir -p "$BACKUP_DIR"
BACKUP_FILE="$BACKUP_DIR/db_backup_$(date +%Y%m%d_%H%M%S).sql"

if docker-compose -f "$COMPOSE_FILE" ps | grep -q postgres; then
    docker-compose -f "$COMPOSE_FILE" exec -T postgres pg_dump -U signnow_prod signnow_prod > "$BACKUP_FILE" 2>/dev/null || true
    if [ -f "$BACKUP_FILE" ]; then
        echo -e "${GREEN}Database backup created: $BACKUP_FILE${NC}"
    fi
fi

# Step 3: Pull latest images
echo -e "${YELLOW}[3/8] Pulling latest Docker images...${NC}"
docker-compose -f "$COMPOSE_FILE" pull

# Step 4: Build custom images
echo -e "${YELLOW}[4/8] Building application images...${NC}"
docker-compose -f "$COMPOSE_FILE" build --no-cache

# Step 5: Stop old containers
echo -e "${YELLOW}[5/8] Stopping old containers...${NC}"
docker-compose -f "$COMPOSE_FILE" down

# Step 6: Start new containers
echo -e "${YELLOW}[6/8] Starting new containers...${NC}"
docker-compose -f "$COMPOSE_FILE" up -d

# Step 7: Run migrations
echo -e "${YELLOW}[7/8] Running database migrations...${NC}"
sleep 10  # Wait for database to be ready
docker-compose -f "$COMPOSE_FILE" exec -T backend php artisan migrate --force

# Step 8: Health check
echo -e "${YELLOW}[8/8] Performing health checks...${NC}"
sleep 5

# Check backend health
if curl -f http://localhost/api/health > /dev/null 2>&1; then
    echo -e "${GREEN}✓ Backend is healthy${NC}"
else
    echo -e "${RED}✗ Backend health check failed${NC}"
    echo "Deployment may have issues. Check logs:"
    echo "docker-compose -f $COMPOSE_FILE logs backend"
fi

# Show running containers
echo -e "\n${GREEN}========================================${NC}"
echo -e "${GREEN}Deployment Complete!${NC}"
echo -e "${GREEN}========================================${NC}\n"

docker-compose -f "$COMPOSE_FILE" ps

echo -e "\n${YELLOW}Useful commands:${NC}"
echo "  View logs:           docker-compose -f $COMPOSE_FILE logs -f"
echo "  Stop services:       docker-compose -f $COMPOSE_FILE down"
echo "  Restart services:    docker-compose -f $COMPOSE_FILE restart"
echo "  Run migrations:      docker-compose -f $COMPOSE_FILE exec backend php artisan migrate"
echo "  Clear cache:         docker-compose -f $COMPOSE_FILE exec backend php artisan cache:clear"
echo ""
echo -e "${GREEN}Application URLs:${NC}"
echo "  Frontend:  https://app.signnow.com"
echo "  Backend:   https://api.signnow.com"
echo "  Health:    https://api.signnow.com/api/health"
echo ""
