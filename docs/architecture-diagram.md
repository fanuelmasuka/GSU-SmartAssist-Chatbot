# System Architecture Diagram

## Text-Based Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                         CLIENT LAYER                           │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐          │
│  │   Web App    │  │  Mobile App  │  │  Admin Panel │          │
│  │   (React)    │  │  (Future)    │  │   (React)   │          │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘          │
│         │                  │                  │                  │
└─────────┼──────────────────┼──────────────────┼─────────────────┘
          │                  │                  │
          │         HTTP/REST API (JSON)        │
          │                  │                  │
┌─────────┼──────────────────┼──────────────────┼─────────────────┐
│         │                  │                  │                  │
│  ┌──────▼──────────────────▼──────────────────▼──────┐         │
│  │           API GATEWAY / ROUTING LAYER              │         │
│  │  ┌──────────────────────────────────────────┐   │         │
│  │  │  Laravel Routes (api.php)                  │   │         │
│  │  │  - Authentication Middleware              │   │         │
│  │  │  - Rate Limiting                          │   │         │
│  │  │  - CORS                                   │   │         │
│  │  └──────────────────────────────────────────┘   │         │
│  └───────────────────────────────────────────────────┘         │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │              APPLICATION LAYER                          │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐ │ │
│  │  │   Auth       │  │    Chat      │  │    Admin     │ │ │
│  │  │ Controller   │  │  Controller  │  │  Controller  │ │ │
│  │  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘ │ │
│  │         │                  │                  │         │ │
│  │  ┌──────▼──────────────────▼──────────────────▼──────┐ │ │
│  │  │           ChatService (Business Logic)             │ │ │
│  │  │  - Message Processing                              │ │ │
│  │  │  - Language Detection                              │ │ │
│  │  │  - Context Matching                                │ │ │
│  │  │  - Response Generation                             │ │ │
│  │  └───────────────────────────────────────────────────┘ │ │
│  └─────────────────────────────────────────────────────────┘ │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │              DATA ACCESS LAYER                         │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐ │ │
│  │  │    User      │  │  Knowledge   │  │     Chat     │ │ │
│  │  │    Model     │  │    Base     │  │   Session    │ │ │
│  │  │              │  │    Model     │  │    Model     │ │ │
│  │  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘ │ │
│  │         │                  │                  │         │ │
│  └─────────┼──────────────────┼──────────────────┼─────────┘ │
│            │                  │                  │             │
└────────────┼──────────────────┼──────────────────┼─────────────┘
             │                  │                  │
             │      Eloquent ORM / Query Builder   │
             │                  │                  │
┌────────────┼──────────────────┼──────────────────┼─────────────┐
│            │                  │                  │             │
│  ┌─────────▼──────────────────▼──────────────────▼─────────┐   │
│  │              DATABASE LAYER (MySQL)                     │   │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐ │   │
│  │  │    users     │  │ knowledge_   │  │  chat_       │ │   │
│  │  │              │  │    base      │  │  sessions    │ │   │
│  │  │  - id        │  │  - id        │  │  - id        │ │   │
│  │  │  - name      │  │  - category   │  │  - session_id│ │   │
│  │  │  - email     │  │  - question   │  │  - message   │ │   │
│  │  │  - password  │  │  - answer     │  │  - response  │ │   │
│  │  │  - role      │  │  - keywords   │  │  - timestamp │ │   │
│  │  │              │  │  - language   │  │              │ │   │
│  │  └──────────────┘  └──────────────┘  └──────────────┘ │   │
│  └─────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────┘
```

## Component Description

### Client Layer
- **React Frontend**: Single Page Application (SPA) built with React 18
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Language Support**: English, Shona, and Ndebele

### API Gateway / Routing Layer
- **Laravel Routes**: RESTful API endpoints
- **Authentication**: JWT token-based authentication
- **Rate Limiting**: 60 requests per minute per IP
- **CORS**: Configured for cross-origin requests

### Application Layer
- **Controllers**: Handle HTTP requests and responses
- **ChatService**: Core business logic for chat functionality
  - Message normalization
  - Language detection
  - Context-aware matching
  - Response generation

### Data Access Layer
- **Eloquent Models**: Object-Relational Mapping (ORM)
- **Query Builder**: Database query abstraction
- **Relationships**: Model relationships and associations

### Database Layer
- **MySQL 8.0**: Relational database management system
- **Tables**: users, knowledge_base, chat_sessions
- **Indexes**: Optimized for query performance

## Data Flow

1. **User Request**: User sends message via React frontend
2. **API Request**: Frontend makes HTTP POST to `/api/chat`
3. **Authentication**: Middleware validates JWT token (if required)
4. **Rate Limiting**: Middleware checks rate limits
5. **Controller**: `ChatController` receives request
6. **Service Layer**: `ChatService` processes message
   - Normalizes message
   - Detects language
   - Matches against knowledge base
   - Generates response
7. **Database Query**: Service queries `knowledge_base` table
8. **Response Generation**: Service creates response with suggestions
9. **Logging**: Chat session logged to `chat_sessions` table
10. **API Response**: JSON response sent back to frontend
11. **UI Update**: React updates chat interface with response

## Security Layers

1. **Authentication**: JWT tokens for secure API access
2. **Authorization**: Role-based access control (Admin vs User)
3. **Input Validation**: All inputs validated and sanitized
4. **Rate Limiting**: Prevents abuse and DoS attacks
5. **CORS**: Restricts cross-origin requests
6. **SQL Injection Protection**: Eloquent ORM with parameter binding
7. **XSS Protection**: React automatically escapes content

## Deployment Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    DOCKER CONTAINERS                    │
│                                                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐ │
│  │   Frontend   │  │   Backend    │  │   Database   │ │
│  │   (Nginx)    │  │  (Laravel)   │  │   (MySQL)    │ │
│  │   Port 3000  │  │  Port 8000   │  │  Port 3306   │ │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘ │
│         │                  │                  │          │
│         └──────────────────┼──────────────────┘          │
│                           │                             │
│                    Docker Network                       │
└─────────────────────────────────────────────────────────┘
```

## Technology Stack

- **Frontend**: React 18, React Router, Axios
- **Backend**: Laravel 10, PHP 8.2
- **Database**: MySQL 8.0
- **Authentication**: JWT (tymon/jwt-auth)
- **Containerization**: Docker, Docker Compose
- **Web Server**: Nginx (production), PHP Built-in Server (development)
