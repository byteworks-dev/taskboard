<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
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
    <p class="mt-2 text-slate-600">Hier kommt gleich die Projektliste hin.</p>
  </main>
</template>
