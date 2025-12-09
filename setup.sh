#!/bin/bash

echo "Setting up the application..."

# Build the Docker images
docker-compose build

# Start the services
docker-compose up -d

# Wait for MySQL to be ready
echo "Waiting for MySQL to be ready..."
sleep 10

# Install PHP dependencies
docker-compose exec -T apache bash -c "cd /var/www/pawnshop && composer install"

echo "Setup complete!"
echo "Access the application at http://localhost:8080"
echo "To access the statistics page: http://localhost:8080/statistics/"