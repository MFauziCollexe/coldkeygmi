<template>
  <AppLayout>
    <GmiitLoadingOverlay v-if="isLoading" />
    <div class="inventory-page min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50 text-slate-800">
        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 lg:px-8">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <Package class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Stok Consumable IT</h1>
              <p class="mt-1 text-xs text-slate-500 sm:text-sm">Pencatatan stok Label &amp; Ribbon, order pengadaan, dan pemakaian operasional</p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100" @click="openOrderModal">
              <PackagePlus class="mr-1.5 inline-block h-4 w-4 align-middle text-orange-500" /> Tambah Order
            </button>
            <button type="button" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600" @click="openUsageModal">
              <MinusCircle class="mr-1.5 inline-block h-4 w-4 align-middle" /> Catat Pemakaian
            </button>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <div v-if="flashError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ flashError }}</div>
        <div v-else-if="flashSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ flashSuccess }}</div>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <article v-for="metric in metrics" :key="metric.label" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ metric.label }}</p>
                <p class="mt-4 text-3xl font-bold tabular-nums text-slate-900">{{ metric.value }} <span class="text-sm font-medium text-slate-500">roll</span></p>
                <p class="mt-1 text-sm text-slate-500">{{ metric.description }}</p>
              </div>
              <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl" :class="metric.iconClass">
                <component :is="metric.icon" class="h-5 w-5" aria-hidden="true" />
              </span>
            </div>
          </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
              <h2 class="font-bold text-slate-900">Ringkasan Stok Consumable</h2>
              <p class="mt-1 text-sm text-slate-500">Rekap otomatis dari saldo awal, order baru, dan log pemakaian.</p>
            </div>
            <div class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 lg:self-auto">
              <Info class="h-4 w-4 shrink-0 text-orange-500" aria-hidden="true" />
              <span>Stok total = saldo awal + order baru <span class="mx-1 text-slate-300">|</span> Sisa = total - terpakai</span>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[840px] border-collapse text-left">
              <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-4">Nama</th>
                  <th class="px-5 py-4 text-right">Stok Lama</th>
                  <th class="px-5 py-4 text-right">Stok Baru</th>
                  <th class="px-5 py-4 text-right">Total</th>
                  <th class="px-5 py-4 text-right">Terpakai</th>
                  <th class="px-5 py-4 text-right">Sisa</th>
                  <th class="px-5 py-4">Ketersediaan</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="item in stock" :key="item.id" class="transition hover:bg-orange-50/30">
                  <td class="px-5 py-4">
                    <span class="flex items-center gap-3">
                      <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="item.key === 'label' ? 'bg-emerald-50 text-emerald-600' : 'bg-blue-50 text-blue-600'">
                        <Tag v-if="item.key === 'label'" class="h-5 w-5" aria-hidden="true" />
                        <Circle v-else class="h-5 w-5" aria-hidden="true" />
                      </span>
                      <span>
                        <span class="block font-bold text-slate-900">{{ item.name }}</span>
                        <span class="text-sm text-slate-500">{{ item.key === 'label' ? 'Stiker Label Barcode' : 'Thermal Transfer Ribbon' }}</span>
                      </span>
                    </span>
                  </td>
                  <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ item.oldStock }}</td>
                  <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ item.newStock }}</td>
                  <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-900">{{ item.total }}</td>
                  <td class="px-5 py-4 text-right tabular-nums text-amber-600">{{ item.used }}</td>
                  <td class="px-5 py-4 text-right">
                    <span class="inline-flex min-w-12 justify-center rounded-lg border px-2.5 py-1 font-bold tabular-nums" :class="item.key === 'label' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-blue-200 bg-blue-50 text-blue-700'">{{ item.remaining }}</span>
                  </td>
                  <td class="min-w-[190px] px-5 py-4">
                    <div class="flex justify-between gap-3 text-sm">
                      <span class="font-medium text-slate-700">{{ item.availability }}% tersedia</span>
                      <span class="text-slate-400">{{ item.remaining }}/{{ item.total }}</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                      <div class="h-full rounded-full transition-all" :class="item.key === 'label' ? 'bg-emerald-500' : 'bg-blue-500'" :style="{ width: `${item.availability}%` }"></div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="grid gap-5 xl:grid-cols-[minmax(0,1.8fr)_minmax(340px,1fr)]">
          <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <h2 class="font-bold text-slate-900">Log Pemakaian / Barang Keluar</h2>
                <p class="mt-1 text-sm text-slate-500">Catatan pengambilan roll Label &amp; Ribbon untuk operasional IT.</p>
              </div>
              <div class="inline-flex w-fit gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1">
                <button v-for="filter in usageFilters" :key="filter.value" type="button" class="rounded-lg px-3 py-2 text-xs font-semibold transition" :class="usageFilter === filter.value ? 'bg-[#203c4a] text-white shadow-sm' : 'text-slate-600 hover:bg-white/70'" @click="usageFilter = filter.value">
                  {{ filter.label }}
                </button>
              </div>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full min-w-[700px] border-collapse text-left">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="px-5 py-3.5">Tanggal</th>
                    <th class="px-5 py-3.5">Jenis</th>
                    <th class="px-5 py-3.5 text-right">Jumlah</th>
                    <th class="px-5 py-3.5">Keterangan / Divisi</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="usage in visibleUsages" :key="usage.id" class="transition hover:bg-orange-50/30">
                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ formatDate(usage.date) }}</td>
                    <td class="px-5 py-4"><span class="rounded-full border px-3 py-1 text-xs font-bold" :class="usage.type === 'label' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-blue-200 bg-blue-50 text-blue-700'"><CircleDot class="mr-1.5 inline h-3 w-3 align-middle" aria-hidden="true" />{{ usage.itemName }}</span></td>
                    <td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums text-slate-800">{{ usage.quantity }} <span class="font-normal text-slate-500">roll</span></td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ usage.note || '—' }}</td>
                    <td class="px-5 py-4 text-right">
                      <button type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-wait disabled:opacity-40" :disabled="deletingUsageId === usage.id" :aria-label="`Hapus catatan pemakaian ${usage.itemName}`" title="Hapus catatan dan kembalikan stok" @click="deleteUsage(usage)">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                      </button>
                    </td>
                  </tr>
                  <tr v-if="filteredUsages.length === 0"><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada catatan pemakaian.</td></tr>
                </tbody>
              </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
              <span>Menampilkan {{ visibleUsages.length }} dari {{ filteredUsages.length }} hasil · {{ usages.length }} catatan tersimpan.</span>
              <div v-if="usagePageCount > 1" class="flex items-center gap-2">
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="usagePage === 1" @click="usagePage--">Sebelumnya</button>
                <span>Halaman {{ usagePage }} / {{ usagePageCount }}</span>
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="usagePage === usagePageCount" @click="usagePage++">Berikutnya</button>
              </div>
            </div>
          </article>

          <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
              <div>
                <h2 class="font-bold text-slate-900">Riwayat Order</h2>
                <p class="mt-1 text-sm text-slate-500">Batch saldo awal dan pengadaan stok</p>
              </div>
              <button type="button" class="rounded-lg p-2 text-orange-500 transition hover:bg-orange-50" aria-label="Tambah order" @click="openOrderModal"><Plus class="h-5 w-5" /></button>
            </div>
            <div class="max-h-[440px] space-y-3 overflow-y-auto p-4">
              <article v-for="order in visibleOrders" :key="order.id" class="rounded-xl border p-4" :class="order.type === 'opening' ? 'border-slate-200 bg-white' : 'border-orange-100 bg-orange-50/30'">
                <div class="flex flex-wrap items-start justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-slate-900">{{ order.name }}</h3>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :class="order.type === 'opening' ? 'bg-slate-100 text-slate-600' : 'bg-orange-50 text-orange-600'">{{ order.type === 'opening' ? 'Saldo Awal' : 'Stok Baru' }}</span>
                  </div>
                  <time class="text-sm text-slate-500">{{ formatDate(order.date) }}</time>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/70 pt-3 text-sm">
                  <span class="flex justify-between rounded-lg border border-slate-100 bg-white px-3 py-2 text-slate-600"><span>Label</span><strong class="text-emerald-600">+{{ order.labelQty }}</strong></span>
                  <span class="flex justify-between rounded-lg border border-slate-100 bg-white px-3 py-2 text-slate-600"><span>Ribbon</span><strong class="text-blue-600">+{{ order.ribbonQty }}</strong></span>
                </div>
                <p v-if="order.note" class="mt-2 text-xs text-slate-500">{{ order.note }}</p>
              </article>
              <div v-if="orders.length === 0" class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">
                Belum ada order. Catat saldo awal atau order baru untuk memulai.
              </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50 px-5 py-3 text-xs text-slate-500">
              <span>Saldo stok dihitung otomatis dari semua order dan pemakaian.</span>
              <div v-if="orderPageCount > 1" class="flex items-center gap-2">
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="orderPage === 1" @click="orderPage--">Sebelumnya</button>
                <span>Halaman {{ orderPage }} / {{ orderPageCount }}</span>
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="orderPage === orderPageCount" @click="orderPage++">Berikutnya</button>
              </div>
            </div>
          </article>
        </section>
      </main>

      <div v-if="orderModalOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="closeOrderModal">
        <section role="dialog" aria-modal="true" aria-labelledby="order-modal-title" class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center justify-between rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-white"><PackagePlus class="h-5 w-5" /></span>
              <div><h2 id="order-modal-title" class="font-bold">Tambah Order / Saldo Stok</h2><p class="mt-0.5 text-xs text-slate-300">Jumlah stok akan ditambahkan ke saldo tersedia.</p></div>
            </div>
            <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="closeOrderModal"><X class="h-5 w-5" /></button>
          </header>
          <form class="asset-modal-form space-y-4 p-6" @submit.prevent="submitOrder">
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block text-sm font-semibold text-slate-700">Nama Batch Order
                <input v-model="orderForm.name" type="text" maxlength="120" placeholder="Contoh: Order I" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none transition focus:border-orange-400" />
                <span v-if="orderForm.errors.name" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.name }}</span>
              </label>
              <label class="block text-sm font-semibold text-slate-700">Tanggal Order
                <input v-model="orderForm.order_date" type="date" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" />
                <span v-if="orderForm.errors.order_date" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.order_date }}</span>
              </label>
              <label class="block text-sm font-semibold text-slate-700">Jenis Penambahan
                <select v-model="orderForm.order_type" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option value="opening">Saldo Awal (Stok Lama)</option>
                  <option value="purchase">Order Baru</option>
                </select>
                <span v-if="orderForm.errors.order_type" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.order_type }}</span>
              </label>
              <div class="hidden sm:block"></div>
              <label class="block text-sm font-semibold text-slate-700">Tambah Label (Roll)
                <input v-model="orderForm.label_qty" type="number" min="0" max="1000000" inputmode="numeric" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" />
                <span v-if="orderForm.errors.label_qty" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.label_qty }}</span>
              </label>
              <label class="block text-sm font-semibold text-slate-700">Tambah Ribbon (Roll)
                <input v-model="orderForm.ribbon_qty" type="number" min="0" max="1000000" inputmode="numeric" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" />
                <span v-if="orderForm.errors.ribbon_qty" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.ribbon_qty }}</span>
              </label>
            </div>
            <label class="block text-sm font-semibold text-slate-700">Catatan Pengadaan (Opsional)
              <textarea v-model="orderForm.note" rows="2" maxlength="2000" placeholder="Contoh: Vendor barcode / nomor PO" class="mt-1.5 w-full resize-y rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none placeholder:text-slate-400 focus:border-orange-400"></textarea>
              <span v-if="orderForm.errors.note" class="mt-1 block text-xs text-rose-600">{{ orderForm.errors.note }}</span>
            </label>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="closeOrderModal">Batal</button>
              <button type="submit" class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60" :disabled="orderForm.processing">{{ orderForm.processing ? 'Menyimpan...' : 'Simpan Order' }}</button>
            </div>
          </form>
        </section>
      </div>

      <div v-if="usageModalOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="closeUsageModal">
        <section role="dialog" aria-modal="true" aria-labelledby="usage-modal-title" class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center justify-between rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-white"><MinusCircle class="h-5 w-5" /></span>
              <div><h2 id="usage-modal-title" class="font-bold">Catat Pemakaian Stok</h2><p class="mt-0.5 text-xs text-slate-300">Stok tidak dapat dikeluarkan melebihi saldo tersedia.</p></div>
            </div>
            <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="closeUsageModal"><X class="h-5 w-5" /></button>
          </header>
          <form class="asset-modal-form space-y-4 p-6" @submit.prevent="submitUsage">
            <label class="block text-sm font-semibold text-slate-700">Tanggal Pemakaian
              <input v-model="usageForm.used_at" type="date" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" />
              <span v-if="usageForm.errors.used_at" class="mt-1 block text-xs text-rose-600">{{ usageForm.errors.used_at }}</span>
            </label>
            <fieldset>
              <legend class="mb-2 text-sm font-semibold text-slate-700">Jenis Consumable</legend>
              <div class="grid grid-cols-2 gap-3">
                <button v-for="item in stock" :key="item.id" type="button" class="flex items-center justify-between rounded-xl border px-4 py-3 text-left transition" :class="usageForm.item_id === item.id ? 'border-orange-500 bg-orange-50/50 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'" @click="usageForm.item_id = item.id">
                  <span class="font-bold text-slate-700">{{ item.name }}</span>
                  <span class="text-sm font-semibold" :class="item.key === 'label' ? 'text-emerald-600' : 'text-blue-600'">Sisa: {{ item.remaining }}</span>
                </button>
              </div>
              <span v-if="usageForm.errors.item_id" class="mt-1 block text-xs text-rose-600">{{ usageForm.errors.item_id }}</span>
            </fieldset>
            <label class="block text-sm font-semibold text-slate-700">Jumlah (Roll)
              <span class="float-right font-normal text-slate-500">Maksimal tersedia: {{ selectedStock?.remaining ?? 0 }} roll</span>
              <input v-model="usageForm.quantity" type="number" min="1" :max="selectedStock?.remaining ?? 0" inputmode="numeric" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" />
              <span v-if="usageForm.errors.quantity" class="mt-1 block text-xs text-rose-600">{{ usageForm.errors.quantity }}</span>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Keterangan / Divisi (Opsional)
              <input v-model="usageForm.note" type="text" maxlength="500" placeholder="Contoh: Cetak Barcode Laptop Baru / Gudang" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none placeholder:text-slate-400 focus:border-orange-400" />
              <span v-if="usageForm.errors.note" class="mt-1 block text-xs text-rose-600">{{ usageForm.errors.note }}</span>
            </label>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="closeUsageModal">Batal</button>
              <button type="submit" class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60" :disabled="usageForm.processing">{{ usageForm.processing ? 'Menyimpan...' : 'Simpan Pemakaian' }}</button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import GmiitLoadingOverlay from '@/Components/GmiitLoadingOverlay.vue';
