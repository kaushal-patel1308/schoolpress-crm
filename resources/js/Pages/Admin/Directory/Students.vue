<template>
  <Head title="Students" />
  <AdminLayout title="Students Directory">
    <DataTable
      title="Students Directory"
      :rows="students"
      :columns="studentColumns"
      :selectable="canManage"
      search-placeholder="Search students..."
      :search-keys="['student_profile.roll_no', 'name', 'email', 'enrollments', 'parents']"
      actions-class="w-[195px] text-end"
    >
      <template #filters>
        <select v-model="filterClass" @change="applyFilters" class="kt-select w-48">
          <option :value="0">All Classes</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </template>

      <template #toolbar>
        <button
          v-if="$can('students.create')"
          type="button"
          @click="showImportModal = true"
          class="kt-btn kt-btn-outline kt-btn-sm"
        >
          <i class="ki-filled ki-file-up"></i> Import CSV / Excel
        </button>
        <button v-if="$can('students.create')" type="button" @click="openCreate" class="kt-btn kt-btn-primary kt-btn-sm">
          + Add Student
        </button>
      </template>

      <template #row="{ row: st }">
        <td class="text-sm text-foreground font-mono">{{ st.student_profile?.roll_no || '-' }}</td>
        <td>
          <div class="flex flex-col gap-0.5">
            <span class="font-medium text-sm text-mono leading-none">{{ st.name }}</span>
            <span class="text-xs text-secondary-foreground font-normal">{{ st.email }}</span>
          </div>
        </td>
        <td>
          <div class="flex flex-wrap gap-1">
            <span
              v-for="e in st.enrollments"
              :key="e.id"
              class="px-2 py-0.5 text-xs rounded bg-primary/10 text-primary"
            >
              {{ e.school_class?.name || e.subject?.name }}
            </span>
            <Link
              v-if="st.past_enrollments_count > 0 && $can('students.view')"
              :href="$url(`/admin/students/${st.id}/history`)"
              class="px-2 py-0.5 text-xs rounded bg-slate-500/15 text-slate-700 hover:bg-slate-500/25"
              title="View Past Classes & Transcript"
            >
              Past: {{ st.past_enrollments_count }}
            </Link>
          </div>
        </td>
        <td class="text-sm text-foreground">{{ st.parents?.[0]?.name || '-' }}</td>
      </template>

      <template v-if="canShowActions" #actions="{ row: st }">
        <Link
          v-if="$can('students.view')"
          :href="$url(`/admin/students/${st.id}/history`)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-indigo-600"
          title="Academic History & Transcript"
        >
          <i class="ki-filled ki-book-open"></i>
        </Link>
        <button
          v-if="$can('students.edit')"
          type="button"
          @click="passwordTarget = st"
          class="kt-btn kt-btn-icon kt-btn-ghost text-amber-600"
          title="Change Password"
        >
          <i class="ki-filled ki-lock"></i>
        </button>
        <button
          v-if="$can('students.edit')"
          type="button"
          @click="sendResetLink(st)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-primary"
          title="Send Password Reset Link"
        >
          <i class="ki-filled ki-sms"></i>
        </button>
        <button
          v-if="$can('students.edit')"
          type="button"
          @click="openEdit(st)"
          class="kt-btn kt-btn-icon kt-btn-ghost"
          title="Edit Student"
        >
          <i class="ki-filled ki-notepad-edit"></i>
        </button>
        <button
          v-if="$can('students.delete')"
          type="button"
          @click="remove(st)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-destructive"
          title="Delete Student"
        >
          <i class="ki-filled ki-trash"></i>
        </button>
      </template>
    </DataTable>

    <ImportSpreadsheetModal
      :show="showImportModal"
      title="Import Students (CSV / Excel)"
      type="students"
      endpoint="/admin/students/import"
      hint="Columns: first_name, last_name, email, phone, roll_no, class, password."
      @close="showImportModal = false"
    />

    <UserPasswordModal :user="passwordTarget" @close="passwordTarget = null" />

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-white rounded-xl max-w-2xl w-full p-6 space-y-4 overflow-visible my-auto">
        <h3 class="text-lg font-bold">{{ editing ? 'Edit Student' : 'Add Student' }}</h3>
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
              <label class="block text-xs font-medium mb-1">Student Login Email *</label>
              <input v-model="form.email" type="email" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Roll No.</label>
              <input v-model="form.roll_no" type="text" class="kt-input w-full" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Phone</label>
              <input v-model="form.phone" type="text" class="kt-input w-full" />
            </div>
            <div v-if="!editing">
              <label class="block text-xs font-medium mb-1">Password *</label>
              <input v-model="form.password" type="password" class="kt-input w-full" required />
            </div>
            <div v-else>
              <label class="block text-xs font-medium mb-1">Parent</label>
              <select v-model="form.parent_id" class="kt-select w-full">
                <option :value="null">-- None --</option>
                <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.name }}</option>
              </select>
            </div>
          </div>

          <div v-if="settings.academic_mode !== 'subject_only'">
            <label class="block text-xs font-medium mb-1">Enrolled Classes</label>
            <MultiSelectDropdown
              v-model="form.class_ids"
              :options="classes"
              placeholder="-- Select Classes --"
            />
          </div>

          <div v-if="settings.academic_mode === 'subject_only' || settings.academic_mode === 'hybrid'">
            <label class="block text-xs font-medium mb-1">Standalone Subjects</label>
            <MultiSelectDropdown
              v-model="form.subject_ids"
              :options="subjects"
              placeholder="-- Select Subjects --"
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
import ImportSpreadsheetModal from '@/Components/ImportSpreadsheetModal.vue';
import UserPasswordModal from '@/Components/UserPasswordModal.vue';

