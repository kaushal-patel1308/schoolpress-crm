<template>
  <Head title="Reset Password" />
  <div class="min-h-screen flex items-center justify-center bg-slate-100 p-4 w-full">
    <div class="kt-card max-w-md w-full p-8 space-y-6 bg-white shadow-xl">
      <div class="text-center space-y-1">
        <img
          v-if="settings.logo_url"
          :src="settings.logo_url"
          :alt="settings.school_name"
          class="h-12 w-auto max-w-[200px] object-contain mx-auto rounded"
        />
        <div v-else class="mx-auto size-11 rounded-xl bg-primary text-white flex items-center justify-center font-bold text-lg">
          SP
        </div>
        <h1 class="text-xl font-bold text-mono pt-2">Set New Password</h1>
        <p class="text-xs text-secondary-foreground">{{ settings.school_name }}</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-xs font-medium mb-1">Email *</label>
          <input v-model="form.email" type="email" class="kt-input w-full" required />
          <p v-if="form.errors.email" class="text-xs text-destructive mt-1">{{ form.errors.email }}</p>
        </div>
        <div>
          <label class="block text-xs font-medium mb-1">New Password *</label>
          <input v-model="form.password" type="password" minlength="6" class="kt-input w-full" required />
          <p v-if="form.errors.password" class="text-xs text-destructive mt-1">{{ form.errors.password }}</p>
        </div>
        <div>
          <label class="block text-xs font-medium mb-1">Confirm New Password *</label>
          <input v-model="form.password_confirmation" type="password" minlength="6" class="kt-input w-full" required />
        </div>

        <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary w-full justify-center">
          {{ form.processing ? 'Updating...' : 'Reset Password' }}
        </button>
      </form>

      <div class="text-center">
        <Link :href="$url('/admin/login')" class="text-xs text-primary hover:underline">
          ← Back to Sign In
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
  token: String,
  email: String,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const base = () => page.props.base_url || '';

const form = useForm({
  token: props.token || '',
  email: props.email || '',
  password: '',
  password_confirmation: '',
});

const submit = () => {
  form.post(`${base()}/reset-password`);
};
</script>
