<template>
  <Head title="Admin Login" />
  <div class="min-h-screen w-full flex items-center justify-center bg-slate-100 p-4">
    <div class="w-full max-w-md bg-white border border-border rounded-2xl shadow-sm p-8">
      <div class="text-center mb-6">
        <img
          v-if="settings.logo_url"
          :src="settings.logo_url"
          :alt="settings.school_name"
          class="h-12 w-auto max-w-[200px] object-contain mx-auto mb-3 rounded"
        />
        <div v-else class="size-12 rounded-xl bg-primary text-white font-bold text-xl flex items-center justify-center mx-auto mb-3">
          SP
        </div>
        <h1 class="text-xl font-bold text-foreground">{{ settings.school_name }}</h1>
        <p class="text-sm text-muted-foreground mt-1">Sign in to access your intranet account</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-foreground mb-1.5">Email or Username</label>
          <input
            v-model="form.login"
            type="text"
            class="kt-input w-full"
            placeholder="admin@intranetsameparis.fr"
            required
            autofocus
          />
          <p v-if="form.errors.login" class="text-xs text-red-600 mt-1">{{ form.errors.login }}</p>
        </div>

        <div>
          <label class="block text-sm font-medium text-foreground mb-1.5">Password</label>
          <input
            v-model="form.password"
            type="password"
            class="kt-input w-full"
            placeholder="••••••••"
            required
          />
        </div>

        <div class="flex items-center justify-between text-sm">
          <label class="inline-flex items-center gap-2 cursor-pointer">
            <input v-model="form.remember" type="checkbox" class="kt-checkbox" />
            <span class="text-muted-foreground">Remember me</span>
          </label>
          <a v-if="settings.enable_public_website" :href="$url('/')" class="text-primary hover:underline text-xs">
            Back to Website
          </a>
        </div>

        <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary w-full justify-center py-2.5">
          {{ form.processing ? 'Signing in...' : 'Sign In' }}
        </button>
      </form>

      <!-- Quick Local Test Accounts -->
      <div class="mt-6 pt-5 border-t border-border">
        <div class="text-xs font-semibold uppercase text-muted-foreground mb-2.5">Quick Test Login (Password: password)</div>
        <div class="grid grid-cols-2 gap-2">
          <button
            v-for="demo in demos"
            :key="demo.email"
            type="button"
            @click="fillDemo(demo.email)"
            class="px-2.5 py-1.5 text-xs rounded-lg border border-border hover:border-primary hover:text-primary text-left transition-colors"
          >
            <div class="font-semibold text-foreground">{{ demo.role }}</div>
            <div class="text-[11px] text-muted-foreground truncate">{{ demo.email }}</div>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const settings = computed(() => page.props.settings || {});

const form = useForm({
  login: '',
  password: '',
  remember: false,
});

const demos = [
  { role: 'Super Admin', email: 'admin@intranetsameparis.fr' },
  { role: 'School Manager', email: 'manager@intranetsameparis.fr' },
  { role: 'Supervisor', email: 'supervisor@intranetsameparis.fr' },
  { role: 'Instructor', email: 'instructor@intranetsameparis.fr' },
  { role: 'Student', email: 'student@intranetsameparis.fr' },
  { role: 'Parent', email: 'parent@intranetsameparis.fr' },
];

const fillDemo = (email) => {
  form.login = email;
  form.password = 'password';
};

const submit = () => {
  form.post(`${page.props.base_url || ''}/admin/login`);
};
</script>
