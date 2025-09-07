#!/bin/bash

# Database Backup Script for Sistem Personel TNI-POLRI
# This script creates a backup of the database

# Load configuration
if [ -f .env ]; then
    export $(cat .env | grep -v '#' | xargs)
fi

# Set default values if not in .env
DB_HOST=${DB_HOST:-localhost}
DB_USER=${DB_USER:-root}
DB_NAME=${DB_NAME:-sistem_personel_tni_polri}

# Create backup directory
BACKUP_DIR="backups"
mkdir -p $BACKUP_DIR

# Generate filename with timestamp
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="${BACKUP_DIR}/backup_${DB_NAME}_${TIMESTAMP}.sql"

echo "=========================================="
echo "Database Backup - Sistem Personel TNI-POLRI"
echo "=========================================="
echo ""
echo "Database: $DB_NAME"
echo "Host: $DB_HOST"
echo "User: $DB_USER"
echo "Backup file: $BACKUP_FILE"
echo ""

# Prompt for password if not set
if [ -z "$DB_PASS" ]; then
    echo -n "Enter database password: "
    read -s DB_PASS
    echo ""
fi

# Create backup
echo "Creating backup..."

if [ -n "$DB_PASS" ]; then
    mysqldump -h$DB_HOST -u$DB_USER -p$DB_PASS \
        --single-transaction \
        --routines \
        --triggers \
        --add-drop-table \
        --extended-insert \
        --comments \
        $DB_NAME > $BACKUP_FILE
else
    mysqldump -h$DB_HOST -u$DB_USER \
        --single-transaction \
        --routines \
        --triggers \
        --add-drop-table \
        --extended-insert \
        --comments \
        $DB_NAME > $BACKUP_FILE
fi

# Check if backup was successful
if [ $? -eq 0 ]; then
    BACKUP_SIZE=$(du -h $BACKUP_FILE | cut -f1)
    echo "✓ Backup completed successfully!"
    echo "File: $BACKUP_FILE"
    echo "Size: $BACKUP_SIZE"
    
    # Compress backup
    echo "Compressing backup..."
    gzip $BACKUP_FILE
    
    if [ $? -eq 0 ]; then
        COMPRESSED_SIZE=$(du -h ${BACKUP_FILE}.gz | cut -f1)
        echo "✓ Backup compressed: ${BACKUP_FILE}.gz"
        echo "Compressed size: $COMPRESSED_SIZE"
    fi
    
    # Clean old backups (keep only last 10)
    echo "Cleaning old backups..."
    cd $BACKUP_DIR
    ls -t backup_${DB_NAME}_*.sql.gz 2>/dev/null | tail -n +11 | xargs rm -f
    BACKUP_COUNT=$(ls backup_${DB_NAME}_*.sql.gz 2>/dev/null | wc -l)
    echo "Kept $BACKUP_COUNT backup files"
    
else
    echo "❌ Backup failed!"
    rm -f $BACKUP_FILE
    exit 1
fi

echo ""
echo "Backup completed at $(date)"
