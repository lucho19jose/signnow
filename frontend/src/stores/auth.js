import { defineStore } from 'pinia'
import { api } from 'src/boot/axios'
import { Notify } from 'quasar'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.roles?.includes('admin') || false,
    userName: (state) => state.user?.name || '',
    userEmail: (state) => state.user?.email || '',
    userInitials: (state) => {
      if (!state.user?.name) return ''
      const names = state.user.name.split(' ')
      if (names.length >= 2) {
        return `${names[0][0]}${names[1][0]}`.toUpperCase()
      }
      return state.user.name.substring(0, 2).toUpperCase()
    },
  },

  actions: {
    async login(credentials) {
      this.loading = true
      try {
        const { data } = await api.post('/auth/login', credentials)

        this.token = data.data.token
        this.user = data.data.user

        localStorage.setItem('token', data.data.token)

        Notify.create({
          type: 'positive',
          message: 'Login successful!',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Login error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async register(userData) {
      this.loading = true
      try {
        const { data } = await api.post('/auth/register', userData)

        this.token = data.data.token
        this.user = data.data.user

        localStorage.setItem('token', data.data.token)

        Notify.create({
          type: 'positive',
          message: 'Registration successful!',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Registration error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        await api.post('/auth/logout')
      } catch (error) {
        console.error('Logout error:', error)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('token')

        Notify.create({
          type: 'info',
          message: 'Logged out successfully',
          position: 'top',
        })
      }
    },

    async fetchUser() {
      if (!this.token) return

      try {
        const { data } = await api.get('/auth/me')
        this.user = data.data
      } catch (error) {
        console.error('Fetch user error:', error)
        this.logout()
      }
    },

    async updateProfile(profileData) {
      this.loading = true
      try {
        const { data } = await api.put('/auth/me', profileData)
        this.user = data.data

        Notify.create({
          type: 'positive',
          message: 'Profile updated successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Update profile error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async changePassword(passwordData) {
      this.loading = true
      try {
        await api.put('/auth/me/password', passwordData)

        Notify.create({
          type: 'positive',
          message: 'Password changed successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Change password error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async forgotPassword(email) {
      this.loading = true
      try {
        await api.post('/auth/forgot-password', { email })

        Notify.create({
          type: 'positive',
          message: 'Password reset link sent to your email',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Forgot password error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async resetPassword(resetData) {
      this.loading = true
      try {
        await api.post('/auth/reset-password', resetData)

        Notify.create({
          type: 'positive',
          message: 'Password reset successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Reset password error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    initializeAuth() {
      const token = localStorage.getItem('token')
      if (token) {
        this.token = token
        this.fetchUser()
      }
    },
  },
})
