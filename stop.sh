#!/bin/bash

# 🛑 سكريبت إيقاف نظام ERP المطعم العراقي
# Iraqi Restaurant ERP System - Stop Script

set -e

# الألوان للطباعة
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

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

# إيقاف الخوادم
stop_servers() {
    print_header "إيقاف نظام ERP المطعم"
    
    # إيقاف Backend
    if [ -f backend.pid ]; then
        BACKEND_PID=$(cat backend.pid)
        if ps -p $BACKEND_PID > /dev/null 2>&1; then
            print_info "إيقاف Backend (PID: $BACKEND_PID)..."
            kill $BACKEND_PID
            rm backend.pid
            print_success "Backend تم إيقافه"
        else
            print_info "Backend غير نشط"
            rm backend.pid
        fi
    else
        print_info "Backend غير نشط"
    fi
    
    # إيقاف Frontend
    if [ -f frontend.pid ]; then
        FRONTEND_PID=$(cat frontend.pid)
        if ps -p $FRONTEND_PID > /dev/null 2>&1; then
            print_info "إيقاف Frontend (PID: $FRONTEND_PID)..."
            kill $FRONTEND_PID
            rm frontend.pid
            print_success "Frontend تم إيقافه"
        else
            print_info "Frontend غير نشط"
            rm frontend.pid
        fi
    else
        print_info "Frontend غير نشط"
    fi
    
    # إيقاف أي عمليات PHP artisan serve
    print_info "البحث عن عمليات Laravel النشطة..."
    pkill -f "php artisan serve" 2>/dev/null && print_success "Laravel servers تم إيقافها" || print_info "لا توجد عمليات Laravel نشطة"
    
    # إيقاف أي عمليات npm run dev
    print_info "البحث عن عمليات Next.js النشطة..."
    pkill -f "next dev" 2>/dev/null && print_success "Next.js servers تم إيقافها" || print_info "لا توجد عمليات Next.js نشطة"
    
    echo ""
    print_success "تم إيقاف جميع الخوادم بنجاح!"
    echo ""
}

# الدالة الرئيسية
main() {
    stop_servers
}

# تنفيذ السكريبت
main
