<template>
  <Head title="Parents" />
  <AdminLayout title="Parents Directory">
    <DataTable
      title="Parents"
      :rows="parents"
      :columns="parentColumns"
      search-placeholder="Search parents..."
      :search-keys="['name', 'email', 'phone', 'children']"
    >
      <template #toolbar>
        <button v-if="$can('parents.create')" type="button" @click="showModal = true" class="kt-btn kt-btn-primary kt-btn-sm">
          + Add Parent
        </button>
      </template>

      <template #row="{ row: p }">
        <td>
          <div class="flex flex-col gap-0.5">
            <span class="font-medium text-sm text-mono leading-none">{{ p.name }}</span>
            <span class="text-xs text-secondary-foreground font-normal">{{ p.email }}</span>
          </div>
        </td>
        <td class="text-sm text-foreground">{{ p.phone || '-' }}</td>
        <td>
          <div class="flex flex-wrap gap-1">
            <span v-for="c in p.children" :key="c.id" class="px-2 py-0.5 text-xs rounded bg-slate-100">
              {{ c.name }}
            </span>
          </div>
        </td>
      </template>

      <template v-if="canManagePassword" #actions="{ row: p }">
        <button
          type="button"
          @click="passwordTarget = p"
          class="kt-btn kt-btn-icon kt-btn-ghost text-amber-600"
          title="Change Password"
        >
          <i class="ki-filled ki-lock"></i>
        </button>
        <button
          type="button"
          @click="sendResetLink(p)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-primary"
          title="Send Password Reset Link"
        >
          <i class="ki-filled ki-sms"></i>
        </button>
      </template>
    </DataTable>

    <UserPasswordModal :user="passwordTarget" @close="passwordTarget = null" />

    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-lg w-full p-6 space-y-4">
        <h3 class="text-lg font-bold">Add Parent</h3>
        <form @submit.prevent="submit" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">First Name *</label>
              <input v-model="form.first_name" type="text" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Last Name *</label>
              <input v-model="form.last_name" type="text" class="kt-input w-full" required />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Email *</label>
              <input v-model="form.email" type="email" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Password *</label>
              <input v-model="form.password" type="password" class="kt-input w-full" required />
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium mb-1">Link Students</label>
            <MultiSelectDropdown
              v-model="form.student_ids"
              :options="students"
              placeholder="-- Select Students --"
            />
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showModal = false" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary">Save</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import MultiSelectDropdown from '@/Components/MultiSelectDropdown.vue';
import UserPasswordModal from '@/Components/UserPasswordModal.vue';

defineProps({ parents: Array, students: Array });

const parentColumns = [
  { key: 'name', label: 'Parent', thClass: 'min-w-[230px]' },
  { key: 'phone', label: 'Phone' },
  { key: 'children', label: 'Children', sortable: false },
];

const page = usePage();
const base = () => page.props.base_url || '';
const canManagePassword = computed(() => {
  const perms = page.props.auth?.user?.permissions || [];
  return perms.includes('parents.edit') || perms.includes('students.edit');
});
const showModal = ref(false);
const passwordTarget = ref(null);

const sendResetLink = (u) => {
  if (!confirm(`Send password reset link email to ${u.email}?`)) return;
  router.post(`${base()}/admin/users/${u.id}/reset-link`);
};
const form = useForm({
  first_name: '', last_name: '', email: '', phone: '', password: '', student_ids: [],
});

const submit = () => {
  form.post(`${page.props.base_url || ''}/admin/parents`, {
    onSuccess: () => {
      form.reset();
      showModal.value = false;
    },
  });
};
</script>
