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
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">IT Asset &amp; Inventory</h1>
              <p class="mt-1 text-xs text-slate-500 sm:text-sm">Manajemen Inventaris Perangkat IT, Penempatan &amp; Riwayat Mutasi Antar Lokasi</p>
            </div>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <div v-if="flashError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          {{ flashError }}
        </div>
        <div v-else-if="flashSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
          {{ flashSuccess }}
        </div>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
          <article v-for="metric in metrics" :key="metric.label" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ metric.label }}</p>
                <p class="mt-4 text-3xl font-bold tabular-nums" :class="metric.valueClass">{{ metric.value }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ metric.description }}</p>
              </div>
              <span class="flex h-10 w-10 items-center justify-center rounded-2xl" :class="metric.iconClass">
                <component :is="metric.icon" class="h-5 w-5" aria-hidden="true" />
              </span>
            </div>
          </article>
        </section>

        <section class="flex flex-col gap-3 border-b border-slate-200 pb-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="inline-flex w-fit flex-wrap gap-1 rounded-2xl border border-slate-200 bg-white p-1.5">
            <button
              type="button"
              class="rounded-xl px-4 py-3 text-sm font-bold transition"
              :class="activeTab === 'assets' ? 'bg-[#203c4a] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
              @click="activeTab = 'assets'"
            >
              <ClipboardList class="mr-2 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Daftar Master Aset
              <span class="ml-2 rounded-md px-2 py-1 text-xs" :class="activeTab === 'assets' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'">{{ assets.length }}</span>
            </button>
            <button
              type="button"
              class="rounded-xl px-4 py-3 text-sm font-bold transition"
              :class="activeTab === 'mutations' ? 'bg-[#203c4a] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
              @click="activeTab = 'mutations'"
            >
              <ArrowLeftRight class="mr-2 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Log Mutasi &amp; Perpindahan Aset
              <span class="ml-2 rounded-md px-2 py-1 text-xs" :class="activeTab === 'mutations' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'">{{ mutations.length }}</span>
            </button>
            <button
              type="button"
              class="rounded-xl px-4 py-3 text-sm font-bold text-orange-600 transition hover:bg-orange-50 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="!hasIpAssets || reachabilityCheckForm.processing"
              :title="hasIpAssets ? 'Periksa status jaringan aset ber-IP' : 'Belum ada aset dengan alamat IP'"
              @click="checkReachability"
            >
              <RefreshCw class="mr-2 inline-block h-4 w-4 align-middle" :class="reachabilityCheckForm.processing ? 'animate-spin' : ''" aria-hidden="true" />
              {{ reachabilityCheckForm.processing ? 'Mengecek IP...' : 'Cek Status IP' }}
            </button>
          </div>
          <div class="flex flex-wrap gap-2">
            <button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100" @click="openMutation()">
              <ArrowLeftRight class="mr-2 inline-block h-4 w-4 align-middle text-orange-500" aria-hidden="true" /> Catat Mutasi
            </button>
            <button type="button" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600" @click="openAssetModal">
              <Plus class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Tambah Aset
            </button>
          </div>
        </section>

        <section v-if="activeTab === 'assets'" class="space-y-4">
          <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:grid-cols-[minmax(260px,1.5fr)_minmax(160px,.7fr)_minmax(210px,1fr)_minmax(160px,.6fr)]">
            <label class="relative block">
              <span class="sr-only">Cari aset</span>
              <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input v-model="assetSearch" type="search" placeholder="Cari kode/nama aset, kategori, SN, spesifikasi, IP, atau PIC..." class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100" />
            </label>
            <select v-model="categoryFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-orange-400">
              <option value="">Semua Kategori</option>
              <option v-for="category in categories" :key="category.id" :value="category.name">{{ category.name }}</option>
            </select>
            <select v-model="locationFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-orange-400">
              <option value="">Semua Lokasi / Area</option>
              <option v-for="location in locations" :key="location.id" :value="location.name">{{ location.name }}</option>
            </select>
            <select v-model="statusFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-orange-400">
              <option value="">Semua Status</option>
              <option v-for="status in assetStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
          </div>

          <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[1280px] border-collapse text-left">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="whitespace-nowrap px-5 py-4">No</th>
                    <th class="px-5 py-4">Kode Aset &amp; SN</th>
                    <th class="px-5 py-4">Perangkat &amp; Spesifikasi</th>
                    <th class="px-5 py-4">Kategori</th>
                    <th class="px-5 py-4">Lokasi &amp; PIC Saat Ini</th>
                    <th class="px-5 py-4">Kondisi &amp; Status</th>
                    <th class="px-5 py-4 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="(asset, index) in visibleAssets" :key="asset.id" class="align-top transition hover:bg-orange-50/30">
                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">{{ (assetPage - 1) * PAGE_SIZE + index + 1 }}</td>
                    <td class="whitespace-nowrap px-5 py-4">
                      <p class="font-mono text-sm font-bold text-orange-600">{{ asset.code }}</p>
                      <p class="mt-1 whitespace-normal break-all text-xs text-slate-400">SN: {{ asset.serial }}</p>
                    </td>
                    <td class="max-w-[360px] px-5 py-4">
                      <p class="font-semibold text-slate-800">{{ asset.name }}</p>
                      <p class="mt-1 text-sm leading-5 text-slate-500">{{ asset.specification }}</p>
                      <p v-if="asset.ipAddress" class="mt-1 text-xs text-slate-400">
                        IP: {{ asset.ipAddress }}<span v-if="asset.vlanName"> · {{ asset.vlanName }}</span>
                      </p>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4">
                      <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">{{ asset.category }}</span>
                    </td>
                    <td class="min-w-[220px] px-5 py-4">
                      <p class="font-semibold text-slate-700"><MapPin class="mr-1 inline-block h-4 w-4 align-middle text-orange-500" aria-hidden="true" />{{ asset.location }}</p>
                      <p class="mt-1 text-sm text-slate-500">PIC: {{ asset.pic }}</p>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4">
                      <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold" :class="statusClasses(asset.status)">
                          <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ statusLabel(asset.status) }}
                        </span>
                        <span
                          v-if="asset.ipAddress"
                          :class="reachabilityClasses(asset.reachabilityStatus)"
                          :title="'Diperiksa melalui ping dari server. Firewall dapat membuat perangkat online terlihat offline.'"
                          class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold"
                        >
                          <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                          {{ reachabilityLabel(asset.reachabilityStatus) }}
                        </span>
                      </div>
                      <p class="mt-1.5 text-sm text-slate-400">{{ asset.condition }}</p>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4">
                      <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" class="rounded-full bg-sky-50 px-3 py-2 text-xs font-bold text-sky-700 transition hover:bg-sky-100" @click="openEditAsset(asset)">
                          <Pencil class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Edit
                        </button>
                        <button type="button" class="rounded-full bg-orange-50 px-3 py-2 text-xs font-bold text-orange-600 transition hover:bg-orange-100" @click="openMutation(asset)">
                          <ArrowLeftRight class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Mutasi
                        </button>
                        <button type="button" class="rounded-full bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200" @click="openHistory(asset)">
                          <History class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Riwayat ({{ historyFor(asset).length }})
                        </button>
                        <button
                          type="button"
                          class="rounded-full bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-50"
                          :disabled="asset.mutationCount > 0"
                          :title="asset.mutationCount > 0 ? 'Aset yang memiliki riwayat mutasi tidak dapat dihapus' : 'Hapus aset'"
                          @click="destroyAsset(asset)"
                        >
                          <Trash2 class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Hapus
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="filteredAssets.length === 0">
                    <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">Tidak ada aset yang sesuai dengan pencarian.</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
              <span>Menampilkan {{ visibleAssets.length }} dari {{ filteredAssets.length }} hasil · {{ assets.length }} aset tersimpan.</span>
              <div v-if="assetPageCount > 1" class="flex items-center gap-2">
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="assetPage === 1" @click="assetPage--">Sebelumnya</button>
                <span>Halaman {{ assetPage }} / {{ assetPageCount }}</span>
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="assetPage === assetPageCount" @click="assetPage++">Berikutnya</button>
              </div>
            </div>
          </div>
        </section>

        <section v-else class="space-y-4">
          <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:flex-row lg:items-center">
            <label class="relative block min-w-0 flex-1">
              <span class="sr-only">Cari mutasi</span>
              <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input v-model="mutationSearch" type="search" placeholder="Cari No. BAST, aset, lokasi asal/tujuan, PIC..." class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100" />
            </label>
            <select v-model="mutationTypeFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-orange-400">
              <option value="">Semua Jenis Mutasi</option>
              <option v-for="type in mutationTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
            </select>
            <button type="button" class="rounded-xl bg-orange-500 px-4 py-3 text-sm font-bold text-white transition hover:bg-orange-600" @click="openMutation()"><Plus class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Buat Mutasi Perpindahan</button>
          </div>

          <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[1180px] border-collapse text-left">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="px-5 py-4">No. Dokumen &amp; Tgl</th>
                    <th class="px-5 py-4">Perangkat / Aset</th>
                    <th class="px-5 py-4">Jenis Mutasi</th>
                    <th class="px-5 py-4">Alur Perpindahan (Dari <ArrowRight class="mx-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Ke)</th>
                    <th class="px-5 py-4">Keterangan / Alasan</th>
                    <th class="px-5 py-4 text-right">Dokumen</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="mutation in visibleMutations" :key="mutation.document" class="align-top hover:bg-orange-50/30">
                    <td class="whitespace-nowrap px-5 py-4">
                      <p class="font-mono text-sm font-bold text-slate-700">{{ mutation.document }}</p>
                      <p class="mt-1 text-xs text-slate-400">{{ formatDate(mutation.date) }}</p>
                    </td>
                    <td class="max-w-[240px] px-5 py-4">
                      <p class="font-mono text-xs font-bold text-orange-600">{{ mutation.assetCode }}</p>
                      <p class="mt-1 text-sm font-semibold text-slate-700">{{ mutation.assetName }}</p>
                    </td>
                    <td class="px-5 py-4">
                      <span class="rounded-full px-3 py-1.5 text-xs font-semibold" :class="mutationTypeClasses(mutation.type)">{{ mutationTypeLabel(mutation.type) }}</span>
                    </td>
                    <td class="min-w-[330px] px-5 py-4">
                      <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div>
                          <p class="text-[10px] font-bold uppercase text-slate-400">Dari</p>
                          <p class="mt-1 text-sm font-semibold text-slate-700">{{ mutation.sourceLocation }}</p>
                          <p class="text-xs text-slate-500">{{ mutation.sourcePic }}</p>
                        </div>
                        <ArrowRight class="h-5 w-5 text-orange-500" aria-hidden="true" />
                        <div>
                          <p class="text-[10px] font-bold uppercase text-orange-500">Ke</p>
                          <p class="mt-1 text-sm font-semibold text-slate-700">{{ mutation.targetLocation }}</p>
                          <p class="text-xs text-slate-500">{{ mutation.targetPic }}</p>
                        </div>
                      </div>
                    </td>
                    <td class="max-w-[220px] px-5 py-4 text-sm leading-5 text-slate-600">{{ mutation.reason }}</td>
                    <td class="whitespace-nowrap px-5 py-4 text-right">
                      <button type="button" class="rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50" @click="openBast(mutation)"><FileText class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" /> Lihat BAST</button>
                    </td>
                  </tr>
                  <tr v-if="filteredMutations.length === 0">
                    <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada mutasi yang sesuai filter.</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
              <span>Menampilkan {{ visibleMutations.length }} dari {{ filteredMutations.length }} hasil · {{ mutations.length }} riwayat mutasi tersimpan.</span>
              <div v-if="mutationPageCount > 1" class="flex items-center gap-2">
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="mutationPage === 1" @click="mutationPage--">Sebelumnya</button>
                <span>Halaman {{ mutationPage }} / {{ mutationPageCount }}</span>
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="mutationPage === mutationPageCount" @click="mutationPage++">Berikutnya</button>
              </div>
            </div>
          </div>
        </section>
      </main>

      <div v-if="assetModalOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
        <section role="dialog" aria-modal="true" aria-labelledby="asset-modal-title" class="my-auto w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center justify-between rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <h2 id="asset-modal-title" class="text-lg font-bold">{{ editingAsset ? 'Edit Data Aset' : 'Registrasi Aset IT Baru' }}</h2>
          </header>
          <form class="asset-modal-form space-y-4 p-6" @submit.prevent="saveAsset">
            <p v-if="!editingAsset && (!categories.length || !locations.length)" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
              Tambahkan kategori aset dan lokasi aktif pada Master Data Inventaris IT sebelum mendaftarkan aset.
            </p>
            <p v-if="editingAsset" class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
              Lokasi, PIC, kondisi, dan status diubah melalui menu Mutasi agar riwayat penempatan tetap tercatat.
            </p>
            <div v-if="Object.keys(assetForm.errors).length" class="space-y-1 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
              <p v-for="(error, key) in assetForm.errors" :key="key">{{ error }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Kode Aset *
                <input v-model.trim="assetForm.asset_code" required maxlength="40" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 font-mono font-normal outline-none focus:border-orange-400" placeholder="AST-CMP-001" />
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Kategori *
                <select v-model="assetForm.category_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400" @change="handleAssetCategoryChange">
                  <option value="" disabled>Pilih kategori</option>
                  <option v-if="editingAsset && !hasId(categories, editingAsset.categoryId)" :value="editingAsset.categoryId">{{ editingAsset.category }} (nonaktif)</option>
                  <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
              </label>
            </div>
            <label class="block space-y-1.5 text-sm font-semibold text-slate-700">Nama Perangkat / Merk &amp; Tipe *
              <input v-model.trim="assetForm.name" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" placeholder="Contoh: Laptop Lenovo ThinkPad E14 Gen 5" />
            </label>
            <label class="block space-y-1.5 text-sm font-semibold text-slate-700">Spesifikasi Singkat *
              <input v-model.trim="assetForm.specification" required maxlength="2000" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" placeholder="Contoh: Core i5-1335U, 16GB RAM, 512GB SSD, Win 11 Pro" />
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Serial Number *
                <input v-model.trim="assetForm.serial_number" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 font-mono font-normal outline-none focus:border-orange-400" placeholder="SN-20269910" />
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Tanggal Pengadaan *
                <InventoryDatePicker v-model="assetForm.acquired_at" required />
              </label>
            </div>
            <div v-if="!editingAsset" class="grid gap-4 sm:grid-cols-2">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Masa Garansi s/d
                <InventoryDatePicker v-model="assetForm.warranty_until" />
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Penempatan Awal *
                <select v-model="assetForm.location_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option value="" disabled>Pilih lokasi</option>
                  <option v-for="location in locations" :key="location.id" :value="location.id">{{ location.name }}</option>
                </select>
              </label>
            </div>
            <label v-else class="block space-y-1.5 text-sm font-semibold text-slate-700">Masa Garansi s/d
              <InventoryDatePicker v-model="assetForm.warranty_until" />
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Alamat IP (opsional)
                <input v-model.trim="assetForm.ip_address" inputmode="decimal" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 font-mono font-normal outline-none focus:border-orange-400" placeholder="10.10.10.25" />
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">VLAN / Subnet
                <select v-model="assetForm.vlan_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option value="">Tanpa VLAN</option>
                  <option v-if="editingAsset && editingAsset.vlanId && !hasId(vlans, editingAsset.vlanId)" :value="editingAsset.vlanId">{{ editingAsset.vlanName }} (nonaktif)</option>
                  <option v-for="vlan in vlans" :key="vlan.id" :value="vlan.id">VLAN {{ vlan.vlan_id }} — {{ vlan.segment_name }} ({{ vlan.subnet_cidr }})</option>
                </select>
                <span v-if="assetForm.ip_address" class="block text-xs font-normal text-slate-500">Pilih VLAN agar alamat IP dapat divalidasi terhadap subnet.</span>
              </label>
            </div>
            <template v-if="editingAsset">
              <div class="grid gap-4 text-sm sm:grid-cols-2">
                <p class="rounded-xl bg-slate-50 p-3"><strong>Lokasi saat ini:</strong> {{ editingAsset.location }}</p>
                <p class="rounded-xl bg-slate-50 p-3"><strong>PIC saat ini:</strong> {{ editingAsset.pic }}</p>
              </div>
            </template>
            <template v-else>
              <label class="block space-y-1.5 text-sm font-semibold text-slate-700">PIC / Penanggung Jawab
                <select v-model="assetForm.employee_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option value="">Tidak ditetapkan / stok gudang</option>
                  <option v-for="employee in employees" :key="employee.id" :value="employee.id">{{ employee.label }}</option>
                </select>
              </label>
            </template>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="assetModalOpen = false">Batal</button>
              <button type="submit" :disabled="assetForm.processing || (!editingAsset && (!categories.length || !locations.length))" class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60">{{ assetForm.processing ? 'Menyimpan...' : (editingAsset ? 'Simpan Perubahan' : 'Simpan Aset') }}</button>
            </div>
          </form>
        </section>
      </div>

      <div v-if="mutationModalOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="mutationModalOpen = false">
        <section role="dialog" aria-modal="true" aria-labelledby="mutation-modal-title" class="my-auto w-full max-w-4xl rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center justify-between rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div>
              <h2 id="mutation-modal-title" class="text-lg font-bold">Form Mutasi / Perpindahan Aset</h2>
              <p class="mt-1 text-xs text-slate-300">Catat perpindahan lokasi atau serah terima PIC secara otomatis</p>
            </div>
            <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="mutationModalOpen = false"><X class="h-5 w-5" aria-hidden="true" /></button>
          </header>
          <form class="mutation-modal-form space-y-5 p-6" @submit.prevent="saveMutation">
            <div v-if="Object.keys(mutationForm.errors).length" class="space-y-1 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
              <p v-for="(error, key) in mutationForm.errors" :key="key">{{ error }}</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Pilih Perangkat / Aset *
                <select v-model="mutationForm.asset_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option value="" disabled>Pilih aset</option>
                  <option v-for="asset in assets" :key="asset.id" :value="asset.id">{{ asset.code }} — {{ asset.name }}</option>
                </select>
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Jenis Mutasi *
                <select v-model="mutationForm.mutation_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400" @change="handleMutationTypeChange">
                  <option v-for="type in mutationTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
              </label>
            </div>

            <div class="grid gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 md:grid-cols-[1fr_auto_1fr] md:items-center">
              <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="mb-3 flex items-center justify-between">
                  <span class="rounded bg-slate-100 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500">Dari (Asal Saat Ini)</span>
                  <Building2 class="h-4 w-4 text-slate-400" aria-hidden="true" />
                </div>
                <p class="text-xs text-slate-400">Lokasi / Area Asal</p>
                <input :value="sourceLocation" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-500" />
                <p class="mt-3 text-xs text-slate-400">PIC / Pemegang Asal</p>
                <input :value="sourcePic" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-500" />
              </div>
              <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full border border-orange-200 bg-orange-50 text-orange-500">
                <ArrowRight class="h-5 w-5" aria-hidden="true" />
              </span>
              <div class="rounded-xl border border-orange-200 bg-white p-4">
                <div class="mb-3 flex items-center justify-between">
                  <span class="rounded bg-orange-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-orange-500">Ke (Tujuan Baru)</span>
                  <MapPin class="h-4 w-4 text-orange-500" aria-hidden="true" />
                </div>
                <label class="block text-xs font-semibold text-slate-600">Lokasi / Area Tujuan *
                  <select v-model="mutationForm.target_location_id" required class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal outline-none focus:border-orange-400">
                    <option value="" disabled>Pilih lokasi tujuan</option>
                    <option v-for="location in locations" :key="location.id" :value="location.id">{{ location.name }}</option>
                  </select>
                </label>
                <label class="mt-3 block text-xs font-semibold text-slate-600">PIC / Pemegang Baru *
                  <input v-if="mutationForm.mutation_type === 'return' || mutationForm.mutation_type === 'maintenance'" :value="targetPic" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-normal text-slate-500" />
                  <select v-else v-model="mutationForm.target_employee_id" required class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal outline-none focus:border-orange-400">
                    <option value="" disabled>Pilih PIC</option>
                    <option v-for="employee in employees" :key="employee.id" :value="employee.id">{{ employee.label }}</option>
                  </select>
                </label>
              </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Tanggal Mutasi *
                <InventoryDatePicker v-model="mutationForm.mutation_date" required />
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Kondisi Fisik Saat Mutasi *
                <select v-model="mutationForm.condition" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option v-for="condition in conditions" :key="condition">{{ condition }}</option>
                </select>
              </label>
              <label class="space-y-1.5 text-sm font-semibold text-slate-700">Status Baru Aset *
                <select v-model="mutationForm.new_status" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-orange-400">
                  <option v-for="status in assetStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
              </label>
            </div>
            <label class="block space-y-1.5 text-sm font-semibold text-slate-700">Alasan / Keterangan Mutasi *
              <textarea v-model.trim="mutationForm.reason" required rows="3" class="w-full resize-y rounded-xl border border-slate-200 px-3 py-2.5 font-normal outline-none focus:border-orange-400" placeholder="Contoh: Penempatan untuk karyawan baru divisi Finance / relokasi perangkat..."></textarea>
            </label>
            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="mutationModalOpen = false">Batal</button>
              <button type="submit" :disabled="mutationForm.processing || !assets.length || !locations.length" class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"><Check class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> {{ mutationForm.processing ? 'Menyimpan...' : 'Simpan Mutasi &amp; Terbitkan BAST' }}</button>
            </div>
          </form>
        </section>
      </div>

      <div v-if="historyAsset" class="fixed inset-0 z-50 flex justify-end bg-slate-950/60" @click.self="historyAsset = null">
        <aside role="dialog" aria-modal="true" aria-labelledby="history-modal-title" class="h-full w-full max-w-2xl overflow-y-auto bg-white shadow-2xl">
          <header class="sticky top-0 z-10 flex items-start justify-between gap-4 bg-[#203c4a] px-6 py-5 text-white">
            <div>
              <p class="font-mono text-sm font-bold text-orange-300">{{ historyAsset.code }} · SN: {{ historyAsset.serial }}</p>
              <h2 id="history-modal-title" class="mt-1 text-lg font-bold">{{ historyAsset.name }}</h2>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" class="rounded-lg bg-orange-500 px-3 py-2 text-sm font-bold hover:bg-orange-600" @click="openMutation(historyAsset)"><ArrowLeftRight class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Mutasi</button>
              <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="historyAsset = null"><X class="h-5 w-5" aria-hidden="true" /></button>
            </div>
          </header>
          <div class="space-y-6 p-6">
            <section class="rounded-2xl border border-orange-200 bg-orange-50 p-5">
              <div class="flex items-start justify-between gap-4">
                <div>
                  <p class="text-xs font-bold uppercase tracking-wider text-orange-500">Posisi &amp; Pemegang Aktif Saat Ini</p>
                  <p class="mt-2 text-lg font-bold text-slate-800">{{ historyAsset.location }}</p>
                  <p class="mt-1 text-sm text-slate-600">PIC: <strong>{{ historyAsset.pic }}</strong></p>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-slate-600">{{ statusLabel(historyAsset.status) }}</span>
              </div>
            </section>
            <section>
              <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">Spesifikasi &amp; Identitas Perangkat</h3>
              <dl class="overflow-hidden rounded-2xl border border-slate-200">
                <div class="grid grid-cols-[140px_1fr] border-b border-slate-100 p-3 text-sm"><dt class="text-slate-400">Kategori</dt><dd class="text-right font-semibold">{{ historyAsset.category }}</dd></div>
                <div class="grid grid-cols-[140px_1fr] border-b border-slate-100 p-3 text-sm"><dt class="text-slate-400">Serial Number</dt><dd class="text-right font-mono">{{ historyAsset.serial }}</dd></div>
                <div class="grid grid-cols-[140px_1fr] border-b border-slate-100 p-3 text-sm"><dt class="text-slate-400">Spesifikasi</dt><dd class="text-right">{{ historyAsset.specification }}</dd></div>
                <div v-if="historyAsset.ipAddress" class="grid grid-cols-[140px_1fr] border-b border-slate-100 p-3 text-sm"><dt class="text-slate-400">Alamat IP / VLAN</dt><dd class="text-right font-mono">{{ historyAsset.ipAddress }}<span v-if="historyAsset.vlanName" class="block font-sans text-xs text-slate-500">{{ historyAsset.vlanName }}</span></dd></div>
                <div class="grid grid-cols-[140px_1fr] border-b border-slate-100 p-3 text-sm"><dt class="text-slate-400">Tanggal Perolehan</dt><dd class="text-right">{{ formatDate(historyAsset.acquiredAt) }}</dd></div>
                <div class="grid grid-cols-[140px_1fr] p-3 text-sm"><dt class="text-slate-400">Garansi Berlaku s/d</dt><dd class="text-right font-semibold text-emerald-600">{{ formatDate(historyAsset.warrantyUntil) }}</dd></div>
              </dl>
            </section>
            <section>
              <div class="mb-3 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Linimasa Mutasi (Dari Mana ke Mana)</h3>
                <span class="text-xs font-semibold text-slate-500">{{ historyFor(historyAsset).length }} Riwayat</span>
              </div>
              <div v-if="historyFor(historyAsset).length" class="space-y-3">
                <article v-for="mutation in historyFor(historyAsset)" :key="mutation.document" class="rounded-2xl border border-slate-200 p-4">
                  <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <p class="font-semibold"><Circle class="mr-2 inline-block h-3 w-3 align-middle fill-orange-500 text-orange-500" aria-hidden="true" />{{ formatDate(mutation.date) }} · <span class="text-orange-600">{{ mutationTypeLabel(mutation.type) }}</span></p>
                    <button type="button" class="font-mono text-xs text-blue-600 underline" @click="openBast(mutation)">{{ mutation.document }}</button>
                  </div>
                  <div class="mt-3 grid gap-2 rounded-xl bg-slate-50 p-3 text-sm sm:grid-cols-2">
                    <p><span class="text-xs font-bold text-slate-400">DARI:</span><br>{{ mutation.sourceLocation }} <span class="text-slate-400">({{ mutation.sourcePic }})</span></p>
                    <p><span class="text-xs font-bold text-orange-500">KE:</span><br>{{ mutation.targetLocation }} <span class="text-slate-400">({{ mutation.targetPic }})</span></p>
                    <p class="italic text-slate-500 sm:col-span-2">"{{ mutation.reason }}"</p>
                  </div>
                </article>
              </div>
              <p v-else class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-sm text-slate-400">Belum ada riwayat mutasi untuk aset ini.</p>
            </section>
          </div>
        </aside>
      </div>

      <div v-if="bastMutation" class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="bastMutation = null">
        <section id="bast-printable" role="dialog" aria-modal="true" aria-labelledby="bast-title" class="my-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
          <header class="sticky top-0 z-10 flex items-center justify-between gap-4 bg-[#203c4a] px-6 py-4 text-white print:static print:bg-white print:text-slate-800">
            <h2 id="bast-title" class="font-bold"><FileText class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Pratinjau Berita Acara Serah Terima &amp; Mutasi Aset</h2>
            <div class="flex items-center gap-2 print:hidden">
              <button type="button" class="rounded-lg bg-orange-500 px-3 py-2 text-sm font-bold hover:bg-orange-600" @click="printBast"><Printer class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" /> Cetak / PDF</button>
              <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="bastMutation = null"><X class="h-5 w-5" aria-hidden="true" /></button>
            </div>
          </header>
          <article class="space-y-5 p-6 text-sm text-slate-700">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#203c4a] pb-4">
              <div>
                <p class="text-xs font-bold tracking-widest text-orange-500">IT ASSET &amp; INFRASTRUCTURE MANAGEMENT</p>
                <h3 class="mt-1 text-xl font-black text-[#203c4a]">BERITA ACARA MUTASI &amp; SERAH TERIMA ASET</h3>
                <p class="mt-1 font-mono text-slate-500">Nomor Dokumen: {{ bastMutation.document }}</p>
              </div>
              <div class="text-right">
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-600">{{ mutationTypeLabel(bastMutation.type) }}</span>
                <p class="mt-2 text-slate-500">Tanggal: <strong>{{ formatDate(bastMutation.date) }}</strong></p>
              </div>
            </div>
            <section>
              <h4 class="mb-2 text-xs font-bold uppercase tracking-wide">1. Identitas Perangkat IT</h4>
              <dl class="overflow-hidden rounded-xl border border-slate-200">
                <div class="grid grid-cols-[180px_1fr] border-b border-slate-200 p-3"><dt>Kode Inventaris Aset</dt><dd class="font-mono font-bold text-orange-600">{{ bastMutation.assetCode }}</dd></div>
                <div class="grid grid-cols-[180px_1fr] border-b border-slate-200 p-3"><dt>Nama Perangkat / Tipe</dt><dd class="font-semibold">{{ bastMutation.assetName }}</dd></div>
                <div class="grid grid-cols-[180px_1fr] border-b border-slate-200 p-3"><dt>Serial Number (SN)</dt><dd>{{ findAsset(bastMutation.assetCode)?.serial || '-' }}</dd></div>
                <div class="grid grid-cols-[180px_1fr] border-b border-slate-200 p-3"><dt>Spesifikasi</dt><dd>{{ findAsset(bastMutation.assetCode)?.specification || '-' }}</dd></div>
                <div v-if="findAsset(bastMutation.assetCode)?.ipAddress" class="grid grid-cols-[180px_1fr] border-b border-slate-200 p-3"><dt>Alamat IP / VLAN</dt><dd class="font-mono">{{ findAsset(bastMutation.assetCode)?.ipAddress }} · {{ findAsset(bastMutation.assetCode)?.vlanName || '-' }}</dd></div>
                <div class="grid grid-cols-[180px_1fr] p-3"><dt>Kondisi Fisik Saat Mutasi</dt><dd class="font-semibold">{{ bastMutation.condition }}</dd></div>
              </dl>
            </section>
            <section>
              <h4 class="mb-2 text-xs font-bold uppercase tracking-wide">2. Rincian Perpindahan (Dari Mana ke Mana)</h4>
              <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-[10px] font-bold uppercase text-slate-400">Pihak Menyerahkan (Asal)</p><p class="mt-2 font-bold">{{ bastMutation.sourceLocation }}</p><p class="text-slate-500">PIC: {{ bastMutation.sourcePic }}</p></div>
                <div class="rounded-xl border border-[#203c4a] p-4"><p class="text-[10px] font-bold uppercase text-orange-500">Pihak Menerima (Tujuan)</p><p class="mt-2 font-bold">{{ bastMutation.targetLocation }}</p><p class="text-slate-500">PIC: {{ bastMutation.targetPic }}</p></div>
              </div>
              <p class="mt-3 rounded-xl bg-slate-50 p-4"><strong>Keperluan / Alasan Mutasi:</strong> {{ bastMutation.reason }}</p>
            </section>
            <div class="grid gap-6 pt-8 text-center sm:grid-cols-3">
              <div><p class="text-slate-400">Diserahkan Oleh,</p><div class="mx-auto mt-12 max-w-[180px] border-t border-dashed border-slate-400 pt-2 font-semibold">{{ bastMutation.sourcePic }}</div><p class="text-xs text-slate-400">Pihak Asal</p></div>
              <div><p class="text-slate-400">Diterima Oleh,</p><div class="mx-auto mt-12 max-w-[180px] border-t border-dashed border-slate-400 pt-2 font-semibold">{{ bastMutation.targetPic }}</div><p class="text-xs text-slate-400">Pihak Penerima</p></div>
              <div><p class="text-slate-400">Diketahui &amp; Diverifikasi,</p><div class="mx-auto mt-12 max-w-[180px] border-t border-dashed border-slate-400 pt-2 font-semibold">IT Department</div><p class="text-xs text-slate-400">Asset Controller</p></div>
            </div>
          </article>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InventoryDatePicker from '@/Components/InventoryDatePicker.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { useGmiitLoading } from '@/Composables/useGmiitLoading.js';
import GmiitLoadingOverlay from '@/Components/GmiitLoadingOverlay.vue';
import {
  ArrowLeftRight,
  ArrowRight,
  Building2,
  Check,
  Circle,
  ClipboardList,
  FileText,
  History,
  MapPin,
  Monitor,
  Package,
  Pencil,
  Plus,
  Printer,
  RefreshCw,
  Search,
  Trash2,
  Warehouse,
  Wrench,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  assets: { type: Array, default: () => [] },
  mutations: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  locations: { type: Array, default: () => [] },
  vlans: { type: Array, default: () => [] },
  employees: { type: Array, default: () => [] },
});
const mutationPageCount = computed(() => Math.max(1, Math.ceil(filteredMutations.value.length / PAGE_SIZE)));
const visibleMutations = computed(() => filteredMutations.value.slice(
  (mutationPage.value - 1) * PAGE_SIZE,
  mutationPage.value * PAGE_SIZE,
));
const mutationsByAssetCode = computed(() => {
  const grouped = new Map();
  for (const mutation of mutations.value) {
    const history = grouped.get(mutation.assetCode) || [];
    history.push(mutation);
    grouped.set(mutation.assetCode, history);
  }
  return grouped;
});

watch([debouncedAssetSearch, categoryFilter, locationFilter, statusFilter], () => {
  assetPage.value = 1;
});
watch([debouncedMutationSearch, mutationTypeFilter], () => {
  mutationPage.value = 1;
});
watch(assetPageCount, (pageCount) => {
  if (assetPage.value > pageCount) assetPage.value = pageCount;
});
watch(mutationPageCount, (pageCount) => {
  if (mutationPage.value > pageCount) mutationPage.value = pageCount;
});

const isLoading = useGmiitLoading();
const assets = computed(() => props.assets);
const mutations = computed(() => props.mutations);
const categories = computed(() => props.categories);
const locations = computed(() => props.locations);
const vlans = computed(() => props.vlans);
const employees = computed(() => props.employees);

const assetStatuses = [
  { value: 'in_use', label: 'In Use (Digunakan)' },
  { value: 'on_progress', label: 'On Progress (Dikerjakan)' },
  { value: 'available', label: 'Available (Gudang IT)' },
  { value: 'maintenance', label: 'Maintenance (Servis)' },
  { value: 'retired', label: 'Retired (Afkir)' },
];

const conditions = ['Baik / Normal', 'Rusak Ringan (Servis)', 'Rusak Berat'];

const mutationTypes = [
  { value: 'new_placement', label: 'Penempatan Baru (Dari Gudang IT ke User/Area)' },
  { value: 'transfer', label: 'Mutasi Antar Lokasi / PIC' },
  { value: 'return', label: 'Tarik / Retur ke Gudang IT (Stok)' },
  { value: 'maintenance', label: 'Kirim Servis / Maintenance' },
];

const activeTab = ref('assets');
const assetSearch = ref('');
const categoryFilter = ref('');
const locationFilter = ref('');
const statusFilter = ref('');
const mutationSearch = ref('');
const mutationTypeFilter = ref('');
const debouncedAssetSearch = useDebouncedValue(assetSearch);
const debouncedMutationSearch = useDebouncedValue(mutationSearch);
const PAGE_SIZE = 50;
const assetPage = ref(1);
const mutationPage = ref(1);
const assetModalOpen = ref(false);
const editingAsset = ref(null);
const mutationModalOpen = ref(false);
const historyAsset = ref(null);
const bastMutation = ref(null);
const page = usePage();
const flashError = computed(() => page.props.flash?.error || '');
const flashSuccess = computed(() => page.props.flash?.success || '');
const hasIpAssets = computed(() => assets.value.some((asset) => Boolean(asset.ipAddress)));

const assetForm = useForm({
  asset_code: '',
  category_id: '',
  name: '',
  specification: '',
  serial_number: '',
  acquired_at: todayInputValue(),
  warranty_until: '',
  location_id: '',
  employee_id: '',
  ip_address: '',
  vlan_id: '',
});
const reachabilityCheckForm = useForm({});

const mutationForm = useForm({
  asset_id: '',
  mutation_type: 'transfer',
  target_location_id: '',
  target_employee_id: '',
  mutation_date: todayInputValue(),
  condition: conditions[0],
  new_status: 'in_use',
  reason: '',
});

const filteredAssets = computed(() => {
  const search = debouncedAssetSearch.value.trim().toLowerCase();
  return assets.value.filter((asset) => {
    const matchesSearch = !search || [
      asset.code,
      asset.name,
      asset.category,
      asset.serial,
      asset.specification,
      asset.pic,
      asset.ipAddress,
      asset.vlanName,
    ].some((value) => String(value || '').toLowerCase().includes(search));
    return matchesSearch
      && (!categoryFilter.value || asset.category === categoryFilter.value)
      && (!locationFilter.value || asset.location === locationFilter.value)
      && (!statusFilter.value || asset.status === statusFilter.value);
  });
});
const assetPageCount = computed(() => Math.max(1, Math.ceil(filteredAssets.value.length / PAGE_SIZE)));
const visibleAssets = computed(() => filteredAssets.value.slice(
  (assetPage.value - 1) * PAGE_SIZE,
  assetPage.value * PAGE_SIZE,
));

const filteredMutations = computed(() => {
  const search = debouncedMutationSearch.value.trim().toLowerCase();
  return mutations.value.filter((mutation) => {
    const matchesSearch = !search || [
      mutation.document,
      mutation.assetCode,
      mutation.assetName,
      mutation.sourceLocation,
      mutation.sourcePic,
      mutation.targetLocation,
      mutation.targetPic,
      mutation.reason,
    ].some((value) => String(value || '').toLowerCase().includes(search));
    return matchesSearch && (!mutationTypeFilter.value || mutation.type === mutationTypeFilter.value);
  });
});

const metrics = computed(() => [
  { label: 'Total Aset', value: assets.value.length, description: 'Unit terdaftar di sistem', icon: Package, iconClass: 'bg-slate-100 text-slate-600', valueClass: 'text-slate-800' },
  { label: 'Digunakan', value: assets.value.filter((asset) => asset.status === 'in_use').length, description: 'Aktif di user / area', icon: Monitor, iconClass: 'bg-emerald-50 text-emerald-600', valueClass: 'text-emerald-600' },
  { label: 'Stok Gudang IT', value: assets.value.filter((asset) => asset.status === 'available').length, description: 'Siap pakai / cadangan', icon: Warehouse, iconClass: 'bg-sky-50 text-sky-600', valueClass: 'text-sky-600' },
  { label: 'Maintenance', value: assets.value.filter((asset) => asset.status === 'maintenance').length, description: 'Servis / pengecekan IT', icon: Wrench, iconClass: 'bg-amber-50 text-amber-600', valueClass: 'text-amber-600' },
  { label: 'Mutasi Tercatat', value: mutations.value.length, description: 'Perpindahan & BAST', icon: ArrowLeftRight, iconClass: 'bg-orange-50 text-orange-500', valueClass: 'text-orange-500' },
]);

const selectedMutationAsset = computed(() => (
  assets.value.find((asset) => String(asset.id) === String(mutationForm.asset_id)) || null
));
const sourceLocation = computed(() => selectedMutationAsset.value?.location || '-');
const sourcePic = computed(() => selectedMutationAsset.value?.pic || '-');
const targetPic = computed(() => {
  if (mutationForm.mutation_type === 'return') return 'Stok Gudang IT';
  if (mutationForm.mutation_type === 'maintenance') return 'Teknisi IT (Vendor Servis)';
  return employees.value.find((employee) => String(employee.id) === String(mutationForm.target_employee_id))?.label || '';
});

function todayInputValue() {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${now.getFullYear()}-${month}-${day}`;
}

function findAsset(code) {
  return assets.value.find((asset) => asset.code === code) || null;
}

function historyFor(asset) {
  return mutationsByAssetCode.value.get(asset.code) || [];
}

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

function reachabilityLabel(status) {
  return {
    online: 'Online',
    offline: 'Offline',
    unknown: 'Belum dicek',
  }[status] || 'Belum dicek';
}

function reachabilityClasses(status) {
  return {
    online: 'bg-emerald-50 text-emerald-700',
    offline: 'bg-rose-50 text-rose-700',
    unknown: 'bg-slate-100 text-slate-500',
  }[status] || 'bg-slate-100 text-slate-500';
}

function statusLabel(status) {
  return assetStatuses.find((item) => item.value === status)?.label.split(' (')[0] || status;
}

function statusClasses(status) {
  return {
    in_use: 'bg-emerald-50 text-emerald-700',
    on_progress: 'bg-violet-50 text-violet-700',
    available: 'bg-sky-50 text-sky-700',
    maintenance: 'bg-amber-50 text-amber-700',
    retired: 'bg-slate-100 text-slate-500',
  }[status] || 'bg-slate-100 text-slate-600';
}

function mutationTypeLabel(type) {
  return mutationTypes.find((item) => item.value === type)?.label.replace(/\s*\(.*\)$/, '') || type;
}

function mutationTypeClasses(type) {
  if (type === 'new_placement') return 'bg-emerald-50 text-emerald-700';
  if (type === 'maintenance') return 'bg-amber-50 text-amber-700';
  if (type === 'return') return 'bg-sky-50 text-sky-700';
  return 'bg-orange-50 text-orange-600';
}

function nextAssetCode(category) {
  const prefix = category?.asset_code_prefix || '';
  const lastNumber = assets.value.reduce((highest, asset) => {
    if (!asset.code.startsWith(prefix)) return highest;
    const sequence = Number(asset.code.slice(prefix.length));
    return Number.isInteger(sequence) ? Math.max(highest, sequence) : highest;
  }, 0);

  return `${prefix}${String(lastNumber + 1).padStart(3, '0')}`;
}

function defaultLocationId() {
  return locations.value.find((location) => location.name === 'Gudang IT (Stok & Spare)')?.id
    || locations.value[0]?.id
    || '';
}

function handleAssetCategoryChange() {
  if (editingAsset.value) return;
  const category = categories.value.find((item) => String(item.id) === String(assetForm.category_id));
  assetForm.asset_code = nextAssetCode(category);
}

function hasId(items, id) {
  return items.some((item) => String(item.id) === String(id));
}

function openAssetModal() {
  editingAsset.value = null;
  assetForm.reset();
  assetForm.clearErrors();
  const category = categories.value[0];
  Object.assign(assetForm, {
    asset_code: nextAssetCode(category),
    category_id: category?.id || '',
    name: '',
    specification: '',
    serial_number: '',
    acquired_at: todayInputValue(),
    warranty_until: '',
    location_id: defaultLocationId(),
    employee_id: '',
    ip_address: '',
    vlan_id: '',
  });
  assetModalOpen.value = true;
}

function openEditAsset(asset) {
  editingAsset.value = asset;
  assetForm.reset();
  assetForm.clearErrors();
  Object.assign(assetForm, {
    asset_code: asset.code,
    category_id: asset.categoryId,
    name: asset.name,
    specification: asset.specification,
    serial_number: asset.serial,
    acquired_at: asset.acquiredAt || todayInputValue(),
    warranty_until: asset.warrantyUntil || '',
    location_id: asset.locationId,
    employee_id: asset.employeeId || '',
    ip_address: asset.ipAddress || '',
    vlan_id: asset.vlanId || '',
  });
  assetModalOpen.value = true;
}

function saveAsset() {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      assetModalOpen.value = false;
      editingAsset.value = null;
      assetForm.reset();
    },
  };

  if (editingAsset.value) {
    assetForm.put(`/gmiit/inventaris/assets/${editingAsset.value.id}`, options);
  } else {
    assetForm.post('/gmiit/inventaris/assets', options);
  }
}

async function destroyAsset(asset) {
  if (asset.mutationCount > 0) return;

  const confirmed = await swalConfirm({
    title: 'Hapus Aset',
    text: `Hapus aset "${asset.code} — ${asset.name}"? Data ini tidak bisa dipulihkan.`,
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });
  if (!confirmed) return;

  router.delete(`/gmiit/inventaris/assets/${asset.id}`, { preserveScroll: true });
}

function checkReachability() {
  reachabilityCheckForm.post('/gmiit/inventaris/check-reachability', {
    preserveScroll: true,
  });
}

function openMutation(asset = null) {
  mutationForm.reset();
  mutationForm.clearErrors();
  Object.assign(mutationForm, {
    asset_id: asset?.id || '',
    mutation_type: 'transfer',
    target_location_id: '',
    target_employee_id: '',
    mutation_date: todayInputValue(),
    condition: asset?.condition || conditions[0],
    new_status: asset?.status || 'in_use',
    reason: '',
  });
  mutationModalOpen.value = true;
}

function handleMutationTypeChange() {
  if (mutationForm.mutation_type === 'return') {
    mutationForm.target_location_id = locations.value.find((location) => location.name === 'Gudang IT (Stok & Spare)')?.id || '';
    mutationForm.target_employee_id = '';
    mutationForm.new_status = 'available';
  } else if (mutationForm.mutation_type === 'maintenance') {
    mutationForm.target_location_id = locations.value.find((location) => location.name === 'Workshop IT / Vendor Servis')?.id || '';
    mutationForm.target_employee_id = '';
    mutationForm.new_status = 'maintenance';
  } else {
    mutationForm.target_location_id = '';
    mutationForm.target_employee_id = '';
    mutationForm.new_status = 'in_use';
  }
}

function saveMutation() {
  mutationForm.post('/gmiit/inventaris/mutations', {
    preserveScroll: true,
    onSuccess: () => {
      mutationModalOpen.value = false;
      mutationForm.reset();
    },
  });
}

function openHistory(asset) {
  historyAsset.value = asset;
}

function openBast(mutation) {
  bastMutation.value = mutation;
}

function printBast() {
  window.print();
}
</script>

<style>
.inventory-page {
  zoom: 0.78;
}

.inventory-page button,
.inventory-page select {
  cursor: pointer;
}

.inventory-page select {
  color: #1e293b;
  color-scheme: light;
}

.inventory-page select option {
  color: #1e293b;
  background-color: #fff;
}

.inventory-page .asset-modal-form input,
.inventory-page .asset-modal-form select,
.inventory-page .asset-modal-form textarea {
  color: #1e293b;
  background-color: #fff;
}

.inventory-page .asset-modal-form input::placeholder,
.inventory-page .asset-modal-form textarea::placeholder {
  color: #94a3b8;
  opacity: 1;
}

.inventory-page .mutation-modal-form input:not([readonly]),
.inventory-page .mutation-modal-form textarea {
  color: #1e293b;
  background-color: #fff;
}

.inventory-page .mutation-modal-form input:not([readonly])::placeholder,
.inventory-page .mutation-modal-form textarea::placeholder {
  color: #94a3b8;
  opacity: 1;
}

@media print {
  .inventory-page {
    zoom: 1;
  }

  body * {
    visibility: hidden !important;
  }

  #bast-printable,
  #bast-printable * {
    visibility: visible !important;
  }

  #bast-printable {
    position: fixed !important;
    inset: 0 !important;
    width: 100% !important;
    max-height: none !important;
    overflow: visible !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }
}
</style>
