<template>
  <Head title="Settings & Website" />
  <AdminLayout title="Settings & Public Website">
    <form @submit.prevent="submit" class="space-y-6">
      <!-- Branding: Logo & Favicon -->
      <div class="kt-card">
        <div class="kt-card-header">
          <h3 class="kt-card-title">Branding (Logo &amp; Favicon)</h3>
        </div>
        <div class="kt-card-content grid md:grid-cols-2 gap-6">
          <!-- Site Logo -->
          <div class="flex flex-col gap-3 p-4 rounded-xl border border-border bg-accent/20">
            <div class="flex items-center justify-between gap-2">
              <div>
                <div class="text-sm font-semibold text-foreground">Portal &amp; Website Logo</div>
                <div class="text-xs text-muted-foreground">PNG, SVG, JPG, WEBP up to 4 MB</div>
              </div>
              <button
                v-if="currentLogoPreview"
                type="button"
                @click="clearLogo"
                class="kt-btn kt-btn-light kt-btn-xs text-destructive"
              >
                Remove
              </button>
            </div>

            <div class="flex items-center gap-4">
              <div class="h-16 w-28 rounded-lg border border-border bg-white flex items-center justify-center p-2 shrink-0 overflow-hidden">
                <img
                  v-if="currentLogoPreview"
                  :src="currentLogoPreview"
                  alt="Site Logo Preview"
                  class="max-h-full max-w-full object-contain"
                />
                <span v-else class="size-10 rounded-lg bg-primary text-white flex items-center justify-center font-bold text-sm">
                  SP
                </span>
              </div>

              <div class="flex-1 min-w-0 space-y-1.5">
                <input
                  ref="logoInput"
                  type="file"
                  accept=".png,.jpg,.jpeg,.webp,.svg,.gif"
                  @change="onLogoSelected"
                  class="block w-full text-xs text-secondary-foreground file:me-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                />
                <p v-if="form.errors.site_logo" class="text-xs text-destructive">{{ form.errors.site_logo }}</p>
              </div>
            </div>
          </div>

          <!-- Browser Favicon -->
          <div class="flex flex-col gap-3 p-4 rounded-xl border border-border bg-accent/20">
            <div class="flex items-center justify-between gap-2">
              <div>
                <div class="text-sm font-semibold text-foreground">Browser Tab Favicon</div>
                <div class="text-xs text-muted-foreground">ICO, PNG, SVG (32×32 or 64×64 recommended, max 2 MB)</div>
              </div>
              <button
                v-if="currentFaviconPreview"
                type="button"
                @click="clearFavicon"
                class="kt-btn kt-btn-light kt-btn-xs text-destructive"
              >
                Remove
              </button>
            </div>

            <div class="flex items-center gap-4">
              <div class="size-16 rounded-lg border border-border bg-white flex items-center justify-center p-2 shrink-0 overflow-hidden">
                <img
                  v-if="currentFaviconPreview"
                  :src="currentFaviconPreview"
                  alt="Favicon Preview"
                  class="size-8 object-contain"
                />
                <i v-else class="ki-filled ki-abstract-26 text-2xl text-muted-foreground"></i>
              </div>

              <div class="flex-1 min-w-0 space-y-1.5">
                <input
                  ref="faviconInput"
                  type="file"
                  accept=".ico,.png,.svg,.jpg,.jpeg,.webp"
                  @change="onFaviconSelected"
                  class="block w-full text-xs text-secondary-foreground file:me-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                />
                <p v-if="form.errors.site_favicon" class="text-xs text-destructive">{{ form.errors.site_favicon }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Core & Academic Mode -->
      <div class="kt-card">
        <div class="kt-card-header">
          <h3 class="kt-card-title">System & Academic Mode</h3>
        </div>
        <div class="kt-card-content grid md:grid-cols-2 gap-5">
          <div>
            <label class="block text-sm font-medium mb-1">School / Intranet Name</label>
            <input v-model="form.school_name" type="text" class="kt-input w-full" required />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Slogan / Subtitle</label>
            <input v-model="form.school_slogan" type="text" class="kt-input w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Academic Structure Mode</label>
            <select v-model="form.academic_mode" class="kt-select w-full">
              <option value="class_and_subject">Class + Subject (Traditional School)</option>
              <option value="class_only">Class Only (Cohort / Batch Based)</option>
              <option value="subject_only">Subject Only (Course / Module Based)</option>
              <option value="hybrid">Hybrid (Both Class & Standalone Subjects)</option>
            </select>
            <p class="text-xs text-muted-foreground mt-1">
              Controls whether menus & enrollments show Classes, Subjects, or both.
            </p>
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Attendance Taking Mode</label>
            <select v-model="form.attendance_mode" class="kt-select w-full">
              <option value="both">Both (Daily Roll Call + Per Subject / Timeframe)</option>
              <option value="daily">Once per Day Only (Class-wide Full Day)</option>
              <option value="per_subject">Every Subject Only (Subject + Timeframe Required)</option>
            </select>
            <p class="text-xs text-muted-foreground mt-1">
              Choose whether attendance is taken once daily or separately per subject and time slot.
            </p>
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">Public School Website (/)</label>
            <select v-model="form.enable_public_website" class="kt-select w-full">
              <option value="1">Enabled (Show School Intro Website at /)</option>
              <option value="0">Disabled (Redirect / directly to /admin/login)</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Public Website CMS -->
      <div class="kt-card">
        <div class="kt-card-header">
          <h3 class="kt-card-title">Public Website Content (Displayed at /)</h3>
        </div>
        <div class="kt-card-content grid md:grid-cols-2 gap-5">
          <div>
            <label class="block text-sm font-medium mb-1">Hero Headline</label>
            <input v-model="form.website_hero_title" type="text" class="kt-input w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Hero Subtitle</label>
            <input v-model="form.website_hero_subtitle" type="text" class="kt-input w-full" />
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">About the School</label>
            <textarea v-model="form.website_about_text" rows="3" class="kt-textarea w-full"></textarea>
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Contact Email</label>
            <input v-model="form.website_contact_email" type="email" class="kt-input w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Contact Phone</label>
            <input v-model="form.website_contact_phone" type="text" class="kt-input w-full" />
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">School Address</label>
            <input v-model="form.website_contact_address" type="text" class="kt-input w-full" />
          </div>
        </div>
      </div>

      <div class="flex justify-end">
        <button type="submit" :disabled="form.processing" class="kt-btn kt-btn-primary px-6">
          {{ form.processing ? 'Saving...' : 'Save Settings' }}
        </button>
      </div>
    </form>

    <!-- One-Click Demo Data Manager -->
    <div class="kt-card mt-6">
      <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="kt-card-title">One-Click Demo Data Manager</h3>
          <p class="text-xs text-secondary-foreground mt-0.5">
            Populate sample French school records across every module for client demonstrations, or reset to a clean slate before go-live.
          </p>
        </div>
      </div>
      <div class="kt-card-content flex flex-wrap items-center justify-between gap-4">
        <div class="text-xs text-secondary-foreground space-y-1 max-w-2xl">
          <div><strong class="text-foreground">Includes:</strong> 4 Staff/Instructors, 3 Parents, 8 Enrolled Students, 3 Classes, 5 UTF-8 French Subjects, 6 Exams with 40%/60% Coefficients &amp; Marks, Weekly Time Table, Multi-day Attendance, Sample PDF Payment Receipts, Targeted Calendar Events, and Announcements.</div>
          <div>Default password for demo logins: <code class="px-1.5 py-0.5 rounded bg-accent text-foreground font-mono">password</code></div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <button
            type="button"
            :disabled="demoBusy"
            @click="loadDemo"
            class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700"
          >
            <i class="ki-filled ki-abstract-26"></i>
            {{ demoBusy === 'load' ? 'Loading Demo Data...' : 'Load One-Click Demo Data' }}
          </button>
          <button
            type="button"
            :disabled="demoBusy"
            @click="resetDemo"
            class="kt-btn kt-btn-destructive"
          >
            <i class="ki-filled ki-trash"></i>
            {{ demoBusy === 'reset' ? 'Resetting...' : 'Reset Demo Data' }}
          </button>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  formSettings: Object,
  logoUrl: String,
  faviconUrl: String,
});

