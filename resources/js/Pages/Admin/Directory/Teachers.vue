<template>
  <Head title="Instructors & Staff" />
  <AdminLayout title="Instructors & Staff Directory">
    <DataTable
      title="Staff & Instructors (Dynamic Roles)"
      :rows="teachers"
      :columns="teacherColumns"
      :selectable="canManage"
      search-placeholder="Search staff..."
      :search-keys="['teacher_profile.emp_code', 'name', 'email', 'phone', 'roles']"
      actions-class="w-[195px] text-end"
    >
      <template #toolbar>
        <button
          v-if="$can('teachers.create')"
          type="button"
          @click="showImportModal = true"
          class="kt-btn kt-btn-outline kt-btn-sm"
        >
          <i class="ki-filled ki-file-up"></i> Import CSV / Excel
        </button>
        <button v-if="$can('teachers.create')" type="button" @click="openCreate" class="kt-btn kt-btn-primary kt-btn-sm">
          + Add Staff / Instructor
        </button>
      </template>

      <template #row="{ row: t }">
        <td class="text-sm font-mono">{{ t.teacher_profile?.emp_code || '-' }}</td>
        <td>
          <div class="flex flex-col gap-0.5">
            <span class="font-medium text-sm text-mono leading-none">{{ t.name }}</span>
            <span class="text-xs text-secondary-foreground font-normal">{{ t.email }}</span>
          </div>
        </td>
        <td class="text-sm text-foreground">{{ t.phone || '-' }}</td>
        <td>
          <div class="flex flex-wrap gap-1">
            <span
              v-for="r in (t.roles?.length ? t.roles : [{ id: 0, name: 'Instructor' }])"
              :key="r.id"
              class="px-2 py-0.5 text-xs rounded bg-primary/10 text-primary font-medium"
            >
              {{ r.name }}
            </span>
            <span
              v-if="t.direct_permissions?.length"
              class="px-2 py-0.5 text-xs rounded bg-amber-500/15 text-amber-700 font-medium"
              :title="t.direct_permissions.join(', ')"
            >
              +{{ t.direct_permissions.length }} extra
            </span>
          </div>
        </td>
      </template>

      <template v-if="canManage" #actions="{ row: t }">
        <button
          v-if="$can('roles.manage') && !(t.roles || []).some(r => r.name === 'Super Admin')"
          type="button"
          @click="openCapabilities(t)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-indigo-600"
          title="User-Specific Capabilities"
        >
          <i class="ki-filled ki-shield-tick"></i>
        </button>
        <button
          v-if="$can('teachers.edit')"
          type="button"
          @click="passwordTarget = t"
          class="kt-btn kt-btn-icon kt-btn-ghost text-amber-600"
          title="Change Password"
        >
          <i class="ki-filled ki-lock"></i>
        </button>
        <button
          v-if="$can('teachers.edit')"
          type="button"
          @click="sendResetLink(t)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-primary"
          title="Send Password Reset Link"
        >
          <i class="ki-filled ki-sms"></i>
        </button>
        <button
          v-if="$can('teachers.edit')"
          type="button"
          @click="openEdit(t)"
          class="kt-btn kt-btn-icon kt-btn-ghost"
          title="Edit Staff"
        >
          <i class="ki-filled ki-notepad-edit"></i>
        </button>
        <button
          v-if="$can('teachers.delete')"
          type="button"
          @click="remove(t)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-destructive"
          title="Delete Staff"
        >
          <i class="ki-filled ki-trash"></i>
        </button>
      </template>
    </DataTable>

    <ImportSpreadsheetModal
      :show="showImportModal"
      title="Import Staff / Instructors (CSV / Excel)"
      type="teachers"
      endpoint="/admin/teachers/import"
      hint="Columns: first_name, last_name, email, phone, emp_code, role, position, qualification, password."
      @close="showImportModal = false"
    />

    <UserPasswordModal :user="passwordTarget" @close="passwordTarget = null" />

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-lg w-full p-6 space-y-4">
        <h3 class="text-lg font-bold">{{ editing ? 'Edit Staff Member' : 'Add Staff Member' }}</h3>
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
          <div>
            <label class="block text-xs font-medium mb-1">Email *</label>
            <input v-model="form.email" type="email" class="kt-input w-full" required />
            <p v-if="form.errors.email" class="text-xs text-destructive mt-1">{{ form.errors.email }}</p>
          </div>
          <div>
            <label class="block text-xs font-medium mb-1.5">Roles * <span class="text-muted-foreground font-normal">(Select one or more)</span></label>
            <div class="grid grid-cols-2 gap-2 border border-border rounded-lg p-3 max-h-40 overflow-y-auto">
              <label v-for="r in roles" :key="r" class="flex items-center gap-2 text-xs cursor-pointer">
                <input type="checkbox" :value="r" v-model="form.roles" class="kt-checkbox" />
                <span>{{ r }}</span>
              </label>
            </div>
            <p v-if="form.errors.roles" class="text-xs text-destructive mt-1">{{ form.errors.roles }}</p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Phone</label>
              <input v-model="form.phone" type="text" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Employee Code (optional)</label>
              <input v-model="form.emp_code" type="text" class="kt-input w-full" />
            </div>
          </div>
          <div v-if="!editing">
            <label class="block text-xs font-medium mb-1">Password *</label>
            <input v-model="form.password" type="password" class="kt-input w-full" required />
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showModal = false" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary">Save</button>
          </div>
        </form>
      </div>
    </div>

    <!-- User-Specific Capabilities Modal -->
    <div v-if="capTarget" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-3xl w-full p-6 space-y-4 max-h-[90vh] flex flex-col">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-lg font-bold">User Capabilities — {{ capTarget.name }}</h3>
            <p class="text-xs text-muted-foreground mt-0.5">
              Grant extra individual permissions beyond their assigned role(s):
              <strong>{{ (capTarget.roles || []).map(r => r.name).join(', ') || 'None' }}</strong>
            </p>
          </div>
          <button type="button" @click="capForm.permissions = []" class="text-xs text-destructive hover:underline shrink-0">
            Clear Extra
          </button>
        </div>

        <form @submit.prevent="submitCapabilities" class="flex flex-col flex-1 min-h-0 space-y-4">
          <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-2 overflow-y-auto border border-border rounded-lg p-3">
            <label
              v-for="p in allPermissions"
              :key="p"
              :class="[
                'flex items-center justify-between gap-2 text-xs p-2 rounded border',
                isRolePerm(p)
                  ? 'border-border bg-accent/50 text-secondary-foreground cursor-not-allowed'
                  : capForm.permissions.includes(p)
                    ? 'border-amber-500/40 bg-amber-500/10 text-foreground cursor-pointer'
                    : 'border-transparent hover:bg-accent/40 cursor-pointer'
              ]"
            >
              <span class="flex items-center gap-2 min-w-0">
                <input
                  v-if="isRolePerm(p)"
                  type="checkbox"
                  checked
                  disabled
                  class="kt-checkbox disabled:cursor-not-allowed"
                />
                <input
                  v-else
                  type="checkbox"
                  :value="p"
                  v-model="capForm.permissions"
                  class="kt-checkbox"
                />
                <span class="truncate">{{ p }}</span>
              </span>
              <span v-if="isRolePerm(p)" class="text-[10px] px-1.5 py-0.5 rounded bg-primary/10 text-primary shrink-0">Role</span>
              <span v-else-if="capForm.permissions.includes(p)" class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-800 shrink-0">Extra</span>
            </label>
          </div>

          <div class="flex justify-end gap-2 pt-1 shrink-0">
            <button type="button" @click="capTarget = null" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" :disabled="capForm.processing" class="kt-btn kt-btn-primary">
              {{ capForm.processing ? 'Saving...' : 'Save Capabilities' }}
            </button>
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
import ImportSpreadsheetModal from '@/Components/ImportSpreadsheetModal.vue';
import UserPasswordModal from '@/Components/UserPasswordModal.vue';

