<script setup>
import BrandMark from '@/components/BrandMark.vue'

// Nur Deko: Mini-Board links neben dem Formular
const miniBoard = [
  { cards: [0, 1, 2], lead: false },
  { cards: [0, 1], lead: true },
  { cards: [0], lead: false },
]
</script>

<template>
  <div class="grid min-h-screen md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
    <aside class="hidden flex-col justify-between bg-accent p-12 text-white md:flex">
      <div class="flex items-center gap-2 font-display text-xl font-semibold">
        <BrandMark class="size-6" />
        Taskboard
      </div>

      <div>
        <h2 class="max-w-md font-display text-4xl font-semibold leading-tight tracking-tight">
          Wer macht was bis wann?
        </h2>
        <p class="mt-4 max-w-sm text-white/80">
          Aufgaben im Team verteilen und den Stand auf einen Blick sehen.
        </p>

        <div class="mt-10 grid max-w-md grid-cols-3 gap-3" aria-hidden="true">
          <div v-for="(column, index) in miniBoard" :key="index" class="space-y-2 border-t-2 border-white/40 pt-2">
            <div v-for="card in column.cards" :key="card" class="h-9 rounded"
              :class="column.lead && card === 0 ? 'bg-white' : 'bg-white/15'"></div>
          </div>
        </div>
      </div>

      <span></span>
    </aside>

    <main class="flex items-center justify-center px-6 py-12">
      <div class="w-full max-w-sm">
        <slot />
      </div>
    </main>
  </div>
</template>
