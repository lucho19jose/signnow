import { api } from 'boot/axios';

// API Service - Centralized HTTP request handling

export default {
  // GET request
  get(endpoint, params = {}) {
    return api.get(endpoint, { params });
  },

  // POST request
  post(endpoint, data = {}, config = {}) {
    return api.post(endpoint, data, config);
  },

  // PUT request
  put(endpoint, data = {}) {
    return api.put(endpoint, data);
  },

  // PATCH request
  patch(endpoint, data = {}) {
    return api.patch(endpoint, data);
  },

  // DELETE request
  delete(endpoint, params = {}) {
    return api.delete(endpoint, { params });
  },

  // Upload file
  upload(endpoint, formData, onUploadProgress = null) {
    const config = {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    };

    if (onUploadProgress) {
      config.onUploadProgress = onUploadProgress;
    }

    return api.post(endpoint, formData, config);
  },

  // Download file
  download(endpoint, filename) {
    return api.get(endpoint, {
      responseType: 'blob'
    }).then(response => {
      const url = window.URL.createObjectURL(new Blob([response.data]));
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', filename);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      window.URL.revokeObjectURL(url);
    });
  }
};
