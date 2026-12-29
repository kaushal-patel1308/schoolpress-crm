<template>
  <Head title="Attendance" />
  <AdminLayout title="Attendance">
    <!-- ==================== STUDENT / PARENT VIEW ==================== -->
    <template v-if="isStudentView">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
        <div class="kt-card p-4">
          <div class="text-xs text-secondary-foreground">Total Records</div>
          <div class="text-2xl font-bold text-mono mt-1">{{ reportSummary.total }}</div>
        </div>
        <div class="kt-card p-4 border-s-4 border-s-emerald-500">
          <div class="text-xs text-secondary-foreground">Present</div>
          <div class="text-2xl font-bold text-emerald-700 mt-1">{{ reportSummary.present }}</div>
        </div>
        <div class="kt-card p-4 border-s-4 border-s-red-500">
          <div class="text-xs text-secondary-foreground">Absent</div>
          <div class="text-2xl font-bold text-red-700 mt-1">{{ reportSummary.absent }}</div>
        </div>
        <div class="kt-card p-4 border-s-4 border-s-amber-500">
          <div class="text-xs text-secondary-foreground">Late</div>
          <div class="text-2xl font-bold text-amber-700 mt-1">{{ reportSummary.late }}</div>
        </div>
      </div>

      <DataTable
        title="My Attendance History"
        :rows="records"
        :columns="studentHistoryColumns"
        search-placeholder="Search records..."
        :search-keys="['date', 'school_class.name', 'subject.name', 'status', 'reason']"
        empty-text="No attendance records match the selected filters."
      >
        <template #filters>
          <div class="flex flex-wrap items-center gap-2">
            <select v-if="reportStudents.length > 1" v-model="rStudentId" @change="applyReportFilters" class="kt-select w-44">
              <option :value="0">All Children</option>
              <option v-for="s in reportStudents" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <select v-if="settings.academic_mode !== 'subject_only'" v-model="rClassId" @change="applyReportFilters" class="kt-select w-40">
              <option :value="0">All Classes</option>
              <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select v-if="settings.academic_mode !== 'class_only'" v-model="rSubjectId" @change="applyReportFilters" class="kt-select w-44">
              <option :value="0">All Subjects</option>
              <option :value="-1">Daily (Full Day)</option>
              <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <select v-model="rStatus" @change="applyReportFilters" class="kt-select w-32">
              <option value="">All Status</option>
              <option value="present">Present</option>
              <option value="absent">Absent</option>
              <option value="late">Late</option>
            </select>
            <input v-model="rDateFrom" @change="applyReportFilters" type="date" class="kt-input w-36" title="From Date" />
            <input v-model="rDateTo" @change="applyReportFilters" type="date" class="kt-input w-36" title="To Date" />
          </div>
        </template>

        <template #toolbar>
          <a :href="exportCsvUrl" class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700 kt-btn-sm">
            <i class="ki-filled ki-file-down"></i> Export CSV
          </a>
        </template>

        <template #row="{ row: r }">
          <td class="text-sm text-foreground whitespace-nowrap">{{ r.date }}</td>
          <td class="text-sm text-foreground">{{ r.school_class?.name || '-' }}</td>
          <td class="text-sm font-medium text-mono">
            <span v-if="r.subject?.name">{{ r.subject.name }}</span>
            <span v-else class="px-2 py-0.5 text-xs rounded bg-accent text-secondary-foreground">Daily (Full Day)</span>
          </td>
          <td class="text-sm text-foreground whitespace-nowrap">
            {{ r.start_time ? `${r.start_time.slice(0, 5)} - ${r.end_time ? r.end_time.slice(0, 5) : ''}` : 'Full Day' }}
          </td>
          <td>
            <span :class="statusBadgeClass(r.status)">
              {{ r.status }}
            </span>
          </td>
          <td class="text-sm text-secondary-foreground whitespace-pre-line">{{ r.reason || '-' }}</td>
        </template>
      </DataTable>
    </template>

    <!-- ==================== STAFF / ADMIN VIEW (MARK + REPORT TABS) ==================== -->
    <template v-else>
      <div v-if="$can('attendance.mark')" class="flex flex-wrap items-center gap-2 mb-5">
        <button
          type="button"
          @click="switchTab('mark')"
          :class="['kt-btn kt-btn-sm', currentTab === 'mark' ? 'kt-btn-primary' : 'kt-btn-outline']"
        >
          <i class="ki-filled ki-check-squared"></i>
          Mark Attendance
        </button>
        <button
          type="button"
          @click="switchTab('report')"
          :class="['kt-btn kt-btn-sm', currentTab === 'report' ? 'kt-btn-primary' : 'kt-btn-outline']"
        >
          <i class="ki-filled ki-chart-line-up"></i>
          View Report &amp; History ({{ reportSummary.total }})
        </button>
      </div>

      <!-- TAB 1: MARK ATTENDANCE -->
      <div v-if="currentTab === 'mark' && $can('attendance.mark')" class="kt-card w-full">
        <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-3">
            <select v-if="settings.academic_mode !== 'subject_only'" v-model="classId" @change="reloadMark" class="kt-select w-48">
              <option :value="0">All / Standalone</option>
              <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>

            <select
              v-if="showSubjectSelect"
              v-model="subjectId"
              @change="reloadMark"
              class="kt-select w-64"
            >
              <option v-if="attendanceMode === 'both'" :value="0">Daily (All Subjects)</option>
              <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>

            <input v-model="dateVal" @change="reloadMark" type="date" class="kt-input w-40" />

            <template v-if="showTimeframeInputs">
              <input v-model="startTime" @change="reloadMark" type="time" class="kt-input w-36" title="Start time (e.g. 10:00)" />
              <input v-model="endTime" type="time" class="kt-input w-36" title="End time (e.g. 12:00)" />
            </template>
          </div>

          <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-primary/10 text-primary">
            Mode: {{ attendanceModeLabel }}
          </span>
        </div>

        <div class="kt-card-content">
          <form @submit.prevent="save">
            <div class="kt-scrollable-x-auto">
              <table class="kt-table kt-table-border w-full">
                <thead>
                  <tr>
                    <th class="w-[110px]">Roll No.</th>
                    <th class="w-[220px]">Student Name</th>
                    <th class="w-[260px]">Status</th>
                    <th class="min-w-[360px]">Reason (if absent / late)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="st in students" :key="st.id" class="align-top">
                    <td class="font-mono text-sm pt-4">{{ st.student_profile?.roll_no || '-' }}</td>
                    <td class="font-semibold pt-4">{{ st.name }}</td>
                    <td class="pt-4">
                      <div class="flex items-center gap-4 text-xs">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                          <input type="radio" v-model="entryMap[st.id].status" value="present" /> Present
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                          <input type="radio" v-model="entryMap[st.id].status" value="absent" /> Absent
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                          <input type="radio" v-model="entryMap[st.id].status" value="late" /> Late
                        </label>
                      </div>
                    </td>
                    <td>
                      <textarea
                        v-model="entryMap[st.id].reason"
                        rows="3"
                        class="kt-textarea w-full min-h-[88px] resize-y"
                        placeholder="Enter detailed reason for absence or late arrival..."
                      ></textarea>
                    </td>
                  </tr>
                  <tr v-if="!students.length">
                    <td colspan="4" class="text-center text-secondary-foreground py-8">
                      No students enrolled in this selection.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="students.length && $can('attendance.mark')" class="flex justify-end mt-4">
              <button type="submit" class="kt-btn kt-btn-primary">Save Attendance</button>
            </div>
          </form>
        </div>
      </div>

      <!-- TAB 2: VIEW ATTENDANCE REPORT / HISTORY BY CLASS, SUBJECT, OR STUDENT -->
      <div v-else class="space-y-5">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
          <div class="kt-card p-4">
            <div class="text-xs text-secondary-foreground">Total Matching Records</div>
            <div class="text-2xl font-bold text-mono mt-1">{{ reportSummary.total }}</div>
          </div>
          <div class="kt-card p-4 border-s-4 border-s-emerald-500">
            <div class="text-xs text-secondary-foreground">Present</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ reportSummary.present }}</div>
          </div>
          <div class="kt-card p-4 border-s-4 border-s-red-500">
            <div class="text-xs text-secondary-foreground">Absent</div>
            <div class="text-2xl font-bold text-red-700 mt-1">{{ reportSummary.absent }}</div>
          </div>
          <div class="kt-card p-4 border-s-4 border-s-amber-500">
            <div class="text-xs text-secondary-foreground">Late</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ reportSummary.late }}</div>
          </div>
        </div>

        <div class="kt-card p-4">
          <div class="flex flex-wrap gap-3 items-end">
            <div v-if="settings.academic_mode !== 'subject_only'" class="min-w-[170px] flex-1">
              <label class="block text-xs font-medium mb-1">Class</label>
              <select v-model="rClassId" @change="applyReportFilters" class="kt-select w-full">
                <option :value="0">All Classes</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div v-if="settings.academic_mode !== 'class_only'" class="min-w-[190px] flex-1">
              <label class="block text-xs font-medium mb-1">Subject</label>
              <select v-model="rSubjectId" @change="applyReportFilters" class="kt-select w-full">
                <option :value="0">All Subjects</option>
                <option :value="-1">Daily (Full Day Only)</option>
                <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div class="min-w-[170px] flex-1">
              <label class="block text-xs font-medium mb-1">Student</label>
              <select v-model="rStudentId" @change="applyReportFilters" class="kt-select w-full">
                <option :value="0">All Students</option>
                <option v-for="st in reportStudents" :key="st.id" :value="st.id">{{ st.name }}</option>
              </select>
            </div>
            <div class="w-36 shrink-0">
              <label class="block text-xs font-medium mb-1">Status</label>
              <select v-model="rStatus" @change="applyReportFilters" class="kt-select w-full">
                <option value="">All</option>
                <option value="present">Present</option>
                <option value="absent">Absent</option>
                <option value="late">Late</option>
              </select>
            </div>
            <div class="w-40 shrink-0">
              <label class="block text-xs font-medium mb-1">From Date</label>
              <input v-model="rDateFrom" @change="applyReportFilters" type="date" class="kt-input w-full" />
            </div>
            <div class="w-40 shrink-0">
              <label class="block text-xs font-medium mb-1">To Date</label>
              <input v-model="rDateTo" @change="applyReportFilters" type="date" class="kt-input w-full" />
            </div>
            <div class="shrink-0">
              <button type="button" @click="resetReportFilters" class="kt-btn kt-btn-outline kt-btn-sm h-[38px]" title="Reset filters">
                Reset
              </button>
            </div>
          </div>
        </div>

        <DataTable
          title="Attendance Report & History"
          :rows="reportRecords"
          :columns="staffReportColumns"
          search-placeholder="Quick search student, class, subject..."
          :search-keys="['date', 'user.name', 'user.student_profile.roll_no', 'school_class.name', 'subject.name', 'status', 'reason']"
          empty-text="No attendance records match the selected filters."
        >
          <template #toolbar>
            <a :href="exportCsvUrl" class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700 kt-btn-sm">
              <i class="ki-filled ki-file-down"></i> Export CSV
            </a>
          </template>

          <template #row="{ row: r }">
            <td class="text-sm text-foreground whitespace-nowrap">{{ r.date }}</td>
            <td class="text-sm font-mono">{{ r.user?.student_profile?.roll_no || '-' }}</td>
            <td class="text-sm font-semibold text-mono">{{ r.user?.name || '-' }}</td>
            <td class="text-sm text-foreground">{{ r.school_class?.name || '-' }}</td>
            <td class="text-sm font-medium">
              <span v-if="r.subject?.name">{{ r.subject.name }}</span>
              <span v-else class="px-2 py-0.5 text-xs rounded bg-accent text-secondary-foreground">Daily (Full Day)</span>
            </td>
            <td class="text-sm text-foreground whitespace-nowrap">
              {{ r.start_time ? `${r.start_time.slice(0, 5)} - ${r.end_time ? r.end_time.slice(0, 5) : ''}` : 'Full Day' }}
            </td>
            <td>
              <span :class="statusBadgeClass(r.status)">
                {{ r.status }}
              </span>
            </td>
            <td class="text-sm text-secondary-foreground whitespace-pre-line">{{ r.reason || '-' }}</td>
            <td class="text-xs text-secondary-foreground">{{ r.marker?.name || '-' }}</td>
          </template>
        </DataTable>
      </div>
    </template>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';