const page = usePage();

const form = useForm({
  school_name: props.formSettings.school_name || 'Intranet SAME-PARIS',
  school_slogan: props.formSettings.school_slogan || '',
  academic_mode: props.formSettings.academic_mode || 'class_and_subject',
  attendance_mode: props.formSettings.attendance_mode || 'both',
  enable_public_website: props.formSettings.enable_public_website || '1',
  website_hero_title: props.formSettings.website_hero_title || '',
  website_hero_subtitle: props.formSettings.website_hero_subtitle || '',
  website_about_text: props.formSettings.website_about_text || '',
  website_contact_email: props.formSettings.website_contact_email || '',
  website_contact_phone: props.formSettings.website_contact_phone || '',
  website_contact_address: props.formSettings.website_contact_address || '',
  site_logo: null,
  site_favicon: null,
  remove_logo: false,
  remove_favicon: false,
});

const logoInput = ref(null);
const faviconInput = ref(null);
const localLogoPreview = ref(null);
const localFaviconPreview = ref(null);
const demoBusy = ref('');
const base = () => page.props.base_url || '';

const currentLogoPreview = computed(() => {
  if (localLogoPreview.value) return localLogoPreview.value;
  if (form.remove_logo) return null;
  return props.logoUrl || null;
});

const currentFaviconPreview = computed(() => {
  if (localFaviconPreview.value) return localFaviconPreview.value;
  if (form.remove_favicon) return null;
  return props.faviconUrl || null;
});

