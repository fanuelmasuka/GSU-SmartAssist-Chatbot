import React, { useState, useEffect, useRef } from 'react';
import { chatAPI } from '../services/api';

// Simple UUID generator
const generateUUID = () => {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0;
    const v = c === 'x' ? r : ((r & 0x3) | 0x8);
    return v.toString(16);
  });
};

const ChatInterface = () => {
  const [messages, setMessages] = useState([
    {
      type: 'bot',
      content: 'Hello! I\'m GSU SmartAssist. How can I help you today?',
      timestamp: new Date(),
    },
  ]);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [sessionId] = useState(() => {
    return localStorage.getItem('chat_session_id') || generateUUID();
  });
  const [suggestions, setSuggestions] = useState([]);
  const messagesEndRef = useRef(null);

  useEffect(() => {
    localStorage.setItem('chat_session_id', sessionId);
  }, [sessionId]);

  useEffect(() => {
    scrollToBottom();
  }, [messages]);

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  };

  const handleSend = async (e) => {
    e.preventDefault();
    if (!input.trim() || loading) return;

    const userMessage = {
      type: 'user',
      content: input.trim(),
      timestamp: new Date(),
    };

    setMessages((prev) => [...prev, userMessage]);
    setInput('');
    setLoading(true);
    setSuggestions([]);

    try {
      const response = await chatAPI.sendMessage(input.trim(), sessionId);
      const botMessage = {
        type: 'bot',
        content: response.data.response,
        timestamp: new Date(),
      };
      setMessages((prev) => [...prev, botMessage]);
      if (response.data.suggestions && response.data.suggestions.length > 0) {
        setSuggestions(response.data.suggestions);
      }
    } catch (error) {
      const errorMessage = {
        type: 'bot',
        content: 'Sorry, I encountered an error. Please try again later.',
        timestamp: new Date(),
      };
      setMessages((prev) => [...prev, errorMessage]);
    } finally {
      setLoading(false);
    }
  };

  const handleSuggestionClick = (suggestion) => {
    setInput(suggestion);
  };

  const formatTime = (date) => {
    return new Date(date).toLocaleTimeString('en-US', {
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const formatMessage = (content) => {
    // Convert markdown-like formatting to HTML
    let formatted = content
      // Bold text (**text** or __text__)
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/__(.+?)__/g, '<strong>$1</strong>')
      // Italic text (*text* or _text_)
      .replace(/\*(.+?)\*/g, '<em>$1</em>')
      .replace(/_(.+?)_/g, '<em>$1</em>')
      // Code blocks
      .replace(/`(.+?)`/g, '<code>$1</code>')
      // Line breaks
      .replace(/\n/g, '<br />');

    // Format lists (basic support)
    const lines = formatted.split('<br />');
    let inList = false;
    let listType = null;
    const formattedLines = [];

    lines.forEach((line, index) => {
      const trimmedLine = line.trim();
      
      // Check for bullet points
      if (trimmedLine.match(/^[•\-\*]\s/)) {
        if (!inList || listType !== 'ul') {
          if (inList && listType === 'ol') {
            formattedLines.push('</ol>');
          }
          formattedLines.push('<ul>');
          inList = true;
          listType = 'ul';
        }
        formattedLines.push(`<li>${trimmedLine.substring(2)}</li>`);
      }
      // Check for numbered lists
      else if (trimmedLine.match(/^\d+\.\s/)) {
        if (!inList || listType !== 'ol') {
          if (inList && listType === 'ul') {
            formattedLines.push('</ul>');
          }
          formattedLines.push('<ol>');
          inList = true;
          listType = 'ol';
        }
        formattedLines.push(`<li>${trimmedLine.replace(/^\d+\.\s/, '')}</li>`);
      }
      else {
        if (inList) {
          formattedLines.push(listType === 'ul' ? '</ul>' : '</ol>');
          inList = false;
          listType = null;
        }
        formattedLines.push(line || '<br />');
      }
    });

    if (inList) {
      formattedLines.push(listType === 'ul' ? '</ul>' : '</ol>');
    }

    return formattedLines.join('');
  };

  return (
    <div className="chat-container">
      <div className="chat-header">
        <h1>GSU SmartAssist</h1>
        <p>Your intelligent assistant for university information</p>
      </div>

      <div className="chat-window">
        <div className="messages-container">
          {messages.map((message, index) => (
            <div key={index} className={`message ${message.type}`}>
              <div className="message-avatar">
                {message.type === 'user' ? 'U' : 'GSU'}
              </div>
              <div>
                <div 
                  className="message-content" 
                  dangerouslySetInnerHTML={{ __html: formatMessage(message.content) }}
                />
                <div className="message-time">{formatTime(message.timestamp)}</div>
              </div>
            </div>
          ))}
          {loading && (
            <div className="message bot">
              <div className="message-avatar">GSU</div>
              <div className="message-content">
                <div className="loading-indicator">
                  <div className="loading-dot"></div>
                  <div className="loading-dot"></div>
                  <div className="loading-dot"></div>
                </div>
              </div>
            </div>
          )}
          <div ref={messagesEndRef} />
        </div>

        {suggestions.length > 0 && (
          <div className="suggestions">
            <span>Suggestions:</span>
            {suggestions.map((suggestion, index) => (
              <button
                key={index}
                className="suggestion-chip"
                onClick={() => handleSuggestionClick(suggestion)}
                aria-label={`Suggestion: ${suggestion}`}
              >
                {suggestion}
              </button>
            ))}
          </div>
        )}

        <div className="chat-input-container">
          <form onSubmit={handleSend} className="chat-input-form">
            <input
              type="text"
              className="chat-input"
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder="Type your message here..."
              disabled={loading}
            />
            <button
              type="submit"
              className="send-button"
              disabled={loading || !input.trim()}
            >
              Send
            </button>
          </form>
        </div>
      </div>
    </div>
  );
};

export default ChatInterface;
