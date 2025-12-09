#!/bin/bash

# Install Composer if not already installed
if ! command -v composer &> /dev/null; then
    echo "Installing Composer..."
    curl -sS https://getcomposer.org/installer | php
    mv composer.phar /usr/local/bin/composer
    chmod +x /usr/local/bin/composer
fi

# Navigate to the www directory and install PHP dependencies
cd /var/www/pawnshop
composer install

echo "Dependencies installed successfully!"