import { useGmiitLoading } from '@/Composables/useGmiitLoading.js';
import { Circle, CircleDot, Info, MinusCircle, Package, PackagePlus, Plus, Tag, Trash2, TrendingDown, X } from 'lucide-vue-next';
import { swalConfirm } from '@/Utils/swalConfirm';

const props = defineProps({
  stock: { type: Array, default: () => [] },
  orders: { type: Array, default: () => [] },
  usages: { type: Array, default: () => [] },
});

const isLoading = useGmiitLoading();
const stock = computed(() => props.stock);
const orders = computed(() => props.orders);
const usages = computed(() => props.usages);
const page = usePage();
const flashError = computed(() => page.props.flash?.error || '');
const flashSuccess = computed(() => page.props.flash?.success || '');
const orderModalOpen = ref(false);
const usageModalOpen = ref(false);
const usageFilter = ref('all');
const usagePage = ref(1);
const orderPage = ref(1);
const deletingUsageId = ref(null);
const USAGE_PAGE_SIZE = 50;
const ORDER_PAGE_SIZE = 20;
const today = todayInputValue();
const orderForm = useForm({
  name: '',
  order_type: 'purchase',
  order_date: today,
  label_qty: 0,
  ribbon_qty: 0,
  note: '',
});
const usageForm = useForm({
  item_id: stock.value[0]?.id ?? '',
  used_at: today,
  quantity: 1,
  note: '',
});

