<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/api/client'
import TaskModal from '@/components/TaskModal.vue'

const route = useRoute()
const auth = useAuthStore()
const projectId = route.params.id

const columns = [
  { status: 'todo', label: 'To do' },
  { status: 'in_progress', label: 'In Arbeit' },
  { status: 'done', label: 'Erledigt' },
]

const priorityStyles = {
  low: 'bg-slate-100 text-slate-600',
  medium: 'bg-amber-100 text-amber-700',
  high: 'bg-red-100 text-red-700',
}
const priorityLabels = { low: 'Niedrig', medium: 'Mittel', high: 'Hoch' }

const project = ref(null)
const tasks = ref([])
const loading = ref(true)
const error = ref('')
const newTitles = reactive({ todo: '', in_progress: '', done: '' })
const draggedId = ref(null)
const dragOverStatus = ref(null)
const selectedTaskId = ref(null)

const inviteEmail = ref('')
const inviteError = ref('')

const isOwner = computed(() => project.value?.owner_id === auth.user?.id)

const tasksByStatus = computed(() => {
  const groups = { todo: [], in_progress: [], done: [] }
  for (const task of tasks.value) {
    groups[task.status]?.push(task)
  }
  for (const status in groups) {
    groups[status].sort((a, b) => a.position - b.position)
  }
  return groups
})

async function loadTasks() {
  const { data } = await api.get(`/projects/${projectId}/tasks`)
  tasks.value = data
}

async function loadProject() {
  const { data } = await api.get(`/projects/${projectId}`)
  project.value = data
}

