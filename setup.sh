#!/bin/bash

# SignNow - Setup Script
# This script sets up the development environment

echo "🚀 SignNow - Initial Setup"
echo "================================"

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "❌ Error: Docker is not running. Please start Docker and try again."
    exit 1
fi

echo "✅ Docker is running"

# Create environment files
echo "📝 Creating environment files..."

if [ ! -f backend/.env ]; then
    cp backend/.env.example backend/.env
    echo "✅ Created backend/.env"
else
    echo "⚠️  backend/.env already exists, skipping..."
fi

if [ ! -f frontend/.env ]; then
    cp frontend/.env.example frontend/.env
    echo "✅ Created frontend/.env"
else
    echo "⚠️  frontend/.env already exists, skipping..."
fi

# Start Docker containers
echo ""
echo "🐳 Starting Docker containers..."
docker-compose up -d

echo ""
echo "⏳ Waiting for services to be ready..."
sleep 10

# Backend setup
echo ""
echo "🔧 Setting up backend..."

# Install Composer dependencies
echo "📦 Installing Composer dependencies..."
docker-compose exec -T backend composer install --no-interaction --prefer-dist

# Generate application key
echo "🔑 Generating application key..."
docker-compose exec -T backend php artisan key:generate

# Run migrations
echo "🗄️  Running database migrations..."
docker-compose exec -T backend php artisan migrate --force

echo "✅ Backend setup complete"

# Frontend setup
echo ""
echo "🎨 Setting up frontend..."

# Install npm dependencies
echo "📦 Installing npm dependencies..."
docker-compose exec -T frontend npm install

echo "✅ Frontend setup complete"

# Summary
echo ""
echo "================================"
echo "✅ Setup Complete!"
echo "================================"
echo ""
echo "🌐 Application URLs:"
echo "   - Frontend:     http://localhost:8080"
echo "   - Backend API:  http://localhost:8000"
echo "   - MinIO:        http://localhost:9001"
echo "   - MailHog:      http://localhost:8025"
echo ""
echo "📊 Database:"
echo "   - Host:         localhost"
echo "   - Port:         5432"
echo "   - Database:     signnow"
echo "   - Username:     signnow"
echo "   - Password:     secret"
echo ""
echo "🎯 Next Steps:"
echo "   1. Access the frontend at http://localhost:8080"
echo "   2. Login with demo credentials (if seeded)"
echo "   3. Start developing!"
echo ""
echo "📖 Documentation:"
echo "   - README.md"
echo "   - docs/IMPLEMENTATION_GUIDE.md"
echo "   - docs/API_DOCUMENTATION.md"
echo "   - docs/ROADMAP.md"
echo ""
echo "🛠️  Useful Commands:"
echo "   - docker-compose logs -f          # View logs"
echo "   - docker-compose down             # Stop containers"
echo "   - docker-compose restart          # Restart containers"
echo ""