const onLogoSelected = (e) => {
  const file = e.target.files?.[0];
  if (!file) return;
  form.site_logo = file;
  form.remove_logo = false;
  localLogoPreview.value = URL.createObjectURL(file);
};

const clearLogo = () => {
  form.site_logo = null;
  form.remove_logo = true;
  localLogoPreview.value = null;
  if (logoInput.value) logoInput.value.value = '';
};

const onFaviconSelected = (e) => {
  const file = e.target.files?.[0];
  if (!file) return;
  form.site_favicon = file;
  form.remove_favicon = false;
  localFaviconPreview.value = URL.createObjectURL(file);
};

const clearFavicon = () => {
  form.site_favicon = null;
  form.remove_favicon = true;
  localFaviconPreview.value = null;
  if (faviconInput.value) faviconInput.value.value = '';
};

const submit = () => {
  form.post(`${base()}/admin/settings`, {
    forceFormData: true,
    onSuccess: () => {
      form.site_logo = null;
      form.site_favicon = null;
      form.remove_logo = false;
      form.remove_favicon = false;
      localLogoPreview.value = null;
      localFaviconPreview.value = null;
      if (logoInput.value) logoInput.value.value = '';
      if (faviconInput.value) faviconInput.value.value = '';
    },
  });
};

const loadDemo = () => {
  demoBusy.value = 'load';
  router.post(`${base()}/admin/settings/demo-load`, {}, {
    onFinish: () => (demoBusy.value = ''),
  });
};

const resetDemo = () => {
  if (!confirm('Reset all classes, subjects, students, instructors, exams, attendance, payments, and events? Your Super Admin account and Settings will be kept.')) {
    return;
  }
  demoBusy.value = 'reset';
  router.post(`${base()}/admin/settings/demo-reset`, {}, {
    onFinish: () => (demoBusy.value = ''),
  });
};
</script>
