<template>
  <Head title="Events Calendar" />
  <AdminLayout title="Events Calendar">
    <div class="space-y-5">
      <!-- Top Action Bar -->
      <div class="kt-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-semibold text-mono">School Events &amp; Audience Calendar</h2>
          <p class="text-xs text-secondary-foreground">
            Click any date on the calendar to add an event, or click an event to inspect details{{ $can('events.manage') ? ' / edit' : '' }}.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            @click="viewMode = 'calendar'"
            :class="['kt-btn kt-btn-sm', viewMode === 'calendar' ? 'kt-btn-primary' : 'kt-btn-outline']"
          >
            <i class="ki-filled ki-calendar"></i> Calendar
          </button>
          <button
            type="button"
            @click="viewMode = 'list'"
            :class="['kt-btn kt-btn-sm', viewMode === 'list' ? 'kt-btn-primary' : 'kt-btn-outline']"
          >
            <i class="ki-filled ki-row-horizontal"></i> List ({{ events.length }})
          </button>
          <button
            v-if="$can('events.manage')"
            type="button"
            @click="openCreateModal()"
            class="kt-btn kt-btn-primary kt-btn-sm"
          >
            + Create Event
          </button>
        </div>
      </div>

      <!-- FullCalendar View -->
      <div v-show="viewMode === 'calendar'" class="kt-card p-5">
        <EventFullCalendar
          :events="calendarEvents"
          initial-view="dayGridMonth"
          :selectable="$can('events.manage')"
          @date-click="onCalendarDateClick"
          @event-click="onCalendarEventClick"
        />
      </div>

      <!-- List View -->
      <DataTable
        v-if="viewMode === 'list'"
        title="Scheduled Events"
        :rows="events"
        :columns="listColumns"
        search-placeholder="Search events..."
        :search-keys="['title', 'description', 'start_at']"
      >
        <template #row="{ row: ev }">
          <td>
            <div class="flex items-start gap-2.5">
              <span class="size-3 rounded-full mt-1 shrink-0" :style="{ backgroundColor: ev.color }"></span>
              <div>
                <div class="font-medium text-sm text-mono">
                  {{ ev.title }}
                  <span v-if="ev.is_public" class="ms-1.5 px-2 py-0.5 text-[10px] rounded bg-emerald-100 text-emerald-700">Public</span>
                </div>
                <div v-if="ev.description" class="text-xs text-secondary-foreground">{{ ev.description }}</div>
              </div>
            </div>
          </td>
          <td class="text-sm text-foreground whitespace-nowrap">{{ formatDate(ev.start_at) }}</td>
          <td class="text-sm text-foreground whitespace-nowrap">{{ formatDate(ev.end_at) }}</td>
          <td>
            <div class="flex flex-wrap gap-1">
              <span v-for="a in ev.audiences" :key="a.id" class="px-2 py-0.5 text-[11px] rounded bg-primary/10 text-primary">
                {{ audienceLabel(a) }}
              </span>
            </div>
          </td>
        </template>

        <template v-if="$can('events.manage')" #actions="{ row: ev }">
          <button type="button" @click="openEditModal(ev)" class="kt-btn kt-btn-icon kt-btn-ghost" title="Edit Event">
            <i class="ki-filled ki-notepad-edit"></i>
          </button>
          <button type="button" @click="remove(ev)" class="kt-btn kt-btn-icon kt-btn-ghost text-destructive" title="Delete Event">
            <i class="ki-filled ki-trash"></i>
          </button>
        </template>
      </DataTable>
    </div>

    <!-- View Event Details Modal -->
    <div v-if="viewingEvent" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="viewingEvent = null">
      <div class="bg-white rounded-xl max-w-lg w-full overflow-hidden shadow-2xl">
        <div class="px-5 py-4 flex items-center justify-between text-white" :style="{ backgroundColor: viewingEvent.color || '#1b84ff' }">
          <h3 class="font-bold text-base">{{ viewingEvent.title }}</h3>
          <button type="button" @click="viewingEvent = null" class="text-xl leading-none">&times;</button>
        </div>
        <div class="p-5 space-y-3 text-sm">
          <div class="grid grid-cols-2 gap-3 text-xs bg-accent/50 p-3 rounded-lg">
            <div>
              <span class="text-secondary-foreground block">Start</span>
              <strong class="text-foreground">{{ formatDate(viewingEvent.start_at) }}</strong>
            </div>
            <div>
              <span class="text-secondary-foreground block">End</span>
              <strong class="text-foreground">{{ formatDate(viewingEvent.end_at) }}</strong>
            </div>
          </div>

          <div>
            <span class="text-xs font-medium text-secondary-foreground block mb-1">Description</span>
            <p class="text-sm text-foreground whitespace-pre-line">{{ viewingEvent.description || 'No description provided.' }}</p>
          </div>

          <div>
            <span class="text-xs font-medium text-secondary-foreground block mb-1">Audience</span>
            <div class="flex flex-wrap gap-1.5">
              <span v-for="a in viewingEvent.audiences" :key="a.id" class="px-2 py-0.5 text-xs rounded bg-primary/10 text-primary font-medium">
                {{ audienceLabel(a) }}
              </span>
              <span v-if="viewingEvent.is_public" class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-700 font-medium">
                Visible on Public Website
              </span>
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t border-border">
            <button
              v-if="$can('events.manage')"
              type="button"
              @click="remove(viewingEvent)"
              class="kt-btn kt-btn-destructive kt-btn-sm"
            >
              Delete
            </button>
            <button
              v-if="$can('events.manage')"
              type="button"
              @click="startEditFromView"
              class="kt-btn kt-btn-primary kt-btn-sm"
            >
              Edit Event
            </button>
            <button type="button" @click="viewingEvent = null" class="kt-btn kt-btn-outline kt-btn-sm">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create / Edit Event Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-white rounded-xl max-w-xl w-full p-6 space-y-4 my-auto">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">{{ editingEvent ? 'Edit Targeted Event' : 'Create Targeted Event' }}</h3>
          <button type="button" @click="showModal = false" class="kt-btn kt-btn-icon kt-btn-ghost kt-btn-xs">
            <i class="ki-filled ki-cross"></i>
          </button>
        </div>

        <form @submit.prevent="submit" class="space-y-3">
          <div>
            <label class="block text-xs font-medium mb-1">Event Title *</label>
            <input v-model="form.title" type="text" class="kt-input w-full" required />
          </div>
          <div>
            <label class="block text-xs font-medium mb-1">Description</label>
            <textarea v-model="form.description" rows="2" class="kt-textarea w-full"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium mb-1">Start *</label>
              <input v-model="form.start_at" type="datetime-local" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">End *</label>
              <input v-model="form.end_at" type="datetime-local" class="kt-input w-full" required />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3 items-center">
            <div>
              <label class="block text-xs font-medium mb-1">Badge Color</label>
              <input v-model="form.color" type="color" class="h-9 w-full rounded border border-border" />
            </div>
            <label class="inline-flex items-center gap-2 text-xs mt-4 cursor-pointer">
              <input type="checkbox" v-model="form.is_public" class="kt-checkbox kt-checkbox-sm" />
              <span>Show on Public Website</span>
            </label>
          </div>

          <div>
            <label class="block text-xs font-medium mb-1">Target Audience *</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs border border-border rounded-lg p-3">
              <label v-for="opt in audienceOptions" :key="opt.value" class="flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" :value="opt.value" v-model="form.audience_types" class="kt-checkbox kt-checkbox-sm" />
                <span>{{ opt.label }}</span>
              </label>
            </div>
          </div>

          <div v-if="form.audience_types.includes('specific_classes')">
            <label class="block text-xs font-medium mb-1">Select Classes</label>
            <MultiSelectDropdown v-model="form.class_ids" :options="classes" placeholder="-- Select Classes --" />
          </div>

          <div v-if="form.audience_types.includes('specific_students')">
            <label class="block text-xs font-medium mb-1">Select Students</label>
            <MultiSelectDropdown v-model="form.student_ids" :options="students" placeholder="-- Select Students --" />
          </div>

          <div v-if="form.audience_types.includes('specific_teachers')">
            <label class="block text-xs font-medium mb-1">Select Instructors</label>
            <MultiSelectDropdown v-model="form.teacher_ids" :options="instructors" placeholder="-- Select Instructors --" />
          </div>

          <div v-if="form.audience_types.includes('specific_roles')">
            <label class="block text-xs font-medium mb-1">Select Roles</label>
            <MultiSelectDropdown
              v-model="form.role_names"
              :options="roleOptions"
              value-key="name"
              label-key="name"
              placeholder="-- Select Roles --"
            />
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t border-border">
            <button type="button" @click="showModal = false" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary">
              {{ editingEvent ? 'Update Event' : 'Save Event' }}
            </button>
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
import EventFullCalendar from '@/Components/EventFullCalendar.vue';
import DataTable from '@/Components/DataTable.vue';
import MultiSelectDropdown from '@/Components/MultiSelectDropdown.vue';