const props = defineProps({
  isStudentView: Boolean,
  activeTab: { type: String, default: 'mark' },
  records: { type: Array, default: () => [] },
  classes: { type: Array, default: () => [] },
  subjects: { type: Array, default: () => [] },
  selectedClass: Number,
  selectedSubject: Number,
  selectedDate: String,
  startTime: String,
  endTime: String,
  students: { type: Array, default: () => [] },
  existing: Object,
  reportRecords: { type: Array, default: () => [] },
  reportSummary: { type: Object, default: () => ({ total: 0, present: 0, absent: 0, late: 0 }) },
  reportFilters: { type: Object, default: () => ({}) },
  reportStudents: { type: Array, default: () => [] },
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const attendanceMode = computed(() => settings.value.attendance_mode || 'both');
const showSubjectSelect = computed(() => attendanceMode.value !== 'daily' && settings.value.academic_mode !== 'class_only');
const showTimeframeInputs = computed(() => attendanceMode.value === 'per_subject' || (attendanceMode.value === 'both' && subjectId.value > 0));
const attendanceModeLabel = computed(() => ({
  daily: 'Once per Day',
  per_subject: 'Per Subject + Timeframe',
  both: 'Daily + Per Subject',
}[attendanceMode.value] || 'Daily + Per Subject'));

const studentHistoryColumns = [
  { key: 'date', label: 'Date', thClass: 'w-[120px]' },
  { key: 'school_class.name', label: 'Class' },
  { key: 'subject.name', label: 'Subject' },
  { key: 'start_time', label: 'Timeframe' },
  { key: 'status', label: 'Status' },
  { key: 'reason', label: 'Reason' },
];

const staffReportColumns = [
  { key: 'date', label: 'Date', thClass: 'w-[115px]' },
  { key: 'user.student_profile.roll_no', label: 'Roll No.', thClass: 'w-[100px]' },
  { key: 'user.name', label: 'Student', thClass: 'min-w-[160px]' },
  { key: 'school_class.name', label: 'Class' },
  { key: 'subject.name', label: 'Subject' },
  { key: 'start_time', label: 'Timeframe' },
  { key: 'status', label: 'Status' },
  { key: 'reason', label: 'Reason', thClass: 'min-w-[180px]' },
  { key: 'marker.name', label: 'Marked By' },
];

const base = () => page.props.base_url || '';
const currentTab = ref(props.activeTab || 'mark');

// Mark Attendance State
const classId = ref(props.selectedClass || 0);
const subjectId = ref(props.selectedSubject || 0);
const dateVal = ref(props.selectedDate || '');
const startTime = ref(props.startTime || '');
const endTime = ref(props.endTime || '');
const entryMap = reactive({});

// Report Filter State
const rClassId = ref(props.reportFilters?.filter_class_id || 0);
const rSubjectId = ref(props.reportFilters?.filter_subject_id || 0);
const rStudentId = ref(props.reportFilters?.filter_student_id || 0);
const rStatus = ref(props.reportFilters?.filter_status || '');
const rDateFrom = ref(props.reportFilters?.date_from || '');
const rDateTo = ref(props.reportFilters?.date_to || '');

const statusBadgeClass = (status) => {
  if (status === 'present') return 'px-2.5 py-0.5 text-xs rounded-full font-semibold bg-emerald-100 text-emerald-700 capitalize';
  if (status === 'late') return 'px-2.5 py-0.5 text-xs rounded-full font-semibold bg-amber-100 text-amber-800 capitalize';
  return 'px-2.5 py-0.5 text-xs rounded-full font-semibold bg-red-100 text-red-700 capitalize';
};

const reportQueryParams = () => ({
  tab: 'report',
  filter_class_id: rClassId.value,
  filter_subject_id: rSubjectId.value,
  filter_student_id: rStudentId.value,
  filter_status: rStatus.value,
  date_from: rDateFrom.value,
  date_to: rDateTo.value,
});

const exportCsvUrl = computed(() => {
  const qs = new URLSearchParams({
    filter_class_id: String(rClassId.value || 0),
    filter_subject_id: String(rSubjectId.value || 0),
    filter_student_id: String(rStudentId.value || 0),
    filter_status: String(rStatus.value || ''),
    date_from: String(rDateFrom.value || ''),
    date_to: String(rDateTo.value || ''),
  });
  return `${base()}/admin/attendance/export?${qs.toString()}`;
});

const syncMap = () => {
  (props.students || []).forEach((st) => {
    const ex = props.existing?.[st.id];
    entryMap[st.id] = {
      status: ex?.status || 'present',
      reason: ex?.reason || '',
    };
  });
};
syncMap();
watch(() => [props.students, props.existing], syncMap);
watch(() => props.activeTab, (t) => { if (t) currentTab.value = t; });

const switchTab = (tab) => {
  currentTab.value = tab;
  if (tab === 'report') {
    router.get(`${base()}/admin/attendance`, reportQueryParams(), { preserveState: true });
  }
};

const reloadMark = () => {
  router.get(`${base()}/admin/attendance`, {
    tab: 'mark',
    class_id: classId.value,
    subject_id: attendanceMode.value === 'daily' ? 0 : subjectId.value,
    date: dateVal.value,
    start_time: showTimeframeInputs.value ? startTime.value : '',
    end_time: showTimeframeInputs.value ? endTime.value : '',
  });
};

const applyReportFilters = () => {
  router.get(`${base()}/admin/attendance`, reportQueryParams(), { preserveState: true });
};

const resetReportFilters = () => {
  rClassId.value = 0;
  rSubjectId.value = 0;
  rStudentId.value = 0;
  rStatus.value = '';
  rDateFrom.value = '';
  rDateTo.value = '';
  applyReportFilters();
};

const save = () => {
  router.post(`${base()}/admin/attendance`, {
    class_id: classId.value,
    subject_id: subjectId.value,
    date: dateVal.value,
    start_time: startTime.value,
    end_time: endTime.value,
    entries: entryMap,
  });
};
</script>
