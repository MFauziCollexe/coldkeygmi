<template>
  <AppLayout>
    <div class="cross-odoo-report min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <ClipboardList class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Cross Odoo - Stock Card</h1>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <div class="text-sm text-slate-500">
              Total: <span class="font-semibold text-slate-800">{{ isLoading ? 'Memuat...' : totalRows }}</span> data
            </div>
          <a
            :href="exportUrl"
            data-inertia-ignore
            :aria-disabled="!filtersApplied || isLoading"
            :class="['inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600', (!filtersApplied || isLoading) && 'pointer-events-none opacity-50']"
          >
            Export
          </a>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <section class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-sm md:grid-cols-12">
          <div class="relative min-w-0 md:col-span-4">
            <label for="customer_id" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
              Customer
            </label>
            <SearchableSelect
              id="customer_id"
              v-model="localCustomerId"
              variant="light"
              class="min-w-0 w-full"
              :options="customerOptions"
              option-value="customer_id"
              option-label="label"
              :option-search-fields="['customer_id']"
              placeholder="Ketik nama atau kode customer..."
              empty-label="Pilih customer"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 pl-9 pr-16 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              selected-option-class="bg-orange-50/60"
              :keep-rounded="true"
              :show-empty-option="false"
              :disabled="isLoading"
              @update:modelValue="onCustomerChange"
            >
              <template #prefix>
                <Building2 class="pointer-events-none absolute left-3 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              </template>
              <template #actions="{ open, openAll, toggleOpen, clearAndOpen }">
                <div class="absolute right-2 top-1/2 z-10 flex -translate-y-1/2 items-center gap-0.5">
                  <button
                    v-if="localCustomerId !== null && localCustomerId !== undefined && localCustomerId !== ''"
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    aria-label="Hapus pilihan customer"
                    :disabled="isLoading"
                    @click.stop="clearAndOpen"
                  >
                    <X class="h-3.5 w-3.5" aria-hidden="true" />
                  </button>
                  <button
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    :aria-expanded="open"
                    aria-label="Tampilkan daftar customer"
                    :disabled="isLoading"
                    @click.stop="open ? toggleOpen() : openAll()"
                  >
                    <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
                  </button>
                </div>
              </template>
              <template #option="{ option, selected }">
                <div class="flex min-w-0 items-center justify-between gap-3">
                  <div class="min-w-0">
                    <div class="truncate font-semibold text-slate-800">{{ option.label }}</div>
                    <div class="mt-0.5 text-[11px] font-mono text-slate-500">ID {{ option.customer_id }}</div>
                  </div>
                  <Check v-if="selected" class="h-3.5 w-3.5 shrink-0 text-orange-500" aria-hidden="true" />
                </div>
              </template>
            </SearchableSelect>
          </div>

          <div class="min-w-0 md:col-span-3">
            <div class="mb-1 flex items-center justify-between gap-2">
              <label for="product_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                Product <span class="text-[10px] font-normal normal-case text-slate-400">(Multi-Item)</span>
              </label>
              <button
                type="button"
                class="text-[10px] font-semibold text-orange-600 transition hover:underline disabled:opacity-50"
                :disabled="isLoading"
                @click="localProductIds = [0]"
              >
                All Item
              </button>
            </div>
            <SearchableMultiSelect
              id="product_id"
              v-model="localProductIds"
              variant="light"
              class="cross-odoo-product-select cross-odoo-product-select--compact min-w-0 w-full"
              :options="availableProducts"
              option-value="product_id"
              option-label="label"
              :placeholder="productSearchPlaceholder"
              container-class="min-h-[38px] w-full cursor-text rounded-lg border-slate-300 bg-slate-50/70 pl-8 pr-2 py-1 hover:bg-white"
              active-class="border-orange-500 bg-white ring-2 ring-orange-500/25"
              input-class="py-0.5 text-xs font-medium placeholder:text-slate-400"
              menu-class="z-40 mt-1.5 max-h-64 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 hover:bg-slate-50"
              selected-option-class="bg-orange-50/50"
              :show-clear-all="false"
              :show-placeholder-with-selection="true"
              :allow-input-shrink="true"
              :single-row-when-one-selected="true"
              :disabled="isLoading"
            >
              <template #prefix>
                <Package class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              </template>
              <template #selected="{ option, removeOption }">
                <span
                  :class="[
                    'inline-flex max-w-[70%] items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold',
                    Number(option.product_id) === 0
                      ? 'border-slate-300/80 bg-slate-200/80 text-slate-700'
                      : 'border-orange-200 bg-orange-50 font-mono text-slate-800',
                  ]"
                >
                  <span class="truncate">{{ Number(option.product_id) === 0 ? 'All Item' : (option.default_code || option.product_name) }}</span>
                  <button
                    v-if="Number(option.product_id) !== 0"
                    type="button"
                    class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded text-orange-600 transition hover:bg-orange-200/80"
                    :aria-label="`Hapus ${option.product_name}`"
                    @click.stop="removeOption(option)"
                  >
                    <X class="h-2.5 w-2.5" aria-hidden="true" />
                  </button>
                </span>
              </template>
              <template #option="{ option, selected, allItems: isAllItems }">
                <div class="flex min-w-0 items-center justify-between gap-3 px-0.5 py-0.5">
                  <div class="flex min-w-0 items-center gap-2.5">
                    <span
                      :class="[
                        'flex h-4 w-4 shrink-0 items-center justify-center rounded border transition',
                        selected ? 'border-orange-500 bg-orange-500 text-white' : 'border-slate-300 bg-white',
                      ]"
                    >
                      <Check v-if="selected" class="h-3 w-3" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                      <div class="whitespace-normal break-words text-xs font-semibold text-slate-800">
                        {{ isAllItems ? 'All Item (Semua Produk)' : option.product_name }}
                      </div>
                      <div v-if="!isAllItems && option.default_code" class="whitespace-normal break-words text-[11px] font-mono text-slate-500">
                        {{ option.default_code }}
                      </div>
                    </div>
                  </div>
                  <span v-if="isAllItems" class="shrink-0 text-[10px] font-mono text-slate-400">
                    {{ Math.max(0, availableProducts.length - 1) }} item
                  </span>
                </div>
              </template>
              <template #toggle="{ open, toggleOpen }">
                <button
                  type="button"
                  class="shrink-0 px-1 text-slate-400 transition hover:text-slate-700"
                  :aria-expanded="open"
                  aria-label="Tampilkan pilihan product"
                  :disabled="isLoading"
                  @click.stop="toggleOpen"
                >
                  <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
                </button>
              </template>
            </SearchableMultiSelect>
          </div>

          <div class="min-w-0 md:col-span-3">
            <div class="mb-1 flex items-center justify-between gap-2">
              <label for="period" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Periode</label>
              <div class="flex items-center gap-1 text-[10px]">
                <template v-for="(quickPeriod, index) in quickPeriods" :key="quickPeriod.value">
                  <span v-if="index" class="text-slate-300" aria-hidden="true">•</span>
                  <button
                    type="button"
                    :class="[
                      'font-medium transition hover:text-orange-600',
                      quickPeriod.value === periodInput ? 'font-semibold text-orange-600' : 'text-slate-500',
                    ]"
                    :disabled="isLoading"
                    @click="periodInput = quickPeriod.value"
                  >
                    {{ quickPeriod.label }}
                  </button>
                </template>
              </div>
            </div>
            <div class="flex h-[38px] items-center overflow-hidden rounded-lg border border-slate-300 bg-slate-50/70 transition focus-within:border-orange-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-orange-500/25">
              <button
                type="button"
                class="flex h-full shrink-0 items-center border-r border-slate-200 px-2.5 text-slate-500 transition hover:bg-slate-200/60 hover:text-slate-800 disabled:opacity-50"
                title="Bulan sebelumnya"
                aria-label="Bulan sebelumnya"
                :disabled="isLoading"
                @click="stepPeriod(-1)"
              >
                <ChevronLeft class="h-3.5 w-3.5" aria-hidden="true" />
              </button>
              <div class="relative flex h-full min-w-0 flex-1 items-center justify-center gap-1.5 px-2 text-xs font-medium text-slate-800 sm:text-[13px]">
                <CalendarDays class="h-3.5 w-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                <span>{{ periodLabel }}</span>
                <input
                  id="period"
                  v-model="periodInput"
                  type="month"
                  class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                  :disabled="isLoading"
                  aria-label="Pilih periode"
                />
              </div>
              <button
                type="button"
                class="flex h-full shrink-0 items-center border-l border-slate-200 px-2.5 text-slate-500 transition hover:bg-slate-200/60 hover:text-slate-800 disabled:opacity-50"
                title="Bulan berikutnya"
                aria-label="Bulan berikutnya"
                :disabled="isLoading"
                @click="stepPeriod(1)"
              >
                <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
              </button>
            </div>
          </div>

          <div class="flex md:col-span-2">
            <button
              type="button"
              class="inline-flex h-[38px] min-w-0 flex-1 items-center justify-center gap-1.5 rounded-lg bg-orange-500 px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="isLoading"
              :aria-busy="isLoading"
              @click="applyFilters"
            >
              <Filter v-if="!isLoading" class="h-3.5 w-3.5" aria-hidden="true" />
              <span>{{ isLoading ? 'Memuat...' : 'Apply' }}</span>
              <span
                v-if="isLoading"
                class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                aria-hidden="true"
              ></span>
            </button>
          </div>
        </section>

      <div class="table-scrollbar max-h-[540px] overflow-auto rounded-xl border border-slate-300 bg-white shadow-md">
        <table
          class="cross-odoo-report-table w-full border-collapse text-xs text-slate-900"
          style="table-layout: auto;"
        >
          <thead>
            <tr class="bg-sky-100 text-slate-900">
              <th class="sticky top-0 z-10 w-12 border border-slate-300 bg-sky-100 px-2 py-1.5 text-center font-semibold" aria-label="Rincian">
                <span aria-hidden="true">☷</span>
              </th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">TANGGAL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">OPERATION TYPE</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">TRANSAKSI</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">SOURCE DOCUMENTS</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NOPOL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">KD BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NM BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY IN</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY OUT</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">SALDO</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY IN KG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY OUT KG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">SALDO KG</th>
            </tr>
          </thead>
          <CrossOdooReportSkeleton v-if="isLoading" :columns="14" />
          <tbody v-else>
            <tr v-if="!allItems" class="bg-sky-50 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-center text-slate-300">•</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ formatDateShort(startDate) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">Saldo Awal</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ productName }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ productName }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(openingBalance) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(openingBalanceKg) }}</td>
            </tr>
            <tr v-if="!paginatedRows.length">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-6 text-center text-slate-400" colspan="14">
                {{ filtersApplied ? 'Tidak ada data untuk filter yang dipilih.' : 'Pilih filter lalu klik Apply filter untuk memuat data.' }}
              </td>
            </tr>
            <template v-for="(row, index) in paginatedRows" :key="index">
              <tr v-if="row.item_subtotal && allItems" class="bg-slate-200 text-slate-900">
                  <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-center font-bold text-amber-700">Σ</td>
                  <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 font-bold uppercase tracking-wide" colspan="7">SUBTOTAL - {{ row.nm_barang }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_in) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_out) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.saldo) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_in_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_out_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.saldo_kg) }}</td>
              </tr>
              <tr
                v-else
                :class="(row.item_start ? 'bg-sky-50' : (index % 2 === 0 ? 'bg-white' : 'bg-slate-50')) + ' text-slate-900' + (row.location_details?.length ? ' cursor-pointer hover:bg-blue-50' : '')"
                :aria-expanded="row.location_details?.length ? expandedRows[index] === true : undefined"
                @click="toggleRow(index, row)"
              >
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-center">
                  <button
                    v-if="row.location_details?.length"
                    type="button"
                    :aria-label="`${expandedRows[index] ? 'Tutup' : 'Buka'} rincian transaksi ${row.trans || ''}`"
                    :aria-expanded="expandedRows[index] === true"
                    :class="[
                      'inline-flex h-7 w-7 items-center justify-center rounded-md text-base font-bold transition',
                      expandedRows[index]
                        ? 'bg-orange-500 text-white hover:bg-orange-600'
                        : 'border border-slate-300 bg-slate-100 text-slate-600 hover:border-[#233d4c] hover:bg-[#233d4c] hover:text-white',
                    ]"
                    @click.stop="toggleRow(index, row)"
                  >
                    <svg
                      v-if="!expandedRows[index]"
                      xmlns="http://www.w3.org/2000/svg"
                      width="24"
                      height="24"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true"
                      class="lucide lucide-chevron-right h-3.5 w-3.5"
                    >
                      <path d="m9 18 6-6-6-6"></path>
                    </svg>
                    <svg
                      v-else
                      xmlns="http://www.w3.org/2000/svg"
                      width="24"
                      height="24"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true"
                      class="lucide lucide-chevron-down h-3.5 w-3.5"
                    >
                      <path d="m6 9 6 6 6-6"></path>
                    </svg>
                  </button>
                  <span v-else class="text-slate-300" aria-hidden="true">•</span>
                </td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-mono text-xs text-slate-600">{{ formatDateShort(row.transaction_date) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">
                  <span
                    v-if="row.operation_type"
                    :class="[
                      'inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[11px] font-semibold',
                      row.operation_type.toLowerCase().includes('receipt')
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                        : row.operation_type.toLowerCase().includes('saldo')
                          ? 'border-slate-200 bg-slate-100 text-slate-600'
                          : 'border-rose-200 bg-rose-50 text-rose-700',
                    ]"
                  >
                    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                    {{ row.operation_type }}
                  </span>
                  <span v-else>-</span>
                </td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-mono text-xs font-semibold text-slate-800">{{ row.trans || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-xs">{{ row.source_document || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-mono text-xs">{{ row.nopol || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-mono text-xs text-slate-600">{{ row.kd_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-semibold text-slate-800">{{ row.nm_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right"><span :class="Number(row.qty_in) > 0 ? 'font-bold text-emerald-700' : ''">{{ formatNumber(row.qty_in) }}</span></td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right"><span :class="Number(row.qty_out) > 0 ? 'font-bold text-rose-700' : ''">{{ formatNumber(row.qty_out) }}</span></td>
                <td class="whitespace-nowrap border border-slate-300 bg-slate-50/70 px-2 py-1 text-right font-bold text-slate-900">{{ formatNumber(row.saldo) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_in_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_out_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.saldo_kg) }}</td>
              </tr>
              <tr v-if="!row.item_subtotal && expandedRows[index] && row.location_details?.length" class="bg-slate-100">
                <td colspan="14" class="border border-slate-300 p-3">
                  <div class="overflow-hidden rounded-xl border border-slate-300 bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-3 py-2">
                      <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-md bg-orange-500 px-2 py-1 text-[11px] font-bold uppercase text-white">
                          ↳ Sub-tabel detail
                        </span>
                        <span class="text-xs font-semibold text-slate-700">
                          Rincian Lokasi &amp; Lot Number untuk Transaksi
                          <span class="underline decoration-dotted">{{ row.trans || '-' }}</span>
                        </span>
                      </div>
                      <span class="text-xs font-semibold text-slate-500">
                        {{ row.location_details.length }} Baris Rincian
                      </span>
                    </div>
                    <table class="my-2.5 ml-6 mr-4 w-[calc(100%-2.5rem)] min-w-[1100px] overflow-hidden rounded-lg border border-slate-300 border-l-4 border-l-[#FD802E] bg-white shadow-sm sm:ml-10">
                    <thead>
                      <tr class="bg-sky-500 text-slate-900">
                        <th class="border border-slate-300 px-2 py-1 text-left">LOCATION</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">LOT/SERIAL NUMBER</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">UOM</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">EXPIRED DATE</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">SOURCE PACKAGE</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">DESTINATION PACKAGE</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY IN</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY OUT</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY IN KG</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY OUT KG</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">TRANSAKSI SUMBER</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">TANGGAL MUTASI</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(detail, detailIndex) in row.location_details" :key="`${detail.location}-${detailIndex}`" class="bg-sky-100">
                        <td class="border border-slate-300 px-2 py-1">{{ detail.location || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.lot_serial_number || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.uom || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.expiration_date ? formatDateShort(detail.expiration_date) : '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.source_package || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.destination_package || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_in) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_out) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_in_kg) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_out_kg) }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.reference || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.source_date ? formatDateShort(detail.source_date) : '-' }}</td>
                      </tr>
                    </tbody>
                    </table>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
          <tfoot v-if="!isLoading">
            <tr class="bg-slate-200 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-center font-bold text-amber-700">Σ</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-left font-bold uppercase tracking-wide" colspan="7">TOTAL</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalIn) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalOut) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(finalSaldo) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalInKg) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalOutKg) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(finalSaldoKg) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CrossOdooReportSkeleton from '@/Components/CrossOdooReportSkeleton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SearchableMultiSelect from '@/Components/SearchableMultiSelect.vue';
import {
  Building2,
  CalendarDays,
  Check,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ClipboardList,
  Filter,
  Package,
  X,
} from 'lucide-vue-next';
import { useCrossOdooReportNavigation } from '@/Composables/useCrossOdooReportNavigation.js';

const props = defineProps({
  rows:              { type: Array,    default: () => [] },
  filtersApplied:    { type: Boolean,  default: false },
  customers:         { type: Array,    default: () => [] },
  products:          { type: Array,    default: () => [] },
  selectedCustomerId:{ type: [String, Number], default: null },
  selectedProductId: { type: [String, Number], default: null },
  selectedProductIds:{ type: Array, default: () => [] },
  startDate:         { type: String,   default: '' },
  endDate:           { type: String,   default: '' },
  period:            { type: String,   default: '' },
  allItems:          { type: Boolean,  default: false },
  customerName:      { type: String,   default: 'Customer' },
  productName:       { type: String,   default: 'Product' },
  openingBalance:    { type: Number,   default: 0 },
  openingBalanceKg:  { type: Number,   default: 0 },
  totalRows:         { type: Number,   default: 0 },
  totalIn:           { type: Number,   default: 0 },
  totalOut:          { type: Number,   default: 0 },
  finalSaldo:        { type: Number,   default: 0 },
  totalInKg:         { type: Number,   default: 0 },
  totalOutKg:        { type: Number,   default: 0 },
  finalSaldoKg:      { type: Number,   default: 0 },
});

const { isLoading, visit } = useCrossOdooReportNavigation();

const allRows       = computed(() => props.rows || []);
const paginatedRows = computed(() => allRows.value);
const expandedRows = ref({});

watch(() => props.rows, () => { expandedRows.value = {}; });

const todayDate    = new Date();
const defaultPeriod = `${todayDate.getFullYear()}-${String(todayDate.getMonth() + 1).padStart(2, '0')}`;

const startDate = computed(() => props.startDate || defaultPeriod + '-01');
const endDate   = computed(() => props.endDate || defaultPeriod + '-01');

const periodInput = ref(props.period || defaultPeriod);

watch(() => props.period, (value) => { if (value) periodInput.value = value; });

function dateFromPeriod(value) {
  const [year, month] = (value || defaultPeriod).split('-').map(Number);
  return new Date(year, month - 1, 1);
}

function shiftPeriod(value, monthDelta) {
  const date = dateFromPeriod(value);
  date.setMonth(date.getMonth() + monthDelta);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

const periodLabel = computed(() =>
  new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(dateFromPeriod(periodInput.value))
);

const quickPeriods = computed(() => {
  const periods = [shiftPeriod(periodInput.value, -1), periodInput.value];
  return periods.map((value) => ({
    value,
    label: new Intl.DateTimeFormat('id-ID', { month: 'short' }).format(dateFromPeriod(value)).replace('.', ''),
  }));
});

const customerOptions = computed(() =>
  (props.customers || []).map(c => ({ customer_id: c.customer_id, label: c.customer_name }))
);

const availableProducts = computed(() => {
  const cid = Number(localCustomerId.value ?? -1);
  const list = (props.products || [])
    .filter(p => Number(p.customer_id) === cid)
    .map(p => ({
      product_id: p.product_id,
      default_code: p.default_code,
      product_name: p.product_name,
      label: (p.default_code ? p.default_code + ' - ' : '') + p.product_name,
    }));
  return [{ product_id: 0, label: 'All Item', product_name: 'All Item' }, ...list];
});

const localCustomerId = ref(props.selectedCustomerId);
const localProductIds = ref(props.selectedProductIds.length
  ? props.selectedProductIds
  : [props.selectedProductId ?? 0]);

const productSearchPlaceholder = computed(() =>
  localProductIds.value.some((id) => Number(id) > 0) ? 'Cari lagi...' : 'Tambah item...'
);

const exportUrl = computed(() => {
  if (!props.filtersApplied) return '#';
  const params = new URLSearchParams();
  if (localCustomerId.value !== null && localCustomerId.value !== undefined && localCustomerId.value !== '') params.set('customer_id', localCustomerId.value);
  localProductIds.value.filter((id) => Number(id) > 0).forEach((id) => params.append('product_id[]', id));
  if (periodInput.value) params.set('period', periodInput.value);
  params.set('filters_applied', '1');
  return `/gmisl/cross-odoo/stock-card/export?${params.toString()}`;
});

function formatDateShort(v) {
  if (!v) return '-';
  const d = new Date(v);
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString('id-ID', { year:'numeric', month:'2-digit', day:'2-digit' });
}
function formatNumber(v) {
  if (v === null || v === undefined || v === '') return '-';
  return Number(v).toLocaleString('id-ID', { minimumFractionDigits:0, maximumFractionDigits:2 });
}
function toggleRow(index, row) {
  if (!row.location_details?.length) return;
  expandedRows.value[index] = !expandedRows.value[index];
}

function buildParams(overrides = {}) {
  return {
    customer_id: localCustomerId.value ?? undefined,
    product_id:  localProductIds.value.filter((id) => Number(id) > 0),
    period:      periodInput.value     || undefined,
    filters_applied: 1,
    ...overrides,
  };
}

function reload(params, only) {
  visit('/gmisl/cross-odoo/stock-card', params, {
    preserveState: true,
    preserveScroll: true,
    only,
  });
}

const ONLY_FILTER = ['rows','filtersApplied','selectedCustomerId','selectedProductId','selectedProductIds','period','startDate','endDate','allItems','customerName','productName','openingBalance','openingBalanceKg','totalRows','totalIn','totalInKg','totalOut','totalOutKg','finalSaldo','finalSaldoKg'];

function onCustomerChange(value) {
  localCustomerId.value = value || null;
  localProductIds.value = [0];
}

function onDateChange() {
  reload(buildParams(), ONLY_FILTER);
}

function stepPeriod(monthDelta) {
  periodInput.value = shiftPeriod(periodInput.value, monthDelta);
}

function applyFilters() {
  onDateChange();
}
</script>