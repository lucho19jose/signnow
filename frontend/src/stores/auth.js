import { defineStore } from 'pinia';
import { AuthService } from 'src/services';
import { Notify } from 'quasar';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: JSON.parse(localStorage.getItem('user')) || null,
    token: localStorage.getItem('auth_token') || null,
    isAuthenticated: !!localStorage.getItem('auth_token'),
    loading: false
  }),

  getters: {
    getUser: (state) => state.user,
    getToken: (state) => state.token,
    isLoggedIn: (state) => state.isAuthenticated
  },

  actions: {
    async login(credentials) {
      this.loading = true;
      try {
        const response = await AuthService.login(credentials);
        const { token, user } = response.data;

        this.token = token;
        this.user = user;
        this.isAuthenticated = true;

        localStorage.setItem('auth_token', token);
        localStorage.setItem('user', JSON.stringify(user));

        Notify.create({
          type: 'positive',
          message: 'Login successful',
          position: 'top'
        });

        return response;
      } catch (error) {
        this.logout();
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async register(userData) {
      this.loading = true;
      try {
        const response = await AuthService.register(userData);
        const { token, user } = response.data;

        this.token = token;
        this.user = user;
        this.isAuthenticated = true;

        localStorage.setItem('auth_token', token);
        localStorage.setItem('user', JSON.stringify(user));

        Notify.create({
          type: 'positive',
          message: 'Registration successful',
          position: 'top'
        });

        return response;
      } catch (error) {
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async logout() {
      try {
        if (this.isAuthenticated) {
          await AuthService.logout();
        }
      } catch (error) {
        console.error('Logout error:', error);
      } finally {
        this.token = null;
        this.user = null;
        this.isAuthenticated = false;

        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');

        Notify.create({
          type: 'info',
          message: 'Logged out successfully',
          position: 'top'
        });
      }
    },

    async fetchUser() {
      if (!this.isAuthenticated) {
        return;
      }

      try {
        const response = await AuthService.getUser();
        this.user = response.data;
        localStorage.setItem('user', JSON.stringify(response.data));
      } catch (error) {
        console.error('Fetch user error:', error);
        this.logout();
      }
    },

    async updateProfile(data) {
      this.loading = true;
      try {
        const response = await AuthService.updateProfile(data);
        this.user = response.data;
        localStorage.setItem('user', JSON.stringify(response.data));

        Notify.create({
          type: 'positive',
          message: 'Profile updated successfully',
          position: 'top'
        });

        return response;
      } catch (error) {
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async changePassword(data) {
      this.loading = true;
      try {
        const response = await AuthService.changePassword(data);

        Notify.create({
          type: 'positive',
          message: 'Password changed successfully',
          position: 'top'
        });

        return response;
      } catch (error) {
        throw error;
      } finally {
        this.loading = false;
      }
    },

    setUser(user) {
      this.user = user;
      localStorage.setItem('user', JSON.stringify(user));
    }
  }
});
