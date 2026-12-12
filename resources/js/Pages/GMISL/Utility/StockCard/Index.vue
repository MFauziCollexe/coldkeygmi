<template>
  <AppLayout>
    <div class="gmisl-utility-page space-y-4 p-4 text-slate-800 md:p-6">
      <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Stock Card</h1>
          <p class="mt-1 text-sm text-slate-500">
            Kelola transaksi stock non-produk melalui tombol <span class="font-semibold text-slate-700">Add Stock</span> dan
            <span class="font-semibold text-slate-700">Request</span>, lalu pantau histori kartu stock sesuai hak akses.
          </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <button
            v-if="abilities.add_stock"
            type="button"
            class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="!items.length"
            @click="openStockInModal"
          >
            Add Stock
          </button>
          <button
            v-if="abilities.request_stock"
            type="button"
            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="!items.length"
            @click="openRequestModal"
          >
            Request
          </button>
        </div>
      </div>

      <div
        v-if="flashSuccess"
        class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
      >
        {{ flashSuccess }}
      </div>

      <div
        v-if="errorSummary.length"
        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
      >
        <div
          v-for="(message, index) in errorSummary"
          :key="`error-${index}`"
        >
          {{ message }}
        </div>
      </div>

      <div
        v-if="pendingRequests.length"
        class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
      >
        <div class="mb-4 flex items-center justify-between">
          <div>
            <div class="text-lg font-semibold text-slate-900">Pending Request</div>
            <div class="text-xs text-slate-500">Permintaan stock belum mengurangi stock sampai disetujui.</div>
          </div>
        </div>

        <div class="hidden overflow-x-auto lg:block">
          <table class="cross-odoo-report-table w-full min-w-[850px] table-auto border-collapse text-sm">
            <thead class="bg-[#203c4a] text-left text-xs font-bold uppercase tracking-wider text-white">
              <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Barang</th>
                <th class="px-4 py-3">Qty</th>
                <th class="px-4 py-3">Peminta</th>
                <th class="px-4 py-3">Keterangan</th>
                <th v-if="abilities.approve_request" class="px-4 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              <tr
                v-for="requestItem in pendingRequests"
                :key="requestItem.id"
                class="transition hover:bg-orange-50/40"
              >
                <td class="whitespace-nowrap px-4 py-3">{{ requestItem.request_date }}</td>
                <td class="px-4 py-3">{{ requestItem.item_name }}</td>
                <td class="px-4 py-3">{{ requestItem.quantity }}</td>
                <td class="px-4 py-3">{{ requestItem.requested_by_name }}</td>
                <td class="px-4 py-3">{{ requestItem.notes || requestItem.creator_name || '-' }}</td>
                <td v-if="abilities.approve_request" class="text-right">
                  <button
                    type="button"
                    class="rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-orange-600"
                    @click="approveRequest(requestItem.id)"
                  >
                    Approve
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="space-y-3 lg:hidden">
          <div
            v-for="requestItem in pendingRequests"
            :key="requestItem.id"
            class="rounded-xl border border-slate-200 bg-slate-50 p-4"
          >
            <div class="mb-3 flex items-start justify-between gap-3">
              <div>
                <div class="font-semibold text-slate-900">{{ requestItem.item_name }}</div>
                <div class="text-sm text-slate-500">{{ requestItem.request_date }}</div>
              </div>
              <div class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">
                Qty {{ requestItem.quantity }}
              </div>
            </div>

            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
              <div>
                <div class="text-slate-400">Peminta</div>
                <div>{{ requestItem.requested_by_name }}</div>
              </div>
              <div>
                <div class="text-slate-400">Keterangan</div>
                <div>{{ requestItem.notes || requestItem.creator_name || '-' }}</div>
              </div>
            </div>

            <div v-if="abilities.approve_request" class="mt-4">
              <button
                type="button"
                class="w-full rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
                @click="approveRequest(requestItem.id)"
              >
                Approve
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_180px]">
            <input
              v-model="filters.q"
              type="search"
              placeholder="Cari nama barang / tipe / code..."
              class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100"
              @input="onSearchInput"
            />
            <button
              type="button"
              class="w-full rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="!abilities.view_history"
              @click="openExportModal"
            >
              Export Excel
            </button>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-4 shadow-sm">
            <div class="whitespace-nowrap text-[10px] font-bold uppercase tracking-wide text-slate-500">Total Item</div>
            <div class="text-xl font-bold text-slate-900">{{ meta.total_items || 0 }}</div>
          </div>
          <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-4 shadow-sm">
            <div class="whitespace-nowrap text-[10px] font-bold uppercase tracking-wide text-slate-500">Low Stock</div>
            <div class="text-xl font-bold text-rose-400">{{ meta.low_stock_items || 0 }}</div>
          </div>
        </div>
      </div>

      <div
        v-if="!abilities.view_history"
        class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm"
      >
        Anda tidak memiliki akses untuk melihat histori kartu stock. Jika perlu, ability
        <span class="font-semibold text-slate-900">view_history</span> bisa diatur lewat menu Access Rules.
      </div>

      <div v-else class="rounded border border-slate-300 bg-white p-4 text-black shadow-sm">
        <div class="overflow-x-auto border border-black">
          <table class="min-w-full border-collapse text-sm">
            <tbody>
              <tr>
                <td rowspan="2" class="w-32 border border-black px-2 py-3 text-center md:w-40 md:px-3">
                  <img
                    src="/image/logo-gmi-clean.png"
                    alt="PT. Golden Multi Indotama"
                    class="mx-auto h-12 w-12 object-contain md:h-16 md:w-16"
                  />
                </td>
                <td class="border border-black px-3 py-2 text-center text-lg font-bold md:text-2xl">FORMULIR</td>
                <td class="border border-black p-0 align-top" rowspan="2">
                  <table class="min-w-full border-collapse text-sm">
                    <tbody>
                      <tr><td class="border border-black px-2 py-1">No Dokumen</td><td class="border border-black px-2 py-1">{{ meta.document_no }}</td></tr>
                      <tr><td class="border border-black px-2 py-1">Revision No.</td><td class="border border-black px-2 py-1">{{ meta.revision_no }}</td></tr>
                      <tr><td class="border border-black px-2 py-1">Effective date</td><td class="border border-black px-2 py-1">{{ meta.effective_date }}</td></tr>
                      <tr><td class="border border-black px-2 py-1">Page</td><td class="border border-black px-2 py-1">{{ meta.page }}</td></tr>
                      <tr><td class="border border-black px-2 py-1">Classification</td><td class="border border-black px-2 py-1">{{ meta.classification }}</td></tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td class="border border-black px-3 py-4 text-center text-base font-semibold md:text-xl">KARTU STOCK BARANG - NON PRODUK</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mt-4 overflow-x-auto border border-black">
          <table class="min-w-full border-collapse text-sm">
            <tbody>
              <tr>
                <td class="border border-black px-3 py-2 font-semibold">Nama Barang</td>
                <td class="border border-black px-3 py-2">
                  :
                  <select
                    v-model="filters.item_id"
                    class="ml-2 min-w-[180px] border-none bg-transparent px-1 py-0 text-sm text-black focus:outline-none md:min-w-[240px]"
                  >
                    <option value="all">All</option>
                    <option
                      v-for="item in items"
                      :key="item.id"
                      :value="String(item.id)"
                    >
                      {{ item.name }}
                    </option>
                  </select>
                </td>
              </tr>
              <tr>
                <td class="border border-black px-3 py-2 font-semibold">Jenis / Tipe Barang</td>
                <td class="border border-black px-3 py-2">
                  :
                  <template v-if="selectedItem">
                    {{ selectedItem.item_type }} <span class="ml-8 font-semibold">Satuan:</span> {{ selectedItem.unit }}
                  </template>
                  <template v-else>
                    Semua Barang <span class="ml-8 font-semibold">Satuan:</span> -
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mt-4 border border-black lg:hidden">
          <div
            v-if="!cardRows.length"
            class="px-3 py-6 text-center text-sm text-slate-500"
          >
            <span v-if="selectedItem">Belum ada histori penambahan atau permintaan untuk barang ini.</span>
            <span v-else>Belum ada histori penambahan atau permintaan untuk semua barang.</span>
          </div>
          <div v-else class="space-y-0">
            <div
              v-for="(row, index) in cardRows"
              :key="`mobile-row-${index}`"
              class="border-b border-black px-3 py-3 last:border-b-0"
              :class="row.is_latest_balance ? 'bg-sky-100' : ''"
            >
              <div class="grid grid-cols-1 gap-2 text-sm">
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <div class="font-semibold">{{ row.item_name }}</div>
                    <div class="text-xs text-slate-600">{{ row.date }}</div>
                  </div>
                  <div class="text-right">
                    <div class="text-xs text-slate-600">Sisa Stock</div>
                    <div class="font-semibold">{{ row.balance }}</div>
                  </div>
                </div>
                <div>
                  <div class="text-xs text-slate-600">Keterangan</div>
                  <div>{{ row.note }}</div>
                </div>
                <div class="mt-2">
                  <button
                    type="button"
                    class="rounded bg-indigo-600 px-3 py-1 text-xs font-semibold text-white hover:bg-indigo-500"
                    @click="openEditModal(row)"
                  >
                    Edit
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-4 hidden overflow-x-auto border border-slate-200 lg:block">
          <table class="cross-odoo-report-table min-w-full border-collapse text-sm">
            <thead>
              <tr class="bg-slate-100">
                <th class="border border-black px-3 py-2 text-center">Tanggal</th>
                <th class="border border-black px-3 py-2 text-center">Nama Barang</th>
                <th class="border border-black px-3 py-2 text-center">Sisa Stock</th>
                <th class="border border-black px-3 py-2 text-center">Keterangan</th>
                <th class="border border-black px-3 py-2 text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in cardRows"
                :key="`row-${index}`"
                :class="row.is_latest_balance ? 'bg-sky-100' : ''"
              >
                <td class="border border-black px-3 py-2">{{ row.date }}</td>
                <td class="border border-black px-3 py-2">{{ row.item_name }}</td>
                <td class="border border-black px-3 py-2 text-center font-semibold">
                  {{ row.balance }}
                </td>
                <td class="border border-black px-3 py-2">{{ row.note }}</td>
                <td class="border border-black px-3 py-2 text-center">
                  <button
                    type="button"
                    class="text-indigo-600 hover:text-indigo-500 font-semibold"
                    @click="openEditModal(row)"
                  >
                    Edit
                  </button>
                </td>
              </tr>
              <tr v-if="!cardRows.length">
                <td colspan="5" class="border border-black px-3 py-6 text-center text-slate-500">
                  <span v-if="selectedItem">Belum ada histori penambahan atau permintaan untuk barang ini.</span>
                  <span v-else>Belum ada histori penambahan atau permintaan untuk semua barang.</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div
      v-if="showStockInModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-4 shadow-2xl md:p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <div class="text-lg font-semibold text-slate-900">Add Stock</div>
            <div class="text-sm text-slate-500">Tambahkan stock barang ke kartu stock.</div>
          </div>
          <button type="button" class="text-sm font-semibold text-slate-500 hover:text-slate-800" @click="closeStockInModal">Tutup</button>
        </div>

        <form class="space-y-4" @submit.prevent="submitStockIn">
          <select
            v-model="stockInForm.stock_card_item_id"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
          >
            <option value="">Pilih Barang</option>
            <option
              v-for="item in items"
              :key="`in-${item.id}`"
              :value="String(item.id)"
            >
              {{ item.name }}
            </option>
          </select>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <input
              v-model="stockInForm.transaction_date"
              type="date"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
            />
            <input
              v-model="stockInForm.quantity"
              type="number"
              min="1"
              step="1"
              placeholder="Qty Masuk"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
            />
          </div>
          <textarea
            v-model="stockInForm.notes"
            rows="3"
            placeholder="Keterangan"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
          ></textarea>

          <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
              @click="closeStockInModal"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
              :disabled="stockInForm.processing"
            >
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>

    <div
      v-if="showRequestModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-4 shadow-2xl md:p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <div class="text-lg font-semibold text-slate-900">Request Stock</div>
            <div class="text-sm text-slate-500">Catat pengeluaran stock dari barang terpilih.</div>
          </div>
          <button type="button" class="text-sm font-semibold text-slate-500 hover:text-slate-800" @click="closeRequestModal">Tutup</button>
        </div>

        <form class="space-y-4" @submit.prevent="submitRequest">
          <select
            v-model="requestForm.stock_card_item_id"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
          >
            <option value="">Pilih Barang</option>
            <option
              v-for="item in items"
              :key="`req-${item.id}`"
              :value="String(item.id)"
            >
              {{ item.name }}
            </option>
          </select>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <input
              v-model="requestForm.request_date"
              type="date"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
            />
            <input
              v-model="requestForm.quantity"
              type="number"
              min="1"
              step="1"
              placeholder="Qty Dipakai"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
            />
          </div>
          <input
            v-model="requestForm.requested_by_name"
            type="text"
            placeholder="Nama Peminta"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
          />
          <textarea
            v-model="requestForm.notes"
            rows="3"
            placeholder="Keterangan"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
          ></textarea>

          <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
              @click="closeRequestModal"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
              :disabled="requestForm.processing"
            >
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>

    <div
      v-if="showEditModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-4 shadow-2xl md:p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <div class="text-lg font-semibold text-slate-900">Edit Keterangan</div>
            <div class="text-sm text-slate-500">Ubah keterangan transaksi kartu stock.</div>
          </div>
          <button type="button" class="text-sm font-semibold text-slate-500 hover:text-slate-800" @click="closeEditModal">Tutup</button>
        </div>

        <form class="space-y-4" @submit.prevent="submitEdit">
          <div>
            <label class="mb-1 block text-sm text-slate-600">Tanggal</label>
            <input
              :value="editForm.date"
              type="text"
              readonly
              class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
            />
          </div>
          <div>
            <label class="mb-1 block text-sm text-slate-600">Nama Barang</label>
            <input
              :value="editForm.item_name"
              type="text"
              readonly
              class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
            />
          </div>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm text-slate-600">Masuk</label>
              <input
                :value="editForm.incoming"
                type="text"
                readonly
                class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
              />
            </div>
            <div>
              <label class="mb-1 block text-sm text-slate-600">Dipakai</label>
              <input
                :value="editForm.outgoing"
                type="text"
                readonly
                class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
              />
            </div>
          </div>
          <div>
            <label class="mb-1 block text-sm text-slate-600">Sisa Stock</label>
            <input
              :value="editForm.balance"
              type="text"
              readonly
              class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
            />
          </div>
          <div>
            <label class="mb-1 block text-sm text-slate-600">Keterangan</label>
            <textarea
              v-model="editForm.notes"
              rows="3"
              placeholder="Keterangan"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
            ></textarea>
          </div>

          <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
              @click="closeEditModal"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
              :disabled="editForm.processing"
            >
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>

    <div
      v-if="showExportModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-4 shadow-2xl md:p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <div class="text-lg font-semibold text-slate-900">Export Excel</div>
            <div class="text-sm text-slate-500">Pilih jenis data yang ingin diexport.</div>
          </div>
          <button type="button" class="text-sm font-semibold text-slate-500 hover:text-slate-800" @click="closeExportModal">Tutup</button>
        </div>

        <div class="space-y-3">
          <button
            type="button"
            class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-orange-300 hover:bg-orange-50"
            @click="exportExcel('saldo')"
          >
            <div>
              <div class="font-semibold text-slate-800">Saldo Akhir</div>
              <div class="text-xs text-slate-500">Export saldo akhir per barang (seperti view list).</div>
            </div>
          </button>
          <button
            type="button"
            class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-orange-300 hover:bg-orange-50"
            @click="exportExcel('all')"
          >
            <div>
              <div class="font-semibold text-slate-800">All Transaction</div>
              <div class="text-xs text-slate-500">Export semua transaksi masuk/keluar beserta saldo.</div>
            </div>
          </button>
        </div>
      </div>
    </div>

    <div
      v-if="showExportLoading"
      class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="flex flex-col items-center gap-4 rounded-xl border border-slate-200 bg-white p-8 shadow-2xl">
        <div class="h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-orange-500"></div>
        <div class="text-sm text-slate-700">Menyiapkan export excel...</div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  items: {
    type: Array,
    default: () => [],
  },
  selectedItem: {
    type: Object,
    default: null,
  },
  cardRows: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({
      q: '',
      item_id: 'all',
    }),
  },
  meta: {
    type: Object,
    default: () => ({}),
  },
  abilities: {
    type: Object,
    default: () => ({
      add_stock: false,
      request_stock: false,
      approve_request: false,
      view_history: false,
    }),
  },
  pendingRequests: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success || '');
