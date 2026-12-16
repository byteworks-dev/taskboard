<script setup>
import { RouterLink, useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8">
    <RouterLink to="/" class="text-sm text-indigo-600 hover:underline">← Zurück zu den Projekten</RouterLink>
    <h1 class="mt-4 text-2xl font-semibold">Board für Projekt {{ route.params.id }}</h1>
    <p class="mt-2 text-slate-600">Hier kommt gleich das Kanban-Board hin.</p>
  </main>
</template>
