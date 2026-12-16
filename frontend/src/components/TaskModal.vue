<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '@/api/client'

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
      error.value = 'Speichern fehlgeschlagen.'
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

onMounted(load)
</script>

<template>
  <div
    class="fixed inset-0 z-10 flex items-start justify-center overflow-y-auto bg-black/40 p-4"
    @click.self="emit('close')"
  >
    <div class="mt-10 w-full max-w-lg rounded-lg bg-white p-6 shadow-xl">
      <p v-if="loading" class="text-slate-500">Lade …</p>

      <template v-else-if="task">
        <p v-if="error" class="mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

        <form class="space-y-4" @submit.prevent="save">
          <div>
            <input v-model="form.title" type="text" required maxlength="255"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-lg font-semibold" />
            <p v-if="errors.title" class="mt-1 text-sm text-red-600">{{ errors.title[0] }}</p>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium">Beschreibung</label>
            <textarea v-model="form.description" rows="4"
              class="w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
            <p v-if="errors.description" class="mt-1 text-sm text-red-600">{{ errors.description[0] }}</p>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="mb-1 block text-sm font-medium">Priorität</label>
              <select v-model="form.priority" class="w-full rounded-md border border-slate-300 px-2 py-2">
                <option value="low">Niedrig</option>
                <option value="medium">Mittel</option>
                <option value="high">Hoch</option>
              </select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">Fällig am</label>
              <input v-model="form.due_date" type="date"
                class="w-full rounded-md border border-slate-300 px-2 py-2" />
              <p v-if="errors.due_date" class="mt-1 text-sm text-red-600">{{ errors.due_date[0] }}</p>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">Zugewiesen an</label>
              <select v-model="form.assignee_id" class="w-full rounded-md border border-slate-300 px-2 py-2">
                <option value="">Niemand</option>
                <option v-for="member in members" :key="member.id" :value="member.id">
                  {{ member.name }}
                </option>
              </select>
              <p v-if="errors.assignee_id" class="mt-1 text-sm text-red-600">{{ errors.assignee_id[0] }}</p>
            </div>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" class="rounded-md px-4 py-2 text-slate-600 hover:bg-slate-100"
              @click="emit('close')">
              Abbrechen
            </button>
            <button type="submit" :disabled="saving"
              class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
              {{ saving ? 'Speichere …' : 'Speichern' }}
            </button>
          </div>
        </form>

        <hr class="my-5 border-slate-200" />

        <section>
          <h3 class="mb-3 font-medium">Kommentare ({{ task.comments.length }})</h3>

          <ul class="space-y-3">
            <li v-for="comment in task.comments" :key="comment.id" class="rounded-md bg-slate-50 p-3 text-sm">
              <div class="flex items-center justify-between text-xs text-slate-500">
                <span>{{ comment.user?.name }} · {{ formatDate(comment.created_at) }}</span>
                <button v-if="comment.user_id === currentUserId || isOwner"
                  class="hover:text-red-600" @click="deleteComment(comment)">
                  Löschen
                </button>
              </div>
              <p class="mt-1 whitespace-pre-wrap">{{ comment.body }}</p>
            </li>
          </ul>

          <p v-if="!task.comments.length" class="text-sm text-slate-500">Noch keine Kommentare.</p>

          <form class="mt-3 flex gap-2" @submit.prevent="addComment">
            <input v-model="newComment" type="text" placeholder="Kommentar schreiben …" maxlength="2000"
              class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm" />
            <button type="submit"
              class="rounded-md bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
              Senden
            </button>
          </form>
        </section>
      </template>

      <p v-else class="text-red-600">{{ error }}</p>
    </div>
  </div>
</template>