const props = defineProps({
  students: Array,
  classes: Array,
  subjects: Array,
  parents: Array,
  filters: Object,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const canManage = computed(() => {
  const perms = page.props.auth?.user?.permissions || [];
  return perms.includes('students.edit') || perms.includes('students.delete');
});
const canShowActions = computed(() => {
  const perms = page.props.auth?.user?.permissions || [];
  return canManage.value || perms.includes('students.view');
});
const studentColumns = [
  { key: 'student_profile.roll_no', label: 'Roll No.', thClass: 'w-[120px]' },
  { key: 'name', label: 'Student', thClass: 'min-w-[230px]' },
  { key: 'enrollments', label: 'Enrollments', sortable: false },
  { key: 'parents', label: 'Parent', sortValue: (r) => r.parents?.[0]?.name || '' },
];
const base = () => page.props.base_url || '';

const filterClass = ref(props.filters?.class_id || 0);
const filterSearch = ref(props.filters?.search || '');

const applyFilters = () => {
  router.get(`${base()}/admin/students`, {
    class_id: filterClass.value,
    search: filterSearch.value,
  }, { preserveState: true });
};

const showModal = ref(false);
const showImportModal = ref(false);
const passwordTarget = ref(null);
const editing = ref(null);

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
  roll_no: '',
  class_ids: [],
  subject_ids: [],
  parent_id: null,
});

const openCreate = () => {
  editing.value = null;
  form.reset();
  showModal.value = true;
};

const openEdit = (st) => {
  editing.value = st;
  form.first_name = st.first_name || st.name.split(' ')[0] || '';
  form.last_name = st.last_name || st.name.split(' ').slice(1).join(' ') || '';
  form.email = st.email;
  form.phone = st.phone || '';
  form.roll_no = st.student_profile?.roll_no || '';
  form.class_ids = (st.enrollments || []).map((e) => e.class_id).filter(Boolean);
  form.subject_ids = (st.enrollments || []).map((e) => e.subject_id).filter(Boolean);
  form.parent_id = st.parents?.[0]?.id || null;
  showModal.value = true;
};

const submit = () => {
  if (editing.value) {
    form.put(`${base()}/admin/students/${editing.value.id}`, { onSuccess: () => (showModal.value = false) });
  } else {
    form.post(`${base()}/admin/students`, { onSuccess: () => (showModal.value = false) });
  }
};

const remove = (st) => {
  if (!confirm(`Delete student "${st.name}"?`)) return;
  router.delete(`${base()}/admin/students/${st.id}`);
};
</script>
