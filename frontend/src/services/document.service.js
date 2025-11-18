import api from './api';

export default {
  // Get all documents
  getDocuments(params = {}) {
    return api.get('/documents', params);
  },

  // Get document by ID
  getDocument(id) {
    return api.get(`/documents/${id}`);
  },

  // Create document
  createDocument(data) {
    return api.post('/documents', data);
  },

  // Upload document
  uploadDocument(formData, onUploadProgress) {
    return api.upload('/documents/upload', formData, onUploadProgress);
  },

  // Update document
  updateDocument(id, data) {
    return api.put(`/documents/${id}`, data);
  },

  // Delete document
  deleteDocument(id) {
    return api.delete(`/documents/${id}`);
  },

  // Download document
  downloadDocument(id, filename) {
    return api.download(`/documents/${id}/download`, filename);
  },

  // Get document signers
  getDocumentSigners(documentId) {
    return api.get(`/documents/${documentId}/signers`);
  },

  // Add signer to document
  addSigner(documentId, signerData) {
    return api.post(`/documents/${documentId}/signers`, signerData);
  },

  // Remove signer from document
  removeSigner(documentId, signerId) {
    return api.delete(`/documents/${documentId}/signers/${signerId}`);
  },

  // Send document for signing
  sendForSigning(documentId) {
    return api.post(`/documents/${documentId}/send`);
  },

  // Get document fields
  getDocumentFields(documentId) {
    return api.get(`/documents/${documentId}/fields`);
  },

  // Add field to document
  addField(documentId, fieldData) {
    return api.post(`/documents/${documentId}/fields`, fieldData);
  },

  // Update field
  updateField(documentId, fieldId, fieldData) {
    return api.put(`/documents/${documentId}/fields/${fieldId}`, fieldData);
  },

  // Delete field
  deleteField(documentId, fieldId) {
    return api.delete(`/documents/${documentId}/fields/${fieldId}`);
  },

  // Get document events/history
  getDocumentEvents(documentId) {
    return api.get(`/documents/${documentId}/events`);
  }
};
