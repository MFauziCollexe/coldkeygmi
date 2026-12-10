<template>
  <tbody aria-busy="true">
    <tr v-for="row in rowCount" :key="row" aria-hidden="true">
      <td v-for="column in columns" :key="column" class="border border-slate-200 px-2 py-1.5">
        <div
          class="h-3 animate-pulse rounded bg-slate-200"
          :class="column % 3 === 0 ? 'w-3/4' : column % 3 === 1 ? 'w-1/2' : 'w-2/3'"
        />
      </td>
    </tr>
  </tbody>
</template>

<script setup>
defineProps({
  columns: { type: Number, required: true },
  rowCount: { type: Number, default: 7 },
});
</script>
