<template>
  <div class="absolute inset-0 z-20 overflow-y-auto bg-slate-50/95 p-4 backdrop-blur-sm sm:p-8" role="status" aria-live="polite" aria-busy="true">
    <div class="mx-auto max-w-7xl space-y-5">
      <header class="flex items-center gap-4 border-b border-slate-200 pb-5">
        <div class="h-10 w-10 animate-pulse rounded-xl bg-indigo-200"></div>
        <div class="flex-1 space-y-2">
          <div class="h-5 w-56 animate-pulse rounded bg-slate-200"></div>
          <div class="h-3 w-80 max-w-full animate-pulse rounded bg-slate-100"></div>
        </div>
      </header>
      <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-5 flex flex-wrap gap-3">
          <div class="h-10 w-48 animate-pulse rounded bg-slate-100"></div>
          <div class="h-10 w-28 animate-pulse rounded bg-slate-100"></div>
          <div class="h-10 w-24 animate-pulse rounded bg-slate-100"></div>
        </div>
        <div v-for="row in 8" :key="row" class="flex gap-4 border-t border-slate-100 py-4">
          <div v-for="cell in 6" :key="cell" class="h-4 flex-1 animate-pulse rounded bg-slate-100"></div>
        </div>
      </section>
    </div>
    <span class="sr-only">Memuat modul GMIUM...</span>
  </div>
</template>