const allItems = computed(() => props.items || []);
const filters = reactive({
  q: props.filters?.q || '',
  item_id: props.filters?.item_id || 'all',
});
const items = computed(() => {
  const search = filters.q.trim().toLocaleLowerCase();
  if (!search) return allItems.value;

  return allItems.value.filter((item) => [
    item.name,
    item.item_type,
    item.unit,
    item.item_code,
  ].filter(Boolean).join(' ').toLocaleLowerCase().includes(search));
});
const selectedItem = computed(() => {
  if (!filters.item_id || filters.item_id === 'all') return null;
  return allItems.value.find((item) => String(item.id) === String(filters.item_id)) || null;
});
const cardRows = computed(() => {
  const visibleItemIds = new Set(items.value.map((item) => String(item.id)));

  return (props.cardRows || []).filter((row) => {
    if (!row.is_latest_balance) return false;
    if (!visibleItemIds.has(String(row.item_id))) return false;
    if (selectedItem.value && String(row.item_id) !== String(selectedItem.value.id)) return false;
    return true;
  });
});
const meta = computed(() => ({
  ...props.meta,
  total_items: items.value.length,
  low_stock_items: items.value.filter((item) => Number(item.current_stock) <= Number(item.minimum_stock)).length,
}));
const abilities = computed(() => props.abilities || {});
const pendingRequests = computed(() => props.pendingRequests || []);
const errorSummary = computed(() => {
  const errors = page.props.errors || {};
  return Object.values(errors).flat().filter(Boolean);
});

