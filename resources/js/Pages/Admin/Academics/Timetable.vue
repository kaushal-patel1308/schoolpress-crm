<template>
  <Head title="Time Table" />
  <AdminLayout title="Time Table & Working Hours">
    <div class="grid lg:grid-cols-3 gap-6">
      <!-- Working Hours Manager -->
      <div v-if="$can('timetable.manage')" class="kt-card h-fit">
        <div class="kt-card-header">
          <h3 class="kt-card-title">Add Working Hour Slot</h3>
        </div>
        <div class="kt-card-content">
          <form @submit.prevent="addHour" class="space-y-3">
            <div>
              <label class="block text-xs font-medium mb-1">Label</label>
              <input v-model="hourForm.label" type="text" class="kt-input w-full" placeholder="e.g. Session 3" required />
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block text-xs font-medium mb-1">Start</label>
                <input v-model="hourForm.begin_time" type="time" class="kt-input w-full" required />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1">End</label>
                <input v-model="hourForm.end_time" type="time" class="kt-input w-full" required />
              </div>
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Type</label>
              <select v-model="hourForm.type" class="kt-select w-full">
                <option value="teaching">Teaching Session</option>
                <option value="break">Break</option>
              </select>
            </div>
            <button type="submit" class="kt-btn kt-btn-primary w-full justify-center">+ Add Slot</button>
          </form>
        </div>
      </div>

      <!-- Weekly Timetable Grid -->
      <div :class="[$can('timetable.manage') ? 'lg:col-span-2' : 'lg:col-span-3', 'kt-card']">
        <div class="kt-card-header flex items-center justify-between">
          <h3 class="kt-card-title">Weekly Schedule</h3>
          <select v-if="classes.length" v-model="classId" @change="reload" class="kt-select w-56">
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div class="kt-card-content overflow-x-auto">
          <table class="kt-table kt-table-border">
            <thead>
              <tr>
                <th>Time Slot</th>
                <th v-for="d in days" :key="d.id">{{ d.name }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="h in hours" :key="h.id">
                <td class="whitespace-nowrap">
                  <div class="font-semibold text-xs">{{ h.label }}</div>
                  <div class="text-[11px] text-muted-foreground">{{ h.begin_time }} - {{ h.end_time }}</div>
                </td>
                <td v-for="d in days" :key="d.id" class="min-w-[130px]">
                  <div v-if="h.type === 'break'" class="text-xs text-center italic text-muted-foreground">Break</div>
                  <div v-else>
                    <div class="text-xs font-semibold text-primary">
                      {{ getSlot(d.id, h.id)?.subject?.name || '-' }}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                      {{ getSlot(d.id, h.id)?.instructor?.name || '' }}
                    </div>
                    <button
                      v-if="$can('timetable.manage')"
                      type="button"
                      @click="openSlotModal(d.id, h.id)"
                      class="text-[11px] text-primary hover:underline mt-1"
                    >
                      Assign
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Assign Slot Modal -->
    <div v-if="slotModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-md w-full p-6 space-y-4">
        <h3 class="text-lg font-bold">Assign Subject & Instructor</h3>
        <form @submit.prevent="saveSlot" class="space-y-3">
          <div>
            <label class="block text-xs font-medium mb-1">Subject</label>
            <select v-model="slotForm.subject_id" class="kt-select w-full">
              <option :value="null">-- Free / Clear --</option>
              <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium mb-1">Instructor</label>
            <select v-model="slotForm.instructor_id" class="kt-select w-full">
              <option :value="null">-- Optional --</option>
              <option v-for="t in instructors" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="slotModal = false" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" class="kt-btn kt-btn-primary">Save</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  classes: Array, subjects: Array, instructors: Array,
  hours: Array, slots: Array, selectedClass: Number,
});

const page = usePage();
const base = () => page.props.base_url || '';

const days = [
  { id: 1, name: 'Mon' }, { id: 2, name: 'Tue' }, { id: 3, name: 'Wed' },
  { id: 4, name: 'Thu' }, { id: 5, name: 'Fri' },
];

const classId = ref(props.selectedClass || 0);
const slotModal = ref(false);

const hourForm = useForm({ label: '', begin_time: '13:30', end_time: '15:00', type: 'teaching' });
const slotForm = useForm({ class_id: classId.value, working_hour_id: null, day_of_week: 1, subject_id: null, instructor_id: null });

const getSlot = (day, hourId) => props.slots.find((s) => s.day_of_week === day && s.working_hour_id === hourId);

const reload = () => router.get(`${base()}/admin/timetable`, { class_id: classId.value });
const addHour = () => hourForm.post(`${base()}/admin/working-hours`, { onSuccess: () => hourForm.reset() });

const openSlotModal = (day, hourId) => {
  const existing = getSlot(day, hourId);
  slotForm.class_id = classId.value || null;
  slotForm.day_of_week = day;
  slotForm.working_hour_id = hourId;
  slotForm.subject_id = existing?.subject_id || null;
  slotForm.instructor_id = existing?.instructor_id || null;
  slotModal.value = true;
};

const saveSlot = () => {
  slotForm.post(`${base()}/admin/timetable/slot`, { onSuccess: () => (slotModal.value = false) });
};
</script>
