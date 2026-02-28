# Docker Deployment Guide

This guide explains how to deploy GSU SmartAssist using Docker and Docker Compose.

## Prerequisites

- Docker Desktop installed ([Download](https://www.docker.com/products/docker-desktop))
- Docker Compose (included with Docker Desktop)
- At least 4GB of available RAM
- 10GB of free disk space

## Quick Start

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd chatbot
   ```

2. **Build and start all services:**
   ```bash
   docker-compose up -d --build
   ```

3. **Run database migrations:**
   ```bash
   docker-compose exec backend php artisan migrate --force
   ```

4. **Generate JWT secret:**
   ```bash
   docker-compose exec backend php artisan jwt:secret --force
   ```

5. **Create admin user:**
   ```bash
   docker-compose exec backend php create_admin.php
   ```

6. **Access the application:**
   - Frontend: http://localhost:3000
   - Backend API: http://localhost:8000
   - Database: localhost:3306

## Services

The Docker Compose setup includes three services:

### 1. Database (MySQL 8.0)
- **Container**: `gsu_chatbot_db`
- **Port**: 3306
- **Database**: `gsu_chatbot`
- **Username**: `gsu_user`
- **Password**: `gsu_password` (change in production!)

### 2. Backend (Laravel)
- **Container**: `gsu_chatbot_backend`
- **Port**: 8000
- **Framework**: Laravel 10
- **PHP Version**: 8.2

### 3. Frontend (React + Nginx)
- **Container**: `gsu_chatbot_frontend`
- **Port**: 3000 (mapped to Nginx port 80)
- **Framework**: React 18

## Environment Variables

### Backend Environment Variables

Edit `docker-compose.yml` to set environment variables:

```yaml
environment:
  - APP_ENV=production
  - APP_DEBUG=false
  - DB_CONNECTION=mysql
  - DB_HOST=db
  - DB_PORT=3306
  - DB_DATABASE=gsu_chatbot
  - DB_USERNAME=gsu_user
  - DB_PASSWORD=gsu_password
  - JWT_SECRET=your-secret-key-change-in-production
```

### Frontend Environment Variables

Create `frontend/.env`:

```env
REACT_APP_API_URL=http://localhost:8000/api
```

## Common Commands

### Start Services
```bash
docker-compose up -d
```

### Stop Services
```bash
docker-compose down
```

### View Logs
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f backend
docker-compose logs -f frontend
docker-compose logs -f db
```

### Rebuild After Code Changes
```bash
docker-compose up -d --build
```

### Access Container Shell
```bash
# Backend
docker-compose exec backend bash

# Frontend
docker-compose exec frontend sh

# Database
docker-compose exec db mysql -u gsu_user -p gsu_chatbot
```

### Run Artisan Commands
```bash
docker-compose exec backend php artisan <command>
```

### Run Database Migrations
```bash
docker-compose exec backend php artisan migrate
```

### Seed Database
```bash
docker-compose exec backend php artisan db:seed
```

## Production Deployment

### 1. Update Environment Variables

Edit `docker-compose.yml`:
- Change database passwords
- Set `APP_ENV=production`
- Set `APP_DEBUG=false`
- Generate strong `JWT_SECRET`

### 2. Use Environment File

Create `.env` file in project root:
```env
DB_PASSWORD=strong-password-here
JWT_SECRET=your-strong-jwt-secret-here
```

Update `docker-compose.yml` to use environment variables:
```yaml
environment:
  - DB_PASSWORD=${DB_PASSWORD}
  - JWT_SECRET=${JWT_SECRET}
```

### 3. Use Docker Secrets (Recommended)

For production, use Docker secrets or environment files:
```bash
docker-compose --env-file .env.production up -d
```

### 4. Configure Nginx (Optional)

For production, you may want to use a reverse proxy. Update `frontend/nginx.conf` with your domain.

### 5. Enable SSL/TLS

Use Let's Encrypt or similar for HTTPS:
```bash
# Add SSL certificates to nginx configuration
```

## Troubleshooting

### Database Connection Issues

1. Check if database container is running:
   ```bash
   docker-compose ps
   ```

2. Check database logs:
   ```bash
   docker-compose logs db
   ```

3. Verify environment variables in `docker-compose.yml`

### Backend Not Starting

1. Check backend logs:
   ```bash
   docker-compose logs backend
   ```

2. Verify PHP dependencies:
   ```bash
   docker-compose exec backend composer install
   ```

3. Check file permissions:
   ```bash
   docker-compose exec backend chmod -R 775 storage bootstrap/cache
   ```

### Frontend Not Loading

1. Check frontend logs:
   ```bash
   docker-compose logs frontend
   ```

2. Rebuild frontend:
   ```bash
   docker-compose up -d --build frontend
   ```

3. Verify API URL in frontend environment

### Port Already in Use

If ports 3000, 8000, or 3306 are already in use:

1. Stop the conflicting service, or
2. Change ports in `docker-compose.yml`:
   ```yaml
   ports:
     - "3001:80"  # Frontend
     - "8001:8000"  # Backend
     - "3307:3306"  # Database
   ```

## Data Persistence

Database data is persisted in a Docker volume `db_data`. To backup:

```bash
# Backup
docker-compose exec db mysqldump -u gsu_user -p gsu_chatbot > backup.sql

# Restore
docker-compose exec -T db mysql -u gsu_user -p gsu_chatbot < backup.sql
```

## Clean Up

### Remove All Containers and Volumes
```bash
docker-compose down -v
```

### Remove Images
```bash
docker-compose down --rmi all
```

## Performance Optimization

### 1. Use Production Build for Frontend
The Dockerfile already builds a production-optimized React app.

### 2. Enable PHP OPcache
Add to `backend/Dockerfile`:
```dockerfile
RUN docker-php-ext-install opcache
```

### 3. Use Redis for Caching (Optional)
Add Redis service to `docker-compose.yml` for session and cache storage.

## Monitoring

### Check Resource Usage
```bash
docker stats
```

### Health Checks
All services include health checks. Check status:
```bash
docker-compose ps
```

## Support

For issues or questions:
- Check logs: `docker-compose logs`
- Review Docker documentation: https://docs.docker.com
- Review Docker Compose documentation: https://docs.docker.com/compose/
