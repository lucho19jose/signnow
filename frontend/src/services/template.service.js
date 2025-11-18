import api from './api';

export default {
  // Get all templates
  getTemplates(params = {}) {
    return api.get('/templates', params);
  },

  // Get template by ID
  getTemplate(id) {
    return api.get(`/templates/${id}`);
  },

  // Create template
  createTemplate(data) {
    return api.post('/templates', data);
  },

  // Update template
  updateTemplate(id, data) {
    return api.put(`/templates/${id}`, data);
  },

  // Delete template
  deleteTemplate(id) {
    return api.delete(`/templates/${id}`);
  },

  // Create document from template
  createDocumentFromTemplate(templateId, data) {
    return api.post(`/templates/${templateId}/create-document`, data);
  },

  // Get template fields
  getTemplateFields(templateId) {
    return api.get(`/templates/${templateId}/fields`);
  }
};
