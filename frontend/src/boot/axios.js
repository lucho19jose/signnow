import { boot } from 'quasar/wrappers'
import axios from 'axios'
import { Notify } from 'quasar'

// Create axios instance
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
})

export default boot(({ app, router, store }) => {
  // Request interceptor - Add JWT token to requests
  api.interceptors.request.use(
    (config) => {
      const token = localStorage.getItem('token')
      if (token) {
        config.headers.Authorization = `Bearer ${token}`
      }
      return config
    },
    (error) => {
      return Promise.reject(error)
    }
  )

  // Response interceptor - Handle errors globally
  api.interceptors.response.use(
    (response) => {
      return response
    },
    async (error) => {
      const { response } = error

      if (!response) {
        Notify.create({
          type: 'negative',
          message: 'Network error. Please check your connection.',
          position: 'top',
        })
        return Promise.reject(error)
      }

      const { status, data } = response

      // Handle 401 Unauthorized
      if (status === 401) {
        const authStore = store.auth

        // If token expired, try to refresh
        if (data?.error?.code === 'TOKEN_EXPIRED') {
          try {
            const refreshToken = localStorage.getItem('refresh_token')
            if (refreshToken) {
              const { data: refreshData } = await api.post('/auth/refresh')
              localStorage.setItem('token', refreshData.data.token)

              // Retry original request
              error.config.headers.Authorization = `Bearer ${refreshData.data.token}`
              return api(error.config)
            }
          } catch (refreshError) {
            // Refresh failed, logout user
            authStore.logout()
            router.push('/login')
            Notify.create({
              type: 'warning',
              message: 'Session expired. Please login again.',
              position: 'top',
            })
            return Promise.reject(refreshError)
          }
        }

        // Other 401 errors
        if (authStore) {
          authStore.logout()
        }
        router.push('/login')
        Notify.create({
          type: 'warning',
          message: data?.error?.message || 'Please login to continue',
          position: 'top',
        })
      }

      // Handle 403 Forbidden
      if (status === 403) {
        Notify.create({
          type: 'negative',
          message: data?.error?.message || 'You do not have permission to perform this action',
          position: 'top',
        })
      }

      // Handle 404 Not Found
      if (status === 404) {
        Notify.create({
          type: 'negative',
          message: data?.error?.message || 'Resource not found',
          position: 'top',
        })
      }

      // Handle 422 Validation Error
      if (status === 422) {
        const errorMessage = data?.error?.message || 'Validation error'
        Notify.create({
          type: 'negative',
          message: errorMessage,
          position: 'top',
        })
      }

      // Handle 500 Server Error
      if (status >= 500) {
        Notify.create({
          type: 'negative',
          message: 'Server error. Please try again later.',
          position: 'top',
        })
      }

      return Promise.reject(error)
    }
  )

  // Make axios available globally
  app.config.globalProperties.$axios = axios
  app.config.globalProperties.$api = api
})

export { api }
