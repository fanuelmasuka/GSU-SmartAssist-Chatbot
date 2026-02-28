# GSU SmartAssist - Intelligent University Chatbot

An intelligent chatbot system designed for Gwanda State University (GSU) to assist students, staff, and prospective applicants with institutional information including admissions, programmes, fees, academic calendar, library services, ICT support, and general enquiries.

## 📋 Table of Contents

- [System Overview](#system-overview)
- [Architecture](#architecture)
- [Dependencies](#dependencies)
- [Installation & Setup](#installation--setup)
- [Configuration](#configuration)
- [Running the Application](#running-the-application)
- [Admin Access](#admin-access)
- [Project Structure](#project-structure)
- [API Endpoints](#api-endpoints)

## 🎯 System Overview

GSU SmartAssist is a full-stack web application consisting of:

- **Frontend**: React-based Single Page Application (SPA) with responsive design
- **Backend**: Laravel RESTful API with JWT authentication
- **Database**: MySQL database storing knowledge base, chat sessions, and user data
- **Features**:
  - Multi-language support (English, Shona, Ndebele)
  - Context-aware response matching
  - Admin dashboard for managing knowledge base
  - Chat session logging and analytics
  - Fuzzy matching for user queries

## 🏗️ Architecture

```
┌─────────────────┐
│  React Frontend │  (Port 3000)
│  (User Interface)│
└────────┬────────┘
         │ HTTP/REST API
         │
┌────────▼────────┐
│ Laravel Backend │  (Port 8000)
│  (API Server)   │
└────────┬────────┘
         │
┌────────▼────────┐
│   MySQL Database│  (Port 3306)
│  (gsu_chatbot)  │
└─────────────────┘
```

### Data Flow

1. User sends message via React frontend
2. Frontend makes POST request to `/api/chat`
3. Laravel backend processes message through `ChatService`
4. Service matches query against knowledge base using fuzzy matching
5. Response generated and logged to database
6. JSON response sent back to frontend
7. UI updates with chatbot response

## 📦 Dependencies

### Backend (Laravel)
- **PHP**: ^8.1
- **Laravel Framework**: ^10.10
- **JWT Auth**: tymon/jwt-auth ^2.0
- **MySQL**: 8.0 or higher
- **Composer**: PHP dependency manager

### Frontend (React)
- **Node.js**: 16.x or higher
- **React**: ^18.2.0
- **React Router**: ^6.20.0
- **Axios**: ^1.6.2
- **npm**: Node package manager

### System Requirements
- **XAMPP**: For PHP and MySQL (or separate installations)
- **Windows OS**: (Current setup for Windows)
- **Web Browser**: Chrome, Firefox, Edge, or Safari

## 🚀 Installation & Setup

### Step 1: Install Prerequisites

1. **Install XAMPP**
   - Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Install to your preferred location (e.g., `C:\xampp`)
   - Start Apache and MySQL from XAMPP Control Panel

2. **Install Node.js**
   - Download from [https://nodejs.org/](https://nodejs.org/)
   - Install Node.js (includes npm)
   - Verify installation:
     ```bash
     node --version
     npm --version
     ```

3. **Install Composer**
   - Download from [https://getcomposer.org/](https://getcomposer.org/)
   - Install globally
   - Verify installation:
     ```bash
     composer --version
     ```

### Step 2: Clone/Download Project

1. Place the project in your XAMPP `htdocs` directory or any web-accessible location
2. Navigate to project root directory

### Step 3: Database Setup

1. **Start MySQL in XAMPP**
   - Open XAMPP Control Panel
   - Start MySQL service

2. **Create Database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create a new database named `gsu_chatbot`
   - Or use SQL command:
     ```sql
     CREATE DATABASE gsu_chatbot;
     ```

3. **Import Database**
   - In phpMyAdmin, select `gsu_chatbot` database
   - Click "Import" tab
   - Choose file: `gsu_chatbot.sql` (located in project root)
   - Click "Go" to import
   - Wait for import to complete

### Step 4: Backend Setup

1. **Navigate to backend directory**
   ```bash
   cd backend
   ```

2. **Install PHP Dependencies**
   ```bash
   composer install
   ```

3. **Configure Environment**
   - Copy `.env.example` to `.env` (if exists) or create `.env` file
   - Update database configuration in `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=gsu_chatbot
     DB_USERNAME=root
     DB_PASSWORD=
     ```
   
   - **Generate Application Key (APP_KEY)**
     - Open command prompt/terminal in the `backend` directory
     - Run the following command (use your XAMPP PHP path):
       ```bash
       C:\Users\CHARLZTECH\Videos\xampp\php\php.exe artisan key:generate
       ```
     - **OR** if PHP is in your system PATH:
       ```bash
       php artisan key:generate
       ```
     - This will automatically generate and add `APP_KEY=base64:...` to your `.env` file
     - **Note**: Replace `C:\Users\CHARLZTECH\Videos\xampp\php\php.exe` with your actual XAMPP PHP path if different
   
   - **Configure JWT Secret**
     - In the same `backend` directory, run:
       ```bash
       C:\Users\CHARLZTECH\Videos\xampp\php\php.exe artisan jwt:secret
       ```
     - **OR** if PHP is in your system PATH:
       ```bash
       php artisan jwt:secret
       ```
     - This will generate and add `JWT_SECRET=...` to your `.env` file

### Step 5: Frontend Setup

1. **Navigate to frontend directory**
   ```bash
   cd frontend
   ```

2. **Install Node Dependencies**
   ```bash
   npm install
   ```

### Step 6: Configure PHP Path

**Important**: If XAMPP is installed in a different location, update the PHP path in `START_APP_NOW.bat`:

1. Open `START_APP_NOW.bat` in a text editor
2. Find this line (around line 22):
   ```batch
   set PHP_CMD=C:\Users\CHARLZTECH\Videos\xampp\php\php.exe
   ```
3. Replace with your XAMPP PHP path:
   ```batch
   set PHP_CMD=C:\xampp\php\php.exe
   ```
   (Or wherever your XAMPP is installed)

4. Save the file

**To find your PHP path:**
- Default XAMPP location: `C:\xampp\php\php.exe`
- Or check XAMPP installation directory: `[XAMPP_INSTALL_DIR]\php\php.exe`

## ⚙️ Configuration

### Backend Configuration

Edit `backend/.env` file:

```env
APP_NAME="GSU SmartAssist"
APP_ENV=local
APP_KEY=base64:... (see generation instructions below)
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gsu_chatbot
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=... (see generation instructions below)
JWT_TTL=60
```

**Generating APP_KEY and JWT_SECRET:**

1. **Navigate to backend directory:**
   ```bash
   cd backend
   ```

2. **Generate APP_KEY:**
   ```bash
   C:\Users\CHARLZTECH\Videos\xampp\php\php.exe artisan key:generate
   ```
   - Replace `C:\Users\CHARLZTECH\Videos\xampp\php\php.exe` with your actual XAMPP PHP path if different
   - This command automatically generates and updates `APP_KEY` in your `.env` file
   - The key will look like: `APP_KEY=base64:AbCdEfGhIjKlMnOpQrStUvWxYz1234567890=`

3. **Generate JWT_SECRET:**
   ```bash
   C:\Users\CHARLZTECH\Videos\xampp\php\php.exe artisan jwt:secret
   ```
   - This command automatically generates and updates `JWT_SECRET` in your `.env` file
   - The secret will be a long random string

**Alternative (if PHP is in system PATH):**
If you've added PHP to your system PATH, you can use:
```bash
php artisan key:generate
php artisan jwt:secret
```

**Note**: These commands must be run from the `backend` directory where the `artisan` file is located.

### Frontend Configuration

The frontend is configured to connect to `http://localhost:8000` by default. This is set in:
- `frontend/package.json` (proxy setting)
- `frontend/src/services/api.js` (API base URL)

## 🏃 Running the Application

### Quick Start (Recommended)

1. **Double-click `START_APP_NOW.bat`**
   - This will automatically start both frontend and backend servers
   - Two command windows will open (one for each server)
   - Wait for both servers to start

2. **Access the Application**
   - Open your web browser
   - Navigate to: `http://localhost:3000`
   - The chatbot interface should load

### Manual Start

If you prefer to start servers manually:

**Terminal 1 - Backend:**
```bash
cd backend
php artisan serve
```
Backend will run on `http://localhost:8000`

**Terminal 2 - Frontend:**
```bash
cd frontend
npm start
```
Frontend will run on `http://localhost:3000`

### Verify Installation

1. **Backend Health Check**
   - Visit: `http://localhost:8000/api/faqs`
   - Should return JSON data

2. **Frontend**
   - Visit: `http://localhost:3000`
   - Should show GSU SmartAssist interface

## 🔐 Admin Access

### Admin Dashboard Login

- **URL**: `http://localhost:3000/admin/login`
- **Email**: `admin@gsu.ac.zw`
- **Password**: `admin123`

### Admin Features

- View chat statistics and analytics
- Manage knowledge base (CRUD operations)
- View chat logs
- Category-based analytics
- Search and filter FAQs

## 📁 Project Structure

```
chatbot/
├── backend/                 # Laravel backend
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/  # API controllers
│   │   ├── Models/           # Eloquent models
│   │   └── Services/
│   │       └── ChatService.php  # Core chatbot logic
│   ├── database/
│   │   └── migrations/       # Database migrations
│   ├── routes/
│   │   └── api.php           # API routes
│   └── .env                  # Environment configuration
│
├── frontend/                # React frontend
│   ├── src/
│   │   ├── components/      # React components
│   │   ├── services/
│   │   │   └── api.js       # API service
│   │   └── App.js           # Main app component
│   └── package.json         # Node dependencies
│
├── gsu_chatbot.sql          # Database dump
├── START_APP_NOW.bat        # Quick start script
└── README.md                # This file
```

## 🔌 API Endpoints

### Public Endpoints

- `POST /api/chat` - Send chat message
- `GET /api/faqs` - Get all FAQs
- `GET /api/faqs/categories` - Get FAQ categories
- `POST /api/auth/login` - Admin login
- `POST /api/auth/register` - User registration

### Protected Endpoints (Require JWT Token)

- `GET /api/auth/me` - Get current user
- `POST /api/auth/logout` - Logout
- `GET /api/admin/faqs` - List all FAQs (Admin)
- `POST /api/admin/faqs` - Create FAQ (Admin)
- `PUT /api/admin/faqs/{id}` - Update FAQ (Admin)
- `DELETE /api/admin/faqs/{id}` - Delete FAQ (Admin)
- `GET /api/admin/chat-logs` - Get chat logs (Admin)
- `GET /api/admin/chat-logs/stats` - Get statistics (Admin)

## 🛠️ Troubleshooting

### PHP Not Found Error

**Problem**: `START_APP_NOW.bat` shows "PHP not found"

**Solution**: 
1. Update PHP path in `START_APP_NOW.bat` (see Step 6 in Installation)
2. Ensure XAMPP is installed and PHP exists at the specified path

### Database Connection Error

**Problem**: Backend cannot connect to database

**Solution**:
1. Ensure MySQL is running in XAMPP Control Panel
2. Verify database `gsu_chatbot` exists
3. Check `backend/.env` database credentials
4. Ensure database was imported successfully

### Port Already in Use

**Problem**: Port 3000 or 8000 already in use

**Solution**:
1. Close other applications using these ports
2. Or change ports in:
   - Frontend: `frontend/package.json` (scripts.start)
   - Backend: `php artisan serve --port=8001`

### Frontend Cannot Connect to Backend

**Problem**: API calls fail with CORS or connection errors

**Solution**:
1. Ensure backend is running on port 8000
2. Check `backend/config/cors.php` configuration
3. Verify `frontend/src/services/api.js` base URL

### Module Not Found (Frontend)

**Problem**: npm errors about missing modules

**Solution**:
```bash
cd frontend
rm -rf node_modules package-lock.json
npm install
```

### Composer Dependencies Error (Backend)

**Problem**: Composer install fails

**Solution**:
```bash
cd backend
composer clear-cache
composer install
```

## 📝 Notes

- The system uses fuzzy matching to handle spelling variations and typos
- Multi-language support is available for English, Shona, and Ndebele
- Chat sessions are automatically logged for analytics
- Admin dashboard provides insights into chatbot usage
- Knowledge base can be managed through the admin interface

## 📞 Support

For issues or questions:
- Check the troubleshooting section above
- Review Laravel logs: `backend/storage/logs/laravel.log`
- Check browser console for frontend errors
- Verify all services are running (MySQL, Apache, Node.js)

## 📄 License

This project is developed for Gwanda State University (GSU).

---

**Last Updated**: 2026
**Version**: 1.0.0
