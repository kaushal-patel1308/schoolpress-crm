<template>
  <Head title="Marks Entry" />
  <AdminLayout title="Marks Entry & Export">
    <div class="kt-card">
      <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          <select v-if="settings.academic_mode !== 'subject_only'" v-model="classId" @change="reload" class="kt-select w-48">
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <select v-if="settings.academic_mode !== 'class_only'" v-model="subjectId" @change="reload" class="kt-select w-56">
            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <select v-model="examId" @change="reload" class="kt-select w-48">
            <option v-for="e in exams" :key="e.id" :value="e.id">{{ e.name }}</option>
          </select>
        </div>
        <a
          :href="$url(`/admin/marks/export?class_id=${classId}&subject_id=${subjectId}&exam_id=${examId}`)"
          class="kt-btn kt-btn-outline kt-btn-sm"
        >
          Export CSV (Fixed Name & Roll)
        </a>
      </div>

      <div class="kt-card-content">
        <form @submit.prevent="save">
          <table class="kt-table kt-table-border">
            <thead>
              <tr>
                <th>Roll No.</th>
                <th>Student Name</th>
                <th class="w-40">Mark</th>
                <th>Remarks</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="st in students" :key="st.id">
                <td>{{ st.student_profile?.roll_no || '-' }}</td>
                <td class="font-semibold">{{ st.name }}</td>
                <td>
                  <input v-model="entryMap[st.id].mark" type="text" class="kt-input w-28" placeholder="0 - 20 / 100" />
                </td>
                <td>
                  <input v-model="entryMap[st.id].remarks" type="text" class="kt-input w-full" placeholder="Optional remarks" />
                </td>
              </tr>
              <tr v-if="!students.length">
                <td colspan="4" class="text-center text-muted-foreground py-6">No enrolled students found.</td>
              </tr>
            </tbody>
          </table>

          <div v-if="students.length" class="flex justify-end mt-4">
            <button type="submit" :disabled="saving" class="kt-btn kt-btn-primary">
              {{ saving ? 'Saving...' : 'Save Marks' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  classes: Array, subjects: Array, exams: Array,
  selectedClass: Number, selectedSubject: Number, selectedExam: Number,
  students: Array, existingMarks: Object,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const base = () => page.props.base_url || '';

const classId = ref(props.selectedClass || 0);
const subjectId = ref(props.selectedSubject || 0);
const examId = ref(props.selectedExam || 0);
const saving = ref(false);
const entryMap = reactive({});

const syncMap = () => {
  props.students.forEach((st) => {
    const ex = props.existingMarks?.[st.id];
    entryMap[st.id] = {
      mark: ex?.mark ?? '',
      remarks: ex?.remarks ?? '',
    };
  });
};
syncMap();
watch(() => [props.students, props.existingMarks], syncMap);

const reload = () => {
  router.get(`${base()}/admin/marks`, {
    class_id: classId.value, subject_id: subjectId.value, exam_id: examId.value,
  });
};

const save = () => {
  saving.value = true;
  router.post(`${base()}/admin/marks`, {
    class_id: classId.value, subject_id: subjectId.value, exam_id: examId.value, entries: entryMap,
  }, { onFinish: () => (saving.value = false) });
};
</script>
