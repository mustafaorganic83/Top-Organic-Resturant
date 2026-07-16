#!/bin/bash

echo "🌍 Setting up Localization for Restaurant ERP..."
echo ""

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Backend Setup
echo "${YELLOW}📦 Backend Setup${NC}"
cd backend

echo "1️⃣  Installing Composer dependencies..."
composer dump-autoload

echo "2️⃣  Running currency migration..."
php artisan migrate --path=database/migrations/2024_07_14_000001_add_currency_support.php

echo "${GREEN}✅ Backend setup complete!${NC}"
echo ""

# Frontend Setup
cd ../frontend
echo "${YELLOW}📦 Frontend Setup${NC}"

echo "1️⃣  next-intl is already installed"

echo "${GREEN}✅ Frontend setup complete!${NC}"
echo ""

# Summary
echo "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo "${GREEN}✨ Localization Setup Complete!${NC}"
echo "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""
echo "📚 Documentation: ../LOCALIZATION_GUIDE.md"
echo ""
echo "🧪 Quick Tests:"
echo "  Backend:  php artisan tinker"
echo "           > format_currency(50000, 'IQD', 'ar')"
echo ""
echo "  Frontend: npm run dev"
echo "           Visit: http://localhost:3000/ar"
echo ""
echo "🌐 Supported URLs:"
echo "  Arabic:  http://localhost:3000/ar/dashboard"
echo "  English: http://localhost:3000/en/dashboard"
echo ""
echo "${GREEN}Happy coding! 🚀${NC}"
