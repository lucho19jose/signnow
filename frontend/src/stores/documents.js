import { defineStore } from 'pinia'
import { api } from 'src/boot/axios'
import { Notify } from 'quasar'

export const useDocumentsStore = defineStore('documents', {
  state: () => ({
    documents: [],
    currentDocument: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
    filters: {
      status: null,
      search: '',
    },
  }),

  getters: {
    draftDocuments: (state) => state.documents.filter(doc => doc.status === 'draft'),
    sentDocuments: (state) => state.documents.filter(doc => doc.status === 'sent'),
    inProgressDocuments: (state) => state.documents.filter(doc => doc.status === 'in_progress'),
    completedDocuments: (state) => state.documents.filter(doc => doc.status === 'completed'),

    getDocumentById: (state) => (id) => {
      return state.documents.find(doc => doc.id === id)
    },
  },

  actions: {
    async fetchDocuments(page = 1) {
      this.loading = true
      try {
        const params = {
          page,
          per_page: this.pagination.perPage,
          ...this.filters,
        }

        const { data } = await api.get('/documents', { params })

        this.documents = data.data.data
        this.pagination = {
          page: data.data.current_page,
          perPage: data.data.per_page,
          total: data.data.total,
          lastPage: data.data.last_page,
        }
      } catch (error) {
        console.error('Fetch documents error:', error)
      } finally {
        this.loading = false
      }
    },

    async fetchDocument(id) {
      this.loading = true
      try {
        const { data } = await api.get(`/documents/${id}`)
        this.currentDocument = data.data
        return data.data
      } catch (error) {
        console.error('Fetch document error:', error)
        return null
      } finally {
        this.loading = false
      }
    },

    async uploadDocument(file, documentData) {
      this.loading = true
      try {
        const formData = new FormData()
        formData.append('file', file)
        formData.append('title', documentData.title)
        if (documentData.description) {
          formData.append('description', documentData.description)
        }
        if (documentData.reference) {
          formData.append('reference', documentData.reference)
        }
        if (documentData.expires_at) {
          formData.append('expires_at', documentData.expires_at)
        }

        const { data } = await api.post('/documents', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })

        this.documents.unshift(data.data)

        Notify.create({
          type: 'positive',
          message: 'Document uploaded successfully',
          position: 'top',
        })

        return data.data
      } catch (error) {
        console.error('Upload document error:', error)
        return null
      } finally {
        this.loading = false
      }
    },

    async updateDocument(id, documentData) {
      this.loading = true
      try {
        const { data } = await api.put(`/documents/${id}`, documentData)

        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = data.data
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = data.data
        }

        Notify.create({
          type: 'positive',
          message: 'Document updated successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Update document error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async deleteDocument(id) {
      this.loading = true
      try {
        await api.delete(`/documents/${id}`)

        this.documents = this.documents.filter(doc => doc.id !== id)
        if (this.currentDocument?.id === id) {
          this.currentDocument = null
        }

        Notify.create({
          type: 'positive',
          message: 'Document deleted successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Delete document error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async sendDocument(id) {
      this.loading = true
      try {
        const { data } = await api.post(`/documents/${id}/send`)

        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = data.data
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = data.data
        }

        Notify.create({
          type: 'positive',
          message: 'Document sent successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Send document error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async cancelDocument(id, reason) {
      this.loading = true
      try {
        const { data } = await api.post(`/documents/${id}/cancel`, { reason })

        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = data.data
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = data.data
        }

        Notify.create({
          type: 'positive',
          message: 'Document cancelled successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Cancel document error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async downloadDocument(id) {
      try {
        const { data } = await api.post(`/documents/${id}/download`)

        // Open download URL in new tab
        window.open(data.data.download_url, '_blank')

        return true
      } catch (error) {
        console.error('Download document error:', error)
        return false
      }
    },

    async getDocumentPreview(id) {
      try {
        const { data } = await api.get(`/documents/${id}/preview`)
        return data.data.preview_url
      } catch (error) {
        console.error('Get preview error:', error)
        return null
      }
    },

    async getAuditTrail(id) {
      try {
        const { data } = await api.get(`/documents/${id}/audit-trail`)
        return data.data
      } catch (error) {
        console.error('Get audit trail error:', error)
        return null
      }
    },

    async sendReminders(id) {
      this.loading = true
      try {
        await api.post(`/documents/${id}/remind`)

        Notify.create({
          type: 'positive',
          message: 'Reminders sent successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Send reminders error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async duplicateDocument(id) {
      this.loading = true
      try {
        const { data } = await api.post(`/documents/${id}/duplicate`)

        this.documents.unshift(data.data)

        Notify.create({
          type: 'positive',
          message: 'Document duplicated successfully',
          position: 'top',
        })

        return data.data
      } catch (error) {
        console.error('Duplicate document error:', error)
        return null
      } finally {
        this.loading = false
      }
    },

    setFilters(filters) {
      this.filters = { ...this.filters, ...filters }
      this.fetchDocuments(1)
    },

    clearFilters() {
      this.filters = {
        status: null,
        search: '',
      }
      this.fetchDocuments(1)
    },
  },
})
