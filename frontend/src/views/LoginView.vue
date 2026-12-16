<script setup>
import { reactive, ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AuthLayout from '@/components/AuthLayout.vue'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const errors = ref({})
const loading = ref(false)

async function submit() {
  loading.value = true
  errors.value = {}
  try {
    await auth.login(form)
    router.push({ name: 'projects' })
  } catch (error) {
    errors.value = error.response?.data?.errors ?? { email: ['Anmeldung fehlgeschlagen. Bitte versuch es noch einmal.'] }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthLayout>
    <h1 class="font-display text-3xl font-semibold tracking-tight">Anmelden</h1>

    <form class="mt-8 space-y-4" @submit.prevent="submit">
      <div>
        <label class="mb-1 block text-sm font-medium" for="email">E-Mail</label>
        <input id="email" v-model="form.email" type="email" required autocomplete="email" class="field" />
        <p v-if="errors.email" class="mt-1 text-sm text-danger">{{ errors.email[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium" for="password">Passwort</label>
        <input id="password" v-model="form.password" type="password" required autocomplete="current-password"
          class="field" />
        <p v-if="errors.password" class="mt-1 text-sm text-danger">{{ errors.password[0] }}</p>
      </div>

      <button type="submit" :disabled="loading" class="btn btn-primary w-full">
        {{ loading ? 'Melde an …' : 'Anmelden' }}
      </button>
    </form>

    <p class="mt-6 text-sm text-muted">
      Noch kein Konto?
      <RouterLink to="/register" class="font-medium text-accent hover:underline">Konto erstellen</RouterLink>
    </p>
  </AuthLayout>
</template>