const today = new Date().toISOString().slice(0, 10);
const currentUserName = computed(() => page.props.auth?.user?.name || '');
const showStockInModal = ref(false);
const showRequestModal = ref(false);
const showEditModal = ref(false);
const showExportModal = ref(false);
const showExportLoading = ref(false);

const editForm = useForm({
  source_type: '',
  source_id: '',
  date: '',
  item_name: '',
  incoming: '',
  outgoing: '',
  balance: '',
  notes: '',
  return_item_id: '',
  return_q: '',
});

const stockInForm = useForm({
  stock_card_item_id: props.selectedItem?.id ? String(props.selectedItem.id) : '',
  transaction_date: today,
  quantity: '',
  notes: '',
  return_item_id: props.filters?.item_id || 'all',
  return_q: props.filters?.q || '',
});

const requestForm = useForm({
  stock_card_item_id: props.selectedItem?.id ? String(props.selectedItem.id) : '',
  request_date: today,
  quantity: '',
  requested_by_name: currentUserName.value,
  notes: '',
  return_item_id: props.filters?.item_id || 'all',
  return_q: props.filters?.q || '',
});

function currentQuery() {
  const query = {};
  if (filters.q) query.q = filters.q;
  if (filters.item_id && filters.item_id !== 'all') query.item_id = filters.item_id;
  return query;
}