defineProps({
  teachers: Array,
  roles: Array,
  allPermissions: Array,
});

const page = usePage();
const base = () => page.props.base_url || '';
const canManage = computed(() => {
  const perms = page.props.auth?.user?.permissions || [];
  return perms.includes('teachers.edit') || perms.includes('teachers.delete') || perms.includes('roles.manage');
});
const teacherColumns = [
  { key: 'teacher_profile.emp_code', label: 'Code', thClass: 'w-[120px]' },
  { key: 'name', label: 'Staff Member', thClass: 'min-w-[230px]' },
  { key: 'phone', label: 'Phone' },
  { key: 'roles', label: 'Roles', sortValue: (r) => (r.roles || []).map((x) => x.name).join(', ') },
];

const showModal = ref(false);
const showImportModal = ref(false);
const passwordTarget = ref(null);
const capTarget = ref(null);
const editing = ref(null);

const capForm = useForm({
  permissions: [],
});

const isRolePerm = (perm) => (capTarget.value?.role_permissions || []).includes(perm);

const openCapabilities = (t) => {
  capTarget.value = t;
  capForm.permissions = [...(t.direct_permissions || [])];
  capForm.clearErrors();
};

const submitCapabilities = () => {
  if (!capTarget.value) return;
  capForm.put(`${base()}/admin/users/${capTarget.value.id}/permissions`, {
    onSuccess: () => (capTarget.value = null),
  });
};

const sendResetLink = (u) => {
  if (!confirm(`Send password reset link email to ${u.email}?`)) return;
  router.post(`${base()}/admin/users/${u.id}/reset-link`);
};

const form = useForm({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  password: '',
  roles: ['Instructor'],
  emp_code: '',
});

const openCreate = () => {
  editing.value = null;
  form.reset();
  form.roles = ['Instructor'];
  form.clearErrors();
  showModal.value = true;
};

const openEdit = (t) => {
  editing.value = t;
  form.clearErrors();
  form.first_name = t.first_name || t.name.split(' ')[0] || '';
  form.last_name = t.last_name || t.name.split(' ').slice(1).join(' ') || '';
  form.email = t.email;
  form.phone = t.phone || '';
  form.roles = t.roles?.length ? t.roles.map((r) => r.name) : ['Instructor'];
  form.emp_code = t.teacher_profile?.emp_code || '';
  showModal.value = true;
};

const submit = () => {
  if (!form.roles.length) {
    form.setError('roles', 'Please select at least one staff role.');
    return;
  }
  if (editing.value) {
    form.put(`${base()}/admin/teachers/${editing.value.id}`, { onSuccess: () => (showModal.value = false) });
  } else {
    form.post(`${base()}/admin/teachers`, { onSuccess: () => (showModal.value = false) });
  }
};

const remove = (t) => {
  if (!confirm(`Remove "${t.name}"?`)) return;
  router.delete(`${base()}/admin/teachers/${t.id}`);
};
</script>
