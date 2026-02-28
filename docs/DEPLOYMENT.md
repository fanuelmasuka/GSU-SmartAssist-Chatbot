# Deployment Guide

This document provides comprehensive deployment instructions for GSU SmartAssist.

## Deployment Options

### Option 1: Docker Deployment (Recommended)

See [DOCKER_DEPLOYMENT.md](../DOCKER_DEPLOYMENT.md) for detailed Docker deployment instructions.

**Quick Start:**
```bash
docker-compose up -d --build
docker-compose exec backend php artisan migrate --force
docker-compose exec backend php artisan jwt:secret --force
```

### Option 2: Manual Deployment

#### Backend Deployment (Laravel)

1. **Server Requirements:**
   - PHP >= 8.1
   - Composer
   - MySQL >= 5.7
   - Apache/Nginx web server

2. **Deployment Steps:**
   ```bash
   # Clone repository
   git clone <repository-url>
   cd chatbot/backend
   
   # Install dependencies
   composer install --no-dev --optimize-autoloader
   
   # Configure environment
   cp .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   
   # Update .env with production values
   # Set APP_ENV=production
   # Set APP_DEBUG=false
   # Configure database credentials
   
   # Run migrations
   php artisan migrate --force
   
   # Set permissions
   chmod -R 775 storage bootstrap/cache
   chown -R www-data:www-data storage bootstrap/cache
   ```

3. **Web Server Configuration:**

   **Nginx Configuration:**
   ```nginx
   server {
       listen 80;
       server_name your-domain.com;
       root /path/to/chatbot/backend/public;
       
       add_header X-Frame-Options "SAMEORIGIN";
       add_header X-Content-Type-Options "nosniff";
       
       index index.php;
       
       charset utf-8;
       
       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }
       
       location = /favicon.ico { access_log off; log_not_found off; }
       location = /robots.txt  { access_log off; log_not_found off; }
       
       error_page 404 /index.php;
       
       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
       }
       
       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   ```

   **Apache Configuration:**
   ```apache
   <VirtualHost *:80>
       ServerName your-domain.com
       DocumentRoot /path/to/chatbot/backend/public
       
       <Directory /path/to/chatbot/backend/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

#### Frontend Deployment (React)

1. **Build for Production:**
   ```bash
   cd frontend
   npm install
   npm run build
   ```

2. **Deploy Build Files:**
   - Copy the `build` folder contents to your web server
   - Configure web server to serve `index.html` for all routes (SPA routing)

3. **Nginx Configuration for React:**
   ```nginx
   server {
       listen 80;
       server_name your-domain.com;
       root /path/to/frontend/build;
       index index.html;
       
       location / {
           try_files $uri $uri/ /index.html;
       }
       
       location /api {
           proxy_pass http://localhost:8000;
           proxy_http_version 1.1;
           proxy_set_header Upgrade $http_upgrade;
           proxy_set_header Connection 'upgrade';
           proxy_set_header Host $host;
           proxy_cache_bypass $http_upgrade;
       }
   }
   ```

### Option 3: Cloud Platform Deployment

#### AWS Deployment

1. **EC2 Instance:**
   - Launch Ubuntu 22.04 LTS instance
   - Install Docker and Docker Compose
   - Follow Docker deployment guide

2. **RDS for MySQL:**
   - Create RDS MySQL instance
   - Update database connection in `docker-compose.yml`

3. **Elastic Beanstalk (Alternative):**
   - Use Laravel deployment package
   - Configure environment variables
   - Deploy backend and frontend separately

#### Azure Deployment

1. **App Service:**
   - Create Web App for backend (PHP)
   - Create Web App for frontend (Node.js)
   - Configure deployment from Git

2. **Azure Database for MySQL:**
   - Create MySQL database
   - Update connection string

#### Heroku Deployment

1. **Backend:**
   ```bash
   heroku create gsu-chatbot-backend
   heroku addons:create cleardb:ignite
   git push heroku main
   ```

2. **Frontend:**
   ```bash
   heroku create gsu-chatbot-frontend
   heroku buildpacks:set heroku/nodejs
   git push heroku main
   ```

## Environment Configuration

### Production Environment Variables

**Backend (.env):**
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=your-db-host
DB_PORT=3306
DB_DATABASE=gsu_chatbot
DB_USERNAME=your-username
DB_PASSWORD=your-secure-password

JWT_SECRET=your-strong-jwt-secret-key

CORS_ALLOWED_ORIGINS=https://your-frontend-domain.com
```

**Frontend (.env.production):**
```env
REACT_APP_API_URL=https://api.your-domain.com/api
```

## Security Checklist

- [ ] Change default admin password
- [ ] Use strong database passwords
- [ ] Generate secure JWT secret
- [ ] Enable HTTPS/SSL
- [ ] Configure CORS properly
- [ ] Set up firewall rules
- [ ] Enable rate limiting
- [ ] Regular security updates
- [ ] Database backups
- [ ] Environment variables secured

## Monitoring and Maintenance

### Log Monitoring

- Backend logs: `storage/logs/laravel.log`
- Nginx logs: `/var/log/nginx/`
- Docker logs: `docker-compose logs`

### Database Backups

```bash
# Daily backup script
mysqldump -u username -p gsu_chatbot > backup_$(date +%Y%m%d).sql
```

### Performance Monitoring

- Use Laravel Telescope (development only)
- Monitor database query performance
- Use caching (Redis/Memcached)
- Monitor server resources

## Troubleshooting

### Common Issues

1. **500 Internal Server Error:**
   - Check file permissions
   - Review Laravel logs
   - Verify environment variables

2. **Database Connection Failed:**
   - Verify database credentials
   - Check network connectivity
   - Ensure database server is running

3. **CORS Errors:**
   - Update CORS configuration
   - Verify allowed origins

4. **JWT Authentication Fails:**
   - Regenerate JWT secret
   - Clear application cache

## Support

For deployment assistance, refer to:
- [Docker Deployment Guide](../DOCKER_DEPLOYMENT.md)
- [README.md](../README.md)
- Laravel Documentation: https://laravel.com/docs
- React Documentation: https://react.dev