function openExportModal() {
  showExportModal.value = true;
}

function closeExportModal() {
  showExportModal.value = false;
}

function exportExcel(mode) {
  const params = new URLSearchParams(currentQuery());
  params.set('mode', mode);
  const url = `/gmisl/utility/stock-card/export?${params.toString()}`;

  closeExportModal();
  showExportLoading.value = true;

  fetch(url)
    .then((response) => {
      if (!response.ok) {
        throw new Error(`Export gagal (HTTP ${response.status})`);
      }
      return response.blob().then((blob) => ({ blob, response }));
    })
    .then(({ blob, response }) => {
      const objectUrl = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = objectUrl;
      link.download = exportFileName(response);
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(objectUrl);
    })
    .catch(() => {
      alert('Terjadi kesalahan saat export excel.');
    })
    .finally(() => {
      showExportLoading.value = false;
    });
}

function exportFileName(response) {
  const disposition = response.headers.get('Content-Disposition');
  const match = disposition ? disposition.match(/filename="?([^";]+)"?/) : null;
  return match ? match[1] : 'stock_card.xlsx';
}

function onSearchInput() {
  if (!selectedItem.value) return;

  const search = filters.q.trim().toLocaleLowerCase();
  const selectedItemMatches = [
    selectedItem.value.name,
    selectedItem.value.item_type,
    selectedItem.value.unit,
    selectedItem.value.item_code,
  ].filter(Boolean).join(' ').toLocaleLowerCase().includes(search);

  if (!selectedItemMatches) filters.item_id = 'all';
}

