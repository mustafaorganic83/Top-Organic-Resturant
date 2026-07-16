#!/bin/bash

# 🚀 سكريبت تشغيل نظام ERP المطعم العراقي
# Iraqi Restaurant ERP System - Quick Start Script

set -e

# الألوان للطباعة
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# دوال المساعدة
print_header() {
    echo -e "${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}"
}

print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}ℹ️  $1${NC}"
}

# التحقق من المتطلبات
check_requirements() {
    print_header "التحقق من المتطلبات الأساسية"
    
    # التحقق من PHP
    if ! command -v php &> /dev/null; then
        print_error "PHP غير مثبت. يرجى تثبيت PHP 8.2 أو أعلى."
        exit 1
    fi
    PHP_VERSION=$(php -r 'echo PHP_VERSION;')
    print_success "PHP نسخة: $PHP_VERSION"
    
    # التحقق من Composer
    if ! command -v composer &> /dev/null; then
        print_error "Composer غير مثبت. يرجى تثبيت Composer."
        exit 1
    fi
    COMPOSER_VERSION=$(composer -V | cut -d ' ' -f 3)
    print_success "Composer نسخة: $COMPOSER_VERSION"
    
    # التحقق من Node.js
    if ! command -v node &> /dev/null; then
        print_error "Node.js غير مثبت. يرجى تثبيت Node.js 18 أو أعلى."
        exit 1
    fi
    NODE_VERSION=$(node -v)
    print_success "Node.js نسخة: $NODE_VERSION"
    
    # التحقق من npm
    if ! command -v npm &> /dev/null; then
        print_error "npm غير مثبت."
        exit 1
    fi
    NPM_VERSION=$(npm -v)
    print_success "npm نسخة: $NPM_VERSION"
    
    # التحقق من SQLite (اختياري - Laravel يأتي معه)
    if command -v sqlite3 &> /dev/null; then
        SQLITE_VERSION=$(sqlite3 --version | cut -d ' ' -f 1)
        print_success "SQLite نسخة: $SQLITE_VERSION"
    else
        print_info "SQLite سيتم استخدامه من PHP (مدمج)"
    fi
    
    echo ""
}

# إعداد Backend
setup_backend() {
    print_header "إعداد Backend (Laravel)"
    
    cd backend
    
    # التحقق من وجود .env
    if [ ! -f .env ]; then
        print_info "نسخ ملف .env.example إلى .env"
        cp .env.example .env
    fi
    
    # تثبيت dependencies
    print_info "تثبيت مكتبات PHP..."
    composer install --quiet
    
    # توليد application key
    if grep -q "APP_KEY=$" .env; then
        print_info "توليد Application Key..."
        php artisan key:generate
    fi
    
    # إنشاء database file إذا لم يكن موجود
    if [ ! -f database/database.sqlite ]; then
        print_info "إنشاء قاعدة بيانات SQLite..."
        touch database/database.sqlite
    fi

    # تشغيل migrations
    print_info "تشغيل Database Migrations..."
    php artisan migrate --force
    
    # إنشاء storage link
    if [ ! -L public/storage ]; then
        print_info "إنشاء Storage Link..."
        php artisan storage:link
    fi
    
    print_success "Backend جاهز!"
    cd ..
    echo ""
}

# إعداد Frontend
setup_frontend() {
    print_header "إعداد Frontend (Next.js)"
    
    cd frontend
    
    # التحقق من وجود .env.local
    if [ ! -f .env.local ]; then
        print_info "إنشاء ملف .env.local"
        cat > .env.local << EOF
NEXT_PUBLIC_API_URL=http://localhost:8000/api
NEXT_PUBLIC_APP_NAME=نظام إدارة المطعم
NEXT_PUBLIC_LOCALE=ar
EOF
    fi
    
    # تثبيت dependencies
    if [ ! -d node_modules ]; then
        print_info "تثبيت مكتبات Node.js..."
        npm install --silent
    fi
    
    print_success "Frontend جاهز!"
    cd ..
    echo ""
}

# تشغيل الخوادم
start_servers() {
    print_header "تشغيل الخوادم"
    
    print_info "تشغيل Laravel Backend على http://localhost:8000"
    print_info "تشغيل Next.js Frontend على http://localhost:3000"
    echo ""
    
    # إنشاء ملف PID للتحكم بالعمليات
    echo $$ > .start_pid
    
    # تشغيل Backend في الخلفية
    cd backend
    php artisan serve > ../backend.log 2>&1 &
    BACKEND_PID=$!
    echo $BACKEND_PID > ../backend.pid
    cd ..
    
    # انتظار Backend للبدء
    print_info "انتظار Backend للبدء..."
    sleep 3
    
    # تشغيل Frontend في الخلفية
    cd frontend
    npm run dev > ../frontend.log 2>&1 &
    FRONTEND_PID=$!
    echo $FRONTEND_PID > ../frontend.pid
    cd ..
    
    # انتظار Frontend للبدء
    print_info "انتظار Frontend للبدء..."
    sleep 5
    
    echo ""
    print_header "🎉 النظام يعمل الآن!"
    echo ""
    print_success "Backend API: http://localhost:8000"
    print_success "Frontend Web: http://localhost:3000"
    echo ""
    print_info "بيانات تسجيل الدخول الافتراضية:"
    echo "   البريد الإلكتروني: admin@restaurant.iq"
    echo "   كلمة المرور: password123"
    echo ""
    print_info "للإيقاف: ./stop.sh"
    print_info "لعرض السجلات: tail -f backend.log  أو  tail -f frontend.log"
    echo ""
}

# الدالة الرئيسية
main() {
    clear
    print_header "🇮🇶 نظام إدارة المطعم العراقي - تشغيل سريع"
    echo ""
    
    check_requirements
    
    # السؤال عن إعداد Backend
    read -p "هل تريد إعداد Backend؟ (y/n) [y]: " setup_be
    setup_be=${setup_be:-y}
    if [[ $setup_be == "y" || $setup_be == "Y" ]]; then
        setup_backend
    fi
    
    # السؤال عن إعداد Frontend
    read -p "هل تريد إعداد Frontend؟ (y/n) [y]: " setup_fe
    setup_fe=${setup_fe:-y}
    if [[ $setup_fe == "y" || $setup_fe == "Y" ]]; then
        setup_frontend
    fi
    
    # تشغيل الخوادم
    start_servers
}

# تنفيذ السكريبت
main
