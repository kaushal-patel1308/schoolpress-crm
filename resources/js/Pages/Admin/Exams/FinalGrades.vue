<template>
  <Head title="Final Weighted Grades" />
  <AdminLayout title="Final Weighted Grades">
    <!-- Student / Parent Portal View -->
    <DataTable
      v-if="isStudentOrParent"
      :title="`Final Weighted Subject Grades — ${studentName}`"
      :rows="studentReport"
      :columns="studentGradeColumns"
      row-key="row_key"
      search-placeholder="Search subject..."
      :search-keys="['subject_name', 'class_name', 'final_grade']"
    >
      <template #toolbar>
        <Link v-if="studentId" :href="$url(`/admin/students/${studentId}/history`)" class="kt-btn kt-btn-outline kt-btn-sm">
          Full Academic History &amp; Attendance
        </Link>
      </template>

      <template #row="{ row: item, index: idx }">
        <td class="text-sm text-secondary-foreground">{{ idx + 1 }}</td>
        <td class="font-medium text-sm text-mono">
          <div>{{ item.subject_name }}</div>
          <div class="text-xs text-secondary-foreground flex flex-wrap items-center gap-1.5 mt-0.5">
            <span v-if="item.class_name">{{ item.class_name }}</span>
            <span v-if="item.academic_year">({{ item.academic_year }})</span>
            <span
              v-if="item.enrollment_status && item.enrollment_status !== 'active'"
              class="px-1.5 py-0.5 rounded bg-slate-500/15 text-slate-700 text-[10px] font-semibold"
            >
              Past / Completed
            </span>
          </div>
        </td>
        <td>
          <div class="flex flex-wrap gap-2">
            <div v-for="b in item.breakdown" :key="b.exam_id" class="px-3 py-1.5 rounded-lg border border-border bg-accent/40 text-xs">
              <div class="font-semibold">
                {{ b.exam_name }}
                <span class="ms-1 px-1.5 py-0.5 rounded bg-primary text-white text-[10px]">{{ b.weight }}%</span>
              </div>
              <div class="mt-0.5 text-muted-foreground">
                <template v-if="b.has_mark">
                  <span class="font-bold text-emerald-700">{{ b.mark }}</span>
                  (× {{ b.weight / 100 }} = {{ b.weighted_val }})
                </template>
                <span v-else class="italic">Not graded</span>
              </div>
            </div>
          </div>
        </td>
        <td class="text-center font-bold text-lg text-primary">
          {{ Number(item.final_grade).toFixed(2) }}
        </td>
      </template>
    </DataTable>

    <!-- Admin / Instructor / School Manager Class Sheet -->
    <DataTable
      v-else
      title="Final Weighted Grades Sheet"
      :rows="rows"
      :columns="gradeSheetColumns"
      row-key="student_id"
      search-placeholder="Search students..."
      :search-keys="['roll_no', 'name']"
      empty-text="No student records found."
    >
      <template #filters>
        <div class="flex flex-wrap items-center gap-2">
          <select v-if="settings.academic_mode !== 'subject_only'" v-model="classId" @change="reload" class="kt-select w-48">
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <select v-if="settings.academic_mode !== 'class_only'" v-model="subjectId" @change="reload" class="kt-select w-64">
            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <label class="flex items-center gap-1.5 text-xs text-foreground cursor-pointer ms-1">
            <input type="checkbox" v-model="showArchived" @change="reload" class="kt-checkbox" />
            Include Past Students
          </label>
        </div>
      </template>

      <template #toolbar>
        <Link v-if="$can('exams.coefficients')" :href="$url(`/admin/exams?tab=weights&class_id=${classId}&subject_id=${subjectId}`)" class="kt-btn kt-btn-outline kt-btn-sm">
          ← Configure Weights
        </Link>
      </template>

      <template #row="{ row }">
        <td class="text-sm font-mono">{{ row.roll_no }}</td>
        <td class="font-medium text-sm text-mono">
          {{ row.name }}
          <span
            v-if="row.enrollment_status && row.enrollment_status !== 'active'"
            class="ms-1.5 px-1.5 py-0.5 text-[10px] rounded bg-slate-500/15 text-slate-600"
          >
            Past
          </span>
        </td>
        <td v-for="b in row.breakdown" :key="b.exam_id" class="text-center">
          <template v-if="b.has_mark">
            <div class="font-semibold">{{ b.mark }}</div>
            <div class="text-[11px] text-muted-foreground">({{ b.weighted_val }})</div>
          </template>
          <span v-else class="text-xs italic text-muted-foreground">Pending</span>
        </td>
        <td class="text-center font-bold text-base text-primary bg-primary/5">
          {{ Number(row.final_grade).toFixed(2) }}
        </td>
      </template>
    </DataTable>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';

const props = defineProps({
  isStudentOrParent: Boolean,
  studentId: Number,
  studentName: String,
  studentReport: Array,
  classes: Array,
  subjects: Array,
  selectedClass: Number,
  selectedSubject: Number,
  includeArchived: Boolean,
  exams: Array,
  rows: Array,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const studentGradeColumns = [
  { key: 'idx', label: '#', sortable: false, thClass: 'w-[60px]' },
  { key: 'subject_name', label: 'Subject', thClass: 'min-w-[200px]' },
  { key: 'breakdown', label: 'Exam Breakdown (Weight & Mark)', sortable: false },
  { key: 'final_grade', label: 'Final Weighted Grade', thClass: 'text-center w-[180px]' },
];
const gradeSheetColumns = computed(() => [
  { key: 'roll_no', label: 'Roll No.', thClass: 'w-[120px]' },
  { key: 'name', label: 'Student Name', thClass: 'min-w-[200px]' },
  ...(props.exams || []).map((ex, i) => ({
    key: `exam_${ex.id}`,
    label: `${ex.name} (${ex.weight}%)`,
    thClass: 'text-center',
    sortValue: (r) => (r.breakdown?.[i]?.has_mark ? r.breakdown[i].mark : -1),
  })),
  { key: 'final_grade', label: 'Final Weighted Grade', thClass: 'text-center bg-primary/10 text-primary w-[180px]' },
]);
const base = () => page.props.base_url || '';

const classId = ref(props.selectedClass || 0);
const subjectId = ref(props.selectedSubject || 0);
const showArchived = ref(Boolean(props.includeArchived));

const reload = () => {
  router.get(`${base()}/admin/final-grades`, {
    class_id: classId.value,
    subject_id: subjectId.value,
    include_archived: showArchived.value ? 1 : 0,
  });
};
</script>
