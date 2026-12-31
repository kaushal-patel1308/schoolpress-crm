<template>
  <Head title="Exams & Weights" />
  <AdminLayout title="Exams & Coefficients">
    <!-- Top Tabs -->
    <div v-if="$can('exams.coefficients')" class="flex flex-wrap items-center gap-2 mb-5">
      <button
        type="button"
        @click="switchTab('schedule')"
        :class="['kt-btn kt-btn-sm', currentTab === 'schedule' ? 'kt-btn-primary' : 'kt-btn-outline']"
      >
        <i class="ki-filled ki-questionnaire-tablet"></i>
        Exams Schedule ({{ exams.length }})
      </button>
      <button
        type="button"
        @click="switchTab('weights')"
        :class="['kt-btn kt-btn-sm', currentTab === 'weights' ? 'kt-btn-primary' : 'kt-btn-outline']"
      >
        <i class="ki-filled ki-percentage"></i>
        Configure Weights (Coefficients)
      </button>
    </div>

    <!-- TAB 1: EXAMS SCHEDULE -->
    <DataTable
      v-if="currentTab === 'schedule'"
      title="Exams Schedule"
      :rows="exams"
      :columns="examColumns"
      :selectable="canManage"
      search-placeholder="Search exams..."
      :search-keys="['name', 'school_class.name', 'subjects', 'start_date']"
    >
      <template #toolbar>
        <button v-if="$can('exams.manage')" type="button" @click="openCreate" class="kt-btn kt-btn-primary kt-btn-sm">
          + Create Exam
        </button>
      </template>

      <template #row="{ row: e }">
        <td class="font-medium text-sm text-mono">{{ e.name }}</td>
        <td class="text-sm text-foreground">{{ e.school_class?.name || 'All / Standalone' }}</td>
        <td>
          <div class="flex flex-col gap-1">
            <div v-for="s in e.subjects" :key="s.id" class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 text-xs rounded bg-primary/10 text-primary font-medium">
                {{ s.name }}
              </span>
              <span
                v-if="s.pivot?.exam_date || s.pivot?.start_time || s.pivot?.end_time || s.pivot?.room"
                class="text-[11px] text-secondary-foreground font-mono"
              >
                {{ s.pivot?.exam_date || e.start_date || '' }}
                <template v-if="s.pivot?.start_time || s.pivot?.end_time">
                  ({{ formatTime(s.pivot?.start_time) || '?' }}–{{ formatTime(s.pivot?.end_time) || '?' }})
                </template>
                <template v-if="s.pivot?.room"> • {{ s.pivot.room }}</template>
              </span>
            </div>
          </div>
        </td>
        <td>
          <div class="flex flex-wrap items-center gap-1">
            <span
              v-for="c in e.coefficients"
              :key="c.id"
              class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-700 font-semibold"
              :title="c.subject?.name"
            >
              {{ c.subject?.name ? `${c.subject.name.slice(0, 18)}${c.subject.name.length > 18 ? '…' : ''}: ` : '' }}{{ Number(c.weight) }}%
            </span>
            <button
              v-if="$can('exams.coefficients') && !(e.coefficients || []).length"
              type="button"
              @click="jumpToWeights(e)"
              class="text-xs text-primary hover:underline font-medium"
            >
              Set Weights →
            </button>
            <span v-else-if="!(e.coefficients || []).length" class="text-xs text-secondary-foreground">-</span>
          </div>
        </td>
        <td class="text-sm text-foreground whitespace-nowrap">
          <div>{{ e.start_date || '-' }} → {{ e.end_date || '-' }}</div>
          <div v-if="e.start_time || e.end_time" class="text-xs text-secondary-foreground font-mono mt-0.5">
            {{ formatTime(e.start_time) || '?' }} – {{ formatTime(e.end_time) || '?' }}
          </div>
        </td>
      </template>

      <template v-if="canManage" #actions="{ row: e }">
        <button
          v-if="$can('exams.coefficients')"
          type="button"
          @click="jumpToWeights(e)"
          class="kt-btn kt-btn-icon kt-btn-ghost text-primary"
          title="Configure Weights"
        >
          <i class="ki-filled ki-percentage"></i>
        </button>
        <button type="button" @click="openEdit(e)" class="kt-btn kt-btn-icon kt-btn-ghost" title="Edit Exam">
          <i class="ki-filled ki-notepad-edit"></i>
        </button>
        <button type="button" @click="remove(e)" class="kt-btn kt-btn-icon kt-btn-ghost text-destructive" title="Delete Exam">
          <i class="ki-filled ki-trash"></i>
        </button>
      </template>
    </DataTable>

    <!-- TAB 2: CONFIGURE WEIGHTS (COEFFICIENTS) -->
    <div v-else class="kt-card w-full">
      <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
          <div v-if="settings.academic_mode !== 'subject_only'">
            <label class="block text-xs font-medium mb-1">Class</label>
            <select v-model="wClassId" @change="reloadWeights" class="kt-select w-52">
              <option :value="0">-- Select Class --</option>
              <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
          <div v-if="settings.academic_mode !== 'class_only'">
            <label class="block text-xs font-medium mb-1">Subject</label>
            <select v-model="wSubjectId" @change="reloadWeights" class="kt-select w-72">
              <option :value="0">-- Select Subject --</option>
              <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </div>
        </div>
        <Link :href="$url(`/admin/final-grades?class_id=${wClassId}&subject_id=${wSubjectId}`)" class="kt-btn kt-btn-outline kt-btn-sm">
          View Final Weighted Grades →
        </Link>
      </div>

      <div class="kt-card-content">
        <div v-if="!weightExams.length" class="p-6 text-center text-sm text-secondary-foreground bg-accent/40 rounded-lg">
          No exams found for this Class &amp; Subject selection. Switch to <strong>Exams Schedule</strong> to create or link exams first.
        </div>

        <form v-else @submit.prevent="saveWeights">
          <div class="kt-scrollable-x-auto">
            <table class="kt-table kt-table-border w-full">
              <thead>
                <tr>
                  <th class="w-12">#</th>
                  <th>Exam Name</th>
                  <th>Dates</th>
                  <th class="w-56">Weight / Coefficient (%)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(ex, idx) in weightExams" :key="ex.id">
                  <td>{{ idx + 1 }}</td>
                  <td class="font-semibold">{{ ex.name }}</td>
                  <td>{{ ex.start_date || '-' }} → {{ ex.end_date || '-' }}</td>
                  <td>
                    <div class="flex items-center gap-2">
                      <input
                        v-model.number="weightMap[ex.id]"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        class="kt-input w-28 font-semibold"
                      />
                      <span class="font-semibold text-secondary-foreground">%</span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="mt-4 p-4 rounded-lg bg-accent/50 border border-border flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <span class="text-sm font-semibold">Total Weight:</span>
              <span class="text-lg font-bold text-foreground">{{ totalWeight.toFixed(2) }}%</span>
              <span
                :class="[
                  'px-2.5 py-1 rounded-full text-xs font-semibold',
                  isComplete ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'
                ]"
              >
                {{ isComplete ? '✓ Complete (100%)' : '⚠ Total should equal 100%' }}
              </span>
            </div>
            <button type="submit" :disabled="savingWeights" class="kt-btn kt-btn-primary">
              {{ savingWeights ? 'Saving...' : 'Save Coefficients' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Create / Edit Exam Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-white rounded-xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto my-auto">
        <h3 class="text-lg font-bold">{{ editing ? 'Edit Exam' : 'Create Exam' }}</h3>
        <form @submit.prevent="submit" class="space-y-4">
          <div class="grid sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Exam Name *</label>
              <input v-model="form.name" type="text" class="kt-input w-full" required />
            </div>
            <div v-if="settings.academic_mode !== 'subject_only'">
              <label class="block text-xs font-medium mb-1">Class</label>
              <select v-model="form.class_id" class="kt-select w-full">
                <option :value="null">-- Optional / Standalone --</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Start Date</label>
              <input v-model="form.start_date" type="date" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Start Time (Optional)</label>
              <input v-model="form.start_time" type="time" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">End Date</label>
              <input v-model="form.end_date" type="date" class="kt-input w-full" />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">End Time (Optional)</label>
              <input v-model="form.end_time" type="time" class="kt-input w-full" />
            </div>
          </div>

          <div v-if="settings.academic_mode !== 'class_only'" class="space-y-3">
            <div>
              <label class="block text-xs font-medium mb-1">Subjects</label>
              <MultiSelectDropdown
                v-model="form.subject_ids"
                :options="subjects"
                placeholder="-- Select Subjects --"
              />
            </div>

            <!-- Per-Subject Exam Date & Time Slot -->
            <div v-if="form.subject_ids.length" class="border border-border rounded-lg p-3 bg-accent/20 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div class="text-xs font-semibold text-foreground">Subject-Wise Exam Date &amp; Time Slots (Optional)</div>
                  <div class="text-[11px] text-muted-foreground">Set a specific date, time slot, and room per subject when subjects are examined at different times.</div>
                </div>
                <button
                  type="button"
                  @click="copyExamTimingToSubjects"
                  class="kt-btn kt-btn-light kt-btn-xs"
                >
                  Copy Exam Date/Time to All
                </button>
              </div>

              <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                <div
                  v-for="sid in form.subject_ids"
                  :key="sid"
                  class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2 rounded-lg bg-white border border-border"
                >
                  <div class="sm:col-span-4 text-xs font-semibold text-foreground truncate" :title="subjectName(sid)">
                    {{ subjectName(sid) }}
                  </div>
                  <div class="sm:col-span-3">
                    <input
                      v-model="ensureSchedule(sid).exam_date"
                      type="date"
                      class="kt-input kt-input-sm w-full text-xs"
                      title="Subject Exam Date"
                    />
                  </div>
                  <div class="sm:col-span-2">
                    <input
                      v-model="ensureSchedule(sid).start_time"
                      type="time"
                      class="kt-input kt-input-sm w-full text-xs"
                      title="Start Time"
                    />
                  </div>
                  <div class="sm:col-span-2">
                    <input
                      v-model="ensureSchedule(sid).end_time"
                      type="time"
                      class="kt-input kt-input-sm w-full text-xs"
                      title="End Time"
                    />
                  </div>
                  <div class="sm:col-span-1">
                    <input
                      v-model="ensureSchedule(sid).room"
                      type="text"
                      class="kt-input kt-input-sm w-full text-xs"
                      placeholder="Room"
                      title="Room / Hall"
                    />
                  </div>
                </div>
              </div>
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
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import MultiSelectDropdown from '@/Components/MultiSelectDropdown.vue';

const props = defineProps({
  activeTab: { type: String, default: 'schedule' },
  exams: { type: Array, default: () => [] },
  classes: { type: Array, default: () => [] },
  subjects: { type: Array, default: () => [] },
  selectedClass: Number,
  selectedSubject: Number,
  weightExams: { type: Array, default: () => [] },
  weights: { type: Object, default: () => ({}) },
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const canManage = computed(() => (page.props.auth?.user?.permissions || []).includes('exams.manage'));
const examColumns = [
  { key: 'name', label: 'Exam Name', thClass: 'min-w-[170px]' },
  { key: 'school_class.name', label: 'Class' },
  { key: 'subjects', label: 'Subjects', sortable: false },
  { key: 'coefficients', label: 'Weights (%)', sortable: false },
  { key: 'start_date', label: 'Dates', thClass: 'w-[210px]' },
];
const base = () => page.props.base_url || '';

const currentTab = ref(props.activeTab || 'schedule');
watch(() => props.activeTab, (t) => { if (t) currentTab.value = t; });

// Weights State
const wClassId = ref(props.selectedClass || 0);
const wSubjectId = ref(props.selectedSubject || 0);
const savingWeights = ref(false);
const weightMap = reactive({});

const syncWeights = () => {
  (props.weightExams || []).forEach((ex) => {
    weightMap[ex.id] = Number(props.weights?.[ex.id] ?? 0);
  });
};
syncWeights();
watch(() => [props.weightExams, props.weights], syncWeights);

const totalWeight = computed(() =>
  (props.weightExams || []).reduce((sum, ex) => sum + (Number(weightMap[ex.id]) || 0), 0)
);
const isComplete = computed(() => Math.abs(totalWeight.value - 100) < 0.01);

const switchTab = (tab) => {
  currentTab.value = tab;
  if (tab === 'weights') {
    reloadWeights();
  }
};

const reloadWeights = () => {
  router.get(`${base()}/admin/exams`, {
    tab: 'weights',
    class_id: wClassId.value,
    subject_id: wSubjectId.value,
  }, { preserveState: true });
};

const jumpToWeights = (exam) => {
  wClassId.value = exam.class_id || wClassId.value;
  wSubjectId.value = exam.subjects?.[0]?.id || wSubjectId.value;
  currentTab.value = 'weights';
  reloadWeights();
};

const saveWeights = () => {
  savingWeights.value = true;
  router.post(
    `${base()}/admin/exam-coefficients`,
    { class_id: wClassId.value, subject_id: wSubjectId.value, weights: weightMap },
    { onFinish: () => (savingWeights.value = false) }
  );
};

// Schedule CRUD State
const showModal = ref(false);
const editing = ref(null);
const form = useForm({
  name: '',
  class_id: null,
  start_date: '',
  start_time: '',
  end_date: '',
  end_time: '',
  subject_ids: [],
  subject_schedules: {},
});

const formatTime = (t) => (t ? String(t).slice(0, 5) : '');
const subjectName = (sid) => props.subjects.find((s) => s.id === sid)?.name || `Subject #${sid}`;

const ensureSchedule = (sid) => {
  if (!form.subject_schedules[sid]) {
    form.subject_schedules[sid] = {
      exam_date: form.start_date || '',
      start_time: form.start_time || '',
      end_time: form.end_time || '',
      room: '',
    };
  }
  return form.subject_schedules[sid];
};

watch(() => form.subject_ids, (ids) => {
  (ids || []).forEach((sid) => ensureSchedule(sid));
}, { deep: true });

const copyExamTimingToSubjects = () => {
  (form.subject_ids || []).forEach((sid) => {
    const row = ensureSchedule(sid);
    row.exam_date = form.start_date || row.exam_date;
    row.start_time = form.start_time || row.start_time;
    row.end_time = form.end_time || row.end_time;
  });
};

const openCreate = () => {
  editing.value = null;
  form.name = '';
  form.class_id = null;
  form.start_date = '';
  form.start_time = '';
  form.end_date = '';
  form.end_time = '';
  form.subject_ids = [];
  form.subject_schedules = {};
  form.clearErrors();
  showModal.value = true;
};

const openEdit = (e) => {
  editing.value = e;
  form.clearErrors();
  form.name = e.name;
  form.class_id = e.class_id;
  form.start_date = e.start_date ? String(e.start_date).slice(0, 10) : '';
  form.start_time = formatTime(e.start_time);
  form.end_date = e.end_date ? String(e.end_date).slice(0, 10) : '';
  form.end_time = formatTime(e.end_time);
  const scheds = {};
  (e.subjects || []).forEach((s) => {
    scheds[s.id] = {
      exam_date: s.pivot?.exam_date ? String(s.pivot.exam_date).slice(0, 10) : '',
      start_time: formatTime(s.pivot?.start_time),
      end_time: formatTime(s.pivot?.end_time),
      room: s.pivot?.room || '',
    };
  });
  form.subject_schedules = scheds;
  form.subject_ids = (e.subjects || []).map((s) => s.id);
  showModal.value = true;
};

const submit = () => {
  if (editing.value) {
    form.put(`${base()}/admin/exams/${editing.value.id}`, { onSuccess: () => (showModal.value = false) });
  } else {
    form.post(`${base()}/admin/exams`, { onSuccess: () => (showModal.value = false) });
  }
};

const remove = (e) => {
  if (!confirm(`Delete exam "${e.name}"?`)) return;
  router.delete(`${base()}/admin/exams/${e.id}`);
};
</script>
