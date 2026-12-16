<template>
  <AppLayout>
    <div v-if="!dashboardAccess.view" class="dashboard-launch">
      <header class="dashboard-launch__header">
        <div class="dashboard-launch__brand">
          <div class="dashboard-launch__brand-icon">
            <Layers aria-hidden="true" />
          </div>
          <div>
            <div class="dashboard-launch__brand-name">Portal Dashboard</div>
          </div>
        </div>
        <div class="dashboard-launch__status">
          <span class="dashboard-launch__status-dot"></span>
          <span>Status Infrastruktur: <strong>Optimal</strong></span>
        </div>
      </header>

      <main class="dashboard-launch__main">
        <div class="dashboard-launch__badge">
          <span class="dashboard-launch__badge-dot"></span>
          SEGERA HADIR
        </div>
        <h1>Peluncuran dashboard portal sedang dalam tahap pembaruan.</h1>

        <section class="dashboard-launch__progress" aria-label="Progres kesiapan peluncuran">
          <div class="dashboard-launch__progress-heading">
            <div class="dashboard-launch__progress-label">
              <Rocket aria-hidden="true" />
              <span>Progres Kesiapan Peluncuran</span>
            </div>
            <strong>70%</strong>
          </div>
          <div class="dashboard-launch__progress-track" role="progressbar" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100">
            <span></span>
          </div>
          <div class="dashboard-launch__progress-footer">
            <span>Arsitektur &amp; Keamanan: Selesai</span>
            <span>Tahap Akhir: Pengujian &amp; Optimasi</span>
          </div>
        </section>
      </main>
    </div>

    <div v-else class="dashboard-page min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50 text-slate-800">
        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 lg:px-8">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <Truck class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">ColdChain Inbound / Outbound</h1>
              <p class="mt-1 text-xs text-slate-500 sm:text-sm">Plan IN &amp; OUT &mdash; PT. Golden Multi Indotama</p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <button v-if="dashboardAccess.createInbound" type="button" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700" @click="openActivityModal('inbound')">
              <ArrowDownLeft class="h-4 w-4" aria-hidden="true" /> Catat Inbound
            </button>
            <button v-if="dashboardAccess.createOutbound" type="button" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600" @click="openActivityModal('outbound')">
              <ArrowUpRight class="h-4 w-4" aria-hidden="true" /> Catat Outbound
            </button>
            <button v-if="dashboardAccess.createRepack" type="button" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100" @click="openRepackModal">
              <Layers class="h-4 w-4" aria-hidden="true" /> Jadwal Re-pack
            </button>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <div class="flex items-center justify-between rounded-2xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Inbound</p>
              <p class="mt-2 text-3xl font-bold text-slate-800">{{ inboundCount }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50 p-3 text-emerald-600">
              <ArrowDownLeft class="h-6 w-6" aria-hidden="true" />
            </div>
          </div>
          <div class="flex items-center justify-between rounded-2xl border border-slate-200 border-l-4 border-l-orange-500 bg-white p-5 shadow-sm">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Outbound</p>
              <p class="mt-2 text-3xl font-bold text-slate-800">{{ outboundCount }}</p>
            </div>
            <div class="rounded-xl bg-orange-50 p-3 text-orange-600">
              <ArrowUpRight class="h-6 w-6" aria-hidden="true" />
            </div>
          </div>
          <div class="flex items-center justify-between rounded-2xl border border-slate-200 border-l-4 border-l-sky-500 bg-white p-5 shadow-sm">
            <div>
              <p class="text-sm font-medium text-slate-500">Selesai</p>
              <p class="mt-2 text-3xl font-bold text-slate-800">{{ completedCount }}</p>
            </div>
            <div class="rounded-xl bg-sky-50 p-3 text-sky-600">
              <CheckCircle2 class="h-6 w-6" aria-hidden="true" />
            </div>
          </div>
          <div class="flex items-center justify-between rounded-2xl border border-slate-200 border-l-4 border-l-rose-500 bg-white p-5 shadow-sm">
            <div>
              <p class="text-sm font-medium text-slate-500">Belum Selesai</p>
              <p class="mt-2 text-3xl font-bold text-slate-800">{{ pendingCount }}</p>
            </div>
            <div class="rounded-xl bg-rose-50 p-3 text-rose-600">
              <Clock3 class="h-6 w-6" aria-hidden="true" />
            </div>
          </div>
        </section>

        <section v-if="showFilters" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
          <div class="grid grid-cols-1 gap-3 lg:grid-cols-[repeat(auto-fit,minmax(220px,1fr))]">
            <label v-if="showSearch" class="relative block">
              <span class="sr-only">Cari customer, approval subject, nopol, atau driver</span>
              <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input v-model="search" type="search" placeholder="Cari customer, approval subject, nopol, atau driver..." class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100" />
            </label>
            <select v-if="showActivityFilter" v-model="activityFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-orange-400">
              <option value="">Semua Aktivitas (OUTBOUND &amp; INBOUND)</option>
              <option value="outbound">OUTBOUND (Barang Keluar)</option>
              <option value="inbound">INBOUND (Barang Masuk)</option>
            </select>
            <select v-if="showStatusFilter" v-model="statusFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-orange-400">
              <option value="">Semua Status Loading</option>
              <option v-for="status in loadingStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
          </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 class="font-bold text-slate-800">Jadwal Inbound &amp; Outbound</h2>
              <p class="text-xs text-slate-500">{{ formatDate(dateFilter) }} &middot; {{ visibleActivityCount }} aktivitas ditampilkan</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
              <span class="font-medium">Tanggal</span>
              <input v-model="dateFilter" type="date" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-orange-400" @input="handleDateFilterChange" />
            </label>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[1540px] border-collapse text-left text-sm">
              <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-4">No &amp; Customer</th>
                  <th class="px-5 py-4">Approval Subject</th>
                  <th class="px-5 py-4">Nopol</th>
                  <th class="px-5 py-4">No Container</th>
                  <th class="px-5 py-4">Driver</th>
                  <th class="px-5 py-4">Loading Time</th>
                  <th class="px-5 py-4">Arrival Time</th>
                  <th class="px-5 py-4">Tujuan/Remarks</th>
                  <th class="px-5 py-4">Status Loading</th>
                  <th class="px-5 py-4">Doc Scan</th>
                  <th v-if="dashboardAccess.manageActivities" class="px-5 py-4">Action</th>
                </tr>
              </thead>
              <tbody v-if="visibleActivityCount === 0">
                <tr>
                  <td :colspan="dashboardAccess.manageActivities ? 11 : 10" class="px-5 py-14 text-center text-sm text-slate-500">
                    Belum ada jadwal yang cocok. Gunakan tombol Catat Inbound atau Catat Outbound untuk menambahkan.
                  </td>
                </tr>
              </tbody>
              <tbody v-for="group in activityGroups" :key="group.type" class="divide-y divide-slate-100">
                <template v-if="group.items.length">
                  <tr class="bg-slate-50/70">
                    <td :colspan="dashboardAccess.manageActivities ? 11 : 10" class="px-5 py-2 text-xs font-bold uppercase tracking-wide" :class="group.type === 'outbound' ? 'text-orange-600' : 'text-emerald-700'">
                      <span class="inline-flex items-center gap-1.5">
                        <ArrowUpRight v-if="group.type === 'outbound'" class="h-4 w-4" aria-hidden="true" />
                        <ArrowDownLeft v-else class="h-4 w-4" aria-hidden="true" />
                        {{ group.type === 'outbound' ? 'Outbound (Barang Keluar)' : 'Inbound (Barang Masuk)' }}
                      </span>
                    </td>
                  </tr>
                  <tr v-for="activity in group.items" :key="activity.id" class="align-top transition hover:bg-orange-50/30">
                    <td class="min-w-[220px] px-5 py-3">
                      <p class="font-semibold text-slate-800">{{ activity.customerName }}</p>
                    </td>
                    <td class="max-w-[200px] px-5 py-3 text-slate-700">{{ activity.approvalSubject || '-' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ activity.vehicleNumber || '-' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ activity.containerNumber || '-' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ activity.driver || '-' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                      {{ activity.loadingStart || '--:--' }} - {{ activity.loadingFinish || '--:--' }}
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                      {{ formatDateTime(activity.arrivalTime) }}
                    </td>
                    <td class="max-w-[200px] px-5 py-3 text-slate-700">
                      {{ group.type === 'outbound' ? activity.destination || '-' : activity.remarks || '-' }}
                    </td>
                    <td class="whitespace-nowrap px-5 py-3">
                      <span class="rounded-md px-2.5 py-1 text-xs font-bold" :class="loadingStatusClasses(activity.loadingStatus)">
                        {{ loadingStatusLabel(activity.loadingStatus) }}
                      </span>
                    </td>
                    <td class="whitespace-nowrap px-5 py-3">
                      <span v-if="activity.docScanStatus === 'done_scan_upload'" class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white">DONE SCAN &amp; UPLOAD</span>
                      <span v-else class="text-xs text-slate-400">-</span>
                    </td>
                    <td v-if="dashboardAccess.manageActivities" class="whitespace-nowrap px-5 py-3">
                      <div class="flex items-center gap-2">
                        <button type="button" :aria-label="`Edit aktivitas ${activity.customerName}`" title="Edit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-1.5 text-slate-700 transition hover:bg-slate-100" @click="openEditActivity(activity)">
                          <Pencil class="h-4 w-4" aria-hidden="true" />
                        </button>
                        <button type="button" :aria-label="`Hapus aktivitas ${activity.customerName}`" title="Hapus" class="inline-flex items-center justify-center rounded-lg border border-rose-200 p-1.5 text-rose-700 transition hover:bg-rose-50" @click="requestDeleteActivity(activity)">
                          <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </button>
                      </div>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </section>

        <section v-if="dashboardAccess.viewRepackSchedule" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
              <Layers class="h-5 w-5 text-orange-500" aria-hidden="true" />
              <div>
                <h2 class="font-bold uppercase tracking-wide text-slate-800">Jadwal Re-pack Shift &mdash; {{ formatDate(dateFilter) }}</h2>
                <p class="text-xs text-slate-500">{{ repackShifts.length }} shift operasional</p>
              </div>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] border-collapse text-left text-sm">
              <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-4">No</th>
                  <th class="px-5 py-4">Customer</th>
                  <th class="px-5 py-4">Approval Subject</th>
                  <th class="px-5 py-4">Job</th>
                  <th class="px-5 py-4">Item</th>
                  <th class="px-5 py-4">Shift &amp; Waktu</th>
                  <th class="px-5 py-4">PIC</th>
                  <th class="px-5 py-4">Status</th>
                  <th class="px-5 py-4">Doc Scan</th>
                  <th v-if="dashboardAccess.manageRepackShifts" class="px-5 py-4">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-if="repackShifts.length === 0">
                  <td :colspan="dashboardAccess.manageRepackShifts ? 10 : 9" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada jadwal Re-pack untuk tanggal ini.</td>
                </tr>
                <tr v-for="(shift, index) in repackShifts" :key="shift.id" class="align-top transition hover:bg-orange-50/30">
                  <td class="px-5 py-4 text-slate-500">{{ index + 1 }}</td>
                  <td class="px-5 py-4 font-medium">{{ shift.customerName }}</td>
                  <td class="max-w-[200px] px-5 py-4">{{ shift.approvalSubject || '-' }}</td>
                  <td class="px-5 py-4">{{ shift.job }}</td>
                  <td class="px-5 py-4 font-mono text-xs">{{ shift.item }}</td>
                  <td class="whitespace-nowrap px-5 py-4">Shift {{ shift.shiftNumber }} <span class="font-mono text-xs text-slate-500">({{ shift.startTime }} - {{ shift.endTime }})</span></td>
                  <td class="px-5 py-4">{{ shift.pic }}</td>
                  <td class="px-5 py-4">
                    <span class="rounded-md px-2.5 py-1 text-xs font-bold" :class="repackStatusClasses(shift.status)">{{ repackStatusLabel(shift.status) }}</span>
                  </td>
                  <td class="px-5 py-4">
                    <span v-if="shift.docScanStatus === 'done_scan_upload'" class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white">DONE SCAN</span>
                    <span v-else class="text-xs text-slate-400">-</span>
                  </td>
                  <td v-if="dashboardAccess.manageRepackShifts" class="whitespace-nowrap px-5 py-4">
                    <div class="flex items-center gap-2">
                      <button type="button" :aria-label="`Edit jadwal Re-pack ${shift.customerName}`" title="Edit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 transition hover:bg-slate-100" @click="openEditRepack(shift)">
                        <Pencil class="h-4 w-4" aria-hidden="true" />
                      </button>
                      <button type="button" :aria-label="`Hapus jadwal Re-pack ${shift.customerName}`" title="Hapus" class="inline-flex items-center justify-center rounded-lg border border-rose-200 p-2 text-rose-700 transition hover:bg-rose-50" @click="pendingDeleteRepack = shift">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>

      <div v-if="showActivityModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
        <section class="my-auto w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
          <header class="flex items-start justify-between gap-4 rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div>
              <h2 class="text-lg font-bold">{{ editingActivityId ? 'Edit Plan' : 'Catat Plan' }} {{ activityForm.activity_type === 'inbound' ? 'Inbound' : 'Outbound' }}</h2>
              <p class="mt-1 text-sm text-slate-300">Customer dipilih dari master data customer aktif.</p>
            </div>
            <button type="button" aria-label="Tutup" class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white" @click="closeActivityModal">
              <X class="h-5 w-5" aria-hidden="true" />
            </button>
          </header>

          <div class="p-5 sm:p-6">
            <div v-if="customers.length === 0" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
              Belum ada customer aktif di master data. Aktifkan atau tambahkan customer terlebih dahulu.
            </div>

            <form class="space-y-4" @submit.prevent="submitActivity">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Customer <span class="text-rose-500">*</span>
                <SearchableSelect
                  class="mt-1 rounded-xl focus-within:ring-2 focus-within:ring-orange-100"
                  v-model="activityForm.customer_id"
                  :options="customers"
                  option-value="id"
                  option-label="name"
                  placeholder="Ketik untuk mencari customer..."
                  empty-label="Pilih customer dari master data"
                  variant="light"
                  keep-rounded
                  required
                  :disabled="customers.length === 0"
                  input-class="form-input rounded-l-xl rounded-r-none border-r-0 border-slate-200 py-3 text-sm"
                  button-class="rounded-l-none rounded-r-xl border-l-0 border-slate-200"
                  menu-class="rounded-b-xl border-slate-200"
                  option-class="hover:bg-orange-50"
                />
                <span v-if="activityForm.errors.customer_id" class="form-error">{{ activityForm.errors.customer_id }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Approval Subject
                <SearchableSelect
                  v-model="activityForm.approval_subject"
                  class="mt-1 rounded-xl focus-within:ring-2 focus-within:ring-orange-100"
                  :options="approvalSubjects"
                  option-value="approvalSubject"
                  option-label="approvalSubject"
                  :option-search-fields="['contactName', 'vehicleNumber', 'containerNumber', 'driver']"
                  placeholder="Cari Approval Subject dari Odoo..."
                  empty-label="Tanpa Approval Subject"
                  variant="light"
                  keep-rounded
                  :disabled="isLoadingApprovalSubjects"
                  input-class="form-input rounded-l-xl rounded-r-none border-r-0 border-slate-200 py-3 text-sm"
                  button-class="rounded-l-none rounded-r-xl border-l-0 border-slate-200"
                  menu-class="rounded-b-xl border-slate-200"
                  option-class="hover:bg-orange-50"
                  @update:model-value="applyActivityApproval"
                >
                  <template #option="{ option }">
                    <div class="flex flex-col gap-0.5">
                      <span class="font-medium">{{ option.approvalSubject }}</span>
                      <span class="text-xs text-slate-500">{{ option.contactName || 'Contact belum diisi' }}</span>
                    </div>
                  </template>
                </SearchableSelect>
                <span v-if="isLoadingApprovalSubjects" class="mt-1 block text-xs text-slate-500">Memuat daftar Approval dari Odoo...</span>
                <span v-else-if="approvalSubjectsError" class="mt-1 flex items-center gap-2 text-xs text-rose-600" role="alert">
                  {{ approvalSubjectsError }}
                  <button type="button" class="font-semibold underline" @click="loadApprovalSubjects(true)">Coba lagi</button>
                </span>
                <span v-else-if="approvalSubjectNotice" class="mt-1 block text-xs text-amber-700" role="status">{{ approvalSubjectNotice }}</span>
                <span v-else-if="approvalSubjectsLoaded" class="mt-1 flex items-center gap-2 text-xs text-slate-500">
                  Subject belum ada di daftar?
                  <button type="button" class="font-semibold text-orange-700 underline" @click="loadApprovalSubjects(true)">Perbarui dari Odoo</button>
                </span>
                <span v-if="activityForm.errors.approval_subject" class="form-error">{{ activityForm.errors.approval_subject }}</span>
              </label>
              <label v-if="activityForm.activity_type === 'outbound'" class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Tujuan <span class="text-rose-500">*</span>
                <input v-model="activityForm.destination" type="text" maxlength="255" class="form-input mt-1" placeholder="Nama tujuan / outlet" required />
                <span v-if="activityForm.errors.destination" class="form-error">{{ activityForm.errors.destination }}</span>
              </label>
              <label v-else class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Remarks
                <textarea v-model="activityForm.remarks" rows="2" maxlength="5000" class="form-input mt-1" placeholder="Tambahkan remarks (opsional)"></textarea>
                <span v-if="activityForm.errors.remarks" class="form-error">{{ activityForm.errors.remarks }}</span>
              </label>
              <label v-if="editingActivityId" class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Change Plan
                <select v-model="activityForm.change_plan" class="form-input mt-1" @change="handleChangePlan">
                  <option value="">-- Pilih --</option>
                  <option value="cancel">Cancel</option>
                  <option value="next_day">Next Day</option>
                </select>
                <span v-if="activityForm.errors.change_plan" class="form-error">{{ activityForm.errors.change_plan }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Doc Scan
                <select v-model="activityForm.doc_scan_status" class="form-input mt-1">
                  <option value="pending">Belum scan / upload</option>
                  <option value="done_scan_upload">DONE SCAN &amp; UPLOAD</option>
                </select>
                <span v-if="activityForm.errors.doc_scan_status" class="form-error">{{ activityForm.errors.doc_scan_status }}</span>
              </label>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="closeActivityModal">Batal</button>
              <button type="submit" class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-bold text-white hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60" :disabled="activityForm.processing || customers.length === 0">
                {{ activityForm.processing ? 'Menyimpan...' : (editingActivityId ? 'Simpan Perubahan' : 'Simpan Transaksi') }}
              </button>
            </div>
            </form>
          </div>
        </section>
      </div>

      <div v-if="showRepackModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4">
        <section class="my-auto w-full max-w-xl rounded-2xl bg-white shadow-2xl">
          <header class="flex items-start justify-between gap-4 rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div>
              <h2 class="text-lg font-bold">{{ editingRepackId ? 'Edit Jadwal Re-pack Shift' : 'Tambah Jadwal Re-pack Shift' }}</h2>
              <p class="mt-1 text-sm text-slate-300">{{ editingRepackId ? 'Customer jadwal ini tidak dapat diubah.' : 'Customer jadwal baru ditetapkan ke Citra Rasa Makmur Investindo.' }}</p>
            </div>
            <button type="button" aria-label="Tutup" class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white" @click="closeRepackModal">
              <X class="h-5 w-5" aria-hidden="true" />
            </button>
          </header>

          <form class="space-y-4 p-5 sm:p-6" @submit.prevent="submitRepack">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Customer <span class="text-rose-500">*</span>
                <input type="text" :value="repackCustomerName" class="form-input mt-1 bg-slate-100 text-slate-600" readonly aria-readonly="true" />
                <span v-if="repackForm.errors.customer_id" class="form-error">{{ repackForm.errors.customer_id }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Approval Subject
                <input v-model="repackForm.approval_subject" type="text" maxlength="255" class="form-input mt-1" placeholder="Subjek approval (opsional)" />
                <span v-if="repackForm.errors.approval_subject" class="form-error">{{ repackForm.errors.approval_subject }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Job <span class="text-rose-500">*</span>
                <input v-model="repackForm.job" type="text" maxlength="100" class="form-input mt-1" placeholder="Re-pack" required />
                <span v-if="repackForm.errors.job" class="form-error">{{ repackForm.errors.job }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Item <span class="text-rose-500">*</span>
                <input v-model="repackForm.item" type="text" maxlength="255" class="form-input mt-1" placeholder="Nama item" required />
                <span v-if="repackForm.errors.item" class="form-error">{{ repackForm.errors.item }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Shift <span class="text-rose-500">*</span>
                <select v-model="repackForm.shift_number" class="form-input mt-1">
                  <option value="1">Shift 1</option>
                  <option value="2">Shift 2</option>
                  <option value="3">Shift 3</option>
                </select>
                <span v-if="repackForm.errors.shift_number" class="form-error">{{ repackForm.errors.shift_number }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Status <span class="text-rose-500">*</span>
                <select v-model="repackForm.status" class="form-input mt-1">
                  <option value="waiting">WAITING</option>
                  <option value="in_progress">PROSES</option>
                  <option value="done">DONE</option>
                </select>
                <span v-if="repackForm.errors.status" class="form-error">{{ repackForm.errors.status }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Jam Mulai <span class="text-rose-500">*</span>
                <input v-model="repackForm.start_time" type="time" class="form-input mt-1" required />
                <span v-if="repackForm.errors.start_time" class="form-error">{{ repackForm.errors.start_time }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700">
                Jam Selesai <span class="text-rose-500">*</span>
                <input v-model="repackForm.end_time" type="time" class="form-input mt-1" required />
                <span v-if="repackForm.errors.end_time" class="form-error">{{ repackForm.errors.end_time }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                PIC <span class="text-rose-500">*</span>
                <input v-model="repackForm.pic" type="text" maxlength="255" class="form-input mt-1" placeholder="Nama PIC" required />
                <span v-if="repackForm.errors.pic" class="form-error">{{ repackForm.errors.pic }}</span>
              </label>
              <label class="block text-sm font-medium text-slate-700 sm:col-span-2">
                Doc Scan
                <select v-model="repackForm.doc_scan_status" class="form-input mt-1">
                  <option value="pending">Belum scan / upload</option>
                  <option value="done_scan_upload">DONE SCAN &amp; UPLOAD</option>
                </select>
                <span v-if="repackForm.errors.doc_scan_status" class="form-error">{{ repackForm.errors.doc_scan_status }}</span>
              </label>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="closeRepackModal">Batal</button>
              <button type="submit" class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-bold text-white hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60" :disabled="repackForm.processing || !repackForm.customer_id">
                {{ repackForm.processing ? 'Menyimpan...' : (editingRepackId ? 'Simpan Perubahan' : 'Simpan Jadwal') }}
              </button>
            </div>
          </form>
        </section>
      </div>

      <div v-if="pendingDeleteRepack" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4">
        <section role="dialog" aria-modal="true" aria-labelledby="delete-repack-title" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center gap-3 bg-rose-50 px-6 py-5">
            <div class="rounded-xl bg-rose-100 p-2 text-rose-600">
              <Trash2 class="h-5 w-5" aria-hidden="true" />
            </div>
            <h2 id="delete-repack-title" class="text-lg font-bold text-slate-800">Konfirmasi Hapus</h2>
          </header>
          <div class="p-6">
            <p class="text-sm text-slate-600">
              Hapus jadwal Re-pack untuk customer <span class="font-semibold text-slate-800">{{ pendingDeleteRepack.customerName }}</span>? Tindakan ini tidak dapat dibatalkan.
            </p>
            <div class="mt-6 flex justify-end gap-2">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60" :disabled="isDeletingRepack" @click="closeDeleteRepackModal">
                Batal
              </button>
              <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60" :disabled="isDeletingRepack" @click="confirmDeleteRepack">
                <Trash2 class="h-4 w-4" aria-hidden="true" />
                {{ isDeletingRepack ? 'Menghapus...' : 'Hapus Jadwal' }}
              </button>
            </div>
          </div>
        </section>
      </div>

      <div v-if="pendingDeleteActivity" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4">
        <section role="dialog" aria-modal="true" aria-labelledby="delete-activity-title" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
          <header class="flex items-center gap-3 bg-rose-50 px-6 py-5">
            <div class="rounded-xl bg-rose-100 p-2 text-rose-600">
              <Trash2 class="h-5 w-5" aria-hidden="true" />
            </div>
            <h2 id="delete-activity-title" class="text-lg font-bold text-slate-800">Konfirmasi Hapus</h2>
          </header>
          <div class="p-6">
            <p class="text-sm text-slate-600">
              Hapus aktivitas untuk customer <span class="font-semibold text-slate-800">{{ pendingDeleteActivity.customerName }}</span>? Tindakan ini tidak dapat dibatalkan.
            </p>
            <div class="mt-6 flex justify-end gap-2">
              <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60" :disabled="isDeletingActivity" @click="closeDeleteModal">
                Batal
              </button>
              <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60" :disabled="isDeletingActivity" @click="confirmDeleteActivity">
                <Trash2 class="h-4 w-4" aria-hidden="true" />
                {{ isDeletingActivity ? 'Menghapus...' : 'Hapus Aktivitas' }}
              </button>
            </div>
          </div>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
  ArrowDownLeft,
  ArrowUpRight,
  CheckCircle2,
  Clock3,
  Layers,
  Pencil,
  Rocket,
  Search,
  Trash2,
  Truck,
  X,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
  customers: { type: Array, default: () => [] },
  activities: { type: Array, default: () => [] },
  repackShifts: { type: Array, default: () => [] },
  approvalSubjectsUrl: { type: String, default: '' },
  activityRefreshUrl: { type: String, default: '' },
  filters: { type: Object, default: () => ({ date: '' }) },
  dashboardAccess: { type: Object, default: () => ({}) },
});

const dashboardAccess = {
  view: false,
  createInbound: false,
  createOutbound: false,
  createRepack: false,
  manageActivities: false,
  manageRepackShifts: false,
  viewRepackSchedule: false,
  hideSearch: false,
  hideActivityFilter: false,
  hideStatusFilter: false,
  ...props.dashboardAccess,
};
const showSearch = !dashboardAccess.hideSearch;
const showActivityFilter = !dashboardAccess.hideActivityFilter;
const showStatusFilter = !dashboardAccess.hideStatusFilter;
const showFilters = showSearch || showActivityFilter || showStatusFilter;
const dateFilter = ref(props.filters.date);
const activities = ref(props.activities);
const search = ref('');
const activityFilter = ref('');
const statusFilter = ref('');
const showActivityModal = ref(false);
const showRepackModal = ref(false);
const editingActivityId = ref(null);
const editingRepackId = ref(null);
const approvalSubjects = ref([]);
const isLoadingApprovalSubjects = ref(false);
const approvalSubjectsLoaded = ref(false);
const approvalSubjectsError = ref('');
const approvalSubjectNotice = ref('');
const pendingDeleteActivity = ref(null);
const isDeletingActivity = ref(false);
const pendingDeleteRepack = ref(null);
const isDeletingRepack = ref(false);
const repackCustomerName = ref('');

const loadingStatuses = [
  { value: 'belum_merapat', label: 'BELUM MERAPAT' },
  { value: 'waiting_loading', label: 'WAITING LOADING' },
  { value: 'loading', label: 'LOADING' },
  { value: 'done', label: 'DONE' },
  { value: 'cancel', label: 'CANCEL' },
  { value: 'next_day', label: 'NEXT DAY' },
];

const activityForm = useForm({
  activity_date: props.filters.date,
  activity_type: 'outbound',
  loading_status: 'belum_merapat',
  customer_id: '',
  vehicle_number: '',
  container_number: '',
  driver: '',
  loading_start: '',
  loading_finish: '',
  arrival_time: '',
  destination: '',
  remarks: '',
  approval_subject: '',
  change_plan: '',
  doc_scan_status: 'pending',
  pallet_count: 0,
  net_weight_kg: 0,
});
const hasActivityApprovalSubject = computed(() => String(activityForm.approval_subject || '').trim() !== '');
const availableLoadingStatuses = computed(() => hasActivityApprovalSubject.value
  ? loadingStatuses
  : loadingStatuses.filter((status) => status.value !== 'waiting_loading'));

const repackForm = useForm({
  shift_date: props.filters.date,
  customer_id: '',
  approval_subject: '',
  job: 'Re-pack',
  item: '',
  shift_number: '1',
  start_time: '',
  end_time: '',
  pic: '',
  status: 'waiting',
  doc_scan_status: 'pending',
});
const fixedRepackCustomer = computed(() => props.customers.find((customer) =>
  String(customer.name || '').trim().toLowerCase() === 'citra rasa makmur investindo'));

watch(() => props.filters.date, (date) => {
  dateFilter.value = date;
  activityForm.activity_date = date;
  repackForm.shift_date = date;
});

watch(() => props.activities, (nextActivities) => {
  activities.value = nextActivities;
});

watch(
  () => [activityForm.approval_subject, activityForm.loading_start, activityForm.loading_finish],
  ([approvalSubject, loadingStart, loadingFinish]) => {
    if (!String(approvalSubject || '').trim()) return;

    activityForm.loading_status = loadingStart && loadingFinish
      ? 'done'
      : loadingStart
        ? 'loading'
        : 'waiting_loading';
  },
);

const filteredActivities = computed(() => {
  const query = search.value.trim().toLocaleLowerCase();
  return activities.value.filter((activity) => {
    const matchesType = !activityFilter.value || activity.activityType === activityFilter.value;
    const matchesStatus = !statusFilter.value || activity.loadingStatus === statusFilter.value;
    const matchesSearch = !query || [
      activity.customerName,
      activity.approvalSubject,
      activity.vehicleNumber,
      activity.containerNumber,
      activity.driver,
      activity.destination,
    ].some((value) => String(value || '').toLocaleLowerCase().includes(query));
    return matchesType && matchesStatus && matchesSearch;
  });
});

const activityGroups = computed(() => [
  { type: 'outbound', items: filteredActivities.value.filter((activity) => activity.activityType === 'outbound') },
  { type: 'inbound', items: filteredActivities.value.filter((activity) => activity.activityType === 'inbound') },
]);

const visibleActivityCount = computed(() => filteredActivities.value.length);
const inboundCount = computed(() => activities.value.filter((activity) => activity.activityType === 'inbound').length);
const outboundCount = computed(() => activities.value.filter((activity) => activity.activityType === 'outbound').length);
const completedCount = computed(() => activities.value.filter((activity) => activity.loadingStatus === 'done').length);
const pendingCount = computed(() => activities.value.length - completedCount.value);

let activityRefreshTimer = null;
let dayChangeTimer = null;
let activityRefreshController = null;
function todayDate() {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

let currentDay = todayDate();

function syncDashboardDate() {
  const today = todayDate();
  if (currentDay === today) return;
  const wasViewingCurrentDay = dateFilter.value === currentDay;
  currentDay = today;
  if (!wasViewingCurrentDay) return;
  dateFilter.value = today;
  activityForm.activity_date = today;
  repackForm.shift_date = today;
  router.reload({ data: { date: today }, only: ['activities', 'repackShifts', 'filters', 'customers', 'dashboardAccess'], preserveScroll: true });
}

async function refreshActivitiesSilently(requestedDate = dateFilter.value) {
  if (!props.activityRefreshUrl) return;

  activityRefreshController?.abort();
  const controller = new AbortController();
  activityRefreshController = controller;
  try {
    const url = new URL(props.activityRefreshUrl, window.location.origin);
    url.searchParams.set('date', requestedDate);
    const response = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
      cache: 'no-store',
      signal: controller.signal,
    });
    const result = await response.json().catch(() => null);
    if (!response.ok) {
      throw new Error(result?.message || 'Jadwal Dashboard tidak dapat diperbarui.');
    }
    if (!result || !Array.isArray(result.data)) {
      throw new Error('Respons pembaruan Dashboard tidak valid.');
    }

    if (requestedDate === dateFilter.value) {
      activities.value = result.data;
    }
  } catch (error) {
    if (error.name !== 'AbortError') {
      console.error('Background Dashboard activity refresh failed.', error);
    }
  } finally {
    if (activityRefreshController === controller) {
      activityRefreshController = null;
    }
  }
}

onMounted(() => {
  syncDashboardDate();
  if (dashboardAccess.view && props.activityRefreshUrl) {
    activityRefreshTimer = window.setInterval(refreshActivitiesSilently, 30_000);
  }
  dayChangeTimer = window.setInterval(syncDashboardDate, 60_000);
});

onUnmounted(() => {
  activityRefreshController?.abort();
  if (activityRefreshTimer !== null) {
    window.clearInterval(activityRefreshTimer);
  }
  if (dayChangeTimer !== null) {
    window.clearInterval(dayChangeTimer);
  }
});

function handleActivityTypeChange() {
  if (activityForm.activity_type === 'inbound') {
    activityForm.destination = '';
  } else {
    activityForm.remarks = '';
  }
}

function handleDateFilterChange() {
  const date = dateFilter.value || todayDate();
  currentDay = date;
  dateFilter.value = date;
  activityForm.activity_date = date;
  repackForm.shift_date = date;
  void refreshActivitiesSilently(date);
  router.get(route('dashboard'), { date }, {
    only: ['activities', 'repackShifts', 'filters', 'customers', 'dashboardAccess'],
    preserveScroll: true,
    preserveState: true,
    replace: true,
  });
}

function openActivityModal(type) {
  editingActivityId.value = null;
  approvalSubjectNotice.value = '';
  activityForm.reset();
  activityForm.activity_date = dateFilter.value;
  activityForm.activity_type = type;
  activityForm.loading_status = 'belum_merapat';
  activityForm.doc_scan_status = 'pending';
  activityForm.pallet_count = 0;
  activityForm.net_weight_kg = 0;
  showActivityModal.value = true;
  loadApprovalSubjects();
}

function openEditActivity(activity) {
  activityForm.reset();
  approvalSubjectNotice.value = '';
  editingActivityId.value = activity.id;
  activityForm.activity_date = activity.activityDate;
  activityForm.activity_type = activity.activityType;
  activityForm.loading_status = activity.loadingStatus;
  activityForm.customer_id = activity.customerId ? String(activity.customerId) : '';
  activityForm.vehicle_number = activity.vehicleNumber || '';
  activityForm.container_number = activity.containerNumber || '';
  activityForm.driver = activity.driver || '';
  activityForm.loading_start = activity.loadingStart || '';
  activityForm.loading_finish = activity.loadingFinish || '';
  activityForm.arrival_time = activity.arrivalTime || '';
  activityForm.destination = activity.destination || '';
  activityForm.remarks = activity.remarks || '';
  activityForm.approval_subject = activity.approvalSubject || '';
  activityForm.change_plan = activity.changePlan || '';
  activityForm.doc_scan_status = activity.docScanStatus;
  activityForm.pallet_count = activity.palletCount ?? 0;
  activityForm.net_weight_kg = activity.netWeightKg ?? 0;
  showActivityModal.value = true;
  loadApprovalSubjects();
}

async function loadApprovalSubjects(forceRefresh = false) {
  if ((!forceRefresh && approvalSubjectsLoaded.value) || isLoadingApprovalSubjects.value) return;

  isLoadingApprovalSubjects.value = true;
  approvalSubjectsError.value = '';
  try {
    if (!props.approvalSubjectsUrl) {
      throw new Error('URL Approval Subject belum tersedia. Muat ulang halaman lalu coba lagi.');
    }

    const url = forceRefresh
      ? `${props.approvalSubjectsUrl}${props.approvalSubjectsUrl.includes('?') ? '&' : '?'}refresh=1`
      : props.approvalSubjectsUrl;
    const response = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    const result = await response.json().catch(() => null);
    if (!response.ok) {
      throw new Error(result?.message || 'Approval Subject dari Odoo tidak dapat dimuat.');
    }
    if (!result || !Array.isArray(result.data)) {
      throw new Error('Respons data Approval dari Odoo tidak valid.');
    }

    approvalSubjects.value = result.data;
    approvalSubjectsLoaded.value = true;
  } catch (error) {
    approvalSubjectsError.value = error instanceof Error
      ? error.message
      : 'Approval Subject dari Odoo tidak dapat dimuat. Silakan coba lagi.';
  } finally {
    isLoadingApprovalSubjects.value = false;
  }
}

function applyActivityApproval(subject) {
  const approval = approvalSubjects.value.find((item) => item.approvalSubject === subject);
  if (!approval) {
    activityForm.vehicle_number = '';
    activityForm.container_number = '';
    activityForm.driver = '';
    activityForm.loading_start = '';
    activityForm.loading_finish = '';
    activityForm.arrival_time = '';
    activityForm.loading_status = 'belum_merapat';
    approvalSubjectNotice.value = '';
    return;
  }

  const customer = approval.contactId
    ? props.customers.find((item) => String(item.odooId || '').trim() === String(approval.contactId).trim())
    : null;

  activityForm.customer_id = customer ? String(customer.id) : '';
  activityForm.vehicle_number = approval.vehicleNumber || '';
  activityForm.container_number = approval.containerNumber || '';
  activityForm.driver = approval.driver || '';
  activityForm.arrival_time = toDateTimeInput(approval.arrivalTime);
  activityForm.loading_start = toTimeInput(approval.startProcess);
  activityForm.loading_finish = toTimeInput(approval.endProcess);
  approvalSubjectNotice.value = !customer
    ? `Contact "${approval.contactName || 'Odoo'}" belum terhubung ke customer aktif di master data. Silakan pilih customer secara manual.`
    : '';
}

function toDateTimeInput(value) {
  const dateTime = String(value || '').trim();
  const match = dateTime.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/);
  return match ? `${match[1]}T${match[2]}` : '';
}

function toTimeInput(value) {
  const dateTime = String(value || '').trim();
  if (!dateTime) return '';
  const time = dateTime.includes('T') || dateTime.includes(' ')
    ? dateTime.split(/[ T]/)[1] || ''
    : dateTime;
  return time.slice(0, 5);
}

function clearActivityFields() {
  activityForm.approval_subject = '';
  activityForm.vehicle_number = '';
  activityForm.container_number = '';
  activityForm.driver = '';
  activityForm.loading_start = '';
  activityForm.loading_finish = '';
  activityForm.arrival_time = '';
  activityForm.destination = '';
  activityForm.remarks = '';
  approvalSubjectNotice.value = '';
}

function handleChangePlan() {
  if (activityForm.change_plan === 'cancel') {
    clearActivityFields();
    activityForm.loading_status = 'cancel';
  } else if (activityForm.change_plan === 'next_day') {
    const base = activityForm.activity_date || dateFilter.value;
    const [year, month, day] = String(base).split('-').map(Number);
    const d = new Date(Date.UTC(year, month - 1, day + 1));
    if (!Number.isNaN(d.getTime())) {
      activityForm.activity_date = d.toISOString().slice(0, 10);
    }
    activityForm.loading_status = 'next_day';
  }
}

function closeActivityModal() {
  if (!activityForm.processing) {
    showActivityModal.value = false;
    editingActivityId.value = null;
  }
}

function submitActivity() {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      showActivityModal.value = false;
      editingActivityId.value = null;
      activityForm.reset();
    },
  };

  if (editingActivityId.value) {
    activityForm.put(`/dashboard/cold-chain-activities/${editingActivityId.value}`, options);
  } else {
    activityForm.post('/dashboard/cold-chain-activities', options);
  }
}

function requestDeleteActivity(activity) {
  pendingDeleteActivity.value = activity;
}

function closeDeleteModal() {
  if (!isDeletingActivity.value) pendingDeleteActivity.value = null;
}

function confirmDeleteActivity() {
  if (!pendingDeleteActivity.value || isDeletingActivity.value) return;

  const activityId = pendingDeleteActivity.value.id;
  isDeletingActivity.value = true;
  router.delete(`/dashboard/cold-chain-activities/${activityId}`, {
    preserveScroll: true,
    onSuccess: () => {
      pendingDeleteActivity.value = null;
    },
    onFinish: () => {
      isDeletingActivity.value = false;
    },
  });
}

function openRepackModal() {
  editingRepackId.value = null;
  repackForm.reset();
  repackForm.shift_date = dateFilter.value;
  repackCustomerName.value = fixedRepackCustomer.value?.name || 'Citra Rasa Makmur Investindo';
  repackForm.customer_id = fixedRepackCustomer.value ? String(fixedRepackCustomer.value.id) : '';
  repackForm.job = 'Re-pack';
  repackForm.shift_number = '1';
  repackForm.status = 'waiting';
  repackForm.doc_scan_status = 'pending';
  showRepackModal.value = true;
}

function openEditRepack(shift) {
  repackForm.reset();
  editingRepackId.value = shift.id;
  repackForm.shift_date = shift.shiftDate;
  repackForm.customer_id = shift.customerId ? String(shift.customerId) : '';
  repackCustomerName.value = shift.customerName;
  repackForm.approval_subject = shift.approvalSubject || '';
  repackForm.job = shift.job;
  repackForm.item = shift.item;
  repackForm.shift_number = String(shift.shiftNumber);
  repackForm.start_time = shift.startTime || '';
  repackForm.end_time = shift.endTime || '';
  repackForm.pic = shift.pic;
  repackForm.status = shift.status;
  repackForm.doc_scan_status = shift.docScanStatus;
  showRepackModal.value = true;
}

function closeRepackModal() {
  if (!repackForm.processing) {
    showRepackModal.value = false;
    editingRepackId.value = null;
  }
}

function submitRepack() {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      showRepackModal.value = false;
      editingRepackId.value = null;
      repackCustomerName.value = '';
      repackForm.reset();
    },
  };

  if (editingRepackId.value) {
    repackForm.put(`/dashboard/repack-shifts/${editingRepackId.value}`, options);
  } else {
    repackForm.post('/dashboard/repack-shifts', options);
  }
}

function closeDeleteRepackModal() {
  if (!isDeletingRepack.value) pendingDeleteRepack.value = null;
}

function confirmDeleteRepack() {
  if (!pendingDeleteRepack.value || isDeletingRepack.value) return;

  const shiftId = pendingDeleteRepack.value.id;
  isDeletingRepack.value = true;
  router.delete(`/dashboard/repack-shifts/${shiftId}`, {
    preserveScroll: true,
    onSuccess: () => {
      pendingDeleteRepack.value = null;
    },
    onFinish: () => {
      isDeletingRepack.value = false;
    },
  });
}

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(`${value}T00:00:00`);
  if (Number.isNaN(date.getTime())) return value;
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
}

function formatDateTime(value) {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return String(value).replace('T', ' ');
  return new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date);
}

function loadingStatusLabel(status) {
  return loadingStatuses.find((item) => item.value === status)?.label || status;
}

function loadingStatusClasses(status) {
  return {
    belum_merapat: 'bg-rose-100 text-rose-700',
    waiting_loading: 'bg-amber-100 text-amber-800',
    loading: 'bg-lime-100 text-lime-800',
    done: 'bg-emerald-600 text-white',
    cancel: 'bg-red-600 text-white',
    next_day: 'bg-sky-600 text-white',
  }[status] || 'bg-slate-100 text-slate-600';
}

function repackStatusLabel(status) {
  return {
    waiting: 'WAITING',
    in_progress: 'PROSES',
    done: 'DONE',
  }[status] || status;
}

function repackStatusClasses(status) {
  return {
    waiting: 'bg-rose-100 text-rose-700',
    in_progress: 'bg-orange-500 text-white',
    done: 'bg-emerald-600 text-white',
  }[status] || 'bg-slate-100 text-slate-600';
}
</script>

<style scoped>
.dashboard-launch {
  box-sizing: border-box;
  position: relative;
  min-height: calc(100vh - 4rem);
  overflow: hidden;
  padding: 2rem clamp(1.25rem, 3vw, 2rem);
  color: #f8fafc;
  background:
    radial-gradient(ellipse at 0% 38%, rgb(255 132 51 / 8%), transparent 35%),
    #203c48;
}

.dashboard-launch::before {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgb(255 255 255 / 5%) 1px, transparent 1px),
    linear-gradient(90deg, rgb(255 255 255 / 5%) 1px, transparent 1px);
  background-size: 48px 48px;
  content: '';
  pointer-events: none;
}

.dashboard-launch__header,
.dashboard-launch__main {
  position: relative;
  z-index: 1;
}

.dashboard-launch__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.dashboard-launch__brand,
.dashboard-launch__status,
.dashboard-launch__progress-heading,
.dashboard-launch__progress-label {
  display: flex;
  align-items: center;
}

.dashboard-launch__brand {
  gap: 0.875rem;
}

.dashboard-launch__brand-icon {
  display: grid;
  width: 3rem;
  height: 3rem;
  place-items: center;
  border: 1px solid rgb(255 132 51 / 55%);
  border-radius: 0.875rem;
  background: rgb(255 132 51 / 9%);
  color: #ff842f;
}

.dashboard-launch__brand-icon svg {
  width: 1.5rem;
  height: 1.5rem;
}

.dashboard-launch__brand-name {
  font-size: 1.125rem;
  font-weight: 800;
  line-height: 1.3;
}

.dashboard-launch__brand-version {
  color: #9eacb8;
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.025em;
}

.dashboard-launch__status {
  gap: 0.5rem;
  padding: 0.625rem 0.875rem;
  border: 1px solid rgb(255 255 255 / 8%);
  border-radius: 9999px;
  background: rgb(12 32 43 / 37%);
  color: #b7c3ce;
  font-size: 0.8125rem;
}

.dashboard-launch__status strong {
  color: #f8fafc;
}

.dashboard-launch__status-dot,
.dashboard-launch__badge-dot {
  width: 0.625rem;
  height: 0.625rem;
  flex: none;
  border-radius: 50%;
}

.dashboard-launch__status-dot {
  background: #6b5547;
}

.dashboard-launch__main {
  display: flex;
  min-height: calc(100vh - 16rem);
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem 0 3rem;
  text-align: center;
}

.dashboard-launch__badge {
  display: inline-flex;
  align-items: center;
  gap: 0.625rem;
  padding: 0.5rem 1rem;
  border: 1px solid rgb(255 132 51 / 48%);
  border-radius: 9999px;
  background: rgb(255 132 51 / 10%);
  color: #ff842f;
  font-size: 0.875rem;
  font-weight: 800;
}

.dashboard-launch__badge-dot {
  background: #ff842f;
  box-shadow: 0 0 0 4px rgb(255 132 51 / 16%);
}

.dashboard-launch__main h1 {
  max-width: 900px;
  margin: 3rem 0 0.75rem;
  font-size: clamp(1.75rem, 3vw, 2.5rem);
  font-weight: 750;
  line-height: 1.12;
  letter-spacing: -0.035em;
}

.dashboard-launch__progress {
  width: min(100%, 690px);
  margin-top: 3rem;
  padding: 1.5rem;
  border: 1px solid rgb(255 255 255 / 10%);
  border-radius: 1.25rem;
  background: rgb(15 37 48 / 38%);
  text-align: left;
}

.dashboard-launch__progress-heading,
.dashboard-launch__progress-footer {
  justify-content: space-between;
  gap: 1rem;
}

.dashboard-launch__progress-label {
  gap: 0.625rem;
  color: #d3dce4;
  font-size: 0.9375rem;
  font-weight: 700;
}

.dashboard-launch__progress-label svg {
  width: 1.25rem;
  height: 1.25rem;
  color: #ff842f;
}

.dashboard-launch__progress-heading > strong {
  color: #ff842f;
  font-size: 1.25rem;
}

.dashboard-launch__progress-track {
  height: 0.75rem;
  margin-top: 1rem;
  overflow: hidden;
  border: 1px solid rgb(255 255 255 / 12%);
  border-radius: 9999px;
  background: #284653;
}

.dashboard-launch__progress-track span {
  display: block;
  width: 65%;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, #f47b2d, #ff842f);
}

.dashboard-launch__progress-footer {
  display: flex;
  margin-top: 1rem;
  color: #93a3b2;
  font-size: 0.75rem;
}

@media (max-width: 640px) {
  .dashboard-launch__header {
    align-items: flex-start;
  }

  .dashboard-launch__brand-version {
    font-size: 0.625rem;
  }

  .dashboard-launch__status {
    max-width: 10rem;
    padding: 0.5rem 0.625rem;
    font-size: 0.6875rem;
  }

  .dashboard-launch__main {
    min-height: calc(100vh - 16rem);
  }

  .dashboard-launch__main h1 {
    margin-top: 2rem;
    letter-spacing: -0.02em;
  }

  .dashboard-launch__progress {
    margin-top: 2rem;
    padding: 1.125rem;
  }

  .dashboard-launch__progress-footer {
    flex-direction: column;
    gap: 0.375rem;
  }
}

.form-input {
  display: block;
  width: 100%;
  border: 1px solid rgb(203 213 225);
  border-radius: 0.75rem;
  background: white;
  padding: 0.625rem 0.75rem;
  color: rgb(15 23 42);
  font-size: 0.875rem;
  outline: none;
}

.form-input:focus {
  border-color: rgb(251 146 60);
  box-shadow: 0 0 0 2px rgb(255 237 213);
}

.form-input:disabled {
  cursor: not-allowed;
  background: rgb(241 245 249);
}

.form-input[readonly] {
  cursor: not-allowed;
  background: rgb(241 245 249);
  color: rgb(100 116 139);
}

.form-error {
  display: block;
  margin-top: 0.25rem;
  color: rgb(225 29 72);
  font-size: 0.75rem;
}
</style>