const props = defineProps({
  events: { type: Array, default: () => [] },
  classes: { type: Array, default: () => [] },
  students: { type: Array, default: () => [] },
  instructors: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
});

const page = usePage();
const base = () => page.props.base_url || '';

const viewMode = ref('calendar');
const showModal = ref(false);
const editingEvent = ref(null);
const viewingEvent = ref(null);

const audienceOptions = [
  { value: 'everyone', label: 'Everyone' },
  { value: 'teachers', label: 'Teachers Only' },
  { value: 'students', label: 'Students Only' },
  { value: 'specific_classes', label: 'Specific Classes' },
  { value: 'specific_students', label: 'Specific Students' },
  { value: 'specific_teachers', label: 'Specific Instructors' },
  { value: 'specific_roles', label: 'Specific Roles' },
];

const listColumns = [
  { key: 'title', label: 'Event', thClass: 'min-w-[220px]' },
  { key: 'start_at', label: 'Start' },
  { key: 'end_at', label: 'End' },
  { key: 'audiences', label: 'Audience', sortable: false },
];

const roleOptions = computed(() => (props.roles || []).map((r) => ({ name: r })));

const calendarEvents = computed(() =>
  (props.events || []).map((ev) => ({
    id: String(ev.id),
    title: ev.title,
    start: ev.start_at,
    end: ev.end_at,
    backgroundColor: ev.color || '#1b84ff',
    borderColor: ev.color || '#1b84ff',
    textColor: '#ffffff',
    extendedProps: {
      raw: ev,
      description: ev.description || '',
      subtitle: (ev.audiences || []).map((a) => audienceLabel(a)).join(', '),
    },
  }))
);

