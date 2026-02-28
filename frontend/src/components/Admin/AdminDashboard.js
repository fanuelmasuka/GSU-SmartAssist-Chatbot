import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { adminAPI, authAPI } from '../../services/api';
import FAQModal from './FAQModal';

const AdminDashboard = () => {
  const navigate = useNavigate();
  const [faqs, setFaqs] = useState([]);
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [editingFAQ, setEditingFAQ] = useState(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [currentPage, setCurrentPage] = useState(1);

  useEffect(() => {
    loadData();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [currentPage, searchTerm]);

  const loadData = async () => {
    setLoading(true);
    try {
      const [faqsResponse, statsResponse] = await Promise.all([
        adminAPI.getFAQs({ page: currentPage, search: searchTerm }),
        adminAPI.getStats(),
      ]);
      if (faqsResponse.data && faqsResponse.data.success) {
        setFaqs(faqsResponse.data.data || { data: [] });
      }
      if (statsResponse.data && statsResponse.data.success) {
        setStats(statsResponse.data.data);
      }
    } catch (error) {
      console.error('Error loading data:', error);
      setFaqs({ data: [] });
    } finally {
      setLoading(false);
    }
  };

  const handleCreate = () => {
    setEditingFAQ(null);
    setShowModal(true);
  };

  const handleEdit = (faq) => {
    setEditingFAQ(faq);
    setShowModal(true);
  };

  const handleDelete = async (id) => {
    if (window.confirm('Are you sure you want to delete this FAQ?')) {
      try {
        await adminAPI.deleteFAQ(id);
        loadData();
      } catch (error) {
        alert('Error deleting FAQ');
      }
    }
  };

  const handleModalClose = () => {
    setShowModal(false);
    setEditingFAQ(null);
    loadData();
  };

  const handleLogout = async () => {
    if (window.confirm('Are you sure you want to logout?')) {
      try {
        await authAPI.logout();
      } catch (error) {
        console.error('Logout error:', error);
      } finally {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        navigate('/admin/login');
      }
    }
  };

  return (
    <div className="admin-container">
      <div className="admin-header">
        <h1>Admin Dashboard</h1>
        <div style={{ display: 'flex', gap: '1rem', alignItems: 'center' }}>
          <button className="btn btn-primary" onClick={handleCreate}>
            Add New FAQ
          </button>
          <button 
            className="btn" 
            onClick={handleLogout}
            style={{
              background: 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)',
              color: 'white',
              border: 'none'
            }}
          >
            Logout
          </button>
        </div>
      </div>

      {stats && (
        <>
          <div className="admin-stats">
            <div className="stat-card">
              <div className="stat-value">{stats.total_sessions}</div>
              <div className="stat-label">Total Chat Sessions</div>
            </div>
            <div className="stat-card">
              <div className="stat-value">{stats.total_messages}</div>
              <div className="stat-label">Total Messages</div>
            </div>
            <div className="stat-card">
              <div className="stat-value">{stats.today_messages}</div>
              <div className="stat-label">Messages Today</div>
            </div>
          </div>

          {stats.category_stats && stats.category_stats.length > 0 && (
            <div className="analytics-section">
              <h2 style={{ marginBottom: '1.5rem', color: 'var(--text-dark)' }}>Category Analytics</h2>
              <div className="chart-container">
                <div className="bar-chart">
                  {stats.category_stats.map((category, index) => {
                    const maxCount = Math.max(...stats.category_stats.map(c => c.count));
                    const percentage = maxCount > 0 ? (category.count / maxCount) * 100 : 0;
                    return (
                      <div key={index} className="bar-item">
                        <div className="bar-label">{category.category || 'General'}</div>
                        <div className="bar-wrapper">
                          <div 
                            className="bar-fill" 
                            style={{ width: `${percentage}%` }}
                            title={`${category.count} messages`}
                          >
                            <span className="bar-value">{category.count}</span>
                          </div>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>
            </div>
          )}
        </>
      )}

      <div style={{ marginBottom: '1rem' }}>
        <input
          type="text"
          className="form-input"
          placeholder="Search FAQs..."
          value={searchTerm}
          onChange={(e) => {
            setSearchTerm(e.target.value);
            setCurrentPage(1);
          }}
          style={{ maxWidth: '400px' }}
        />
      </div>

      {loading ? (
        <div style={{ textAlign: 'center', padding: '2rem' }}>Loading...</div>
      ) : (
        <div className="admin-table">
          <div className="table-header">
            <div>ID</div>
            <div>Category</div>
            <div>Question</div>
            <div>Priority</div>
            <div>Actions</div>
          </div>
          {faqs.data && Array.isArray(faqs.data) && faqs.data.length > 0 ? (
            faqs.data.map((faq) => (
              <div key={faq.id} className="table-row">
                <div>{faq.id}</div>
                <div>{faq.category}</div>
                <div style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                  {faq.question}
                </div>
                <div>{faq.priority}</div>
                <div className="action-buttons">
                  <button className="btn btn-edit" onClick={() => handleEdit(faq)}>
                    Edit
                  </button>
                  <button className="btn btn-delete" onClick={() => handleDelete(faq.id)}>
                    Delete
                  </button>
                </div>
              </div>
            ))
          ) : (
            <div style={{ padding: '2rem', textAlign: 'center', color: '#666' }}>
              No FAQs found.
            </div>
          )}
        </div>
      )}

      {showModal && (
        <FAQModal
          faq={editingFAQ}
          onClose={handleModalClose}
        />
      )}
    </div>
  );
};

export default AdminDashboard;
