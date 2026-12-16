<script setup>
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { initials } from '@/utils/format'
import BrandMark from '@/components/BrandMark.vue'

const auth = useAuthStore()
const router = useRouter()

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="border-b border-line bg-surface">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3">
      <div class="flex min-w-0 items-center gap-3">
        <RouterLink to="/" class="flex items-center gap-2 font-display text-lg font-semibold text-accent">
          <BrandMark class="size-5" />
          Taskboard
        </RouterLink>
        <slot />
      </div>

      <div class="flex shrink-0 items-center gap-3 text-sm">
        <span class="grid size-8 place-items-center rounded-full bg-accent/10 text-xs font-semibold text-accent"
          :title="auth.user?.name">
          {{ initials(auth.user?.name) }}
        </span>
        <button class="btn btn-quiet" @click="logout">Abmelden</button>
      </div>
    </div>
  </header>
</template>
