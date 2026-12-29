<template>
  <Head title="Classes" />
  <AdminLayout title="Classes">
    <DataTable
      title="All Classes / Programs"
      :rows="classes"
      :columns="classColumns"
      :selectable="canManage"
      search-placeholder="Search classes..."
      :search-keys="['code', 'name', 'incharge_teacher.name', 'subjects']"
    >
      <template #toolbar>
        <button
          v-if="$can('classes.manage')"
          type="button"
          @click="showImportModal = true"
          class="kt-btn kt-btn-outline kt-btn-sm"
        >
          <i class="ki-filled ki-file-up"></i> Import CSV / Excel
        </button>
        <button v-if="$can('classes.manage')" type="button" @click="openCreate" class="kt-btn kt-btn-primary kt-btn-sm">
          + Add Class
        </button>
      </template>

      <template #row="{ row: c }">
        <td class="text-sm font-mono">{{ c.code || '-' }}</td>
        <td>
          <div class="flex flex-col gap-0.5">
            <span class="font-medium text-sm text-mono leading-none">{{ c.name }}</span>
            <span class="text-xs text-secondary-foreground font-normal">Capacity: {{ c.capacity || '-' }}</span>
          </div>
        </td>
        <td class="text-sm text-foreground">{{ c.incharge_teacher?.name || '-' }}</td>
        <td>
          <div class="flex flex-wrap items-center gap-1">
            <span
              v-for="s in (c.subjects || []).slice(0, 2)"
              :key="s.id"
              class="px-2 py-0.5 text-xs rounded bg-primary/10 text-primary truncate max-w-[180px]"
              :title="s.name"
            >
              {{ s.name }}
            </span>
            <span
              v-if="(c.subjects || []).length > 2"
              class="px-2 py-0.5 text-xs rounded bg-accent text-secondary-foreground font-medium"
              :title="(c.subjects || []).slice(2).map((s) => s.name).join(', ')"
            >
              +{{ c.subjects.length - 2 }} more
            </span>
            <span v-if="!(c.subjects || []).length" class="text-xs text-secondary-foreground italic">
              None (assign in Subjects)
            </span>
          </div>
        </td>
        <td class="text-sm font-medium">{{ c.enrollments_count }}</td>
      </template>

      <template v-if="canManage" #actions="{ row: c }">
        <button type="button" @click="openEdit(c)" class="kt-btn kt-btn-icon kt-btn-ghost" title="Edit Class">
          <i class="ki-filled ki-notepad-edit"></i>
        </button>
        <button type="button" @click="remove(c)" class="kt-btn kt-btn-icon kt-btn-ghost text-destructive" title="Delete Class">
          <i class="ki-filled ki-trash"></i>
        </button>
      </template>
    </DataTable>

    <ImportSpreadsheetModal
      :show="showImportModal"
      title="Import Classes (CSV / Excel)"
      type="classes"
      endpoint="/admin/classes/import"
      hint="Columns: code, class_name, capacity, academic_year, incharge_email."
      @close="showImportModal = false"
    />

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-lg w-full p-6 space-y-4">
        <h3 class="text-lg font-bold">{{ editing ? 'Edit Class' : 'Add New Class' }}</h3>
        <form @submit.prevent="submit" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Class Name *</label>
              <input v-model="form.name" type="text" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Code</label>
              <input v-model="form.code" type="text" class="kt-input w-full" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Capacity</label>
              <input v-model="form.capacity" type="number" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Incharge Instructor</label>
              <select v-model="form.incharge_teacher_id" class="kt-select w-full">
                <option :value="null">-- None --</option>
                <option v-for="t in instructors" :key="t.id" :value="t.id">{{ t.name }}</option>
              </select>
            </div>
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
import ImportSpreadsheetModal from '@/Components/ImportSpreadsheetModal.vue';

defineProps({
  classes: Array,
  instructors: Array,
  subjects: Array,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const canManage = computed(() => (page.props.auth?.user?.permissions || []).includes('classes.manage'));
const classColumns = [
  { key: 'code', label: 'Code', thClass: 'w-[120px]' },
  { key: 'name', label: 'Class Name', thClass: 'min-w-[200px]' },
  { key: 'incharge_teacher.name', label: 'Incharge Instructor' },
  { key: 'subjects', label: 'Subjects', sortable: false },
  { key: 'enrollments_count', label: 'Students', thClass: 'w-[110px]' },
];
const base = () => page.props.base_url || '';

const showModal = ref(false);
const showImportModal = ref(false);
const editing = ref(null);

const form = useForm({
  name: '',
  code: '',
  capacity: 30,
  incharge_teacher_id: null,
  academic_year: '2026-2027',
});

const openCreate = () => {
  editing.value = null;
  form.reset();
  showModal.value = true;
};

const openEdit = (c) => {
  editing.value = c;
  form.name = c.name;
  form.code = c.code || '';
  form.capacity = c.capacity || 30;
  form.incharge_teacher_id = c.incharge_teacher_id;
  showModal.value = true;
};

const submit = () => {
  if (editing.value) {
    form.put(`${base()}/admin/classes/${editing.value.id}`, { onSuccess: () => (showModal.value = false) });
  } else {
    form.post(`${base()}/admin/classes`, { onSuccess: () => (showModal.value = false) });
  }
};

const remove = (c) => {
  if (!confirm(`Delete class "${c.name}"?`)) return;
  router.delete(`${base()}/admin/classes/${c.id}`);
};
</script>