const usageFilters = [
  { value: 'all', label: 'Semua' },
  { value: 'label', label: 'Label' },
  { value: 'ribbon', label: 'Ribbon' },
];

const filteredUsages = computed(() => usageFilter.value === 'all'
  ? usages.value
  : usages.value.filter((usage) => usage.type === usageFilter.value));
const usagePageCount = computed(() => Math.max(1, Math.ceil(filteredUsages.value.length / USAGE_PAGE_SIZE)));
const visibleUsages = computed(() => filteredUsages.value.slice(
  (usagePage.value - 1) * USAGE_PAGE_SIZE,
  usagePage.value * USAGE_PAGE_SIZE,
));
const orderPageCount = computed(() => Math.max(1, Math.ceil(orders.value.length / ORDER_PAGE_SIZE)));
const visibleOrders = computed(() => orders.value.slice(
  (orderPage.value - 1) * ORDER_PAGE_SIZE,
  orderPage.value * ORDER_PAGE_SIZE,
));

watch(usageFilter, () => {
  usagePage.value = 1;
});
watch(usagePageCount, (pageCount) => {
  if (usagePage.value > pageCount) usagePage.value = pageCount;
});
watch(orderPageCount, (pageCount) => {
  if (orderPage.value > pageCount) orderPage.value = pageCount;
});

