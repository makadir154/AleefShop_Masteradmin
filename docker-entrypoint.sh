#!/bin/bash

# Wait for database to be ready (naive approach, better handled in compose with healthchecks or wait-for-it)
echo "Waiting for database..."
sleep 10

# Run migrations
echo "Running migrations..."
php artisan migrate --force

# Clear cache
echo "Clearing cache..."
php artisan optimize:clear

# Execute the main container command
exec "$@"
