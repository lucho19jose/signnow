import { defineStore } from 'pinia'
import { api } from 'src/boot/axios'

export const useDashboardStore = defineStore('dashboard', {
  state: () => ({
    stats: null,
    recentDocuments: [],
    activity: [],
    loading: false,
  }),

  getters: {
    totalDocuments: (state) => state.stats?.total_documents || 0,
    completedDocuments: (state) => state.stats?.completed_documents || 0,
    pendingDocuments: (state) => {
      const stats = state.stats
      if (!stats) return 0
      return (stats.sent_documents || 0) + (stats.in_progress_documents || 0)
    },
    completionRate: (state) => {
      const total = state.stats?.total_documents
      const completed = state.stats?.completed_documents
      if (!total || total === 0) return 0
      return Math.round((completed / total) * 100)
    },
  },

  actions: {
    async fetchStats(period = '30') {
      this.loading = true
      try {
        const { data } = await api.get('/dashboard/stats', {
          params: { period },
        })
        this.stats = data.data
      } catch (error) {
        console.error('Fetch stats error:', error)
      } finally {
        this.loading = false
      }
    },

    async fetchRecentDocuments(limit = 10) {
      this.loading = true
      try {
        const { data } = await api.get('/dashboard/recent-documents', {
          params: { limit },
        })
        this.recentDocuments = data.data
      } catch (error) {
        console.error('Fetch recent documents error:', error)
      } finally {
        this.loading = false
      }
    },

    async fetchActivity(limit = 20) {
      this.loading = true
      try {
        const { data } = await api.get('/dashboard/activity', {
          params: { limit },
        })
        this.activity = data.data
      } catch (error) {
        console.error('Fetch activity error:', error)
      } finally {
        this.loading = false
      }
    },

    async refreshDashboard() {
      await Promise.all([
        this.fetchStats(),
        this.fetchRecentDocuments(),
        this.fetchActivity(),
      ])
    },
  },
})