const selectedStock = computed(() => stock.value.find((item) => item.id === Number(usageForm.item_id)) || null);
const totalUsage = computed(() => stock.value.reduce((sum, item) => sum + item.used, 0));
const labelStock = computed(() => stock.value.find((item) => item.key === 'label'));
const ribbonStock = computed(() => stock.value.find((item) => item.key === 'ribbon'));
const metrics = computed(() => [
  {
    label: 'Sisa Stok Label',
    value: labelStock.value?.remaining ?? 0,
    description: `Total awal + baru: ${labelStock.value?.total ?? 0}`,
    icon: Tag,
    iconClass: 'bg-emerald-50 text-emerald-600',
  },
  {
    label: 'Sisa Stok Ribbon',
    value: ribbonStock.value?.remaining ?? 0,
    description: `Total awal + baru: ${ribbonStock.value?.total ?? 0}`,
    icon: Circle,
    iconClass: 'bg-blue-50 text-blue-600',
  },
  {
    label: 'Total Pemakaian',
    value: totalUsage.value,
    description: `Label ${labelStock.value?.used ?? 0} roll · Ribbon ${ribbonStock.value?.used ?? 0} roll`,
    icon: TrendingDown,
    iconClass: 'bg-amber-50 text-amber-600',
  },
  {
    label: 'Referensi Order',
    value: orders.value[0]?.name || 'Belum ada order',
    description: orders.value[0] ? formatDate(orders.value[0].date) : 'Tambahkan saldo awal atau order baru',
    icon: Package,
    iconClass: 'bg-violet-50 text-violet-600',
  },
]);

