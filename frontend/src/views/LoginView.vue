<script setup>
import { reactive, ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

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
    errors.value = error.response?.data?.errors ?? { email: ['Etwas ist schiefgelaufen.'] }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center px-4">
    <h1 class="mb-6 text-2xl font-semibold">Anmelden</h1>

    <form class="space-y-4" @submit.prevent="submit">
      <div>
        <label class="mb-1 block text-sm font-medium" for="email">E-Mail</label>
        <input id="email" v-model="form.email" type="email" required
          class="w-full rounded-md border border-slate-300 px-3 py-2" />
        <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium" for="password">Passwort</label>
        <input id="password" v-model="form.password" type="password" required
          class="w-full rounded-md border border-slate-300 px-3 py-2" />
        <p v-if="errors.password" class="mt-1 text-sm text-red-600">{{ errors.password[0] }}</p>
      </div>

      <button type="submit" :disabled="loading"
        class="w-full rounded-md bg-indigo-600 py-2 font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
        {{ loading ? 'Bitte warten …' : 'Anmelden' }}
      </button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
      Noch kein Konto?
      <RouterLink to="/register" class="text-indigo-600 hover:underline">Registrieren</RouterLink>
    </p>
  </main>
</template>