function preferredItemId() {
  if (filters.item_id && filters.item_id !== 'all') {
    return filters.item_id;
  }

  return items.value[0] ? String(items.value[0].id) : '';
}

function openStockInModal() {
  stockInForm.stock_card_item_id = preferredItemId();
  stockInForm.return_item_id = filters.item_id || 'all';
  stockInForm.return_q = filters.q || '';
  showStockInModal.value = true;
}

function closeStockInModal() {
  showStockInModal.value = false;
}

function openRequestModal() {
  requestForm.stock_card_item_id = preferredItemId();
  requestForm.requested_by_name = requestForm.requested_by_name || currentUserName.value;
  requestForm.return_item_id = filters.item_id || 'all';
  requestForm.return_q = filters.q || '';
  showRequestModal.value = true;
}

function closeRequestModal() {
  showRequestModal.value = false;
}

function submitStockIn() {
  stockInForm.post('/gmisl/utility/stock-card/stock-in', {
    preserveScroll: true,
    onSuccess: () => {
      stockInForm.quantity = '';
      stockInForm.notes = '';
      closeStockInModal();
    },
  });
}

function submitRequest() {
  requestForm.post('/gmisl/utility/stock-card/requests', {
    preserveScroll: true,
    onSuccess: () => {
      requestForm.quantity = '';
      requestForm.notes = '';
      closeRequestModal();
    },
  });
}

function approveRequest(requestId) {
  router.post(`/gmisl/utility/stock-card/requests/${requestId}/approve`, {
    return_item_id: filters.item_id || 'all',
    return_q: filters.q || '',
  }, {
    preserveScroll: true,
  });
}

function openEditModal(row) {
  editForm.source_type = row.source_type;
  editForm.source_id = row.source_id;
  editForm.date = row.date;
  editForm.item_name = row.item_name;
  editForm.incoming = row.incoming;
  editForm.outgoing = row.outgoing;
  editForm.balance = row.balance;
  editForm.notes = row.raw_note || '';
  editForm.return_item_id = filters.item_id || 'all';
  editForm.return_q = filters.q || '';
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
}

function submitEdit() {
  editForm.put('/gmisl/utility/stock-card/notes', {
    preserveScroll: true,
    onSuccess: () => {
      closeEditModal();
    },
  });
}
</script>
