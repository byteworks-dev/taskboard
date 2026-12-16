<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/api/client'
import AppHeader from '@/components/AppHeader.vue'
import TaskModal from '@/components/TaskModal.vue'
import { formatDue, initials, isOverdue } from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()
const projectId = route.params.id

const columns = [
  { status: 'todo', label: 'To do', bar: 'border-t-todo' },
  { status: 'in_progress', label: 'In Arbeit', bar: 'border-t-progress' },
  { status: 'done', label: 'Erledigt', bar: 'border-t-done' },
]

const priorityEdge = { low: 'border-l-low', medium: 'border-l-medium', high: 'border-l-high' }
const priorityLabels = { low: 'Niedrig', medium: 'Mittel', high: 'Hoch' }

const project = ref(null)
const tasks = ref([])
const loading = ref(true)
const error = ref('')
const newTitles = reactive({ todo: '', in_progress: '', done: '' })
const draggedId = ref(null)
const dragOverStatus = ref(null)
const selectedTaskId = ref(null)

const showTeam = ref(false)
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
        : 'Das Board konnte nicht geladen werden. Lade die Seite neu.'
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
    inviteError.value = e.response?.data?.errors?.email?.[0] ?? 'Das Einladen hat nicht geklappt.'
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

onMounted(loadBoard)
</script>

<template>
  <AppHeader>
    <RouterLink to="/" class="text-sm text-muted hover:text-ink">Projekte</RouterLink>
    <span v-if="project" class="text-line" aria-hidden="true">/</span>
    <span v-if="project" class="truncate text-sm font-medium">{{ project.name }}</span>
  </AppHeader>

  <main class="mx-auto max-w-6xl px-5 py-8">
    <p v-if="loading" class="text-muted">Lade Board …</p>

    <template v-else>
      <p v-if="error" class="mb-4 rounded-md bg-danger/10 px-3 py-2 text-sm text-danger">{{ error }}</p>

      <div v-if="project" class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
          <h1 class="font-display text-3xl font-semibold tracking-tight">{{ project.name }}</h1>
          <p v-if="project.description" class="mt-1 max-w-prose text-muted">{{ project.description }}</p>
        </div>

        <div class="flex items-center gap-2">
          <ul class="flex -space-x-2">
            <li v-for="member in project.members" :key="member.id" :title="member.name"
              class="grid size-8 place-items-center rounded-full border-2 border-paper bg-accent/10 text-xs font-semibold text-accent">
              {{ initials(member.name) }}
            </li>
          </ul>
          <button class="btn btn-quiet" @click="showTeam = !showTeam">
            {{ showTeam ? 'Team schließen' : 'Team' }}
          </button>
        </div>
      </div>

      <section v-if="project && showTeam" class="mb-6 border-y border-line py-4">
        <ul class="divide-y divide-line text-sm">
          <li v-for="member in project.members" :key="member.id" class="flex items-center justify-between py-2">
            <span>
              {{ member.name }}
              <span class="text-muted">{{ member.email }}</span>
              <span v-if="member.id === project.owner_id" class="ml-1 text-muted">(Owner)</span>
            </span>
            <button v-if="isOwner && member.id !== project.owner_id" class="btn btn-quiet"
              @click="removeMember(member)">
              Entfernen
            </button>
          </li>
        </ul>

        <form v-if="isOwner" class="mt-3 flex gap-2" @submit.prevent="invite">
          <label class="sr-only" for="invite-email">E-Mail-Adresse</label>
          <input id="invite-email" v-model="inviteEmail" type="email" required
            placeholder="E-Mail-Adresse eines registrierten Nutzers" class="field" />
          <button type="submit" class="btn btn-primary shrink-0">Einladen</button>
        </form>
        <p v-if="inviteError" class="mt-1 text-sm text-danger">{{ inviteError }}</p>
      </section>

      <div v-if="project" class="grid gap-6 md:grid-cols-3">
        <section v-for="column in columns" :key="column.status"
          class="border-t-[3px] px-1 pb-3 pt-3 transition-colors" :class="[
            column.bar,
            dragOverStatus === column.status ? 'bg-accent/5' : '',
          ]"
          @dragover.prevent="dragOverStatus = column.status" @dragleave.self="dragOverStatus = null"
          @drop.prevent="drop(column.status)">
          <h2 class="mb-3 flex items-baseline justify-between font-display text-base font-semibold">
            {{ column.label }}
            <span class="text-sm font-normal text-muted">{{ tasksByStatus[column.status].length }}</span>
          </h2>

          <ul class="min-h-12 space-y-2">
            <li v-for="task in tasksByStatus[column.status]" :key="task.id" draggable="true"
              class="cursor-grab rounded-md border border-l-4 border-line bg-surface p-3 active:cursor-grabbing"
              :class="[priorityEdge[task.priority], draggedId === task.id ? 'opacity-40' : '']"
              @dragstart="onDragStart($event, task)" @dragend="onDragEnd"
              @drop.prevent.stop="drop(column.status, task.id)">
              <div class="flex items-start justify-between gap-2">
                <button class="text-left text-sm font-medium hover:text-accent" @click="selectedTaskId = task.id">
                  {{ task.title }}
                </button>
                <button class="text-muted hover:text-danger" aria-label="Aufgabe löschen" @click="deleteTask(task)">
                  ✕
                </button>
              </div>

              <div class="mt-2 flex items-center justify-between gap-2 text-xs text-muted">
                <span>
                  {{ priorityLabels[task.priority] }}
                  <span v-if="task.due_date" :class="isOverdue(task) ? 'font-semibold text-danger' : ''">
                    · fällig {{ formatDue(task.due_date) }}
                  </span>
                </span>
                <span v-if="task.assignee" :title="task.assignee.name"
                  class="grid size-6 place-items-center rounded-full bg-accent/10 font-semibold text-accent">
                  {{ initials(task.assignee.name) }}
                </span>
              </div>
            </li>
          </ul>

          <form class="mt-3" @submit.prevent="addTask(column.status)">
            <label class="sr-only" :for="`new-${column.status}`">Neue Aufgabe in {{ column.label }}</label>
            <input :id="`new-${column.status}`" v-model="newTitles[column.status]" type="text" maxlength="255"
              placeholder="Aufgabe hinzufügen"
              class="w-full rounded-md border border-transparent bg-transparent px-3 py-2 text-sm placeholder-muted hover:bg-black/[0.03] focus:border-accent focus:bg-surface" />
          </form>
        </section>
      </div>
    </template>

    <TaskModal v-if="selectedTaskId && project" :task-id="selectedTaskId" :members="project.members"
      :current-user-id="auth.user.id" :is-owner="isOwner" @close="selectedTaskId = null" @changed="loadTasks" />
  </main>
</template>
