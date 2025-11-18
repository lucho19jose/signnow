import api from './api';

export default {
  // Get all signatures
  getSignatures(params = {}) {
    return api.get('/signatures', params);
  },

  // Get signature by ID
  getSignature(id) {
    return api.get(`/signatures/${id}`);
  },

  // Create signature
  createSignature(data) {
    return api.post('/signatures', data);
  },

  // Update signature
  updateSignature(id, data) {
    return api.put(`/signatures/${id}`, data);
  },

  // Delete signature
  deleteSignature(id) {
    return api.delete(`/signatures/${id}`);
  },

  // Sign document
  signDocument(documentId, signatureData) {
    return api.post(`/documents/${documentId}/sign`, signatureData);
  },

  // Verify signature
  verifySignature(signatureId) {
    return api.get(`/signatures/${signatureId}/verify`);
  }
};
