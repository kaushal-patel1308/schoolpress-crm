<template>
  <Head title="Roles & Permissions" />
  <AdminLayout title="Roles & Permissions">
    <div class="grid lg:grid-cols-3 gap-6">
      <!-- Create New Role -->
      <div class="kt-card h-fit">
        <div class="kt-card-header">
          <h3 class="kt-card-title">Create New Role</h3>
        </div>
        <div class="kt-card-content">
          <form @submit.prevent="createRole" class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">Role Name</label>
              <input v-model="newRole.name" type="text" class="kt-input w-full" placeholder="e.g. Coordinator, Accountant" required />
            </div>
            <div>
              <label class="block text-sm font-medium mb-1.5">Initial Permissions</label>
              <div class="max-h-64 overflow-y-auto border border-border rounded-lg p-3 space-y-1.5">
                <label v-for="p in permissions" :key="p" class="flex items-center gap-2 text-xs cursor-pointer">
                  <input type="checkbox" :value="p" v-model="newRole.permissions" class="kt-checkbox" />
                  <span>{{ p }}</span>
                </label>
              </div>
            </div>
            <button type="submit" :disabled="newRole.processing" class="kt-btn kt-btn-primary w-full justify-center">
              + Create Role
            </button>
          </form>
        </div>
      </div>

      <!-- Existing Roles & Permissions Matrix -->
      <div class="lg:col-span-2 space-y-4">
        <div v-for="role in roles" :key="role.id" class="kt-card">
          <div class="kt-card-header flex items-center justify-between">
            <div>
              <h3 class="kt-card-title">{{ role.name }}</h3>
              <span class="text-xs text-muted-foreground">{{ role.users_count }} user(s) assigned</span>
            </div>
            <div class="flex items-center gap-2">
              <span
                v-if="role.name === 'Super Admin'"
                class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300"
              >
                <i class="ki-filled ki-lock me-1"></i> Locked — Full Access
              </span>
              <button v-else type="button" @click="saveRole(role)" class="kt-btn kt-btn-sm kt-btn-primary">
                Save Permissions
              </button>
              <button
                v-if="!['Super Admin', 'Student', 'Parent'].includes(role.name)"
                type="button"
                @click="deleteRole(role)"
                class="kt-btn kt-btn-sm kt-btn-destructive"
              >
                Delete
              </button>
            </div>
          </div>
          <div class="kt-card-content">
            <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-2">
              <label
                v-for="p in permissions"
                :key="p"
                :class="[
                  'flex items-center gap-2 text-xs p-1.5 rounded',
                  role.name === 'Super Admin' ? 'opacity-75 cursor-not-allowed' : 'hover:bg-accent/50 cursor-pointer'
                ]"
              >
                <input
                  type="checkbox"
                  :value="p"
                  v-model="roleState[role.id]"
                  :disabled="role.name === 'Super Admin'"
                  class="kt-checkbox disabled:cursor-not-allowed"
                />
                <span class="truncate">{{ p }}</span>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { reactive } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  roles: Array,
  permissions: Array,
});

const page = usePage();
const base = () => page.props.base_url || '';

const roleState = reactive({});
props.roles.forEach((r) => {
  roleState[r.id] = [...r.permissions];
});

const newRole = useForm({
  name: '',
  permissions: ['dashboard.view'],
});

const createRole = () => {
  newRole.post(`${base()}/admin/roles`, {
    onSuccess: () => newRole.reset(),
  });
};

const saveRole = (role) => {
  router.put(`${base()}/admin/roles/${role.id}`, {
    permissions: roleState[role.id],
  });
};

const deleteRole = (role) => {
  if (!confirm(`Delete role "${role.name}"?`)) return;
  router.delete(`${base()}/admin/roles/${role.id}`);
};
</script>
