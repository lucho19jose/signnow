import api from './api';

export default {
  // Get all users (admin)
  getUsers(params = {}) {
    return api.get('/users', params);
  },

  // Get user by ID
  getUser(id) {
    return api.get(`/users/${id}`);
  },

  // Update user
  updateUser(id, data) {
    return api.put(`/users/${id}`, data);
  },

  // Delete user
  deleteUser(id) {
    return api.delete(`/users/${id}`);
  },

  // Upload avatar
  uploadAvatar(formData) {
    return api.upload('/users/avatar', formData);
  },

  // Get user statistics
  getUserStats() {
    return api.get('/users/stats');
  },

  // Get user notifications
  getNotifications() {
    return api.get('/users/notifications');
  },

  // Mark notification as read
  markNotificationAsRead(notificationId) {
    return api.patch(`/users/notifications/${notificationId}/read`);
  },

  // Mark all notifications as read
  markAllNotificationsAsRead() {
    return api.post('/users/notifications/mark-all-read');
  }
};
