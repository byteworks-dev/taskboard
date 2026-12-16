<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/api/client'

const auth = useAuthStore()
const router = useRouter()

const projects = ref([])
const loading = ref(true)
const loadError = ref('')

const form = reactive({ name: '', description: '' })
const errors = ref({})
const saving = ref(false)

async function loadProjects() {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get('/projects')
    projects.value = data
  } catch {
    loadError.value = 'Projekte konnten nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

async function createProject() {
  saving.value = true
  errors.value = {}
  try {
    const { data } = await api.post('/projects', form)
    projects.value.unshift({ ...data, tasks_count: 0 })
    form.name = ''
    form.description = ''
  } catch (error) {
    errors.value = error.response?.data?.errors ?? { name: ['Etwas ist schiefgelaufen.'] }
  } finally {
    saving.value = false
  }
}

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}

onMounted(loadProjects)
</script>

<template>
  <header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
      <span class="font-semibold">Taskboard</span>
      <div class="flex items-center gap-4 text-sm">
        <span>{{ auth.user?.name }}</span>
        <button class="text-indigo-600 hover:underline" @click="logout">Abmelden</button>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-5xl px-4 py-8">
    <h1 class="text-2xl font-semibold">Meine Projekte</h1>

    <form class="mt-6 space-y-3 rounded-lg border border-slate-200 bg-white p-4" @submit.prevent="createProject">
      <h2 class="font-medium">Neues Projekt</h2>

      <div>
        <input v-model="form.name" type="text" placeholder="Projektname" required
          class="w-full rounded-md border border-slate-300 px-3 py-2" />
        <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name[0] }}</p>
      </div>

      <div>
        <textarea v-model="form.description" rows="2" placeholder="Beschreibung (optional)"
          class="w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
        <p v-if="errors.description" class="mt-1 text-sm text-red-600">{{ errors.description[0] }}</p>
      </div>

      <button type="submit" :disabled="saving"
        class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
        {{ saving ? 'Speichere …' : 'Projekt anlegen' }}
      </button>
    </form>

    <p v-if="loading" class="mt-8 text-slate-500">Lade Projekte …</p>
    <p v-else-if="loadError" class="mt-8 text-red-600">{{ loadError }}</p>
    <p v-else-if="projects.length === 0" class="mt-8 text-slate-500">
      Du hast noch kein Projekt. Leg oben dein erstes an.
    </p>

    <ul v-else class="mt-8 grid gap-4 sm:grid-cols-2">
      <li v-for="project in projects" :key="project.id">
        <RouterLink :to="{ name: 'board', params: { id: project.id } }"
          class="block rounded-lg border border-slate-200 bg-white p-4 hover:border-indigo-400">
          <h3 class="font-medium">{{ project.name }}</h3>
          <p v-if="project.description" class="mt-1 line-clamp-2 text-sm text-slate-600">
            {{ project.description }}
          </p>
          <p class="mt-3 text-xs text-slate-500">{{ project.tasks_count }} Aufgaben</p>
        </RouterLink>
      </li>
    </ul>
  </main>
</template>
