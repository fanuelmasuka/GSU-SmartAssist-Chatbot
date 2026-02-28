# GSU SmartAssist API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication

The API uses JWT (JSON Web Tokens) for authentication. After logging in, include the token in the Authorization header:

```
Authorization: Bearer {your_jwt_token}
```

## Response Format

All API responses follow this format:

### Success Response
```json
{
  "success": true,
  "data": { ... },
  "message": "Optional message"
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field": ["Error details"]
  }
}
```

## Endpoints

### Authentication

#### Register User
```http
POST /api/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user"
  }
}
```

#### Login
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "admin@gsu.ac.zw",
  "password": "admin123"
}
```

**Response:**
```json
{
  "success": true,
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "user": {
    "id": 1,
    "name": "Admin User",
    "email": "admin@gsu.ac.zw",
    "role": "admin"
  }
}
```

#### Get Current User
```http
GET /api/auth/me
Authorization: Bearer {token}
```

#### Logout
```http
POST /api/auth/logout
Authorization: Bearer {token}
```

### Chat

#### Send Chat Message
```http
POST /api/chat
Content-Type: application/json

{
  "message": "How do I apply for admission?",
  "session_id": "optional-uuid"
}
```

**Response:**
```json
{
  "success": true,
  "session_id": "uuid-here",
  "response": "To apply for admission to Gwanda State University...",
  "category": "Admissions",
  "suggestions": [
    "What are the admission requirements?",
    "When does the academic year start?"
  ]
}
```

**Rate Limit:** 60 requests per minute

### FAQs

#### Get All FAQs
```http
GET /api/faqs
GET /api/faqs?category=Admissions
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "category": "Admissions",
      "question": "How do I apply for admission?",
      "answer": "To apply...",
      "keywords": "apply, admission",
      "priority": 10,
      "is_active": true,
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  ]
}
```

#### Get FAQ Categories
```http
GET /api/faqs/categories
```

**Response:**
```json
{
  "success": true,
  "data": [
    "Admissions",
    "Programmes",
    "Fees",
    "Academic Calendar",
    "Library Services",
    "ICTS Support",
    "General"
  ]
}
```

### Admin - Knowledge Base Management

#### Get All FAQs (Admin)
```http
GET /api/admin/faqs
GET /api/admin/faqs?search=admission&category=Admissions&page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [...],
    "per_page": 15,
    "total": 50
  }
}
```

#### Create FAQ
```http
POST /api/admin/faqs
Content-Type: application/json
Authorization: Bearer {admin_token}

{
  "category": "Admissions",
  "question": "How do I apply?",
  "answer": "Visit our website...",
  "keywords": "apply, admission, application",
  "priority": 10,
  "is_active": true
}
```

#### Update FAQ
```http
PUT /api/admin/faqs/{id}
Content-Type: application/json
Authorization: Bearer {admin_token}

{
  "category": "Admissions",
  "question": "Updated question",
  "answer": "Updated answer",
  "keywords": "updated, keywords",
  "priority": 9,
  "is_active": true
}
```

#### Delete FAQ
```http
DELETE /api/admin/faqs/{id}
Authorization: Bearer {admin_token}
```

### Admin - Chat Logs

#### Get Chat Logs
```http
GET /api/admin/chat-logs
GET /api/admin/chat-logs?session_id=xxx&category=Admissions&date_from=2024-01-01&date_to=2024-01-31&page=1&per_page=50
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "session_id": "uuid",
        "message": "How do I apply?",
        "response": "To apply...",
        "category": "Admissions",
        "was_helpful": null,
        "timestamp": "2024-01-01T12:00:00.000000Z"
      }
    ],
    "per_page": 50,
    "total": 100
  }
}
```

#### Get Statistics
```http
GET /api/admin/chat-logs/stats
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_sessions": 150,
    "total_messages": 750,
    "today_messages": 25,
    "category_stats": [
      {
        "category": "Admissions",
        "count": 200
      },
      {
        "category": "Fees",
        "count": 150
      }
    ]
  }
}
```

## Error Codes

- `401` - Unauthorized (invalid or missing token)
- `403` - Forbidden (insufficient permissions)
- `422` - Validation Error
- `404` - Not Found
- `429` - Too Many Requests (rate limit exceeded)
- `500` - Internal Server Error

## Rate Limiting

- Chat endpoint: 60 requests per minute per IP
- Other endpoints: Standard Laravel rate limiting

## CORS

CORS is configured to allow requests from:
- `http://localhost:3000`
- `http://localhost:5173`

Update `config/cors.php` for production origins.
