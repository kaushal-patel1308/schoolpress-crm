<template>
  <div class="flex grow min-h-screen w-full max-w-full overflow-x-hidden">
    <!-- Portal Demo 1 Sidebar -->
    <aside
      id="sidebar"
      :class="[
        'kt-sidebar bg-background border-e border-e-border fixed top-0 bottom-0 z-20 flex flex-col items-stretch shrink-0 transition-transform duration-200',
        mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
      ]"
    >
      <!-- Sidebar Brand Header -->
      <div id="sidebar_header" class="kt-sidebar-header flex items-center justify-between px-4 lg:px-6 relative shrink-0 border-b border-border">
        <Link :href="$url('/admin/dashboard')" class="default-logo flex items-center gap-2.5 min-w-0">
          <img
            v-if="settings.logo_url"
            :src="settings.logo_url"
            :alt="settings.school_name"
            class="h-8 w-auto max-w-[110px] object-contain rounded shrink-0"
          />
          <div v-else class="size-8 rounded-lg bg-primary text-white flex items-center justify-center font-bold text-sm shrink-0">
            SP
          </div>
          <div class="leading-tight min-w-0">
            <div class="font-bold text-sm text-mono truncate">
              {{ settings.school_name }}
            </div>
            <div class="text-[11px] text-secondary-foreground truncate">Intranet Portal</div>
          </div>
        </Link>

        <Link :href="$url('/admin/dashboard')" class="small-logo hidden items-center justify-center w-full">
          <img
            v-if="settings.logo_url"
            :src="settings.logo_url"
            :alt="settings.school_name"
            class="size-8 object-contain rounded"
          />
          <div v-else class="size-8 rounded-lg bg-primary text-white flex items-center justify-center font-bold text-sm">
            SP
          </div>
        </Link>

        <button
          type="button"
          class="hidden lg:inline-flex kt-btn kt-btn-outline kt-btn-icon size-[30px] rounded-lg bg-background text-secondary-foreground hover:text-foreground border-border absolute start-full top-2/4 -translate-x-2/4 -translate-y-2/4 z-30"
          @click="toggleSidebarCollapse"
          title="Toggle Sidebar"
        >
          <i :class="['ki-filled ki-black-left-line text-base transition-transform duration-300', sidebarCollapsed ? 'rotate-180' : '']"></i>
        </button>

        <button
          type="button"
          class="lg:hidden kt-btn kt-btn-icon kt-btn-ghost size-8"
          @click="mobileMenuOpen = false"
        >
          <i class="ki-filled ki-cross text-sm"></i>
        </button>
      </div>

      <!-- Sidebar Navigation -->
      <div id="sidebar_wrapper" class="kt-sidebar-wrapper flex-1 min-h-0 overflow-y-auto overflow-x-hidden py-2 px-2.5 w-full min-w-0">
        <div id="sidebar_content" class="kt-sidebar-content flex flex-col w-full min-w-0">
          <nav class="kt-menu flex flex-col gap-0.5 w-full min-w-0">
            <template v-for="(group, gIdx) in menuGroups" :key="gIdx">
              <div v-if="group.items.length" class="pt-2 pb-0.5 px-2.5 first:pt-0">
                <span class="kt-menu-heading uppercase text-[10px] font-semibold tracking-wider text-muted-foreground">
                  {{ group.label }}
                </span>
              </div>

              <div v-for="item in group.items" :key="item.path" class="kt-menu-item min-w-0">
                <Link
                  :href="$url(item.path)"
                  @click="mobileMenuOpen = false"
                  :class="[
                    'kt-menu-link flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-[13.5px] font-medium leading-normal transition-colors w-full min-w-0',
                    isActive(item.path)
                      ? 'bg-accent/80 text-primary font-semibold'
                      : 'text-foreground hover:bg-accent/60 hover:text-primary'
                  ]"
                >
                  <span class="kt-menu-icon w-5 text-center shrink-0 flex items-center justify-center">
                    <i :class="[item.icon, 'text-base leading-none', isActive(item.path) ? 'text-primary' : 'text-muted-foreground']"></i>
                  </span>
                  <span class="kt-menu-title leading-normal break-words min-w-0">{{ item.title }}</span>
                </Link>
              </div>
            </template>
          </nav>
        </div>
      </div>

      <!-- Public Website Link (if enabled) -->
      <div v-if="settings.enable_public_website" class="p-2.5 border-t border-border shrink-0">
        <a
          :href="$url('/')"
          target="_blank"
          class="flex items-center justify-center gap-2 w-full py-1.5 px-3 rounded-lg border border-border text-xs font-medium text-secondary-foreground hover:text-primary hover:border-primary/40 transition-colors"
        >
          <i class="ki-filled ki-exit-right-corner text-sm shrink-0"></i>
          <span class="kt-menu-title">View Public Website</span>
        </a>
      </div>
    </aside>

    <!-- Mobile Backdrop -->
    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 bg-black/40 z-19 lg:hidden"
      @click="mobileMenuOpen = false"
    ></div>

    <!-- Main Wrapper (Portal demo1 handles padding-inline-start & padding-top natively) -->
    <div class="kt-wrapper flex grow flex-col min-w-0 max-w-full">
      <!-- Portal Demo 1 Fixed Top Header -->
      <header
        id="header"
        class="kt-header fixed top-0 z-10 start-0 end-0 flex items-stretch shrink-0 bg-background border-b border-border"
      >
        <div class="kt-container-fluid flex justify-between items-stretch lg:gap-4" id="headerContainer">
          <!-- Left: Mobile Toggle + Breadcrumbs (like Portal Demo 1) -->
          <div class="flex items-center gap-3 min-w-0">
            <div class="flex gap-2 lg:hidden items-center -ms-1">
              <button
                type="button"
                class="kt-btn kt-btn-icon kt-btn-ghost"
                @click="mobileMenuOpen = true"
              >
                <i class="ki-filled ki-menu text-lg"></i>
              </button>
              <Link :href="$url('/admin/dashboard')" class="shrink-0 flex items-center gap-1.5">
                <img
                  v-if="settings.logo_url"
                  :src="settings.logo_url"
                  :alt="settings.school_name"
                  class="h-7 w-auto max-w-[90px] object-contain rounded"
                />
                <span v-else class="size-7 rounded-md bg-primary text-white flex items-center justify-center font-bold text-xs">SP</span>
              </Link>
            </div>

            <!-- Breadcrumbs -->
            <div class="flex items-center gap-1.5 text-xs lg:text-sm font-medium truncate">
              <Link :href="$url('/admin/dashboard')" class="text-secondary-foreground hover:text-primary transition-colors hidden sm:inline">
                {{ settings.school_name }}
              </Link>
              <i class="ki-filled ki-right text-muted-foreground text-[10px] hidden sm:inline"></i>
              <span v-if="currentSection" class="text-secondary-foreground hidden md:inline">
                {{ currentSection }}
              </span>
              <i v-if="currentSection" class="ki-filled ki-right text-muted-foreground text-[10px] hidden md:inline"></i>
              <span class="text-mono font-semibold truncate">
                {{ title }}
              </span>
              <span class="hidden xl:inline-flex items-center ms-2 px-2 py-0.5 rounded-full text-[11px] font-medium bg-accent text-secondary-foreground border border-border">
                {{ academicModeLabel }}
              </span>
            </div>
          </div>

          <!-- Right: Topbar Icons + User Avatar Dropdown (like Portal Demo 1) -->
          <div class="flex items-center gap-2 lg:gap-2.5 shrink-0">
            <!-- Quick Search Modal Trigger -->
            <button
              type="button"
              class="group kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary"
              title="Quick Navigation Search"
              @click="quickSearchOpen = true"
            >
              <i class="ki-filled ki-magnifier text-lg group-hover:text-primary"></i>
            </button>

            <!-- Notifications Shortcut -->
            <Link
              v-if="hasPerm('notifications.view')"
              :href="$url('/admin/notifications')"
              class="group kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary"
              title="Notifications"
            >
              <i class="ki-filled ki-notification-status text-lg group-hover:text-primary"></i>
            </Link>

            <!-- Events Calendar Shortcut -->
            <Link
              v-if="hasPerm('events.view')"
              :href="$url('/admin/events')"
              class="group kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary"
              title="Events Calendar"
            >
              <i class="ki-filled ki-messages text-lg group-hover:text-primary"></i>
            </Link>

            <!-- Quick Apps / Settings Shortcut -->
            <Link
              :href="$url(hasPerm('settings.manage') ? '/admin/settings' : '/admin/dashboard')"
              class="group kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary"
              :title="hasPerm('settings.manage') ? 'Settings & Website' : 'Dashboard'"
            >
              <i class="ki-filled ki-element-11 text-lg group-hover:text-primary"></i>
            </Link>

            <!-- User Profile Dropdown -->
            <div class="relative ms-1" ref="userMenuWrap">
              <button
                type="button"
                @click="userMenuOpen = !userMenuOpen"
                class="flex items-center gap-2 rounded-full focus:outline-none"
                :title="`${user?.name} (${userRole})`"
              >
                <div class="size-9 rounded-full border-2 border-emerald-500 bg-primary/10 text-primary flex items-center justify-center font-bold text-xs shrink-0 hover:ring-2 hover:ring-primary/20 transition">
                  {{ initials }}
                </div>
              </button>

              <div
                v-if="userMenuOpen"
                class="absolute end-0 mt-2.5 w-[260px] rounded-xl bg-background border border-border shadow-lg z-50 py-2"
              >
                <div class="flex items-center gap-2.5 px-4 py-2.5 border-b border-border">
                  <div class="size-9 rounded-full border border-emerald-500 bg-primary/10 text-primary flex items-center justify-center font-bold text-xs shrink-0">
                    {{ initials }}
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="text-sm font-semibold text-mono truncate">{{ user?.name }}</div>
                    <div class="text-xs text-secondary-foreground truncate">{{ user?.email }}</div>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-primary/10 text-primary shrink-0">
                    {{ userRole }}
                  </span>
                </div>

                <div class="py-1.5 px-2 space-y-0.5">
                  <Link
                    :href="$url('/admin/profile')"
                    @click="userMenuOpen = false"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-foreground hover:bg-accent"
                  >
                    <i class="ki-filled ki-profile-circle text-sm text-muted-foreground"></i>
                    My Profile
                  </Link>
                  <Link
                    :href="$url('/admin/dashboard')"
                    @click="userMenuOpen = false"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-foreground hover:bg-accent"
                  >
                    <i class="ki-filled ki-element-11 text-sm text-muted-foreground"></i>
                    Dashboard
                  </Link>
                  <Link
                    v-if="hasPerm('settings.manage')"
                    :href="$url('/admin/settings')"
                    @click="userMenuOpen = false"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-foreground hover:bg-accent"
                  >
                    <i class="ki-filled ki-setting-2 text-sm text-muted-foreground"></i>
                    System Settings
                  </Link>
                  <a
                    v-if="settings.enable_public_website"
                    :href="$url('/')"
                    target="_blank"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-foreground hover:bg-accent"
                  >
                    <i class="ki-filled ki-exit-right-corner text-sm text-muted-foreground"></i>
                    Public Website
                  </a>
                </div>

                <div class="px-3 pt-2 pb-1 border-t border-border space-y-2.5">
                  <label class="flex items-center justify-between text-xs font-medium text-foreground cursor-pointer">
                    <span class="flex items-center gap-2">
                      <i class="ki-filled ki-moon text-sm text-muted-foreground"></i>
                      Dark Mode
                    </span>
                    <input
                      type="checkbox"
                      class="kt-switch kt-switch-sm"
                      :checked="isDark"
                      @change="toggleDarkMode"
                    />
                  </label>

                  <Link
                    :href="$url('/admin/logout')"
                    method="post"
                    as="button"
                    class="kt-btn kt-btn-outline kt-btn-sm justify-center w-full"
                    @click="userMenuOpen = false"
                  >
                    Log out
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Full-Width Content Area -->
      <main id="content" role="content" class="grow pt-5 pb-8 w-full min-w-0">
        <div class="kt-container-fluid w-full min-w-0 max-w-full" id="contentContainer">
          <!-- Flash Messages -->
          <div v-if="flash.success" class="mb-5 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
            <span><i class="ki-filled ki-check-circle me-1.5"></i> {{ flash.success }}</span>
          </div>
          <div v-if="flash.error" class="mb-5 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm flex items-center justify-between">
            <span><i class="ki-filled ki-information-2 me-1.5"></i> {{ flash.error }}</span>
          </div>

          <slot />
        </div>
      </main>
    </div>

    <!-- Quick Navigation Modal -->
    <div v-if="quickSearchOpen" class="fixed inset-0 z-50 bg-black/50 flex items-start justify-center pt-20 p-4" @click.self="quickSearchOpen = false">
      <div class="bg-background border border-border rounded-xl max-w-lg w-full shadow-2xl overflow-hidden">
        <div class="flex items-center gap-2.5 px-4 py-3 border-b border-border">
          <i class="ki-filled ki-magnifier text-muted-foreground"></i>
          <input
            v-model="quickSearchText"
            type="text"
            class="w-full bg-transparent text-sm focus:outline-none text-foreground"
            placeholder="Jump to module (Students, Exams, Payments, Roles...)"
            autofocus
          />
          <button type="button" @click="quickSearchOpen = false" class="kt-btn kt-btn-icon kt-btn-ghost kt-btn-xs">
            <i class="ki-filled ki-cross"></i>
          </button>
        </div>
        <div class="max-h-72 overflow-y-auto p-2">
          <Link
            v-for="item in filteredQuickItems"
            :key="item.path"
            :href="$url(item.path)"
            @click="quickSearchOpen = false"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-sm hover:bg-accent transition-colors"
          >
            <span class="flex items-center gap-2.5">
              <i :class="[item.icon, 'text-primary text-base']"></i>
              <span class="font-medium text-foreground">{{ item.title }}</span>
            </span>
            <span class="text-xs text-secondary-foreground">{{ item.group }}</span>
          </Link>
          <div v-if="!filteredQuickItems.length" class="py-6 text-center text-xs text-secondary-foreground">
            No matching modules found.
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineProps({
  title: { type: String, default: 'Dashboard' },
});

