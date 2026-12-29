<template>
  <Head title="Subjects" />
  <AdminLayout title="Subjects & Courses">
    <DataTable
      title="Subjects (Full UTF-8 / 255 Chars Supported)"
      :rows="subjects"
      :columns="subjectColumns"
      :selectable="canManage"
      search-placeholder="Search subjects..."
      :search-keys="['code', 'name', 'classes']"
    >
      <template #toolbar>
        <button
          v-if="$can('subjects.manage')"
          type="button"
          @click="showImportModal = true"
          class="kt-btn kt-btn-outline kt-btn-sm"
        >
          <i class="ki-filled ki-file-up"></i> Import CSV / Excel
        </button>
        <button v-if="$can('subjects.manage')" type="button" @click="openCreate" class="kt-btn kt-btn-primary kt-btn-sm">
          + Add Subject
        </button>
      </template>

      <template #row="{ row: s }">
        <td class="text-sm font-mono">{{ s.code || '-' }}</td>
        <td class="font-medium text-sm text-mono">{{ s.name }}</td>
        <td>
          <div class="flex flex-wrap gap-1">
            <span v-for="c in s.classes" :key="c.id" class="px-2 py-0.5 text-xs rounded bg-slate-100 text-slate-700">
              {{ c.name }}
            </span>
            <span v-if="!s.classes.length" class="text-xs text-muted-foreground">Standalone</span>
          </div>
        </td>
        <td class="text-sm text-foreground">{{ s.max_mark || '-' }} / {{ s.pass_mark || '-' }}</td>
      </template>

      <template v-if="canManage" #actions="{ row: s }">
        <button type="button" @click="openEdit(s)" class="kt-btn kt-btn-icon kt-btn-ghost" title="Edit Subject">
          <i class="ki-filled ki-notepad-edit"></i>
        </button>
        <button type="button" @click="remove(s)" class="kt-btn kt-btn-icon kt-btn-ghost text-destructive" title="Delete Subject">
          <i class="ki-filled ki-trash"></i>
        </button>
      </template>
    </DataTable>

    <ImportSpreadsheetModal
      :show="showImportModal"
      title="Import Subjects (CSV / Excel)"
      type="subjects"
      endpoint="/admin/subjects/import"
      hint="Columns: code, subject_name, max_mark, pass_mark, classes (| or , separated), instructor_email."
      @close="showImportModal = false"
    />

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-lg w-full p-6 space-y-4">
        <h3 class="text-lg font-bold">{{ editing ? 'Edit Subject' : 'Add Subject' }}</h3>
        <form @submit.prevent="submit" class="space-y-3">
          <div class="grid grid-cols-3 gap-3">
            <div class="col-span-2">
              <label class="block text-xs font-medium mb-1">Subject Name * (up to 255 chars)</label>
              <input v-model="form.name" type="text" maxlength="255" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Subject Code</label>
              <input v-model="form.code" type="text" maxlength="50" class="kt-input w-full" />
            </div>
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Max Mark</label>
              <input v-model="form.max_mark" type="number" step="0.01" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Pass Mark</label>
              <input v-model="form.pass_mark" type="number" step="0.01" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Instructor</label>
              <select v-model="form.instructor_id" class="kt-select w-full">
                <option :value="null">-- None --</option>
                <option v-for="t in instructors" :key="t.id" :value="t.id">{{ t.name }}</option>
              </select>
            </div>
          </div>
          <div v-if="settings.academic_mode !== 'subject_only'">
            <label class="block text-xs font-medium mb-1">Assign to Classes (optional for standalone)</label>
            <MultiSelectDropdown
              v-model="form.class_ids"
              :options="classes"
              placeholder="-- Select Classes (optional) --"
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

const props = defineProps({
  subjects: Array,
  classes: Array,
  instructors: Array,
  assignments: Array,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const canManage = computed(() => (page.props.auth?.user?.permissions || []).includes('subjects.manage'));
const subjectColumns = [
  { key: 'code', label: 'Code', thClass: 'w-[120px]' },
  { key: 'name', label: 'Subject Name', thClass: 'min-w-[240px]' },
  { key: 'classes', label: 'Classes', sortable: false },
  { key: 'max_mark', label: 'Max / Pass Mark', thClass: 'w-[160px]' },
];
const base = () => page.props.base_url || '';

const showModal = ref(false);
const showImportModal = ref(false);
const editing = ref(null);

const form = useForm({
  code: '',
  name: '',
  book_name: '',
  max_mark: 20,
  pass_mark: 10,
  class_ids: [],
  instructor_id: null,
});

const openCreate = () => {
  editing.value = null;
  form.reset();
  showModal.value = true;
};

const openEdit = (s) => {
  editing.value = s;
  form.code = s.code || '';
  form.name = s.name;
  form.max_mark = s.max_mark || '';
  form.pass_mark = s.pass_mark || '';
  form.class_ids = (s.classes || []).map((c) => c.id);
  const match = (props.assignments || []).find((a) => a.subject_id === s.id);
  form.instructor_id = match ? match.instructor_id : null;
  showModal.value = true;
};

const submit = () => {
  if (editing.value) {
    form.put(`${base()}/admin/subjects/${editing.value.id}`, { onSuccess: () => (showModal.value = false) });
  } else {
    form.post(`${base()}/admin/subjects`, { onSuccess: () => (showModal.value = false) });
  }
};

const remove = (s) => {
  if (!confirm(`Delete subject "${s.name}"?`)) return;
  router.delete(`${base()}/admin/subjects/${s.id}`);
};
</script>
