#!/bin/bash

###############################################################################
# SignNow Automated Backup Script
###############################################################################

set -e

# Configuration
BACKUP_DIR="/opt/signnow/backups"
COMPOSE_FILE="/opt/signnow/docker-compose.production.yml"
RETENTION_DAYS=30
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

# S3 Configuration (optional)
S3_BUCKET="s3://signnow-backups"
ENABLE_S3_UPLOAD=false

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}SignNow Backup Script${NC}"
echo -e "${GREEN}Timestamp: $TIMESTAMP${NC}"
echo -e "${GREEN}========================================${NC}\n"

# Create backup directory
mkdir -p "$BACKUP_DIR"
cd "$BACKUP_DIR"

# 1. Backup Database
echo -e "${YELLOW}[1/4] Backing up PostgreSQL database...${NC}"
DB_BACKUP_FILE="db_backup_${TIMESTAMP}.sql"
docker-compose -f "$COMPOSE_FILE" exec -T postgres pg_dump -U signnow_prod signnow_prod > "$DB_BACKUP_FILE"

if [ -f "$DB_BACKUP_FILE" ]; then
    gzip "$DB_BACKUP_FILE"
    echo -e "${GREEN}✓ Database backup created: ${DB_BACKUP_FILE}.gz${NC}"
else
    echo -e "${RED}✗ Database backup failed${NC}"
fi

# 2. Backup Redis data
echo -e "${YELLOW}[2/4] Backing up Redis data...${NC}"
REDIS_BACKUP_FILE="redis_backup_${TIMESTAMP}.rdb"
docker-compose -f "$COMPOSE_FILE" exec -T redis redis-cli SAVE
docker cp signnow-redis:/data/dump.rdb "$REDIS_BACKUP_FILE" 2>/dev/null || true

if [ -f "$REDIS_BACKUP_FILE" ]; then
    gzip "$REDIS_BACKUP_FILE"
    echo -e "${GREEN}✓ Redis backup created: ${REDIS_BACKUP_FILE}.gz${NC}"
fi

# 3. Backup uploaded files (MinIO/S3)
echo -e "${YELLOW}[3/4] Backing up storage files...${NC}"
STORAGE_BACKUP_FILE="storage_backup_${TIMESTAMP}.tar.gz"

# If using MinIO locally
if docker ps | grep -q signnow-minio; then
    docker run --rm --volumes-from signnow-minio -v "$BACKUP_DIR:/backup" alpine \
        tar czf "/backup/$STORAGE_BACKUP_FILE" /data 2>/dev/null || true

    if [ -f "$STORAGE_BACKUP_FILE" ]; then
        echo -e "${GREEN}✓ Storage backup created: ${STORAGE_BACKUP_FILE}${NC}"
    fi
fi

# 4. Backup configuration files
echo -e "${YELLOW}[4/4] Backing up configuration files...${NC}"
CONFIG_BACKUP_FILE="config_backup_${TIMESTAMP}.tar.gz"
tar czf "$CONFIG_BACKUP_FILE" \
    -C /opt/signnow \
    backend/.env \
    frontend/.env \
    docker-compose.production.yml \
    nginx/ \
    2>/dev/null || true

if [ -f "$CONFIG_BACKUP_FILE" ]; then
    echo -e "${GREEN}✓ Config backup created: ${CONFIG_BACKUP_FILE}${NC}"
fi

# Upload to S3 (if enabled)
if [ "$ENABLE_S3_UPLOAD" = true ]; then
    echo -e "${YELLOW}Uploading backups to S3...${NC}"
    aws s3 sync "$BACKUP_DIR" "$S3_BUCKET/$(date +%Y/%m/%d)/" \
        --exclude "*" \
        --include "*${TIMESTAMP}*" || true
    echo -e "${GREEN}✓ Backups uploaded to S3${NC}"
fi

# Cleanup old backups
echo -e "${YELLOW}Cleaning up backups older than ${RETENTION_DAYS} days...${NC}"
find "$BACKUP_DIR" -name "*.gz" -mtime +${RETENTION_DAYS} -delete
find "$BACKUP_DIR" -name "*.tar.gz" -mtime +${RETENTION_DAYS} -delete

# Summary
echo -e "\n${GREEN}========================================${NC}"
echo -e "${GREEN}Backup Complete!${NC}"
echo -e "${GREEN}========================================${NC}\n"

du -sh "$BACKUP_DIR"
echo ""
echo "Latest backups:"
ls -lht "$BACKUP_DIR" | head -10

echo -e "\n${YELLOW}To restore from backup:${NC}"
echo "  Database:  gunzip -c ${DB_BACKUP_FILE}.gz | docker-compose -f $COMPOSE_FILE exec -T postgres psql -U signnow_prod signnow_prod"
echo ""