const form = useForm({
  title: '',
  description: '',
  start_at: '',
  end_at: '',
  color: '#1b84ff',
  is_public: false,
  audience_types: ['everyone'],
  class_ids: [],
  student_ids: [],
  teacher_ids: [],
  role_names: [],
});

const toInputDateTime = (iso, fallbackHour = '09:00') => {
  if (!iso) return '';
  if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) return `${iso}T${fallbackHour}`;
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  const pad = (n) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

const openCreateModal = (dateStr = '') => {
  editingEvent.value = null;
  form.title = '';
  form.description = '';
  form.start_at = dateStr ? toInputDateTime(dateStr.slice(0, 10), '09:00') : '';
  form.end_at = dateStr ? toInputDateTime(dateStr.slice(0, 10), '17:00') : '';
  form.color = '#1b84ff';
  form.is_public = false;
  form.audience_types = ['everyone'];
  form.class_ids = [];
  form.student_ids = [];
  form.teacher_ids = [];
  form.role_names = [];
  form.clearErrors();
  showModal.value = true;
};

const openEditModal = (ev) => {
  editingEvent.value = ev;
  form.title = ev.title || '';
  form.description = ev.description || '';
  form.start_at = toInputDateTime(ev.start_at);
  form.end_at = toInputDateTime(ev.end_at);
  form.color = ev.color || '#1b84ff';
  form.is_public = Boolean(ev.is_public);

  const types = new Set();
  const cIds = [];
  const sIds = [];
  const tIds = [];
  const rNames = [];
  (ev.audiences || []).forEach((a) => {
    types.add(a.audience_type);
    if (a.audience_type === 'specific_classes' && a.target_id) cIds.push(Number(a.target_id));
    if (a.audience_type === 'specific_students' && a.target_id) sIds.push(Number(a.target_id));
    if (a.audience_type === 'specific_teachers' && a.target_id) tIds.push(Number(a.target_id));
    if (a.audience_type === 'specific_roles' && a.target_role) rNames.push(a.target_role);
  });

  form.audience_types = types.size ? Array.from(types) : ['everyone'];
  form.class_ids = cIds;
  form.student_ids = sIds;
  form.teacher_ids = tIds;
  form.role_names = rNames;
  form.clearErrors();
  showModal.value = true;
};

const onCalendarDateClick = (dateStr) => {
  openCreateModal(dateStr);
};

const onCalendarEventClick = (fcEvent) => {
  const raw = fcEvent.extendedProps?.raw;
  if (raw) viewingEvent.value = raw;
};

const startEditFromView = () => {
  const target = viewingEvent.value;
  viewingEvent.value = null;
  if (target) openEditModal(target);
};

const submit = () => {
  if (editingEvent.value) {
    form.put(`${base()}/admin/events/${editingEvent.value.id}`, {
      onSuccess: () => {
        showModal.value = false;
      },
    });
  } else {
    form.post(`${base()}/admin/events`, {
      onSuccess: () => {
        showModal.value = false;
      },
    });
  }
};

const remove = (ev) => {
  if (!confirm(`Delete "${ev.title}"?`)) return;
  viewingEvent.value = null;
  router.delete(`${base()}/admin/events/${ev.id}`);
};

const audienceLabel = (a) => {
  const map = {
    everyone: 'Everyone',
    teachers: 'Teachers',
    students: 'Students',
    specific_classes: 'Class',
    specific_students: 'Student',
    specific_teachers: 'Instructor',
    specific_roles: a.target_role ? `Role: ${a.target_role}` : 'Role',
  };
  return map[a.audience_type] || a.audience_type;
};

const formatDate = (iso) => new Date(iso).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' });
</script>
