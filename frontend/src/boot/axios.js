import { boot } from 'quasar/wrappers';
import axios from 'axios';
import { Notify } from 'quasar';

// Create axios instance
const api = axios.create({
  baseURL: process.env.VUE_APP_API_URL || 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
});

export default boot(({ app, router }) => {
  // Request interceptor - Add JWT token to requests
  api.interceptors.request.use(
    (config) => {
      const token = localStorage.getItem('auth_token');

      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }

      return config;
    },
    (error) => {
      return Promise.reject(error);
    }
  );

  // Response interceptor - Handle errors and token expiration
  api.interceptors.response.use(
    (response) => {
      return response;
    },
    (error) => {
      if (error.response) {
        switch (error.response.status) {
          case 401:
            // Unauthorized - token expired or invalid
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user');

            Notify.create({
              type: 'negative',
              message: 'Session expired. Please login again.',
              position: 'top'
            });

            // Redirect to login page
            if (router.currentRoute.value.name !== 'login') {
              router.push({ name: 'login' });
            }
            break;

          case 403:
            // Forbidden
            Notify.create({
              type: 'negative',
              message: 'You do not have permission to perform this action.',
              position: 'top'
            });
            break;

          case 404:
            // Not Found
            Notify.create({
              type: 'negative',
              message: 'The requested resource was not found.',
              position: 'top'
            });
            break;

          case 422:
            // Validation Error
            const errors = error.response.data.errors;
            if (errors) {
              const errorMessages = Object.values(errors).flat();
              errorMessages.forEach(msg => {
                Notify.create({
                  type: 'negative',
                  message: msg,
                  position: 'top'
                });
              });
            }
            break;

          case 500:
            // Server Error
            Notify.create({
              type: 'negative',
              message: 'An unexpected error occurred. Please try again later.',
              position: 'top'
            });
            break;

          default:
            // Other errors
            Notify.create({
              type: 'negative',
              message: error.response.data.message || 'An error occurred',
              position: 'top'
            });
        }
      } else if (error.request) {
        // Network error
        Notify.create({
          type: 'negative',
          message: 'Network error. Please check your connection.',
          position: 'top'
        });
      }

      return Promise.reject(error);
    }
  );

  // Make axios available globally
  app.config.globalProperties.$axios = axios;
  app.config.globalProperties.$api = api;
});

export { api };
