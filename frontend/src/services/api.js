import axios from 'axios';

const API_BASE_URL = process.env.REACT_APP_API_URL || 'http://localhost:8000/api';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Add token to requests if available
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    // Log request for debugging
    console.log('API Request:', config.method?.toUpperCase(), config.url, config.data);
    return config;
  },
  (error) => {
    console.error('API Request Error:', error);
    return Promise.reject(error);
  }
);

// Handle token expiration
api.interceptors.response.use(
  (response) => {
    console.log('API Response:', response.config.method?.toUpperCase(), response.config.url, response.status);
    return response;
  },
  (error) => {
    console.error('API Response Error:', error.config?.method?.toUpperCase(), error.config?.url, error.response?.status, error.message);
    if (error.response?.status === 401) {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      window.location.href = '/admin/login';
    }
    return Promise.reject(error);
  }
);

export const chatAPI = {
  sendMessage: (message, sessionId) =>
    api.post('/chat', { message, session_id: sessionId }),
};

export const faqAPI = {
  getAll: (category) =>
    api.get('/faqs', { params: { category } }),
  getCategories: () =>
    api.get('/faqs/categories'),
};

export const authAPI = {
  login: (email, password) =>
    api.post('/auth/login', { email, password }),
  register: (name, email, password, password_confirmation) =>
    api.post('/auth/register', { name, email, password, password_confirmation }),
  me: () =>
    api.get('/auth/me'),
  logout: () =>
    api.post('/auth/logout'),
};

export const adminAPI = {
  getFAQs: (params) =>
    api.get('/admin/faqs', { params }),
  createFAQ: (data) =>
    api.post('/admin/faqs', data),
  updateFAQ: (id, data) =>
    api.put(`/admin/faqs/${id}`, data),
  deleteFAQ: (id) =>
    api.delete(`/admin/faqs/${id}`),
  getChatLogs: (params) =>
    api.get('/admin/chat-logs', { params }),
  getStats: () =>
    api.get('/admin/chat-logs/stats'),
};

export default api;