async function loadBoard() {
  loading.value = true
  error.value = ''
  try {
    await Promise.all([loadProject(), loadTasks()])
  } catch (e) {
    error.value =
      e.response?.status === 403
        ? 'Du hast keinen Zugriff auf dieses Projekt.'
        : 'Das Board konnte nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

async function addTask(status) {
  const title = newTitles[status].trim()
  if (!title) return
  try {
    const { data } = await api.post(`/projects/${projectId}/tasks`, { title, status })
    tasks.value.push(data)
    newTitles[status] = ''
  } catch {
    error.value = 'Die Aufgabe konnte nicht angelegt werden.'
  }
}

async function deleteTask(task) {
  try {
    await api.delete(`/tasks/${task.id}`)
    await loadTasks()
  } catch {
    error.value = 'Die Aufgabe konnte nicht gelöscht werden.'
  }
}

function onDragStart(event, task) {
  draggedId.value = task.id
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', String(task.id))
}

function onDragEnd() {
  draggedId.value = null
  dragOverStatus.value = null
}

async function drop(status, targetId = null) {
  const id = draggedId.value
  draggedId.value = null
  dragOverStatus.value = null
  if (!id) return

  const others = tasksByStatus.value[status].filter((t) => t.id !== id)
  let position = others.length
  if (targetId && targetId !== id) {
    const index = others.findIndex((t) => t.id === targetId)
    if (index !== -1) position = index
  }

  try {
    await api.patch(`/tasks/${id}`, { status, position })
  } catch {
    error.value = 'Die Aufgabe konnte nicht verschoben werden.'
  }
  await loadTasks()
}

async function invite() {
  inviteError.value = ''
  try {
    await api.post(`/projects/${projectId}/members`, { email: inviteEmail.value })
    inviteEmail.value = ''
    await loadProject()
  } catch (e) {
    inviteError.value =
      e.response?.data?.errors?.email?.[0] ?? 'Einladen fehlgeschlagen.'
  }
}

async function removeMember(member) {
  if (!confirm(`${member.name} aus dem Projekt entfernen?`)) return
  try {
    await api.delete(`/projects/${projectId}/members/${member.id}`)
    await Promise.all([loadProject(), loadTasks()])
  } catch {
    error.value = 'Das Mitglied konnte nicht entfernt werden.'
  }
}

function formatDue(value) {
  return new Date(value).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit' })
}

function isOverdue(task) {
  return task.due_date && task.status !== 'done' && new Date(task.due_date) < new Date(new Date().toDateString())
}

onMounted(loadBoard)
</script>

<template>
  <header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
      <RouterLink to="/" class="text-sm text-indigo-600 hover:underline">← Projekte</RouterLink>
      <span v-if="project" class="font-semibold">{{ project.name }}</span>
      <span class="w-16"></span>
    </div>
  </header>

  <main class="mx-auto max-w-6xl px-4 py-6">
    <p v-if="loading" class="text-slate-500">Lade Board …</p>

    <template v-else>
      <p v-if="error" class="mb-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

      <p v-if="project?.description" class="mb-4 text-slate-600">{{ project.description }}</p>

      <section v-if="project" class="mb-6 rounded-lg border border-slate-200 bg-white p-3">
        <h2 class="mb-2 text-sm font-semibold">Mitglieder</h2>
        <ul class="flex flex-wrap gap-2 text-sm">
          <li v-for="member in project.members" :key="member.id"
            class="flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1">
            {{ member.name }}
            <span v-if="member.id === project.owner_id" class="text-xs text-slate-500">(Owner)</span>
            <button v-else-if="isOwner" class="ml-1 text-slate-400 hover:text-red-600"
              title="Entfernen" @click="removeMember(member)">
              ✕
            </button>
          </li>
        </ul>

        <form v-if="isOwner" class="mt-3 flex gap-2" @submit.prevent="invite">
          <input v-model="inviteEmail" type="email" required placeholder="E-Mail des Nutzers einladen"
            class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm" />
          <button type="submit"
            class="rounded-md bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
            Einladen
          </button>
        </form>
        <p v-if="inviteError" class="mt-1 text-sm text-red-600">{{ inviteError }}</p>
      </section>

      <div v-if="project" class="grid gap-4 md:grid-cols-3">
        <section
          v-for="column in columns"
          :key="column.status"
          class="rounded-lg bg-slate-100 p-3 transition"
          :class="{ 'ring-2 ring-indigo-400': dragOverStatus === column.status }"
          @dragover.prevent="dragOverStatus = column.status"
          @dragleave.self="dragOverStatus = null"
          @drop.prevent="drop(column.status)"
        >
          <h2 class="mb-3 flex items-center justify-between text-sm font-semibold text-slate-700">
            {{ column.label }}
            <span class="rounded-full bg-white px-2 py-0.5 text-xs text-slate-500">
              {{ tasksByStatus[column.status].length }}
            </span>
          </h2>

          <ul class="min-h-12 space-y-2">
            <li
              v-for="task in tasksByStatus[column.status]"
              :key="task.id"
              draggable="true"
              class="cursor-grab rounded-md border border-slate-200 bg-white p-3 shadow-sm active:cursor-grabbing"
              :class="{ 'opacity-40': draggedId === task.id }"
              @dragstart="onDragStart($event, task)"
              @dragend="onDragEnd"
              @drop.prevent.stop="drop(column.status, task.id)"
            >
              <div class="flex items-start justify-between gap-2">
                <p class="cursor-pointer text-sm font-medium hover:text-indigo-600"
                  @click="selectedTaskId = task.id">
                  {{ task.title }}
                </p>
                <button class="text-slate-400 hover:text-red-600" title="Aufgabe löschen"
                  @click="deleteTask(task)">
                  ✕
                </button>
              </div>
              <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded px-1.5 py-0.5" :class="priorityStyles[task.priority]">
                  {{ priorityLabels[task.priority] }}
                </span>
                <span v-if="task.due_date" :class="isOverdue(task) ? 'font-medium text-red-600' : 'text-slate-500'">
                  📅 {{ formatDue(task.due_date) }}
                </span>
                <span v-if="task.assignee" class="text-slate-500">{{ task.assignee.name }}</span>
              </div>
            </li>
          </ul>

          <form class="mt-3" @submit.prevent="addTask(column.status)">
            <input
              v-model="newTitles[column.status]"
              type="text"
              placeholder="+ Aufgabe hinzufügen"
              maxlength="255"
              class="w-full rounded-md border border-transparent bg-white/60 px-3 py-2 text-sm placeholder-slate-400 focus:border-indigo-400 focus:bg-white focus:outline-none"
            />
          </form>
        </section>
      </div>
    </template>

    <TaskModal
      v-if="selectedTaskId && project"
      :task-id="selectedTaskId"
      :members="project.members"
      :current-user-id="auth.user.id"
      :is-owner="isOwner"
      @close="selectedTaskId = null"
      @changed="loadTasks"
    />
  </main>
</template>
