<template>
  <Head title="Notifications" />
  <AdminLayout title="Notifications & Announcements">
    <div class="grid lg:grid-cols-3 gap-6">
      <div v-if="$can('notifications.manage')" class="kt-card h-fit">
        <div class="kt-card-header"><h3 class="kt-card-title">Send Announcement</h3></div>
        <div class="kt-card-content">
          <form @submit.prevent="submit" class="space-y-3">
            <div>
              <label class="block text-xs font-medium mb-1">Title *</label>
              <input v-model="form.title" type="text" class="kt-input w-full" required />
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Message *</label>
              <textarea v-model="form.message" rows="4" class="kt-textarea w-full" required></textarea>
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Audience</label>
              <select v-model="form.audience_type" class="kt-select w-full">
                <option value="everyone">Everyone (All Active Users)</option>
                <option value="students">All Students</option>
                <option value="teachers">All Instructors</option>
                <option value="parents">All Parents</option>
                <option value="class">Specific Class (Enrolled Students)</option>
                <option value="specific_role">Specific Role</option>
              </select>
            </div>

            <div v-if="form.audience_type === 'class'">
              <label class="block text-xs font-medium mb-1">Select Class *</label>
              <select v-model="form.class_id" class="kt-select w-full" required>
                <option :value="null">-- Choose Class --</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>

            <div v-if="form.audience_type === 'specific_role'">
              <label class="block text-xs font-medium mb-1">Select Role *</label>
              <select v-model="form.target_role" class="kt-select w-full" required>
                <option :value="null">-- Choose Role --</option>
                <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
              </select>
            </div>

            <label class="flex items-center gap-2 text-xs font-medium pt-1 cursor-pointer">
              <input type="checkbox" v-model="form.send_email" class="kt-checkbox kt-checkbox-sm" />
              <span>Also send email notification to selected recipients</span>
            </label>

            <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary w-full justify-center">
              {{ form.processing ? 'Sending...' : 'Publish Announcement' }}
            </button>
          </form>
        </div>
      </div>

      <div :class="[$can('notifications.manage') ? 'lg:col-span-2' : 'lg:col-span-3', 'kt-card']">
        <div class="kt-card-header"><h3 class="kt-card-title">All Announcements</h3></div>
        <div class="kt-card-content divide-y divide-border">
          <div v-if="!notifications.length" class="py-8 text-center text-sm text-secondary-foreground">
            No announcements yet.
          </div>
          <div v-for="n in notifications" :key="n.id" class="py-3.5 flex items-start justify-between gap-4">
            <div>
              <div class="font-semibold text-sm text-foreground">{{ n.title }}</div>
              <p class="text-xs text-muted-foreground mt-1 whitespace-pre-line">{{ n.message }}</p>
              <div class="flex flex-wrap items-center gap-2 mt-2">
                <span class="px-2 py-0.5 text-[10px] rounded bg-primary/10 text-primary font-medium">
                  {{ audienceBadge(n) }}
                </span>
                <span v-if="n.send_email" class="px-2 py-0.5 text-[10px] rounded bg-emerald-100 text-emerald-700 font-medium">
                  Emailed to {{ n.emailed_count || 0 }} recipient(s)
                </span>
              </div>
            </div>
            <button v-if="$can('notifications.manage')" type="button" @click="remove(n)" class="text-xs text-red-600 hover:underline shrink-0">
              Delete
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
  notifications: { type: Array, default: () => [] },
  classes: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
});

const page = usePage();
const base = () => page.props.base_url || '';

const form = useForm({
  title: '',
  message: '',
  audience_type: 'everyone',
  class_id: null,
  target_role: null,
  send_email: true,
});

const audienceBadge = (n) => {
  if (n.audience_type === 'class' && n.school_class?.name) return `Class: ${n.school_class.name}`;
  if (n.audience_type === 'specific_role' && n.target_role) return `Role: ${n.target_role}`;
  const map = {
    everyone: 'Everyone',
    students: 'All Students',
    teachers: 'All Instructors',
    parents: 'All Parents',
  };
  return map[n.audience_type] || n.audience_type;
};

const submit = () => form.post(`${base()}/admin/notifications`, { onSuccess: () => form.reset() });
const remove = (n) => {
  if (!confirm('Delete notification?')) return;
  router.delete(`${base()}/admin/notifications/${n.id}`);
};
</script>