const page = usePage();
const mobileMenuOpen = ref(false);
const sidebarCollapsed = ref(false);
const userMenuOpen = ref(false);
const quickSearchOpen = ref(false);
const quickSearchText = ref('');
const userMenuWrap = ref(null);
const isDark = ref(false);

const user = computed(() => page.props.auth?.user);
const settings = computed(() => page.props.settings || {});

watch(
  () => settings.value.favicon_url,
  (href) => {
    const fallback = `${page.props.base_url || ''}/favicon.svg`;
    const target = href || fallback;
    ['#app-favicon', '#app-favicon-icon'].forEach((sel) => {
      const el = document.querySelector(sel);
      if (el) el.setAttribute('href', target);
    });
  },
  { immediate: true }
);
const flash = computed(() => page.props.flash || {});
const perms = computed(() => user.value?.permissions || []);
const userRole = computed(() => (user.value?.roles || []).join(', ') || 'User');

const initials = computed(() => {
  const name = user.value?.name || 'U';
  return name.split(' ').map((n) => n[0]).join('').substring(0, 2).toUpperCase();
});

const academicModeLabel = computed(() => {
  const map = {
    class_and_subject: 'Class + Subject',
    class_only: 'Class Only',
    subject_only: 'Subject Only',
    hybrid: 'Hybrid (Class & Subject)',
  };
  return map[settings.value.academic_mode] || 'Class + Subject';
});

