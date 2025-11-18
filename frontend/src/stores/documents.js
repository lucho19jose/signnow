import { defineStore } from 'pinia'
import { documentAPI, signerAPI } from 'src/services/api'

export const useDocumentStore = defineStore('documents', {
  state: () => ({
    documents: [],
    currentDocument: null,
    loading: false,
    error: null,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1
    },
    filters: {
      status: null,
      search: ''
    }
  }),

  getters: {
    documentsByStatus: (state) => (status) => {
      return state.documents.filter(doc => doc.status === status)
    },

    draftDocuments: (state) => {
      return state.documents.filter(doc => doc.status === 'draft')
    },

    pendingDocuments: (state) => {
      return state.documents.filter(doc => doc.status === 'pending')
    },

    completedDocuments: (state) => {
      return state.documents.filter(doc => doc.status === 'completed')
    }
  },

  actions: {
    async fetchDocuments(params = {}) {
      this.loading = true
      this.error = null

      try {
        const queryParams = {
          page: this.pagination.page,
          per_page: this.pagination.perPage,
          ...this.filters,
          ...params
        }

        const response = await documentAPI.list(queryParams)

        this.documents = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page
        }
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to fetch documents'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchDocument(id) {
      this.loading = true
      this.error = null

      try {
        const response = await documentAPI.get(id)
        this.currentDocument = response.data
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to fetch document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async createDocument(formData) {
      this.loading = true
      this.error = null

      try {
        const response = await documentAPI.create(formData)
        this.documents.unshift(response.data.document)
        return response.data.document
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to create document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updateDocument(id, data) {
      this.loading = true
      this.error = null

      try {
        const response = await documentAPI.update(id, data)
        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = response.data.document
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = response.data.document
        }
        return response.data.document
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to update document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async deleteDocument(id) {
      this.loading = true
      this.error = null

      try {
        await documentAPI.delete(id)
        this.documents = this.documents.filter(doc => doc.id !== id)
        if (this.currentDocument?.id === id) {
          this.currentDocument = null
        }
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to delete document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async sendDocument(id) {
      this.loading = true
      this.error = null

      try {
        const response = await documentAPI.send(id)
        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = response.data.document
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = response.data.document
        }
        return response.data.document
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to send document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async voidDocument(id, reason) {
      this.loading = true
      this.error = null

      try {
        const response = await documentAPI.void(id, reason)
        const index = this.documents.findIndex(doc => doc.id === id)
        if (index !== -1) {
          this.documents[index] = response.data.document
        }
        if (this.currentDocument?.id === id) {
          this.currentDocument = response.data.document
        }
        return response.data.document
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to void document'
        throw error
      } finally {
        this.loading = false
      }
    },

    async addSigner(documentId, signerData) {
      this.loading = true
      this.error = null

      try {
        const response = await signerAPI.create(documentId, signerData)
        // Refresh document to get updated signers
        await this.fetchDocument(documentId)
        return response.data.signer
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to add signer'
        throw error
      } finally {
        this.loading = false
      }
    },

    async removeSigner(documentId, signerId) {
      this.loading = true
      this.error = null

      try {
        await signerAPI.delete(documentId, signerId)
        // Refresh document to get updated signers
        await this.fetchDocument(documentId)
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to remove signer'
        throw error
      } finally {
        this.loading = false
      }
    },

    setFilter(key, value) {
      this.filters[key] = value
    },

    setPage(page) {
      this.pagination.page = page
    },

    clearError() {
      this.error = null
    }
  }
})
