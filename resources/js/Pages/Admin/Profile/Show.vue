<template>
  <Head title="My Profile" />
  <AdminLayout title="My Profile">
    <div class="space-y-6">
      <!-- Top Profile Overview Card -->
      <div class="kt-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-4 min-w-0">
            <div class="size-16 rounded-full border-2 border-emerald-500 bg-primary/10 text-primary flex items-center justify-center font-bold text-xl shrink-0">
              {{ initials }}
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-mono truncate">{{ profile.name }}</h2>
                <span
                  v-for="r in profile.roles"
                  :key="r.id"
                  class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary"
                >
                  {{ r.name }}
                </span>
              </div>
              <div class="text-sm text-secondary-foreground mt-0.5 flex flex-wrap items-center gap-x-4 gap-y-1">
                <span><i class="ki-filled ki-sms me-1"></i> {{ profile.email }}</span>
                <span v-if="profile.username"><i class="ki-filled ki-user me-1"></i> @{{ profile.username }}</span>
                <span v-if="profile.phone"><i class="ki-filled ki-phone me-1"></i> {{ profile.phone }}</span>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <Link
              v-if="profile.roles?.some(r => r.name === 'Student')"
              :href="$url(`/admin/students/${profile.id}/history`)"
              class="kt-btn kt-btn-primary kt-btn-sm"
            >
              <i class="ki-filled ki-book-open"></i> Academic History &amp; Transcript
            </Link>
            <span v-if="profile.student_profile?.roll_no" class="px-3 py-1 rounded-lg bg-accent text-xs font-semibold text-foreground">
              Roll No: {{ profile.student_profile.roll_no }}
            </span>
            <span v-if="profile.teacher_profile?.emp_code" class="px-3 py-1 rounded-lg bg-accent text-xs font-semibold text-foreground">
              Emp Code: {{ profile.teacher_profile.emp_code }}
            </span>
          </div>
        </div>

        <!-- Contextual Summary (Enrollments / Parents / Children) -->
        <div v-if="profile.enrollments?.length || profile.parents?.length || profile.children?.length" class="mt-4 pt-4 border-t border-border flex flex-wrap gap-4 text-xs">
          <div v-if="profile.enrollments?.length" class="flex flex-wrap items-center gap-1.5">
            <span class="font-semibold text-secondary-foreground">Enrollments:</span>
            <span
              v-for="e in profile.enrollments"
              :key="e.id"
              class="px-2 py-0.5 rounded font-medium"
              :class="e.status && e.status !== 'active' ? 'bg-slate-500/15 text-slate-700' : 'bg-primary/10 text-primary'"
            >
              {{ e.school_class?.name || e.subject?.name }}<template v-if="e.status && e.status !== 'active'"> (Past)</template>
            </span>
          </div>
          <div v-if="profile.parents?.length" class="flex flex-wrap items-center gap-1.5">
            <span class="font-semibold text-secondary-foreground">Parent / Guardian:</span>
            <span v-for="p in profile.parents" :key="p.id" class="px-2 py-0.5 rounded bg-accent text-foreground">
              {{ p.name }} ({{ p.email }})
            </span>
          </div>
          <div v-if="profile.children?.length" class="flex flex-wrap items-center gap-1.5">
            <span class="font-semibold text-secondary-foreground">Linked Students:</span>
            <span v-for="c in profile.children" :key="c.id" class="px-2 py-0.5 rounded bg-accent text-foreground">
              {{ c.name }}
            </span>
          </div>
        </div>
      </div>

      <div class="grid lg:grid-cols-3 gap-6">
        <!-- Personal Information Form -->
        <div class="kt-card lg:col-span-2">
          <div class="kt-card-header">
            <h3 class="kt-card-title">Personal Information</h3>
          </div>
          <div class="kt-card-content">
            <form @submit.prevent="submitProfile" class="space-y-4">
              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-medium mb-1">First Name *</label>
                  <input v-model="profileForm.first_name" type="text" class="kt-input w-full" required />
                  <p v-if="profileForm.errors.first_name" class="text-xs text-destructive mt-1">{{ profileForm.errors.first_name }}</p>
                </div>
                <div>
                  <label class="block text-xs font-medium mb-1">Last Name *</label>
                  <input v-model="profileForm.last_name" type="text" class="kt-input w-full" required />
                  <p v-if="profileForm.errors.last_name" class="text-xs text-destructive mt-1">{{ profileForm.errors.last_name }}</p>
                </div>
              </div>

              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-medium mb-1">Email Address *</label>
                  <input v-model="profileForm.email" type="email" class="kt-input w-full" required />
                  <p v-if="profileForm.errors.email" class="text-xs text-destructive mt-1">{{ profileForm.errors.email }}</p>
                </div>
                <div>
                  <label class="block text-xs font-medium mb-1">Phone</label>
                  <input v-model="profileForm.phone" type="text" class="kt-input w-full" placeholder="+33 6 00 00 00 00" />
                  <p v-if="profileForm.errors.phone" class="text-xs text-destructive mt-1">{{ profileForm.errors.phone }}</p>
                </div>
              </div>

              <template v-if="showExtendedProfile">
                <div class="grid sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-xs font-medium mb-1">Gender</label>
                    <select v-model="profileForm.gender" class="kt-select w-full">
                      <option value="">-- Select --</option>
                      <option value="Male">Male</option>
                      <option value="Female">Female</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-xs font-medium mb-1">Date of Birth</label>
                    <input v-model="profileForm.dob" type="date" class="kt-input w-full" />
                  </div>
                </div>

                <div v-if="isStaffProfile" class="grid sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-xs font-medium mb-1">Position / Title</label>
                    <input v-model="profileForm.position" type="text" class="kt-input w-full" placeholder="e.g. Senior Instructor" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium mb-1">Qualification</label>
                    <input v-model="profileForm.qualification" type="text" class="kt-input w-full" placeholder="e.g. Master / PhD" />
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-medium mb-1">Address</label>
                  <input v-model="profileForm.address" type="text" class="kt-input w-full" />
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-xs font-medium mb-1">City</label>
                    <input v-model="profileForm.city" type="text" class="kt-input w-full" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium mb-1">Postal / Zip Code</label>
                    <input v-model="profileForm.zipcode" type="text" class="kt-input w-full" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium mb-1">Country</label>
                    <input v-model="profileForm.country" type="text" class="kt-input w-full" />
                  </div>
                </div>
              </template>

              <div class="flex justify-end pt-2">
                <button type="submit" :disabled="profileForm.processing" class="kt-btn kt-btn-primary">
                  {{ profileForm.processing ? 'Saving...' : 'Save Profile Changes' }}
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Change Password Form -->
        <div class="kt-card h-fit">
          <div class="kt-card-header">
            <h3 class="kt-card-title">Security &amp; Password</h3>
          </div>
          <div class="kt-card-content">
            <form @submit.prevent="submitPassword" class="space-y-4">
              <div>
                <label class="block text-xs font-medium mb-1">Current Password *</label>
                <input v-model="passwordForm.current_password" type="password" class="kt-input w-full" required />
                <p v-if="passwordForm.errors.current_password" class="text-xs text-destructive mt-1">{{ passwordForm.errors.current_password }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium mb-1">New Password *</label>
                <input v-model="passwordForm.password" type="password" class="kt-input w-full" required />
                <p v-if="passwordForm.errors.password" class="text-xs text-destructive mt-1">{{ passwordForm.errors.password }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium mb-1">Confirm New Password *</label>
                <input v-model="passwordForm.password_confirmation" type="password" class="kt-input w-full" required />
              </div>
              <button type="submit" :disabled="passwordForm.processing" class="kt-btn kt-btn-outline w-full justify-center">
                {{ passwordForm.processing ? 'Updating...' : 'Update Password' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  profile: { type: Object, required: true },
});

const page = usePage();
const base = () => page.props.base_url || '';

const roleNames = computed(() => (props.profile.roles || []).map((r) => r.name));
const isStudent = computed(() => roleNames.value.includes('Student'));
const isParent = computed(() => roleNames.value.includes('Parent'));
const isStaffProfile = computed(() => !isStudent.value && !isParent.value);
const showExtendedProfile = computed(() => !isParent.value);

const ext = computed(() => (isStudent.value ? props.profile.student_profile : props.profile.teacher_profile) || {});

const initials = computed(() => {
  const name = props.profile.name || 'U';
  return name.split(' ').map((n) => n[0]).join('').substring(0, 2).toUpperCase();
});

const profileForm = useForm({
  first_name: props.profile.first_name || props.profile.name?.split(' ')[0] || '',
  last_name: props.profile.last_name || props.profile.name?.split(' ').slice(1).join(' ') || '',
  email: props.profile.email || '',
  phone: props.profile.phone || '',
  gender: ext.value.gender || '',
  dob: ext.value.dob || '',
  address: ext.value.address || '',
  city: ext.value.city || '',
  country: ext.value.country || '',
  zipcode: ext.value.zipcode || '',
  qualification: props.profile.teacher_profile?.qualification || '',
  position: props.profile.teacher_profile?.position || '',
});

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const submitProfile = () => {
  profileForm.put(`${base()}/admin/profile`);
};

const submitPassword = () => {
  passwordForm.put(`${base()}/admin/profile/password`, {
    onSuccess: () => passwordForm.reset(),
  });
};
</script>