const hasPerm = (p) => !p || perms.value.includes(p);

const menuGroups = computed(() => {
  const mode = settings.value.academic_mode || 'class_and_subject';
  const showClasses = mode !== 'subject_only';
  const showSubjects = mode !== 'class_only';

  return [
    {
      label: 'Overview',
      items: [
        hasPerm('dashboard.view') && { title: 'Dashboard', path: '/admin/dashboard', icon: 'ki-filled ki-element-11' },
      ].filter(Boolean),
    },
    {
      label: 'Directory',
      items: [
        hasPerm('students.view') && { title: 'Students', path: '/admin/students', icon: 'ki-filled ki-people' },
        hasPerm('teachers.view') && { title: 'Instructors', path: '/admin/teachers', icon: 'ki-filled ki-teacher' },
        hasPerm('parents.view') && { title: 'Parents', path: '/admin/parents', icon: 'ki-filled ki-users' },
      ].filter(Boolean),
    },
    {
      label: 'Academics',
      items: [
        showClasses && hasPerm('classes.view') && { title: 'Classes', path: '/admin/classes', icon: 'ki-filled ki-abstract-26' },
        showSubjects && hasPerm('subjects.view') && { title: 'Subjects', path: '/admin/subjects', icon: 'ki-filled ki-book-open' },
        hasPerm('exams.view') && { title: 'Exams', path: '/admin/exams', icon: 'ki-filled ki-questionnaire-tablet' },
        hasPerm('marks.entry') && { title: 'Marks Entry', path: '/admin/marks', icon: 'ki-filled ki-notepad-edit' },
        hasPerm('grades.view') && { title: 'Final Weighted Grades', path: '/admin/final-grades', icon: 'ki-filled ki-award' },
        hasPerm('timetable.view') && { title: 'Time Table', path: '/admin/timetable', icon: 'ki-filled ki-calendar-tick' },
        hasPerm('attendance.view') && { title: 'Attendance', path: '/admin/attendance', icon: 'ki-filled ki-check-squared' },
      ].filter(Boolean),
    },
    {
      label: 'Portal & Finance',
      items: [
        (hasPerm('payments.portal') || hasPerm('payments.view_all')) && { title: 'Payments', path: '/admin/payments', icon: 'ki-filled ki-wallet' },
        hasPerm('events.view') && { title: 'Events Calendar', path: '/admin/events', icon: 'ki-filled ki-calendar' },
        hasPerm('notifications.view') && { title: 'Notifications', path: '/admin/notifications', icon: 'ki-filled ki-notification-bing' },
      ].filter(Boolean),
    },
    {
      label: 'Administration',
      items: [
        hasPerm('pages.manage') && { title: 'Website Pages (Builder)', path: '/admin/pages', icon: 'ki-filled ki-brush' },
        hasPerm('roles.manage') && { title: 'Roles & Permissions', path: '/admin/roles', icon: 'ki-filled ki-shield-tick' },
        hasPerm('settings.manage') && { title: 'Settings & Website', path: '/admin/settings', icon: 'ki-filled ki-setting-2' },
      ].filter(Boolean),
    },
  ];
});

