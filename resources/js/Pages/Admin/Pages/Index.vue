<template>
  <Head title="Website Pages (Visual Builder)" />
  <AdminLayout title="Website Pages (Visual Builder)">
    <DataTable
      title="Website Pages"
      :rows="pages"
      :columns="pageColumns"
      search-placeholder="Search pages..."
      :search-keys="['title', 'slug']"
      actions-class="w-[220px] text-end"
    >
      <template #toolbar>
        <a :href="$url('/')" target="_blank" class="kt-btn kt-btn-outline kt-btn-sm">
          <i class="ki-filled ki-exit-right-corner"></i> Visit Live Site
        </a>
        <button type="button" @click="openCreateModal" class="kt-btn kt-btn-primary kt-btn-sm">
          + New Page
        </button>
      </template>

      <template #row="{ row: p }">
        <td>
          <div class="flex items-center gap-2">
            <span class="font-medium text-sm text-mono">{{ p.title }}</span>
            <span v-if="p.is_homepage" class="px-2 py-0.5 text-[10px] rounded bg-primary/10 text-primary font-semibold">
              Home (/)
            </span>
          </div>
          <div v-if="p.meta_description" class="text-xs text-secondary-foreground truncate max-w-[340px]">
            {{ p.meta_description }}
          </div>
        </td>
        <td class="text-xs font-mono text-foreground">
          {{ p.is_homepage ? '/' : `/page/${p.slug}` }}
        </td>
        <td>
          <span :class="['px-2 py-0.5 text-xs rounded-full font-medium', p.show_in_nav ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600']">
            {{ p.show_in_nav ? `In Menu (#${p.nav_order})` : 'Hidden' }}
          </span>
        </td>
        <td>
          <span :class="['px-2 py-0.5 text-xs rounded-full font-semibold', p.is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800']">
            {{ p.is_published ? 'Published' : 'Draft' }}
          </span>
        </td>
      </template>

      <template #actions="{ row: p }">
        <div class="inline-flex items-center gap-1.5">
          <Link
            :href="$url(`/admin/pages/${p.id}/edit`)"
            class="kt-btn kt-btn-xs kt-btn-primary"
            title="Open GrapesJS Visual Editor"
          >
            <i class="ki-filled ki-brush"></i> Edit Visual
          </Link>
          <a
            :href="$url(p.is_homepage ? '/' : `/page/${p.slug}`)"
            target="_blank"
            class="kt-btn kt-btn-icon kt-btn-ghost"
            title="Preview Live Page"
          >
            <i class="ki-filled ki-eye"></i>
          </a>
          <button
            type="button"
            @click="remove(p)"
            class="kt-btn kt-btn-icon kt-btn-ghost text-destructive"
            title="Delete Page"
          >
            <i class="ki-filled ki-trash"></i>
          </button>
        </div>
      </template>
    </DataTable>

    <!-- Create Page Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-md w-full p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">Create New Website Page</h3>
          <button type="button" @click="showModal = false" class="kt-btn kt-btn-icon kt-btn-ghost kt-btn-xs">
            <i class="ki-filled ki-cross"></i>
          </button>
        </div>
        <form @submit.prevent="submit" class="space-y-3">
          <div>
            <label class="block text-xs font-medium mb-1">Page Title *</label>
            <input v-model="form.title" type="text" class="kt-input w-full" placeholder="e.g. Admissions & Tuition" required />
          </div>
          <div>
            <label class="block text-xs font-medium mb-1">URL Slug (optional)</label>
            <input v-model="form.slug" type="text" class="kt-input w-full font-mono text-xs" placeholder="admissions-tuition" />
          </div>
          <div>
            <label class="block text-xs font-medium mb-1">SEO Meta Description</label>
            <input v-model="form.meta_description" type="text" class="kt-input w-full" />
          </div>
          <div class="grid grid-cols-2 gap-3 pt-1">
            <label class="flex items-center gap-2 text-xs font-medium cursor-pointer">
              <input type="checkbox" v-model="form.show_in_nav" class="kt-checkbox kt-checkbox-sm" />
              <span>Show in Top Menu</span>
            </label>
            <label class="flex items-center gap-2 text-xs font-medium cursor-pointer">
              <input type="checkbox" v-model="form.is_homepage" class="kt-checkbox kt-checkbox-sm" />
              <span>Set as Homepage (/)</span>
            </label>
          </div>
          <div class="flex justify-end gap-2 pt-3 border-t border-border">
            <button type="button" @click="showModal = false" class="kt-btn kt-btn-outline">Cancel</button>
            <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary">
              Create &amp; Open Visual Builder →
            </button>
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
import DataTable from '@/Components/DataTable.vue';

defineProps({
  pages: { type: Array, default: () => [] },
});

const page = usePage();
const base = () => page.props.base_url || '';

const pageColumns = [
  { key: 'title', label: 'Page Title', thClass: 'min-w-[220px]' },
  { key: 'slug', label: 'Public URL' },
  { key: 'nav_order', label: 'Navigation' },
  { key: 'is_published', label: 'Status' },
];

const showModal = ref(false);
const form = useForm({
  title: '',
  slug: '',
  meta_description: '',
  show_in_nav: true,
  is_homepage: false,
});

const openCreateModal = () => {
  form.title = '';
  form.slug = '';
  form.meta_description = '';
  form.show_in_nav = true;
  form.is_homepage = false;
  form.clearErrors();
  showModal.value = true;
};

const submit = () => {
  form.post(`${base()}/admin/pages`, {
    onSuccess: () => (showModal.value = false),
  });
};

const remove = (p) => {
  if (!confirm(`Delete page "${p.title}"?`)) return;
  router.delete(`${base()}/admin/pages/${p.id}`);
};
</script>
