import { defineStore } from 'pinia'
import { api } from 'src/boot/axios'
import { Notify } from 'quasar'

export const useSignaturesStore = defineStore('signatures', {
  state: () => ({
    signatures: [],
    currentSignature: null,
    loading: false,
  }),

  getters: {
    defaultSignature: (state) => state.signatures.find(sig => sig.is_default) || null,
    hasSignatures: (state) => state.signatures.length > 0,
  },

  actions: {
    async fetchSignatures() {
      this.loading = true
      try {
        const { data } = await api.get('/signatures')
        this.signatures = data.data
      } catch (error) {
        console.error('Fetch signatures error:', error)
      } finally {
        this.loading = false
      }
    },

    async createSignature(signatureData) {
      this.loading = true
      try {
        const formData = new FormData()
        formData.append('name', signatureData.name)
        formData.append('signature_type', signatureData.signature_type)

        if (signatureData.signature_type === 'image' && signatureData.signature_image) {
          formData.append('signature_image', signatureData.signature_image)
        } else if (signatureData.signature_data) {
          formData.append('signature_data', signatureData.signature_data)
        }

        if (signatureData.initials_data) {
          formData.append('initials_data', signatureData.initials_data)
        }
        if (signatureData.font_family) {
          formData.append('font_family', signatureData.font_family)
        }
        if (signatureData.is_default) {
          formData.append('is_default', '1')
        }

        const { data } = await api.post('/signatures', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })

        this.signatures.push(data.data)

        Notify.create({
          type: 'positive',
          message: 'Signature created successfully',
          position: 'top',
        })

        return data.data
      } catch (error) {
        console.error('Create signature error:', error)
        return null
      } finally {
        this.loading = false
      }
    },

    async updateSignature(id, signatureData) {
      this.loading = true
      try {
        const { data } = await api.put(`/signatures/${id}`, signatureData)

        const index = this.signatures.findIndex(sig => sig.id === id)
        if (index !== -1) {
          this.signatures[index] = data.data
        }

        Notify.create({
          type: 'positive',
          message: 'Signature updated successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Update signature error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async deleteSignature(id) {
      this.loading = true
      try {
        await api.delete(`/signatures/${id}`)

        this.signatures = this.signatures.filter(sig => sig.id !== id)

        Notify.create({
          type: 'positive',
          message: 'Signature deleted successfully',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Delete signature error:', error)
        return false
      } finally {
        this.loading = false
      }
    },

    async setDefaultSignature(id) {
      this.loading = true
      try {
        const { data } = await api.post(`/signatures/${id}/set-default`)

        // Update all signatures - set default to false
        this.signatures.forEach(sig => {
          sig.is_default = sig.id === id
        })

        const index = this.signatures.findIndex(sig => sig.id === id)
        if (index !== -1) {
          this.signatures[index] = data.data
        }

        Notify.create({
          type: 'positive',
          message: 'Default signature set',
          position: 'top',
        })

        return true
      } catch (error) {
        console.error('Set default signature error:', error)
        return false
      } finally {
        this.loading = false
      }
    },
  },
})