const isActive = (path) => {
  const current = window.location.pathname;
  return current.endsWith(path) || current.includes(`${path}/`);
};

const currentSection = computed(() => {
  for (const g of menuGroups.value) {
    if (g.items.some((item) => isActive(item.path))) {
      return g.label;
    }
  }
  return '';
});

const filteredQuickItems = computed(() => {
  const q = quickSearchText.value.trim().toLowerCase();
  const flat = menuGroups.value.flatMap((g) => g.items.map((item) => ({ ...item, group: g.label })));
  if (!q) return flat;
  return flat.filter((item) => item.title.toLowerCase().includes(q) || item.group.toLowerCase().includes(q));
});

const toggleSidebarCollapse = () => {
  sidebarCollapsed.value = !sidebarCollapsed.value;
  document.body.classList.toggle('kt-sidebar-collapse', sidebarCollapsed.value);
};

const toggleDarkMode = () => {
  isDark.value = !isDark.value;
  const html = document.documentElement;
  html.classList.toggle('dark', isDark.value);
  html.classList.toggle('light', !isDark.value);
  localStorage.setItem('kt-theme', isDark.value ? 'dark' : 'light');
};

const handleOutsideClick = (e) => {
  if (userMenuWrap.value && !userMenuWrap.value.contains(e.target)) {
    userMenuOpen.value = false;
  }
};

onMounted(() => {
  sidebarCollapsed.value = document.body.classList.contains('kt-sidebar-collapse');
  isDark.value = document.documentElement.classList.contains('dark');
  document.addEventListener('click', handleOutsideClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleOutsideClick);
});
</script>