function todayInputValue() {
  const date = new Date();
  const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
  return localDate.toISOString().slice(0, 10);
}

function formatDate(value) {
  if (!value) return '—';
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' })
    .format(new Date(`${value}T00:00:00`));
}

function openOrderModal() {
  orderForm.clearErrors();
  orderModalOpen.value = true;
}

function closeOrderModal() {
  orderModalOpen.value = false;
  orderForm.reset();
  orderForm.clearErrors();
}

function openUsageModal() {
  usageForm.item_id = stock.value[0]?.id ?? '';
  usageForm.used_at = todayInputValue();
  usageForm.quantity = 1;
  usageForm.note = '';
  usageForm.clearErrors();
  usageModalOpen.value = true;
}

function closeUsageModal() {
  usageModalOpen.value = false;
  usageForm.reset();
  usageForm.clearErrors();
}

function submitOrder() {
  orderForm.post('/gmiit/stok-consumable-it/orders', {
    preserveScroll: true,
    onSuccess: closeOrderModal,
  });
}

function submitUsage() {
  usageForm.post('/gmiit/stok-consumable-it/usages', {
    preserveScroll: true,
    onSuccess: closeUsageModal,
  });
}

async function deleteUsage(usage) {
  if (deletingUsageId.value !== null) return;
  const confirmed = await swalConfirm({
    title: 'Hapus catatan pemakaian?',
    text: `${usage.quantity} roll ${usage.itemName} akan dikembalikan ke stok.`,
    confirmButtonText: 'Hapus catatan',
    confirmButtonColor: '#dc2626',
  });
  if (!confirmed) return;

  deletingUsageId.value = usage.id;
  router.delete(`/gmiit/stok-consumable-it/usages/${usage.id}`, {
    preserveScroll: true,
    onFinish: () => { deletingUsageId.value = null; },
  });
}
</script>
