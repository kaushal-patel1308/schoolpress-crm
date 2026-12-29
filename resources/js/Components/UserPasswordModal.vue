<template>
  <div v-if="user" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-lg font-bold">Change Password</h3>
          <p class="text-xs text-secondary-foreground">{{ user.name }} ({{ user.email }})</p>
        </div>
        <button type="button" @click="$emit('close')" class="kt-btn kt-btn-icon kt-btn-ghost kt-btn-xs">
          <i class="ki-filled ki-cross"></i>
        </button>
      </div>

      <form @submit.prevent="submit" class="space-y-3">
        <div>
          <label class="block text-xs font-medium mb-1">New Password *</label>
          <input v-model="form.password" type="password" minlength="6" class="kt-input w-full" required />
          <p v-if="form.errors.password" class="text-xs text-destructive mt-1">{{ form.errors.password }}</p>
        </div>
        <div>
          <label class="block text-xs font-medium mb-1">Confirm New Password *</label>
          <input v-model="form.password_confirmation" type="password" minlength="6" class="kt-input w-full" required />
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-border">
          <button type="button" @click="$emit('close')" class="kt-btn kt-btn-outline">Cancel</button>
          <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary">
            {{ form.processing ? 'Updating...' : 'Save Password' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
  user: { type: Object, default: null },
});

const emit = defineEmits(['close']);
const page = usePage();
const base = () => page.props.base_url || '';

const form = useForm({
  password: '',
  password_confirmation: '',
});

watch(() => props.user, () => {
  form.reset();
  form.clearErrors();
});

const submit = () => {
  if (!props.user) return;
  form.post(`${base()}/admin/users/${props.user.id}/password`, {
    onSuccess: () => {
      form.reset();
      emit('close');
    },
  });
};
</script>
