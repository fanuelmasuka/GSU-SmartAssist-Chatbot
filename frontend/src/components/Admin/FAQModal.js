import React, { useState, useEffect } from 'react';
import { adminAPI } from '../../services/api';

const FAQModal = ({ faq, onClose }) => {
  const [formData, setFormData] = useState({
    category: '',
    question: '',
    answer: '',
    keywords: '',
    priority: 0,
    is_active: true,
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  useEffect(() => {
    if (faq) {
      setFormData({
        category: faq.category || '',
        question: faq.question || '',
        answer: faq.answer || '',
        keywords: faq.keywords || '',
        priority: faq.priority || 0,
        is_active: faq.is_active !== undefined ? faq.is_active : true,
      });
    }
  }, [faq]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    setLoading(true);

    try {
      if (faq) {
        await adminAPI.updateFAQ(faq.id, formData);
        setSuccess('FAQ updated successfully!');
      } else {
        await adminAPI.createFAQ(formData);
        setSuccess('FAQ created successfully!');
      }
      setTimeout(() => {
        onClose();
      }, 1000);
    } catch (err) {
      setError(err.response?.data?.message || 'An error occurred');
    } finally {
      setLoading(false);
    }
  };

  const handleChange = (e) => {
    const { name, value, type, checked } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : value,
    }));
  };

  return (
    <div className="modal" onClick={onClose}>
      <div className="modal-content" onClick={(e) => e.stopPropagation()}>
        <h2 style={{ marginBottom: '1.5rem' }}>{faq ? 'Edit FAQ' : 'Create New FAQ'}</h2>
        
        {error && <div className="error-message">{error}</div>}
        {success && <div className="success-message">{success}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label className="form-label">Category *</label>
            <select
              name="category"
              className="form-select"
              value={formData.category}
              onChange={handleChange}
              required
            >
              <option value="">Select Category</option>
              <option value="Admissions">Admissions</option>
              <option value="Programmes">Programmes</option>
              <option value="Fees">Fees</option>
              <option value="Academic Calendar">Academic Calendar</option>
              <option value="Library Services">Library Services</option>
              <option value="ICTS Support">ICTS Support</option>
              <option value="General">General</option>
            </select>
          </div>

          <div className="form-group">
            <label className="form-label">Question *</label>
            <input
              type="text"
              name="question"
              className="form-input"
              value={formData.question}
              onChange={handleChange}
              required
              maxLength={1000}
            />
          </div>

          <div className="form-group">
            <label className="form-label">Answer *</label>
            <textarea
              name="answer"
              className="form-textarea"
              value={formData.answer}
              onChange={handleChange}
              required
              rows={6}
            />
          </div>

          <div className="form-group">
            <label className="form-label">Keywords (comma-separated)</label>
            <input
              type="text"
              name="keywords"
              className="form-input"
              value={formData.keywords}
              onChange={handleChange}
              placeholder="e.g., apply, admission, application"
            />
          </div>

          <div className="form-group">
            <label className="form-label">Priority (0-100)</label>
            <input
              type="number"
              name="priority"
              className="form-input"
              value={formData.priority}
              onChange={handleChange}
              min="0"
              max="100"
            />
          </div>

          <div className="form-group">
            <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
              <input
                type="checkbox"
                name="is_active"
                checked={formData.is_active}
                onChange={handleChange}
              />
              Active
            </label>
          </div>

          <div style={{ display: 'flex', gap: '1rem', marginTop: '1.5rem' }}>
            <button
              type="submit"
              className="btn btn-primary"
              disabled={loading}
            >
              {loading ? 'Saving...' : faq ? 'Update' : 'Create'}
            </button>
            <button
              type="button"
              className="btn"
              onClick={onClose}
              style={{ background: '#e0e0e0' }}
            >
              Cancel
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default FAQModal;
