<template>
  <Head title="Exam Coefficients" />
  <AdminLayout title="Exam Coefficients (Configure Weights)">
    <div class="kt-card">
      <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
          <div v-if="settings.academic_mode !== 'subject_only'">
            <label class="block text-xs font-medium mb-1">Class</label>
            <select v-model="classId" @change="reload" class="kt-select w-52">
              <option :value="0">-- Select Class --</option>
              <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
          <div v-if="settings.academic_mode !== 'class_only'">
            <label class="block text-xs font-medium mb-1">Subject</label>
            <select v-model="subjectId" @change="reload" class="kt-select w-64">
              <option :value="0">-- Select Subject --</option>
              <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </div>
        </div>
        <Link :href="$url(`/admin/final-grades?class_id=${classId}&subject_id=${subjectId}`)" class="kt-btn kt-btn-outline kt-btn-sm">
          View Final Weighted Grades →
        </Link>
      </div>

      <div class="kt-card-content">
        <div v-if="!exams.length" class="p-6 text-center text-sm text-muted-foreground bg-accent/40 rounded-lg">
          No exams found for this selection. Create exams under the Exams menu first.
        </div>

        <form v-else @submit.prevent="save">
          <table class="kt-table kt-table-border">
            <thead>
              <tr>
                <th class="w-12">#</th>
                <th>Exam Name</th>
                <th>Dates</th>
                <th class="w-56">Weight / Coefficient (%)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(ex, idx) in exams" :key="ex.id">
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
                    <span class="font-semibold text-muted-foreground">%</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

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
            <button type="submit" :disabled="saving" class="kt-btn kt-btn-primary">
              {{ saving ? 'Saving...' : 'Save Coefficients' }}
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
  classes: Array,
  subjects: Array,
  selectedClass: Number,
  selectedSubject: Number,
  exams: Array,
  weights: Object,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const base = () => page.props.base_url || '';

const classId = ref(props.selectedClass || 0);
const subjectId = ref(props.selectedSubject || 0);
const saving = ref(false);
const weightMap = reactive({});

const syncWeights = () => {
  props.exams.forEach((ex) => {
    weightMap[ex.id] = Number(props.weights?.[ex.id] ?? 0);
  });
};
syncWeights();
watch(() => [props.exams, props.weights], syncWeights);

const totalWeight = computed(() =>
  props.exams.reduce((sum, ex) => sum + (Number(weightMap[ex.id]) || 0), 0)
);
const isComplete = computed(() => Math.abs(totalWeight.value - 100) < 0.01);

const reload = () => {
  router.get(`${base()}/admin/exam-coefficients`, {
    class_id: classId.value,
    subject_id: subjectId.value,
  });
};

const save = () => {
  saving.value = true;
  router.post(`${base()}/admin/exam-coefficients`, {
    class_id: classId.value,
    subject_id: subjectId.value,
    weights: { ...weightMap },
  }, {
    onFinish: () => (saving.value = false),
  });
};
</script>
