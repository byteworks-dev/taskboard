import { defineStore } from 'pinia'
import api from '@/api/client'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token'),
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
  },

  actions: {
    setSession({ user, token }) {
      this.user = user
      this.token = token
      localStorage.setItem('token', token)
    },

    clearSession() {
      this.user = null
      this.token = null
      localStorage.removeItem('token')
    },

    async register(payload) {
      const { data } = await api.post('/register', payload)
      this.setSession(data)
    },

    async login(payload) {
      const { data } = await api.post('/login', payload)
      this.setSession(data)
    },

    async fetchUser() {
      const { data } = await api.get('/me')
      this.user = data
    },

    async logout() {
      try {
        await api.post('/logout')
      } finally {
        this.clearSession()
      }
    },
  },
})
