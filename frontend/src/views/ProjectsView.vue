<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/api/client'
import AppHeader from '@/components/AppHeader.vue'

const projects = ref([])
const loading = ref(true)
const loadError = ref('')

const form = reactive({ name: '', description: '' })
const errors = ref({})
const saving = ref(false)

function taskLabel(count) {
  return count === 1 ? '1 Aufgabe' : `${count} Aufgaben`
}

async function loadProjects() {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get('/projects')
    projects.value = data
  } catch {
    loadError.value = 'Die Projekte konnten nicht geladen werden. Lade die Seite neu.'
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
    errors.value = error.response?.data?.errors ?? { name: ['Das Projekt konnte nicht angelegt werden.'] }
  } finally {
    saving.value = false
  }
}

onMounted(loadProjects)
</script>

<template>
  <AppHeader />

  <main class="mx-auto max-w-3xl px-5 py-10">
    <h1 class="font-display text-3xl font-semibold tracking-tight">Projekte</h1>

    <form class="mt-6 border-y border-line py-4" @submit.prevent="createProject">
      <div class="flex flex-col gap-3 sm:flex-row">
        <div class="flex-1">
          <label class="sr-only" for="project-name">Projektname</label>
          <input id="project-name" v-model="form.name" type="text" required maxlength="255"
            placeholder="Name des neuen Projekts" class="field" />
          <p v-if="errors.name" class="mt-1 text-sm text-danger">{{ errors.name[0] }}</p>
        </div>
        <button type="submit" :disabled="saving" class="btn btn-primary">
          {{ saving ? 'Speichere …' : 'Projekt anlegen' }}
        </button>
      </div>

      <label class="sr-only" for="project-description">Beschreibung</label>
      <input id="project-description" v-model="form.description" type="text" maxlength="2000"
        placeholder="Worum geht es? (optional)" class="field mt-3" />
    </form>

    <p v-if="loading" class="mt-8 text-muted">Lade Projekte …</p>
    <p v-else-if="loadError" class="mt-8 text-danger">{{ loadError }}</p>
    <p v-else-if="projects.length === 0" class="mt-8 text-muted">
      Noch keine Projekte. Gib oben einen Namen ein und leg los.
    </p>

    <ul v-else class="divide-y divide-line">
      <li v-for="project in projects" :key="project.id">
        <RouterLink :to="{ name: 'board', params: { id: project.id } }"
          class="group flex items-baseline justify-between gap-4 py-4">
          <span class="min-w-0">
            <span class="block font-display text-lg font-medium group-hover:text-accent">{{ project.name }}</span>
            <span v-if="project.description" class="mt-0.5 block truncate text-sm text-muted">
              {{ project.description }}
            </span>
          </span>
          <span class="shrink-0 text-sm text-muted">{{ taskLabel(project.tasks_count) }}</span>
        </RouterLink>
      </li>
    </ul>
  </main>
</template>
