#!/bin/bash

# Database Restore Script for Sistem Personel TNI-POLRI
# This script restores a backup of the database

# Load configuration
if [ -f .env ]; then
    export $(cat .env | grep -v '#' | xargs)
fi

# Set default values if not in .env
DB_HOST=${DB_HOST:-localhost}
DB_USER=${DB_USER:-root}
DB_NAME=${DB_NAME:-sistem_personel_tni_polri}

echo "=========================================="
echo "Database Restore - Sistem Personel TNI-POLRI"
echo "=========================================="
echo ""

# Check if backup directory exists
BACKUP_DIR="backups"
if [ ! -d "$BACKUP_DIR" ]; then
    echo "❌ Backup directory not found: $BACKUP_DIR"
    exit 1
fi

# List available backups
echo "Available backup files:"
echo "======================"
ls -la $BACKUP_DIR/backup_${DB_NAME}_*.sql.gz 2>/dev/null | nl

BACKUP_FILES=($(ls $BACKUP_DIR/backup_${DB_NAME}_*.sql.gz 2>/dev/null))

if [ ${#BACKUP_FILES[@]} -eq 0 ]; then
    echo "No backup files found in $BACKUP_DIR"
    exit 1
fi

echo ""
echo "Enter the number of the backup file to restore (1-${#BACKUP_FILES[@]}):"
read -r CHOICE

# Validate choice
if ! [[ "$CHOICE" =~ ^[0-9]+$ ]] || [ "$CHOICE" -lt 1 ] || [ "$CHOICE" -gt ${#BACKUP_FILES[@]} ]; then
    echo "❌ Invalid choice. Please run the script again."
    exit 1
fi

# Get selected backup file
BACKUP_FILE=${BACKUP_FILES[$((CHOICE-1))]}
echo ""
echo "Selected backup: $BACKUP_FILE"

# Confirm restore
echo ""
echo "⚠️  WARNING: This will replace all current data in database '$DB_NAME'"
echo "Are you sure you want to continue? (yes/no):"
read -r CONFIRM

if [ "$CONFIRM" != "yes" ]; then
    echo "Restore cancelled."
    exit 0
fi

# Prompt for password if not set
if [ -z "$DB_PASS" ]; then
    echo -n "Enter database password: "
    read -s DB_PASS
    echo ""
fi

echo ""
echo "Starting restore..."

# Extract backup if compressed
TEMP_FILE=""
if [[ $BACKUP_FILE == *.gz ]]; then
    echo "Extracting compressed backup..."
    TEMP_FILE="${BACKUP_FILE%.gz}"
    gunzip -c "$BACKUP_FILE" > "$TEMP_FILE"
    RESTORE_FILE="$TEMP_FILE"
else
    RESTORE_FILE="$BACKUP_FILE"
fi

# Create database if it doesn't exist
echo "Ensuring database exists..."
if [ -n "$DB_PASS" ]; then
    mysql -h$DB_HOST -u$DB_USER -p$DB_PASS -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
else
    mysql -h$DB_HOST -u$DB_USER -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
fi

# Restore database
echo "Restoring database..."
if [ -n "$DB_PASS" ]; then
    mysql -h$DB_HOST -u$DB_USER -p$DB_PASS $DB_NAME < "$RESTORE_FILE"
else
    mysql -h$DB_HOST -u$DB_USER $DB_NAME < "$RESTORE_FILE"
fi

# Check if restore was successful
if [ $? -eq 0 ]; then
    echo "✓ Database restored successfully!"
    
    # Get some stats
    echo ""
    echo "Database statistics after restore:"
    if [ -n "$DB_PASS" ]; then
        mysql -h$DB_HOST -u$DB_USER -p$DB_PASS $DB_NAME -e "
            SELECT 'users' as table_name, COUNT(*) as record_count FROM users
            UNION ALL
            SELECT 'personnel' as table_name, COUNT(*) as record_count FROM personnel
            UNION ALL
            SELECT 'activity_log' as table_name, COUNT(*) as record_count FROM activity_log;"
    else
        mysql -h$DB_HOST -u$DB_USER $DB_NAME -e "
            SELECT 'users' as table_name, COUNT(*) as record_count FROM users
            UNION ALL
            SELECT 'personnel' as table_name, COUNT(*) as record_count FROM personnel
            UNION ALL
            SELECT 'activity_log' as table_name, COUNT(*) as record_count FROM activity_log;"
    fi
    
else
    echo "❌ Restore failed!"
    exit 1
fi

# Clean up temporary file
if [ -n "$TEMP_FILE" ] && [ -f "$TEMP_FILE" ]; then
    rm -f "$TEMP_FILE"
fi

echo ""
echo "Restore completed at $(date)"
