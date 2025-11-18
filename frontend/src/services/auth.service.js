import api from './api';

export default {
  // Login
  login(credentials) {
    return api.post('/auth/login', credentials);
  },

  // Register
  register(userData) {
    return api.post('/auth/register', userData);
  },

  // Logout
  logout() {
    return api.post('/auth/logout');
  },

  // Get current user
  getUser() {
    return api.get('/auth/user');
  },

  // Update profile
  updateProfile(data) {
    return api.put('/auth/profile', data);
  },

  // Change password
  changePassword(data) {
    return api.post('/auth/change-password', data);
  },

  // Forgot password
  forgotPassword(email) {
    return api.post('/auth/forgot-password', { email });
  },

  // Reset password
  resetPassword(data) {
    return api.post('/auth/reset-password', data);
  },

  // Verify email
  verifyEmail(token) {
    return api.post('/auth/verify-email', { token });
  },

  // Resend verification email
  resendVerification() {
    return api.post('/auth/resend-verification');
  }
};
