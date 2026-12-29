<template>
  <div v-if="show" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-lg w-full p-6 space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-bold">{{ title }}</h3>
        <button type="button" @click="$emit('close')" class="kt-btn kt-btn-icon kt-btn-ghost kt-btn-xs">
          <i class="ki-filled ki-cross"></i>
        </button>
      </div>

      <p class="text-xs text-secondary-foreground leading-relaxed">
        Upload a <strong>CSV</strong> (comma or French semicolon <code>;</code>), <strong>XLSX</strong>, or <strong>XLS</strong> file.
        <span v-if="hint">{{ hint }}</span>
      </p>

      <div class="p-3 rounded-lg bg-accent/50 border border-border flex items-center justify-between gap-3">
        <span class="text-xs font-medium text-foreground">Need the exact column headers?</span>
        <a :href="$url(`/admin/import/sample/${type}`)" class="kt-btn kt-btn-xs kt-btn-outline">
          <i class="ki-filled ki-file-down"></i> Download Sample CSV
        </a>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-xs font-medium mb-1">Select CSV / Excel File *</label>
          <input
            type="file"
            accept=".csv,.txt,.xlsx,.xls,.ods"
            @change="onFile"
            class="kt-input w-full pt-1.5 text-xs"
            required
          />
          <p v-if="form.errors.file" class="text-xs text-destructive mt-1">{{ form.errors.file }}</p>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-border">
          <button type="button" @click="$emit('close')" class="kt-btn kt-btn-outline">Cancel</button>
          <button type="submit" :disabled="form.processing || !form.file" class="kt-btn kt-btn-primary">
            {{ form.processing ? 'Importing...' : 'Upload & Import' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
  show: Boolean,
  title: { type: String, default: 'Import CSV / Excel' },
  type: { type: String, required: true },
  endpoint: { type: String, required: true },
  hint: { type: String, default: '' },
});

const emit = defineEmits(['close']);
const page = usePage();
const base = () => page.props.base_url || '';

const form = useForm({ file: null });

const onFile = (e) => {
  form.file = e.target.files?.[0] || null;
};

const submit = () => {
  if (!form.file) return;
  form.post(`${base()}${props.endpoint}`, {
    forceFormData: true,
    onSuccess: () => {
      form.reset();
      emit('close');
    },
  });
};
</script>
