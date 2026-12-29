<template>
  <Head :title="`Academic History - ${student.name}`" />
  <AdminLayout title="Student Academic History & Transcript">
    <div class="space-y-6">
      <!-- Top Bar & Student Summary Card -->
      <div class="kt-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-lg font-bold text-mono">{{ student.name }}</h2>
              <span v-if="student.roll_no" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-accent text-foreground">
                Roll No: {{ student.roll_no }}
              </span>
            </div>
            <div class="text-sm text-secondary-foreground mt-1 flex flex-wrap gap-x-4 gap-y-1">
              <span>{{ student.email }}</span>
              <span v-if="student.phone">{{ student.phone }}</span>
              <span v-if="student.parents?.length">
                Parent: {{ student.parents.map(p => p.name).join(', ') }}
              </span>
            </div>
          </div>

          <div class="flex items-center gap-2 print:hidden">
            <button type="button" @click="printTranscript" class="kt-btn kt-btn-light kt-btn-sm">
              Print Transcript
            </button>
            <Link
              v-if="$can('students.view')"
              :href="$url('/admin/students')"
              class="kt-btn kt-btn-light kt-btn-sm"
            >
              Back to Students
            </Link>
            <Link
              v-else
              :href="$url('/admin/profile')"
              class="kt-btn kt-btn-light kt-btn-sm"
            >
              Back to Profile
            </Link>
          </div>
        </div>

        <!-- Enrollment Timeline Summary Pills -->
        <div v-if="sections.length" class="mt-4 pt-4 border-t border-border flex flex-wrap gap-2">
          <div
            v-for="sec in sections"
            :key="sec.enrollment_id"
            class="px-3 py-1.5 rounded-lg border text-xs flex items-center gap-2"
            :class="sec.status === 'active'
              ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
              : 'border-border bg-accent/60 text-secondary-foreground'"
          >
            <span class="font-semibold text-foreground">{{ sec.title }}</span>
            <span v-if="sec.academic_year">({{ sec.academic_year }})</span>
            <span
              class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase"
              :class="sec.status === 'active' ? 'bg-emerald-600 text-white' : 'bg-slate-600 text-white'"
            >
              {{ sec.status === 'active' ? 'Active' : 'Completed' }}
            </span>
          </div>
        </div>
      </div>

      <div v-if="!sections.length" class="kt-card p-8 text-center text-sm text-secondary-foreground">
        No class or course enrollments recorded for this student yet.
      </div>

      <!-- One Section Card per Enrollment (Active + Completed History) -->
      <div
        v-for="sec in sections"
        :key="sec.enrollment_id"
        class="kt-card overflow-hidden"
      >
        <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="kt-card-title">{{ sec.title }}</h3>
              <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-accent text-secondary-foreground">
                {{ sec.type }}
              </span>
              <span
                class="px-2 py-0.5 rounded text-[11px] font-semibold"
                :class="sec.status === 'active'
                  ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                  : 'bg-slate-500/15 text-slate-700 dark:text-slate-300'"
              >
                {{ sec.status === 'active' ? 'Current / Active' : 'Past / Completed' }}
              </span>
            </div>
            <p class="text-xs text-secondary-foreground mt-1">
              <span v-if="sec.academic_year">Year: {{ sec.academic_year }} • </span>
              <span v-if="sec.roll_no">Roll No: {{ sec.roll_no }} • </span>
              Enrolled: {{ sec.enrolled_at || '—' }}
              <span v-if="sec.ended_at"> • Completed / Left: {{ sec.ended_at }}</span>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="px-3 py-1.5 rounded-lg bg-accent">
              <span class="text-secondary-foreground">Attendance:</span>
              <span class="font-bold text-foreground ms-1">
                {{ sec.attendance.summary.rate !== null ? sec.attendance.summary.rate + '%' : 'N/A' }}
              </span>
              <span class="text-secondary-foreground ms-1">
                ({{ sec.attendance.summary.present }}P / {{ sec.attendance.summary.absent }}A / {{ sec.attendance.summary.late }}L of {{ sec.attendance.summary.total }})
              </span>
            </div>
          </div>
        </div>

        <div class="kt-card-content space-y-6">
          <!-- Subjects & Exam Grades -->
          <div>
            <h4 class="text-xs font-semibold uppercase tracking-wider text-secondary-foreground mb-3">
              Exams &amp; Weighted Grades
            </h4>
            <div v-if="!sec.subjects.length" class="text-xs text-secondary-foreground">
              No subjects or exam grades recorded under this enrollment.
            </div>
            <div v-else class="overflow-x-auto border border-border rounded-lg">
              <table class="kt-table kt-table-border text-xs">
                <thead>
                  <tr>
                    <th>Subject</th>
                    <th>Exam Breakdown</th>
                    <th class="text-end">Final Weighted</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="sub in sec.subjects" :key="sub.subject_id">
                    <td class="font-medium text-foreground">
                      {{ sub.subject_name }}
                      <span v-if="sub.subject_code" class="text-secondary-foreground">({{ sub.subject_code }})</span>
                    </td>
                    <td>
                      <div v-if="!sub.breakdown.length" class="text-secondary-foreground">No exams configured</div>
                      <div v-else class="flex flex-wrap gap-1.5">
                        <span
                          v-for="b in sub.breakdown"
                          :key="b.exam_id"
                          class="px-2 py-0.5 rounded bg-accent text-foreground"
                        >
                          {{ b.exam_name }} ({{ b.weight }}%):
                          <strong>{{ b.has_mark ? b.mark : '—' }}</strong>
                        </span>
                      </div>
                    </td>
                    <td class="text-end font-bold text-primary">
                      {{ sub.final_grade }} / 100
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Attendance History -->
          <div>
            <h4 class="text-xs font-semibold uppercase tracking-wider text-secondary-foreground mb-3">
              Attendance History ({{ sec.attendance.summary.total }} record{{ sec.attendance.summary.total === 1 ? '' : 's' }})
            </h4>
            <div v-if="!sec.attendance.records.length" class="text-xs text-secondary-foreground">
              No attendance records logged under this enrollment.
            </div>
            <div v-else class="overflow-x-auto border border-border rounded-lg max-h-64">
              <table class="kt-table kt-table-border text-xs">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="rec in sec.attendance.records" :key="rec.id">
                    <td>{{ rec.date }}</td>
                    <td>{{ rec.subject || 'Daily Attendance' }}</td>
                    <td>{{ rec.start_time ? `${rec.start_time}${rec.end_time ? ' - ' + rec.end_time : ''}` : '—' }}</td>
                    <td>
                      <span
                        class="px-2 py-0.5 rounded font-semibold capitalize"
                        :class="{
                          'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300': rec.status === 'present',
                          'bg-rose-500/15 text-rose-700 dark:text-rose-300': rec.status === 'absent',
                          'bg-amber-500/15 text-amber-700 dark:text-amber-300': rec.status === 'late',
                          'bg-sky-500/15 text-sky-700 dark:text-sky-300': rec.status === 'excused',
                        }"
                      >
                        {{ rec.status }}
                      </span>
                    </td>
                    <td class="text-secondary-foreground">{{ rec.reason || '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
  student: Object,
  sections: Array,
});

const printTranscript = () => {
  window.print();
};
</script>
