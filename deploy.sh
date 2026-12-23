#!/usr/bin/env bash
set -e

# ==============================================================================
# Kenzastore Invoice Management System - Production Deployment Script
# ==============================================================================

echo "🚀 Starting production deployment..."

# 1. Pastikan direktori kerja
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_DIR"
echo "📂 Working directory: $PROJECT_DIR"

# 2. Tarik update terbaru dari git
echo "📦 Pulling latest changes from Git..."
CURRENT_BRANCH=$(git rev-parse --abbrev-ref HEAD)
echo "🌿 Active branch: $CURRENT_BRANCH"
git pull origin "$CURRENT_BRANCH"

# 3. Install / optimize Composer dependencies
echo "📚 Installing dependencies..."
if [ -f "composer.phar" ]; then
    php composer.phar install --no-dev --optimize-autoloader --no-interaction
elif command -v composer &> /dev/null; then
    composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "⚠️ Composer not found, skipping composer install."
fi

# 4. Atur permissions direktori dan file
echo "🔒 Configuring file and directory permissions..."
mkdir -p invoices/logos
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 invoices
chmod +x deploy.sh

# 5. Verifikasi dasar
echo "🔍 Verifying environment..."
if [ ! -f ".env" ]; then
    echo "⚠️ Warning: .env file not found! Copying from .env.example..."
    cp .env.example .env
fi

echo "✅ Production deployment completed successfully!"
