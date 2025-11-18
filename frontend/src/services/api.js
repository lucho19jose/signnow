import { api } from 'boot/axios'

// Auth API
export const authAPI = {
  register: (data) => api.post('/register', data),
  login: (credentials) => api.post('/login', credentials),
  logout: () => api.post('/logout'),
  me: () => api.get('/me'),
  refresh: () => api.post('/refresh'),
  forgotPassword: (email) => api.post('/forgot-password', { email }),
  resetPassword: (data) => api.post('/reset-password', data),
  verifyEmail: (token) => api.get(`/verify-email/${token}`)
}

// User API
export const userAPI = {
  getProfile: () => api.get('/profile'),
  updateProfile: (data) => api.put('/profile', data),
  updatePassword: (data) => api.put('/profile/password', data),
  updateSignature: (data) => api.post('/profile/signature', data),
  updateAvatar: (formData) => api.post('/profile/avatar', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  getDashboardStats: () => api.get('/dashboard/stats'),
  getRecentDocuments: (limit = 10) => api.get('/dashboard/recent-documents', {
    params: { limit }
  })
}

// Document API
export const documentAPI = {
  list: (params) => api.get('/documents', { params }),
  create: (formData) => api.post('/documents', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  get: (id) => api.get(`/documents/${id}`),
  update: (id, data) => api.put(`/documents/${id}`, data),
  delete: (id) => api.delete(`/documents/${id}`),
  send: (id) => api.post(`/documents/${id}/send`),
  void: (id, reason) => api.post(`/documents/${id}/void`, { reason }),
  download: (id) => api.post(`/documents/${id}/download`, {}, {
    responseType: 'blob'
  }),
  getAuditTrail: (id) => api.get(`/documents/${id}/audit-trail`),
  getEvents: (id) => api.get(`/documents/${id}/events`)
}

// Signer API
export const signerAPI = {
  list: (documentId) => api.get(`/documents/${documentId}/signers`),
  create: (documentId, data) => api.post(`/documents/${documentId}/signers`, data),
  update: (documentId, signerId, data) =>
    api.put(`/documents/${documentId}/signers/${signerId}`, data),
  delete: (documentId, signerId) =>
    api.delete(`/documents/${documentId}/signers/${signerId}`),
  resend: (documentId, signerId) =>
    api.post(`/documents/${documentId}/signers/${signerId}/resend`)
}

// Signature API
export const signatureAPI = {
  getDocumentToSign: (token) => api.get(`/sign/${token}`),
  signDocument: (token, data) => api.post(`/sign/${token}`, data)
}

// Template API
export const templateAPI = {
  list: (params) => api.get('/templates', { params }),
  create: (formData) => api.post('/templates', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  get: (id) => api.get(`/templates/${id}`),
  update: (id, data) => api.put(`/templates/${id}`, data),
  delete: (id) => api.delete(`/templates/${id}`),
  createFromTemplate: (id, data) => api.post(`/templates/${id}/use`, data)
}

export default {
  auth: authAPI,
  user: userAPI,
  document: documentAPI,
  signer: signerAPI,
  signature: signatureAPI,
  template: templateAPI
}
