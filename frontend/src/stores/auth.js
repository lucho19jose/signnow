import { defineStore } from 'pinia'
import { authAPI, userAPI } from 'src/services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || null,
    loading: false,
    error: null
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.roles?.includes('admin') || false,
    userInitials: (state) => {
      if (!state.user) return ''
      const names = state.user.name.split(' ')
      return names.map(n => n[0]).join('').toUpperCase().slice(0, 2)
    }
  },

  actions: {
    async login(credentials) {
      this.loading = true
      this.error = null

      try {
        const response = await authAPI.login(credentials)
        const { access_token, user } = response.data

        this.token = access_token
        this.user = user
        localStorage.setItem('token', access_token)

        return true
      } catch (error) {
        this.error = error.response?.data?.message || 'Login failed'
        throw error
      } finally {
        this.loading = false
      }
    },

    async register(data) {
      this.loading = true
      this.error = null

      try {
        const response = await authAPI.register(data)
        const { access_token, user } = response.data

        this.token = access_token
        this.user = user
        localStorage.setItem('token', access_token)

        return true
      } catch (error) {
        this.error = error.response?.data?.message || 'Registration failed'
        throw error
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        if (this.token) {
          await authAPI.logout()
        }
      } catch (error) {
        console.error('Logout error:', error)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('token')
      }
    },

    async fetchUser() {
      if (!this.token) return

      try {
        const response = await authAPI.me()
        this.user = response.data
      } catch (error) {
        console.error('Fetch user error:', error)
        this.logout()
      }
    },

    async updateProfile(data) {
      this.loading = true

      try {
        const response = await userAPI.updateProfile(data)
        this.user = response.data.user
        return true
      } catch (error) {
        this.error = error.response?.data?.message || 'Update failed'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updatePassword(data) {
      this.loading = true

      try {
        await userAPI.updatePassword(data)
        return true
      } catch (error) {
        this.error = error.response?.data?.message || 'Password update failed'
        throw error
      } finally {
        this.loading = false
      }
    },

    clearError() {
      this.error = null
    }
  }
})
