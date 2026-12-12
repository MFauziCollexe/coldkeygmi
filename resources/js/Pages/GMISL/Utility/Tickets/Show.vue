<template>
  <AppLayout>
    <div class="ticket-detail-page mx-auto max-w-7xl space-y-4 p-3 sm:p-5 lg:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-3">
          <Link
            href="/tickets"
            aria-label="Back to tickets"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm transition hover:border-orange-300 hover:text-orange-600"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7" />
            </svg>
          </Link>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Ticket Details</h1>
              <span class="rounded-lg bg-orange-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-orange-600">
                Helpdesk Workspace
              </span>
            </div>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
              Kelola diskusi, evaluasi SLA deadline, lampiran bukti, dan distribusi teknisi.
            </p>
          </div>
        </div>
        <Link
          href="/tickets"
          class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-orange-300 hover:text-orange-600 sm:text-sm"
        >
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          Back to List
        </Link>
      </div>

      <header class="flex flex-col gap-4 rounded-xl border border-[#1d3947] bg-gradient-to-br from-[#1f3947] to-[#315364] p-4 text-white shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div class="min-w-0">
          <div class="mb-2 flex flex-wrap items-center gap-2">
            <span class="rounded-md border border-white/20 bg-white/10 px-2 py-1 font-mono text-[11px] font-semibold text-orange-300">
              {{ ticket.ticket_number }}
            </span>
            <span class="rounded-md border border-white/20 bg-white/10 px-2 py-1 text-[11px] font-semibold">
              Dept: {{ ticket.department?.code || ticket.department?.name || '-' }}
            </span>
            <span class="rounded-md border border-white/20 bg-white/10 px-2 py-1 text-[11px] font-semibold">
              {{ ticket.priority || 'Normal' }} Priority
            </span>
          </div>
          <h1 class="truncate text-xl font-bold sm:text-2xl">{{ ticket.title }}</h1>
          <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-200">
            <span class="inline-flex items-center gap-1.5">
              <span class="text-orange-300" aria-hidden="true">♙</span>
              Requested by <strong class="font-semibold text-white">{{ ticket.creator?.name || '-' }}</strong>
            </span>
            <span class="hidden text-slate-400 sm:inline" aria-hidden="true">•</span>
            <span class="inline-flex items-center gap-1.5">
              <span class="text-slate-300" aria-hidden="true">◷</span>
              {{ formatDateTime(ticket.created_at) }}
            </span>
          </div>
        </div>

        <div class="flex shrink-0 flex-row items-center justify-between gap-3 sm:flex-col sm:items-end">
          <div class="flex items-center gap-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Status:</span>
            <span :class="getStatusBadgeClass(ticket.status)">
              {{ ticket.status.replace(/_/g, ' ').toUpperCase() }}
            </span>
          </div>
          <button
            v-if="isAssignee && ticket.status !== 'Resolved' && ticket.status !== 'Closed'"
            type="button"
            :disabled="!canResolveNow()"
            @click="showResolveModal = true"
            class="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-50"
          >
            Mark as Resolved
          </button>
          <button
            v-if="isAdmin"
            type="button"
            @click="deleteTicket"
            class="rounded-lg border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/20"
          >
            Delete Ticket
          </button>
        </div>
      </header>

      <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.8fr)_minmax(290px,0.9fr)]">
        <div class="space-y-4">
          <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-3">
              <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-[#315364]">
                <span class="text-orange-500" aria-hidden="true">☰</span> Description
              </h2>
            </div>
            <div class="p-4">
              <p class="min-h-16 whitespace-pre-wrap rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm leading-6 text-slate-700">
                {{ ticket.description || '-' }}
              </p>

              <div v-if="ticket.attachments && ticket.attachments.length > 0" class="mt-4 border-t border-slate-100 pt-4">
                <h3 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-[#315364]">
                  <span class="text-orange-500" aria-hidden="true">♧</span>
                  Attachments ({{ ticket.attachments.length }})
                </h3>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                  <div
                    v-for="file in ticket.attachments"
                    :key="file.id"
                    class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                    :class="file.url ? 'cursor-pointer transition hover:border-orange-400 hover:shadow-sm' : 'opacity-70'"
                    @click="viewFile(file)"
                  >
                    <img
                      v-if="isImage(file.filename) && file.url"
                      :src="file.thumbnail_url || file.url"
                      :alt="file.filename || 'Ticket attachment'"
                      class="h-28 w-full bg-slate-800 object-cover sm:h-32"
                      loading="lazy"
                      decoding="async"
                    />
                    <div v-else-if="file.url" class="flex h-28 w-full items-center justify-center bg-[#1f3947] sm:h-32">
                      <span class="rounded bg-white/10 px-3 py-1 font-mono text-xs font-bold text-white">{{ getFileExt(file.filename) }}</span>
                    </div>
                    <div v-else class="flex h-28 w-full items-center justify-center bg-slate-100 sm:h-32">
                      <span class="text-xs text-slate-400">File unavailable</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                      <p class="truncate text-[11px] text-slate-600">{{ file.filename }}</p>
                      <button
                        v-if="isManager"
                        type="button"
                        @click.stop="deleteAttachment(file.id)"
                        :disabled="ticket.status === 'Closed' || ticket.status === 'Resolved'"
                        class="shrink-0 text-[10px] font-semibold text-rose-600 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                      >
                        Delete
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <section v-if="canComment || (ticket.comments && ticket.comments.length > 0)" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
              <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-orange-50 text-orange-500" aria-hidden="true">▤</span>
                Comments &amp; Discussion
              </h2>
              <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                {{ ticket.comments?.length || 0 }} Comments
              </span>
            </div>
            <div class="space-y-3 p-4">
              <form v-if="canComment && ticket.status !== 'Closed'" @submit.prevent="submitComment" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <textarea
                  v-model="commentForm.comment"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100"
                  rows="3"
                  placeholder="Write a comment or update progress pekerjaan..."
                ></textarea>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <p class="text-[10px] text-slate-400">
                    <span v-if="ticket.status === 'Closed'">Comments are disabled for closed tickets.</span>
                    <span v-else>Comment recorded under {{ ticket.creator?.name || 'your account' }}.</span>
                  </p>
                  <button
                    type="submit"
                    :disabled="commentProcessing"
                    class="rounded-lg bg-orange-500 px-3 py-2 text-xs font-bold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    Add Comment
                  </button>
                </div>
              </form>
              <div v-else-if="!canComment" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                Comments can only be added by the requester department and assigned department.
              </div>
              <div v-else class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-500">
                Comments are disabled for closed tickets.
              </div>

              <div v-if="ticket.comments && ticket.comments.length > 0" class="space-y-2">
                <article
                  v-for="comment in ticket.comments"
                  :key="comment.id"
                  class="rounded-lg border border-slate-200 bg-white p-3"
                >
                  <div class="flex flex-col gap-1 text-xs sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-semibold text-slate-800">{{ comment.user?.name || 'Unknown User' }}</span>
                    <time class="text-[10px] text-slate-400">{{ formatDateTime(comment.created_at) }}</time>
                  </div>
                  <p class="mt-2 whitespace-pre-wrap text-sm leading-5 text-slate-600">{{ comment.comment }}</p>
                </article>
              </div>
              <div v-else class="rounded-xl border border-dashed border-slate-200 px-4 py-5 text-center">
                <p class="text-sm font-medium text-slate-600">No comments yet.</p>
                <p class="mt-1 text-[10px] text-slate-400">Start a discussion or add a progress update above.</p>
              </div>
            </div>
          </section>

          <section v-if="ticket.resolution_notes" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-[#315364]">Resolution Notes</h2>
            <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-600">{{ ticket.resolution_notes }}</p>
          </section>
        </div>

        <aside class="space-y-4">
          <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
              <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-[#315364]">
                <span class="text-orange-500" aria-hidden="true">◷</span> SLA &amp; Deadlines
              </h2>
              <span class="rounded bg-amber-100 px-2 py-1 text-[9px] font-semibold text-amber-800">Target</span>
            </div>
            <div class="space-y-2 p-3">
              <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-[10px] font-medium text-amber-800">Deadline</p>
                  <span class="text-amber-600" aria-hidden="true">▣</span>
                </div>
                <p class="mt-1 text-sm font-semibold" :class="getDeadlineClass(ticket.deadline)">
                  {{ ticket.deadline ? new Date(ticket.deadline).toLocaleDateString() : '-' }}
                </p>
              </div>
              <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-[10px] font-medium text-slate-600">Resolve Deadline</p>
                  <span class="text-slate-400" aria-hidden="true">◉</span>
                </div>
                <p class="mt-1 text-sm font-semibold" :class="getDeadlineClass(ticket.resolve_deadline)">
                  {{ ticket.resolve_deadline ? new Date(ticket.resolve_deadline).toLocaleDateString() : '-' }}
                </p>
              </div>
              <div v-if="ticket.deadline_request && !ticket.deadline_approved" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                Deadline change requested for {{ new Date(ticket.deadline_request).toLocaleDateString() }} and awaiting approval.
              </div>
            </div>
          </section>

          <section v-if="isManager" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between bg-[#233D4C] px-4 py-3 text-white">
              <h2 class="text-xs font-bold uppercase tracking-wide">Manager Actions</h2>
              <span class="text-[10px] text-slate-300">Distribute Ticket</span>
            </div>
            <div class="space-y-3 p-3">
              <p class="text-xs leading-5 text-slate-500">
                Distribute this ticket to employees in the <strong class="text-slate-700">{{ ticket.department?.name || 'selected' }}</strong> department.
              </p>
              <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                Assigned To: <strong class="float-right text-slate-800">{{ ticket.assignee?.name || '-' }}</strong>
              </div>
              <div v-if="ticket.status === 'Resolved' || ticket.status === 'Closed'" class="rounded-lg bg-slate-100 p-3 text-xs text-slate-500">
                Cannot distribute this ticket while it is {{ ticket.status }}.
              </div>
              <div class="max-h-56 space-y-2 overflow-y-auto">
                <button
                  v-for="emp in departmentEmployees"
                  :key="emp.id"
                  type="button"
                  @click="assignToEmployee(emp)"
                  :disabled="ticket.status === 'Resolved' || ticket.status === 'Closed'"
                  :class="ticket.assigned_to === emp.id
                    ? 'border-orange-400 bg-orange-50 ring-1 ring-orange-200'
                    : 'border-slate-200 bg-white hover:border-slate-300'"
                  class="flex w-full items-center justify-between gap-2 rounded-lg border p-2.5 text-left transition disabled:cursor-not-allowed disabled:opacity-50"
                >
                  <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold text-slate-800">{{ emp.name }}</span>
                    <span class="block truncate text-[10px] text-slate-400">{{ emp.email }}</span>
                  </span>
                  <span
                    v-if="ticket.assigned_to === emp.id"
                    class="rounded bg-orange-100 px-2 py-1 text-[9px] font-bold text-orange-700"
                  >Assigned</span>
                  <span v-else class="rounded bg-slate-100 px-2 py-1 text-[9px] font-semibold text-slate-500">Assign</span>
                </button>
              </div>
            </div>
          </section>

          <section v-if="isAssignee || (isCreator && ((ticket.deadline_request && !ticket.deadline_approved) || ticket.status === 'Resolved' || ticket.status === 'Closed'))" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
              <h2 class="text-xs font-bold uppercase tracking-wide text-[#315364]">Ticket Actions</h2>
              <span class="rounded bg-slate-100 px-2 py-1 text-[9px] font-semibold text-slate-500">PIC: {{ ticket.assignee?.name || '-' }}</span>
            </div>
            <div class="space-y-4 p-3">
              <div v-if="isAssignee" class="space-y-3">
                <div v-if="ticket.deadline_request && !ticket.deadline_approved" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-800">
                  Waiting for creator approval on the deadline change request. Status changes and resolution are disabled.
                </div>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    @click="changeStatus('In Progress')"
                    :disabled="ticket.status === 'Resolved' || ticket.status === 'Closed' || (ticket.deadline_request && !ticket.deadline_approved)"
                    class="rounded-lg border border-amber-300 bg-amber-500 px-2 py-2 text-[10px] font-bold text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-50"
                  >In Progress</button>
                  <button
                    type="button"
                    @click="changeStatus('On Hold')"
                    :disabled="ticket.status === 'Resolved' || ticket.status === 'Closed' || (ticket.deadline_request && !ticket.deadline_approved)"
                    class="rounded-lg border border-purple-200 bg-purple-50 px-2 py-2 text-[10px] font-bold text-purple-700 transition hover:bg-purple-100 disabled:cursor-not-allowed disabled:opacity-50"
                  >On Hold</button>
                  <button
                    v-if="ticket.status !== 'Resolved' && ticket.status !== 'Closed'"
                    type="button"
                    @click="showDeadlineModal = true"
                    :disabled="ticket.deadline_request && !ticket.deadline_approved"
                    class="rounded-lg border border-slate-200 bg-white px-2 py-2 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                  >Change Deadline</button>
                </div>
              </div>

              <div v-if="isCreator && ticket.deadline_request && !ticket.deadline_approved" class="space-y-3 border-t border-slate-100 pt-3">
                <h3 class="text-xs font-bold text-slate-800">Pending Deadline Change</h3>
                <p class="text-xs leading-5 text-slate-600">
                  Requested change from {{ ticket.deadline ? new Date(ticket.deadline).toLocaleDateString() : '-' }}
                  to <strong class="text-amber-700">{{ new Date(ticket.deadline_request).toLocaleDateString() }}</strong>.
                </p>
                <div class="grid grid-cols-2 gap-2">
                  <button type="button" @click="approveDeadlineChange(true)" class="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-600">Approve</button>
                  <button type="button" @click="approveDeadlineChange(false)" class="rounded-lg bg-rose-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-600">Reject</button>
                </div>
              </div>

              <div v-if="isCreator && ticket.status === 'Resolved'" class="space-y-3 border-t border-slate-100 pt-3">
                <h3 class="text-xs font-bold text-slate-800">Review Resolution</h3>
                <p class="text-xs leading-5 text-slate-500">Approve the resolution to close the ticket, or reject it to request more work.</p>
                <div class="grid grid-cols-2 gap-2">
                  <button type="button" @click="closeTicket()" class="rounded-lg bg-emerald-500 px-2 py-2 text-[10px] font-semibold text-white transition hover:bg-emerald-600">Close Ticket</button>
                  <button type="button" @click="rejectResolution()" class="rounded-lg bg-rose-500 px-2 py-2 text-[10px] font-semibold text-white transition hover:bg-rose-600">Request More Work</button>
                </div>
              </div>

              <div v-if="isCreator && ticket.status === 'Closed'" class="space-y-3 border-t border-slate-100 pt-3">
                <h3 class="text-xs font-bold text-slate-800">Ticket Closed</h3>
                <p class="text-xs leading-5 text-slate-500">Reopen this ticket if more work is needed.</p>
                <button type="button" @click="reopenTicket()" class="w-full rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-sky-700">
                  Reopen for More Work
                </button>
              </div>
            </div>
          </section>
        </aside>
      </div>

      <!-- Deadline Change Modal -->
      <div v-if="showDeadlineModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click="showDeadlineModal = false">
        <div class="w-full max-w-md rounded-xl bg-white p-6 text-slate-800 shadow-2xl" @click.stop>
          <h3 class="mb-4 text-lg font-bold">Request Deadline Change</h3>
          <div class="mb-4">
            <label class="mb-2 block text-sm text-slate-600">New Deadline *</label>
            <EnhancedDatePicker v-model="newDeadline" placeholder="dd/mm/yyyy" />
          </div>
          <div class="mb-4">
            <label class="mb-2 block text-sm text-slate-600">Reason for Change</label>
            <textarea v-model="deadlineReason" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm placeholder-slate-400 focus:border-orange-400 focus:outline-none" rows="3"></textarea>
          </div>
          <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <button type="button" @click="showDeadlineModal = false" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
            <button type="button" @click="requestDeadlineChange" class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white">Request</button>
          </div>
        </div>
      </div>

      <!-- Resolve Modal -->
      <div v-if="showResolveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click="showResolveModal = false">
        <div class="w-full max-w-md rounded-xl bg-white p-6 text-slate-800 shadow-2xl" @click.stop>
          <h3 class="mb-4 text-lg font-bold">Resolve Ticket</h3>
          <div class="mb-4">
            <label class="mb-2 block text-sm text-slate-600">Resolution Notes *</label>
            <textarea v-model="resolutionNotes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm placeholder-slate-400 focus:border-orange-400 focus:outline-none" rows="4" placeholder="Describe how you resolved this ticket..."></textarea>
            <p class="mt-2 text-xs text-slate-500">Resolve hanya bisa saat status ticket `In Progress` dan catatan minimal 10 karakter.</p>
          </div>
          <div class="mb-4">
            <label class="mb-2 block text-sm text-slate-600">Attach File (optional)</label>
            <input type="file" @change="handleResolutionFile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <button type="button" @click="showResolveModal = false" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
            <button
              type="button"
              @click="resolveTicket"
              :disabled="!canResolveNow() || !resolutionNotes || resolutionNotes.trim().length < 10"
              class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
            >
              Resolve
            </button>
          </div>
        </div>
      </div>

      <!-- File Preview Modal -->
      <div v-if="showFileModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4" @click="showFileModal = false">
        <div class="max-h-[90vh] max-w-[90vw]" @click.stop>
          <img v-if="previewIsImage" :src="previewFile" class="mx-auto max-h-[90vh] max-w-[90vw] w-auto rounded-lg" />
          <div v-else class="rounded-xl bg-white p-8 text-center">
            <p class="text-slate-600">File preview not available</p>
            <a :href="previewFile" target="_blank" class="text-indigo-400 hover:underline">Download File</a>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import EnhancedDatePicker from '@/Components/EnhancedDatePicker.vue';

const props = defineProps({
  ticket: Object,
  isManager: Boolean,
  isAssignee: Boolean,
  isCreator: Boolean,
  departmentEmployees: Array,
  canReopen: Boolean,
  canComment: Boolean,
  isAdmin: Boolean,
});

const currentStatus = ref(props.ticket.status);
const showDeadlineModal = ref(false);
const newDeadline = ref('');
const deadlineReason = ref('');
const showResolveModal = ref(false);
const resolutionNotes = ref('');
const resolutionFile = ref(null);
const showFileModal = ref(false);
const previewFile = ref('');
const previewIsImage = ref(false);
const commentForm = reactive({
  comment: '',
});
const commentProcessing = ref(false);
const canResolveNow = () => props.isAssignee
  && props.ticket.status === 'In Progress'
  && !(props.ticket.deadline_request && !props.ticket.deadline_approved);

function changeStatus(status) {
  router.patch(`/tickets/${props.ticket.id}`, { status: status });
}

function getStatusBadgeClass(status) {
  const styles = {
    open: 'border-amber-200 bg-amber-100 text-amber-800',
    'in progress': 'border-amber-200 bg-amber-100 text-amber-800',
    'on hold': 'border-purple-200 bg-purple-100 text-purple-800',
    resolved: 'border-emerald-200 bg-emerald-100 text-emerald-800',
    closed: 'border-slate-200 bg-slate-100 text-slate-700',
  };
  const normalizedStatus = String(status || '').replace(/_/g, ' ').toLowerCase();
  return `inline-flex items-center rounded-full border px-2.5 py-1 text-[10px] font-bold tracking-wide ${styles[normalizedStatus] || 'border-slate-200 bg-slate-100 text-slate-700'}`;
}

function getDeadlineClass(deadline) {
  if (!deadline) return 'text-slate-500';

  const today = new Date();
  const deadlineDate = new Date(deadline);
  const daysLeft = Math.ceil((deadlineDate - today) / (1000 * 60 * 60 * 24));
  
  const base = 'font-semibold';
  if (daysLeft < 0) return `${base} text-rose-700`;
  if (daysLeft <= 2) return `${base} text-amber-700`;
  return `${base} text-emerald-700`;
}

function isImage(fileName) {
  const ext = fileName.split('.').pop().toLowerCase();
  return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'].includes(ext);
}

function getFileExt(fileName) {
  return fileName.split('.').pop().toUpperCase();
}

function viewFile(file) {
  if (!file.url) return;

  if (isImage(file.filename)) {
    previewFile.value = file.url;
    previewIsImage.value = true;
  } else {
    previewFile.value = file.url;
    previewIsImage.value = false;
  }
  showFileModal.value = true;
}

function formatDateTime(value) {
  if (!value) return '-';

  return new Date(value).toLocaleString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function submitComment() {
  if (!commentForm.comment.trim()) {
    Swal.fire({
      icon: 'error',
      title: 'Oops!',
      text: 'Please write a comment first',
      confirmButtonColor: '#4f46e5'
    });
    return;
  }

  commentProcessing.value = true;

  router.post(`/tickets/${props.ticket.id}/comments`, {
    comment: commentForm.comment,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      commentForm.comment = '';
    },
    onFinish: () => {
      commentProcessing.value = false;
    },
  });
}

function deleteAttachment(fileId) {
  Swal.fire({
    title: 'Delete Attachment?',
    text: 'Are you sure you want to delete this attachment?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`/tickets/${props.ticket.id}/attachments/${fileId}`);
    }
  });
}

function assignToEmployee(employee) {
  router.patch(`/tickets/${props.ticket.id}`, { assigned_to: employee.id });
}

function requestDeadlineChange() {
  if (!newDeadline.value) {
    Swal.fire({
      icon: 'error',
      title: 'Oops!',
      text: 'Please select a new deadline',
      confirmButtonColor: '#4f46e5'
    });
    return;
  }
  
  router.post(`/tickets/${props.ticket.id}/request-deadline`, {
    deadline_request: newDeadline.value,
  }, {
    onSuccess: () => {
      showDeadlineModal.value = false;
      newDeadline.value = '';
      deadlineReason.value = '';
    },
  });
}

function handleResolutionFile(e) {
  resolutionFile.value = e.target.files[0];
}

function resolveTicket() {
  if (!canResolveNow()) {
    Swal.fire({
      icon: 'error',
      title: 'Resolve belum bisa',
      text: 'Ticket harus berstatus In Progress dan tidak boleh ada pending deadline change request.',
      confirmButtonColor: '#4f46e5'
    });
    return;
  }

  if (!resolutionNotes.value || resolutionNotes.value.trim().length < 10) {
    Swal.fire({
      icon: 'error',
      title: 'Oops!',
      text: 'Resolution notes minimal 10 karakter',
      confirmButtonColor: '#4f46e5'
    });
    return;
  }
  
  const formData = new FormData();
  formData.append('resolution_notes', resolutionNotes.value);
  if (resolutionFile.value) {
    formData.append('attachment', resolutionFile.value);
  }
  
  router.post(`/tickets/${props.ticket.id}/resolve`, formData, {
    forceFormData: true,
    onSuccess: () => {
      showResolveModal.value = false;
      resolutionNotes.value = '';
      resolutionFile.value = null;
    },
    onError: (errors) => {
      const message = errors.status || errors.resolution_notes || errors.attachment || 'Gagal resolve ticket.';
      Swal.fire({
        icon: 'error',
        title: 'Resolve gagal',
        text: message,
        confirmButtonColor: '#4f46e5'
      });
    },
  });
}

function approveResolution() {
  closeTicket();
}

function approveDeadlineChange(approve) {
  router.post(`/tickets/${props.ticket.id}/approve-deadline`, { approve: approve }, {
    onSuccess: () => {
      // Page will reload with updated ticket data
    },
  });
}

function closeTicket() {
  Swal.fire({
    title: 'Close Ticket?',
    text: 'This ticket will be marked as complete.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#16a34a',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Close',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      router.patch(`/tickets/${props.ticket.id}`, { status: 'Closed' });
    }
  });
}

function rejectResolution() {
  Swal.fire({
    title: 'Reject Resolution?',
    text: 'This will send the ticket back to the assignee for more work.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Reject',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      router.patch(`/tickets/${props.ticket.id}`, { status: 'In Progress' });
    }
  });
}

function reopenTicket() {
  Swal.fire({
    title: 'Reopen Ticket?',
    text: 'This ticket will be reopened for more work.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#2563eb',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Reopen',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      router.post(`/tickets/${props.ticket.id}/reopen`);
    }
  });
}

function deleteTicket() {
  Swal.fire({
    title: 'Delete Ticket?',
    text: 'This ticket will be permanently deleted.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`/tickets/${props.ticket.id}`);
    }
  });
}
</script>
