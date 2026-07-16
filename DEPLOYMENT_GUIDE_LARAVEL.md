# 🚀 Laravel Backend Deployment Guide

Complete production deployment guide for the Iraqi Restaurant ERP Laravel backend.

---

## 📋 **Prerequisites**

### **Server Requirements**
- Ubuntu 20.04+ or CentOS 8+
- PHP 8.2+
- PostgreSQL 14+
- Redis 6+
- Nginx or Apache
- Supervisor (for queues)
- SSL Certificate (Let's Encrypt recommended)

### **PHP Extensions**
```bash
sudo apt install -y php8.2-cli php8.2-fpm php8.2-pgsql php8.2-mbstring \
  php8.2-xml php8.2-curl php8.2-zip php8.2-gd php8.2-redis php8.2-bcmath
```

---

## 🔧 **Installation Steps**

### **1. Clone Repository**
```bash
cd /var/www
git clone https://github.com/your-org/restaurant-erp.git
cd restaurant-erp/backend
```

### **2. Install Dependencies**
```bash
composer install --no-dev --optimize-autoloader
```

### **3. Environment Configuration**
```bash
cp .env.example .env
nano .env
```

**Key environment variables:**
```env
APP_NAME="Iraqi Restaurant ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=restaurant_erp
DB_USERNAME=postgres
DB_PASSWORD=your-secure-password

CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379

BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your-pusher-app-id
PUSHER_APP_KEY=your-pusher-key
PUSHER_APP_SECRET=your-pusher-secret
PUSHER_APP_CLUSTER=eu

# Iraqi Localization
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Baghdad
DEFAULT_CURRENCY=IQD
DEFAULT_COUNTRY=IQ
```

### **4. Generate Application Key**
```bash
php artisan key:generate
```

### **5. Database Setup**

**Create PostgreSQL database:**
```bash
sudo -u postgres psql
CREATE DATABASE restaurant_erp;
CREATE USER restaurant_user WITH ENCRYPTED PASSWORD 'your-password';
GRANT ALL PRIVILEGES ON DATABASE restaurant_erp TO restaurant_user;
\q
```

**Run migrations:**
```bash
php artisan migrate --force
```

**Seed initial data (optional):**
```bash
php artisan db:seed --class=ProductionSeeder
```

### **6. Storage & Permissions**
```bash
php artisan storage:link
sudo chown -R www-data:www-data /var/www/restaurant-erp
sudo chmod -R 775 storage bootstrap/cache
```

### **7. Optimize Application**
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer dump-autoload --optimize
```

---

## 🌐 **Nginx Configuration**

**Create site configuration:**
```bash
sudo nano /etc/nginx/sites-available/restaurant-erp
```

**Configuration:**
```nginx
server {
    listen 80;
    server_name your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.com;
    root /var/www/restaurant-erp/backend/public;

    index index.php index.html;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Gzip Compression
    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

**Enable site:**
```bash
sudo ln -s /etc/nginx/sites-available/restaurant-erp /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 📊 **Queue Workers (Supervisor)**

**Create supervisor config:**
```bash
sudo nano /etc/supervisor/conf.d/restaurant-erp-worker.conf
```

**Configuration:**
```ini
[program:restaurant-erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/restaurant-erp/backend/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/restaurant-erp/backend/storage/logs/worker.log
stopwaitsecs=3600
```

**Start worker:**
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start restaurant-erp-worker:*
```

---

## 🔒 **Security Hardening**

### **1. Firewall (UFW)**
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### **2. Fail2Ban**
```bash
sudo apt install fail2ban
sudo systemctl enable fail2ban
```

### **3. PostgreSQL Security**
```bash
# Edit pg_hba.conf to restrict access
sudo nano /etc/postgresql/14/main/pg_hba.conf
# Change: host all all 0.0.0.0/0 md5
# To:     host restaurant_erp restaurant_user 127.0.0.1/32 md5
sudo systemctl restart postgresql
```

---

## 📈 **Monitoring**

### **Laravel Telescope (Development Only)**
```bash
composer require laravel/telescope --dev
php artisan telescope:install
```

### **Log Monitoring**
```bash
tail -f storage/logs/laravel.log
```

---

## 🔄 **Deployment Script**

**Create deploy script:**
```bash
nano deploy.sh
```

```bash
#!/bin/bash
cd /var/www/restaurant-erp/backend
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo supervisorctl restart restaurant-erp-worker:*
echo "Deployment completed!"
```

**Make executable:**
```bash
chmod +x deploy.sh
```

---

## ✅ **Post-Deployment Checklist**

- [ ] SSL certificate installed
- [ ] Database migrations run
- [ ] Queue workers running
- [ ] Cron jobs configured
- [ ] Backups configured
- [ ] Monitoring enabled
- [ ] Security hardening applied
- [ ] Test API endpoints
- [ ] Test real-time events

---

## 🆘 **Troubleshooting**

### **500 Error**
```bash
php artisan config:clear
php artisan cache:clear
chmod -R 775 storage bootstrap/cache
```

### **Queue Not Processing**
```bash
sudo supervisorctl status
sudo supervisorctl restart restaurant-erp-worker:*
```

### **Database Connection Failed**
```bash
sudo -u postgres psql -c "SELECT version();"
php artisan tinker
>>> DB::connection()->getPdo();
```

---

**🎉 Deployment Complete!**
