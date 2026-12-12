<template>
  <GuestLayout>
    <main class="flex min-h-screen items-center justify-center bg-slate-100 p-4 sm:p-6 lg:p-8">
      <div class="login-card grid w-full max-w-[1228px] overflow-hidden rounded-[22px] bg-white shadow-[0_20px_40px_-20px_rgba(15,23,42,0.35)] lg:min-h-[696px] lg:grid-cols-[42%_58%]">
        <section class="login-brand-panel relative hidden flex-col overflow-hidden px-7 py-8 text-white sm:px-10 sm:py-10 lg:flex lg:px-12 lg:py-12">
          <svg
            class="pointer-events-none absolute right-[-48px] top-[29%] h-72 w-72 text-sky-300/10 sm:right-[-18px]"
            viewBox="0 0 280 280"
            fill="none"
            aria-hidden="true"
          >
            <path d="M140 18 250 82v116l-110 64L30 198V82L140 18Z" stroke="currentColor" stroke-width="2" />
            <path d="m30 82 110 64 110-64M140 146v116M74 107v76l66 38 66-38v-76" stroke="currentColor" stroke-width="2" />
            <path d="m90 72 50-29 50 29v58l-50 29-50-29V72Z" stroke="currentColor" stroke-width="2" />
          </svg>

          <div class="relative z-10 flex items-center gap-3">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg shadow-sky-950/30 sm:h-[72px] sm:w-[72px]">
              <img
                src="/image/logo-gmi-clean.png"
                alt="Golden Multi Indotama"
                class="h-full w-full object-contain"
              />
            </div>
            <div class="leading-tight">
              <p class="text-[15px] font-extrabold tracking-wide text-white">GOLDEN MULTI</p>
              <p class="mt-1 text-[13px] font-bold tracking-[0.12em] text-sky-300">INDOTAMA</p>
            </div>
          </div>

          <div class="relative z-10 mt-8 inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-orange-300">
            <span class="h-2 w-2 rounded-full bg-orange-400"></span>
            Integrated Enterprise Portal
          </div>

          <div class="relative z-10 mt-7">
            <h1 class="max-w-[440px] text-[28px] font-extrabold leading-tight tracking-tight sm:text-[32px]">
              Sistem Operasional Terpadu &amp; Real-Time.
            </h1>
            <p class="mt-6 max-w-[440px] text-[15px] leading-relaxed text-slate-300">
              Kelola Stock Card, SOH, Rekap Inbound, serta Rekap Outbound gudang dalam satu portal terpusat.
            </p>
          </div>

          <div class="relative z-10 mt-7 grid gap-3">
            <div class="flex min-w-0 items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.08] p-3.5">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-orange-400/30 bg-orange-500/15 text-orange-300">
                <Boxes class="h-5 w-5" aria-hidden="true" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold">Stock Card &amp; SOH</p>
                <p class="mt-0.5 truncate text-xs text-slate-300">Kartu stok, saldo on hand, lot &amp; mutasi barang</p>
              </div>
              <span class="rounded-md bg-emerald-400/15 px-2.5 py-1 text-[11px] font-bold text-emerald-300">Live</span>
            </div>

            <div class="flex min-w-0 items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.08] p-3.5">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-sky-400/30 bg-sky-500/15 text-sky-300">
                <ArrowLeftRight class="h-5 w-5" aria-hidden="true" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold">Rekap Inbound &amp; Rekap Outbound</p>
                <p class="mt-0.5 truncate text-xs text-slate-300">Rekapitulasi barang masuk &amp; keluar gudang</p>
              </div>
              <span class="rounded-md bg-slate-300/15 px-2.5 py-1 text-[11px] font-bold text-slate-200">ERP</span>
            </div>
          </div>

          <footer class="relative z-10 mt-auto pt-7">
            <div class="border-t border-white/10 pt-5">
              <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-300">
                <span class="rounded-md border border-white/15 bg-white/[0.06] px-3 py-1.5 font-mono font-semibold text-slate-200">
                  {{ appVersion }} &bull; {{ gitCommit }}
                </span>
                <span>by <strong class="font-semibold text-white">Mukhammad Fauzi</strong></span>
              </div>
              <p class="mt-3 flex items-center gap-2 text-xs font-semibold text-emerald-300">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                System Online
              </p>
            </div>
          </footer>
        </section>

        <section class="flex items-center justify-center px-7 py-10 sm:px-12 sm:py-14 lg:px-[72px]">
          <div class="w-full max-w-[538px]">
            <header class="border-b border-slate-200 pb-5">
              <h2 class="text-[28px] font-bold tracking-tight text-slate-950">Login</h2>
              <p class="mt-1.5 text-[15px] leading-relaxed text-slate-500">
                Masuk menggunakan akun karyawan atau pelanggan Golden Multi Indotama Anda.
              </p>
            </header>

            <form class="mt-7 space-y-5" @submit.prevent="handleLogin">
              <div>
                <label for="account" class="mb-2 block text-sm font-semibold text-slate-800">
                  Account <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                  <User class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400" aria-hidden="true" />
                  <input
                    id="account"
                    v-model="form.account"
                    type="text"
                    name="account"
                    autocomplete="username"
                    placeholder="Masukkan akun Anda"
                    required
                    :aria-invalid="Boolean(form.errors.account)"
                    class="w-full rounded-[15px] border border-slate-300 bg-slate-50 py-[15px] pl-12 pr-4 text-[15px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-4 focus:ring-sky-100"
                  />
                </div>
                <p v-if="form.errors.account" class="mt-1.5 text-sm text-rose-600">{{ form.errors.account }}</p>
              </div>

              <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-800">
                  Password <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                  <Lock class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400" aria-hidden="true" />
                  <input
                    id="password"
                    v-model="form.password"
                    :type="passwordVisible ? 'text' : 'password'"
                    name="password"
                    autocomplete="current-password"
                    placeholder="Masukkan password Anda"
                    required
                    :aria-invalid="Boolean(form.errors.password)"
                    class="w-full rounded-[15px] border border-slate-300 bg-slate-50 py-[15px] pl-12 pr-12 text-[15px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-4 focus:ring-sky-100"
                  />
                  <button
                    type="button"
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-slate-700"
                    :aria-label="passwordVisible ? 'Hide password' : 'Show password'"
                    @click="passwordVisible = !passwordVisible"
                  >
                    <EyeOff v-if="passwordVisible" class="h-[18px] w-[18px]" aria-hidden="true" />
                    <Eye v-else class="h-[18px] w-[18px]" aria-hidden="true" />
                  </button>
                </div>
                <p v-if="form.errors.password" class="mt-1.5 text-sm text-rose-600">{{ form.errors.password }}</p>
              </div>

              <label class="flex w-fit cursor-pointer items-center gap-2 text-sm text-slate-500">
                <input
                  v-model="form.remember"
                  type="checkbox"
                  name="remember"
                  class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-400"
                />
                Remember me
              </label>

              <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2.5 rounded-[14px] bg-orange-500 px-5 py-[15px] text-[15px] font-bold text-white shadow-[0_5px_12px_-4px_rgba(249,115,22,0.65)] transition hover:bg-orange-600 focus:outline-none focus:ring-4 focus:ring-orange-200 disabled:cursor-not-allowed disabled:opacity-70"
              >
                <LogIn class="h-[18px] w-[18px]" aria-hidden="true" />
                {{ form.processing ? 'Signing in...' : 'Sign In' }}
              </button>
            </form>

            <footer class="mt-7 border-t border-slate-100 pt-5 text-center">
              <Link href="/forgot-password" class="text-sm font-semibold text-slate-800 transition hover:text-orange-600">
                Forgot your password?
              </Link>
              <p class="mt-2 text-xs text-slate-400">
                Developed by <span class="font-semibold text-slate-700">Mukhammad Fauzi</span>
              </p>
            </footer>
          </div>
        </section>
      </div>
    </main>
  </GuestLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeftRight, Boxes, Eye, EyeOff, Lock, LogIn, User } from 'lucide-vue-next';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const appVersion = __APP_VERSION__;
const gitCommit = __GIT_COMMIT__;
const passwordVisible = ref(false);

const form = useForm({
  account: '',
  password: '',
  remember: false,
});

const handleLogin = () => {
  form.post('/login', { preserveScroll: true });
};
</script>

<style scoped>
@media (min-width: 1024px) {
  .login-card {
    zoom: 0.7;
  }
}

.login-brand-panel {
  isolation: isolate;
  background: linear-gradient(145deg, #332b27 0%, #1b2b34 43%, #153b50 100%);
}

.login-brand-panel::before {
  position: absolute;
  z-index: -1;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
  background-size: 34px 34px;
  content: "";
}
</style>
