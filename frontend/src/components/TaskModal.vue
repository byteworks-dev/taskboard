<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import api from '@/api/client'
import { initials } from '@/utils/format'

const props = defineProps({
  taskId: { type: Number, required: true },
  members: { type: Array, default: () => [] },
  currentUserId: { type: Number, required: true },
  isOwner: { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'changed'])

const task = ref(null)
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const errors = ref({})
const newComment = ref('')

const form = reactive({
  title: '',
  description: '',
  priority: 'medium',
  due_date: '',
  assignee_id: '',
})

async function load() {
  try {
    const { data } = await api.get(`/tasks/${props.taskId}`)
    task.value = data
    form.title = data.title
    form.description = data.description ?? ''
    form.priority = data.priority
    form.due_date = data.due_date ? data.due_date.slice(0, 10) : ''
    form.assignee_id = data.assignee_id ?? ''
  } catch {
    error.value = 'Die Aufgabe konnte nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  errors.value = {}
  error.value = ''
  try {
    await api.patch(`/tasks/${props.taskId}`, {
      title: form.title,
      description: form.description || null,
      priority: form.priority,
      due_date: form.due_date || null,
      assignee_id: form.assignee_id || null,
    })
    emit('changed')
    emit('close')
  } catch (e) {
    errors.value = e.response?.data?.errors ?? {}
    if (!Object.keys(errors.value).length) {
      error.value = 'Die Änderungen konnten nicht gespeichert werden.'
    }
  } finally {
    saving.value = false
  }
}

async function addComment() {
  const body = newComment.value.trim()
  if (!body) return
  try {
    const { data } = await api.post(`/tasks/${props.taskId}/comments`, { body })
    task.value.comments.push(data)
    newComment.value = ''
  } catch {
    error.value = 'Der Kommentar konnte nicht gespeichert werden.'
  }
}

async function deleteComment(comment) {
  try {
    await api.delete(`/comments/${comment.id}`)
    task.value.comments = task.value.comments.filter((c) => c.id !== comment.id)
  } catch {
    error.value = 'Der Kommentar konnte nicht gelöscht werden.'
  }
}

function formatDate(value) {
  return new Date(value).toLocaleString('de-DE', { dateStyle: 'short', timeStyle: 'short' })
}

function onKeydown(event) {
  if (event.key === 'Escape') emit('close')
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  load()
})
onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <div class="fixed inset-0 z-10 overflow-y-auto bg-ink/40 p-4" @click.self="emit('close')">
    <div role="dialog" aria-modal="true" aria-label="Aufgabe bearbeiten"
      class="modal-enter mx-auto mt-10 w-full max-w-xl rounded-xl bg-surface p-6 shadow-xl">
      <p v-if="loading" class="text-muted">Lade …</p>

      <template v-else-if="task">
        <p v-if="error" class="mb-3 rounded-md bg-danger/10 px-3 py-2 text-sm text-danger">{{ error }}</p>

        <form class="space-y-4" @submit.prevent="save">
          <div>
            <label class="sr-only" for="task-title">Titel</label>
            <input id="task-title" v-model="form.title" type="text" required maxlength="255"
              class="field font-display text-xl font-semibold" />
            <p v-if="errors.title" class="mt-1 text-sm text-danger">{{ errors.title[0] }}</p>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium text-muted" for="task-description">Beschreibung</label>
            <textarea id="task-description" v-model="form.description" rows="4" class="field"></textarea>
            <p v-if="errors.description" class="mt-1 text-sm text-danger">{{ errors.description[0] }}</p>
          </div>

          <div class="grid gap-3 sm:grid-cols-3">
            <div>
              <label class="mb-1 block text-sm font-medium text-muted" for="task-priority">Priorität</label>
              <select id="task-priority" v-model="form.priority" class="field">
                <option value="low">Niedrig</option>
                <option value="medium">Mittel</option>
                <option value="high">Hoch</option>
              </select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium text-muted" for="task-due">Fällig am</label>
              <input id="task-due" v-model="form.due_date" type="date" class="field" />
              <p v-if="errors.due_date" class="mt-1 text-sm text-danger">{{ errors.due_date[0] }}</p>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium text-muted" for="task-assignee">Zugewiesen an</label>
              <select id="task-assignee" v-model="form.assignee_id" class="field">
                <option value="">Niemand</option>
                <option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option>
              </select>
              <p v-if="errors.assignee_id" class="mt-1 text-sm text-danger">{{ errors.assignee_id[0] }}</p>
            </div>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-quiet" @click="emit('close')">Abbrechen</button>
            <button type="submit" :disabled="saving" class="btn btn-primary">
              {{ saving ? 'Speichere …' : 'Änderungen speichern' }}
            </button>
          </div>
        </form>

        <section class="mt-6 border-t border-line pt-5">
          <h3 class="mb-3 font-display text-base font-semibold">Kommentare ({{ task.comments.length }})</h3>

          <ul class="space-y-4">
            <li v-for="comment in task.comments" :key="comment.id" class="flex gap-3 text-sm">
              <span class="grid size-8 shrink-0 place-items-center rounded-full bg-accent/10 text-xs font-semibold text-accent">
                {{ initials(comment.user?.name) }}
              </span>
              <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2 text-xs text-muted">
                  <span><span class="font-semibold text-ink">{{ comment.user?.name }}</span> am {{ formatDate(comment.created_at) }}</span>
                  <button v-if="comment.user_id === currentUserId || isOwner" class="hover:text-danger"
                    @click="deleteComment(comment)">
                    Löschen
                  </button>
                </div>
                <p class="mt-0.5 whitespace-pre-wrap">{{ comment.body }}</p>
              </div>
            </li>
          </ul>

          <p v-if="!task.comments.length" class="text-sm text-muted">Noch keine Kommentare.</p>

          <form class="mt-4 flex gap-2" @submit.prevent="addComment">
            <label class="sr-only" for="new-comment">Kommentar</label>
            <input id="new-comment" v-model="newComment" type="text" maxlength="2000"
              placeholder="Kommentar schreiben" class="field" />
            <button type="submit" class="btn btn-primary shrink-0">Senden</button>
          </form>
        </section>
      </template>

      <p v-else class="text-danger">{{ error }}</p>
    </div>
  </div>
</template>
