<template>
  <div class="absolute inset-0 z-30 bg-slate-50/75 p-4 backdrop-blur-[1px]" role="status" aria-live="polite" aria-busy="true">
    <div class="mx-auto max-w-375 space-y-5">
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="card in 4" :key="card" class="rounded-xl border border-slate-200 bg-white p-4">
          <div class="h-4 w-2/5 animate-pulse rounded bg-slate-200"></div>
          <div class="mt-4 h-7 w-1/2 animate-pulse rounded bg-slate-200"></div>
          <div class="mt-3 h-3 w-3/4 animate-pulse rounded bg-slate-100"></div>
        </div>
      </div>
      <section class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="h-5 w-1/3 animate-pulse rounded bg-slate-200"></div>
        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div v-for="card in 3" :key="card" class="h-16 animate-pulse rounded bg-slate-100"></div>
        </div>
        <div class="mt-5 h-44 animate-pulse rounded bg-slate-100"></div>
      </section>
      <section class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="h-5 w-1/4 animate-pulse rounded bg-slate-200"></div>
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
          <div v-for="card in 3" :key="card" class="h-72 animate-pulse rounded bg-slate-100"></div>
        </div>
      </section>
    </div>
    <span class="sr-only">Memuat pembaruan cold storage...</span>
  </div>
</template>
