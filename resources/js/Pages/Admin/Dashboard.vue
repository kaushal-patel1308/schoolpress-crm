<template>
  <Head title="Dashboard" />
  <AdminLayout title="Dashboard">
    <!-- KPI Stats -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Students</div>
        <div class="text-2xl font-bold text-foreground mt-1">{{ stats.students }}</div>
      </div>
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Instructors</div>
        <div class="text-2xl font-bold text-foreground mt-1">{{ stats.teachers }}</div>
      </div>
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Classes</div>
        <div class="text-2xl font-bold text-foreground mt-1">{{ stats.classes }}</div>
      </div>
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Subjects</div>
        <div class="text-2xl font-bold text-foreground mt-1">{{ stats.subjects }}</div>
      </div>
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Exams</div>
        <div class="text-2xl font-bold text-foreground mt-1">{{ stats.exams }}</div>
      </div>
      <div class="kt-card p-4">
        <div class="text-xs text-muted-foreground font-medium">Payment Files</div>
        <div class="text-2xl font-bold text-primary mt-1">{{ stats.submitted_payments }}</div>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
      <!-- Interactive FullCalendar (Events + Exams) -->
      <div class="kt-card lg:col-span-2 min-w-0 overflow-hidden">
        <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3 flex-wrap">
            <h3 class="kt-card-title">School Calendar (Events &amp; Exams)</h3>
            <div class="flex items-center gap-3 text-xs text-secondary-foreground">
              <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-[#1b84ff]"></span> Events
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-[#dc2626]"></span> Exams
              </span>
            </div>
          </div>
          <Link v-if="$can('events.view')" :href="$url('/admin/events')" class="kt-btn kt-btn-sm kt-btn-outline">
            Manage Events
          </Link>
        </div>
        <div class="kt-card-content p-4">
          <EventFullCalendar
            :events="dashboardCalendarItems"
            initial-view="dayGridMonth"
            @event-click="onEventClick"
          />
        </div>
      </div>

      <!-- Announcements & Upcoming Events Sidebar -->
      <div class="space-y-6">
        <div class="kt-card">
          <div class="kt-card-header">
            <h3 class="kt-card-title">Announcements</h3>
            <Link v-if="$can('notifications.view')" :href="$url('/admin/notifications')" class="kt-btn kt-btn-sm kt-btn-outline">
              View All
            </Link>
          </div>
          <div class="kt-card-content space-y-3">
            <div v-if="!notifications.length" class="py-4 text-sm text-muted-foreground text-center">
              No notifications yet.
            </div>
            <div v-for="n in notifications" :key="n.id" class="p-3 rounded-lg bg-accent/50 border border-border">
              <div class="font-semibold text-sm text-foreground">{{ n.title }}</div>
              <p class="text-xs text-muted-foreground mt-1">{{ n.message }}</p>
            </div>
          </div>
        </div>

        <div class="kt-card">
          <div class="kt-card-header">
            <h3 class="kt-card-title">Upcoming Targeted Events</h3>
          </div>
          <div class="kt-card-content divide-y divide-border">
            <div v-if="!events.length" class="py-4 text-sm text-muted-foreground text-center">
              No upcoming events for your profile.
            </div>
            <div v-for="ev in events.slice(0, 5)" :key="ev.id" class="py-3 flex items-start justify-between gap-3">
              <div class="flex items-start gap-2.5 min-w-0">
                <span class="size-2.5 rounded-full mt-1.5 shrink-0" :style="{ backgroundColor: ev.color || '#1b84ff' }"></span>
                <div class="min-w-0">
                  <div class="font-semibold text-xs text-foreground truncate">{{ ev.title }}</div>
                  <div class="text-[11px] text-muted-foreground truncate">{{ ev.description }}</div>
                </div>
              </div>
              <div class="text-[11px] font-medium text-muted-foreground whitespace-nowrap">
                {{ formatDate(ev.start_at) }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Calendar Item Popup Modal -->
    <div v-if="selectedItem" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="selectedItem = null">
      <div class="bg-white rounded-xl max-w-md w-full overflow-hidden shadow-2xl">
        <div class="px-5 py-3.5 flex items-center justify-between text-white" :style="{ backgroundColor: selectedItem.color || '#1b84ff' }">
          <strong class="text-sm">{{ selectedItem.title }}</strong>
          <button type="button" @click="selectedItem = null" class="text-xl leading-none">&times;</button>
        </div>
        <div class="p-5 space-y-3 text-sm">
          <div class="text-xs text-secondary-foreground">
            <strong class="text-foreground">{{ selectedItem.kind }}</strong> &bull; {{ selectedItem.dateText }}
          </div>
          <p class="text-foreground whitespace-pre-line">{{ selectedItem.description || 'No description provided.' }}</p>
          <div class="flex justify-end pt-2">
            <button type="button" @click="selectedItem = null" class="kt-btn kt-btn-outline kt-btn-sm">Close</button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EventFullCalendar from '@/Components/EventFullCalendar.vue';

const props = defineProps({
  stats: Object,
  events: { type: Array, default: () => [] },
  exams: { type: Array, default: () => [] },
  notifications: { type: Array, default: () => [] },
});

const selectedItem = ref(null);

const exclusiveNextDay = (dateStr) => {
  if (!dateStr) return undefined;
  const d = new Date(`${dateStr.slice(0, 10)}T00:00:00`);
  if (Number.isNaN(d.getTime())) return undefined;
  d.setDate(d.getDate() + 1);
  return d.toISOString().slice(0, 10);
};

const dashboardCalendarItems = computed(() => {
  const evItems = (props.events || []).map((ev) => ({
    id: `ev-${ev.id}`,
    title: ev.title,
    start: ev.start_at,
    end: ev.end_at,
    backgroundColor: ev.color || '#1b84ff',
    borderColor: ev.color || '#1b84ff',
    textColor: '#ffffff',
    extendedProps: {
      kind: 'School Event',
      description: ev.description || '',
      dateText: `${formatDate(ev.start_at)} → ${formatDate(ev.end_at)}`,
      color: ev.color || '#1b84ff',
    },
  }));

  const fmtTime = (t) => (t ? String(t).slice(0, 5) : '');

  const examItems = [];
  (props.exams || []).forEach((ex) => {
    const scheduledSubs = (ex.subjects || []).filter((s) => s.pivot?.exam_date || s.pivot?.start_time);

    if (scheduledSubs.length) {
      scheduledSubs.forEach((s) => {
        const d = (s.pivot?.exam_date || ex.start_date || '').slice(0, 10);
        if (!d) return;
        const st = fmtTime(s.pivot?.start_time || ex.start_time);
        const et = fmtTime(s.pivot?.end_time || ex.end_time);
        const timeRange = st ? `${st}${et ? ' – ' + et : ''}` : '';
        const details = [
          ex.school_class ? `Class: ${ex.school_class.name}` : null,
          `Subject: ${s.name}`,
          timeRange ? `Time: ${timeRange}` : null,
          s.pivot?.room ? `Room: ${s.pivot.room}` : null,
        ].filter(Boolean).join('\n');

        examItems.push({
          id: `ex-${ex.id}-sub-${s.id}`,
          title: `${ex.name}: ${s.name}${st ? ' (' + st + ')' : ''}`,
          start: st ? `${d}T${st}:00` : d,
          end: st && et ? `${d}T${et}:00` : exclusiveNextDay(d),
          allDay: !st,
          backgroundColor: '#dc2626',
          borderColor: '#dc2626',
          textColor: '#ffffff',
          extendedProps: {
            kind: 'Exam',
            description: details,
            dateText: timeRange ? `${d} • ${timeRange}` : d,
            color: '#dc2626',
          },
        });
      });
    } else if (ex.start_date) {
      const sd = ex.start_date.slice(0, 10);
      const ed = (ex.end_date || ex.start_date).slice(0, 10);
      const st = fmtTime(ex.start_time);
      const et = fmtTime(ex.end_time);
      const timeRange = st ? `${st}${et ? ' – ' + et : ''}` : '';
      examItems.push({
        id: `ex-${ex.id}`,
        title: ex.school_class ? `${ex.name} (${ex.school_class.name})` : ex.name,
        start: st ? `${sd}T${st}:00` : sd,
        end: st && et ? `${ed}T${et}:00` : exclusiveNextDay(ed),
        allDay: !st,
        backgroundColor: '#dc2626',
        borderColor: '#dc2626',
        textColor: '#ffffff',
        extendedProps: {
          kind: 'Exam',
          description: [ex.school_class ? `Class: ${ex.school_class.name}` : 'School Exam', timeRange ? `Time: ${timeRange}` : null].filter(Boolean).join('\n'),
          dateText: (ed !== sd ? `${sd} → ${ed}` : sd) + (timeRange ? ` • ${timeRange}` : ''),
          color: '#dc2626',
        },
      });
    }
  });

  return [...evItems, ...examItems];
});

const onEventClick = (fcEvent) => {
  const ext = fcEvent.extendedProps || {};
  selectedItem.value = {
    title: fcEvent.title,
    kind: ext.kind || 'Event',
    description: ext.description || '',
    dateText: ext.dateText || '',
    color: ext.color || fcEvent.backgroundColor || '#1b84ff',
  };
};

const formatDate = (iso) => {
  if (!iso) return '';
  return new Date(iso).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>
