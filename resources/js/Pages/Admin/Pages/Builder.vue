<template>
  <Head :title="`Visual Builder: ${meta.title}`" />
  <div class="fixed inset-0 z-40 flex flex-col bg-slate-900 text-white w-full h-screen overflow-hidden">
    <!-- Top Elementor-style Toolbar -->
    <header class="h-14 bg-slate-950 border-b border-slate-800 px-4 flex items-center justify-between gap-3 shrink-0">
      <div class="flex items-center gap-3 min-w-0">
        <Link :href="$url('/admin/pages')" class="kt-btn kt-btn-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border-slate-700">
          ← Pages
        </Link>
        <input
          v-model="meta.title"
          type="text"
          class="bg-slate-900 border border-slate-700 rounded-md px-2.5 py-1 text-sm font-semibold text-white w-48 sm:w-64 focus:outline-none focus:border-blue-500"
          placeholder="Page Title"
        />
        <span class="hidden md:inline-block text-xs font-mono text-slate-400 truncate max-w-[180px]">
          {{ meta.is_homepage ? '/' : `/page/${meta.slug}` }}
        </span>
      </div>

      <!-- Device & History Controls -->
      <div class="hidden lg:flex items-center gap-1 bg-slate-900 border border-slate-800 rounded-lg p-1">
        <button
          type="button"
          @click="setDevice('Desktop')"
          :class="['px-2.5 py-1 rounded text-xs font-medium', activeDevice === 'Desktop' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800']"
        >
          Desktop
        </button>
        <button
          type="button"
          @click="setDevice('Tablet')"
          :class="['px-2.5 py-1 rounded text-xs font-medium', activeDevice === 'Tablet' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800']"
        >
          Tablet
        </button>
        <button
          type="button"
          @click="setDevice('Mobile portrait')"
          :class="['px-2.5 py-1 rounded text-xs font-medium', activeDevice === 'Mobile portrait' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800']"
        >
          Mobile
        </button>
        <span class="w-px h-4 bg-slate-700 mx-1"></span>
        <button type="button" @click="undo" class="px-2 py-1 rounded text-xs text-slate-300 hover:bg-slate-800 whitespace-nowrap" title="Undo">
          ↺ Undo
        </button>
        <button type="button" @click="redo" class="px-2 py-1 rounded text-xs text-slate-300 hover:bg-slate-800 whitespace-nowrap" title="Redo">
          ↻ Redo
        </button>
      </div>

      <!-- Right Controls: Settings, Live Preview & Save -->
      <div class="flex items-center gap-2 shrink-0">
        <label class="hidden sm:inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer me-1">
          <input type="checkbox" v-model="meta.is_published" class="rounded" />
          Published
        </label>
        <label class="hidden xl:inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer me-1">
          <input type="checkbox" v-model="meta.show_in_nav" class="rounded" />
          In Menu
        </label>
        <label class="hidden xl:inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer me-2">
          <input type="checkbox" v-model="meta.is_homepage" class="rounded" />
          Homepage
        </label>

        <span v-if="statusText" class="text-xs text-emerald-400 font-medium hidden md:inline">
          {{ statusText }}
        </span>

        <a
          :href="$url(meta.is_homepage ? '/' : `/page/${meta.slug}`)"
          target="_blank"
          class="kt-btn kt-btn-xs bg-slate-800 hover:bg-slate-700 text-slate-100 border-slate-700"
        >
          Preview
        </a>
        <button
          type="button"
          :disabled="saving"
          @click="savePage"
          class="kt-btn kt-btn-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4"
        >
          {{ saving ? 'Saving...' : 'Save Page' }}
        </button>
      </div>
    </header>

    <!-- GrapesJS Canvas Workspace -->
    <div class="flex-1 min-h-0 w-full relative">
      <div ref="gjsEl" class="h-full w-full"></div>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import grapesjs from 'grapesjs';
import 'grapesjs/dist/css/grapes.min.css';
import gjsPresetWebpage from 'grapesjs-preset-webpage';

const props = defineProps({
  pageItem: { type: Object, required: true },
});

const page = usePage();
const base = () => page.props.base_url || '';

const gjsEl = ref(null);
const saving = ref(false);
const statusText = ref('');
const activeDevice = ref('Desktop');
let editor = null;

const meta = reactive({
  title: props.pageItem.title,
  slug: props.pageItem.slug,
  is_homepage: Boolean(props.pageItem.is_homepage),
  show_in_nav: Boolean(props.pageItem.show_in_nav),
  nav_order: props.pageItem.nav_order ?? 0,
  is_published: Boolean(props.pageItem.is_published),
  meta_description: props.pageItem.meta_description || '',
});

const registerSchoolBlocks = (ed) => {
  const bm = ed.BlockManager;

  bm.add('school-hero', {
    label: 'School Hero Banner',
    category: 'School Sections',
    content: `
      <section style="background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 60%,#0f172a 100%);color:#ffffff;padding:72px 24px;">
        <div style="max-width:1140px;margin:0 auto;">
          <span style="display:inline-block;padding:6px 14px;border-radius:999px;background:rgba(59,130,246,0.2);border:1px solid rgba(96,165,250,0.4);color:#bfdbfe;font-size:12px;font-weight:600;margin-bottom:16px;">Portail Officiel</span>
          <h1 style="font-size:40px;font-weight:800;margin:0 0 16px 0;">Bienvenue à Votre École</h1>
          <p style="font-size:18px;color:#cbd5e1;max-width:640px;margin:0 0 28px 0;">Présentez votre vision, vos programmes et un accès direct à l'intranet.</p>
          <a href="admin/login" style="display:inline-block;background:#1b84ff;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;">Accéder à l'Intranet</a>
        </div>
      </section>
    `,
  });

  bm.add('school-cards-3', {
    label: '3-Column Cards',
    category: 'School Sections',
    content: `
      <section style="padding:60px 24px;background:#f8fafc;">
        <div style="max-width:1140px;margin:0 auto;">
          <h2 style="font-size:28px;font-weight:800;color:#0f172a;margin:0 0 24px 0;">Nos Programmes</h2>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:24px;">
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
              <h3 style="font-size:18px;font-weight:700;margin:0 0 8px 0;">Programme 1</h3>
              <p style="font-size:14px;color:#475569;margin:0;">Description courte de votre formation ou module.</p>
            </div>
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
              <h3 style="font-size:18px;font-weight:700;margin:0 0 8px 0;">Programme 2</h3>
              <p style="font-size:14px;color:#475569;margin:0;">Description courte de votre formation ou module.</p>
            </div>
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
              <h3 style="font-size:18px;font-weight:700;margin:0 0 8px 0;">Programme 3</h3>
              <p style="font-size:14px;color:#475569;margin:0;">Description courte de votre formation ou module.</p>
            </div>
          </div>
        </div>
      </section>
    `,
  });

  bm.add('school-about-2col', {
    label: 'About 2 Columns',
    category: 'School Sections',
    content: `
      <section style="padding:60px 24px;background:#ffffff;">
        <div style="max-width:1140px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:32px;align-items:center;">
          <div>
            <h2 style="font-size:26px;font-weight:800;color:#0f172a;margin:0 0 12px 0;">Notre Établissement</h2>
            <p style="font-size:15px;color:#475569;line-height:1.7;margin:0;">Rédigez ici l'histoire et les points forts de votre école.</p>
          </div>
          <div style="background:#f1f5f9;border-radius:12px;padding:32px;text-align:center;">
            <div style="font-size:32px;font-weight:800;color:#1b84ff;">100%</div>
            <div style="font-size:14px;color:#334155;margin-top:6px;">Suivi académique connecté</div>
          </div>
        </div>
      </section>
    `,
  });

  bm.add('school-cta', {
    label: 'CTA Banner',
    category: 'School Sections',
    content: `
      <section style="padding:48px 24px;background:#1b84ff;color:#ffffff;text-align:center;">
        <div style="max-width:800px;margin:0 auto;">
          <h2 style="font-size:28px;font-weight:800;margin:0 0 12px 0;">Prêt à nous rejoindre ?</h2>
          <p style="font-size:16px;opacity:0.92;margin:0 0 24px 0;">Contactez notre service scolarité ou connectez-vous à votre espace étudiant.</p>
          <a href="page/contact" style="display:inline-block;background:#ffffff;color:#1b84ff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:700;">Nous contacter</a>
        </div>
      </section>
    `,
  });
};

const setDevice = (name) => {
  activeDevice.value = name;
  editor?.setDevice(name);
};

const undo = () => editor?.UndoManager.undo();
const redo = () => editor?.UndoManager.redo();

const savePage = async () => {
  if (!editor) return;
  saving.value = true;
  statusText.value = '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  try {
    const res = await fetch(`${base()}/admin/pages/${props.pageItem.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({
        title: meta.title,
        slug: meta.slug,
        is_homepage: meta.is_homepage,
        show_in_nav: meta.show_in_nav,
        nav_order: meta.nav_order,
        is_published: meta.is_published,
        meta_description: meta.meta_description,
        html_content: editor.getHtml(),
        css_content: editor.getCss(),
        gjs_components: JSON.stringify(editor.getComponents()),
        gjs_styles: JSON.stringify(editor.getStyle()),
      }),
    });
    const data = await res.json();
    if (res.ok) {
      statusText.value = 'Saved!';
      if (data.page?.slug) meta.slug = data.page.slug;
      setTimeout(() => (statusText.value = ''), 3000);
    } else {
      alert(data.message || 'Error while saving page.');
    }
  } catch (err) {
    alert(err.message || 'Save failed.');
  } finally {
    saving.value = false;
  }
};

const handleKeydown = (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
    e.preventDefault();
    savePage();
  }
};

onMounted(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  editor = grapesjs.init({
    container: gjsEl.value,
    height: '100%',
    width: 'auto',
    storageManager: false,
    fromElement: false,
    plugins: [gjsPresetWebpage],
    pluginsOpts: {
      [gjsPresetWebpage]: {},
    },
    assetManager: {
      upload: `${base()}/admin/pages/${props.pageItem.id}/upload-asset`,
      uploadName: 'files',
      headers: { 'X-CSRF-TOKEN': csrf },
      autoAdd: true,
    },
    canvas: {
      styles: [
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
      ],
    },
  });

  registerSchoolBlocks(editor);

  if (props.pageItem.gjs_components) {
    try {
      editor.setComponents(JSON.parse(props.pageItem.gjs_components));
      if (props.pageItem.gjs_styles) {
        editor.setStyle(JSON.parse(props.pageItem.gjs_styles));
      }
    } catch {
      editor.setComponents(props.pageItem.html_content || '');
      editor.setStyle(props.pageItem.css_content || '');
    }
  } else {
    editor.setComponents(props.pageItem.html_content || '');
    editor.setStyle(props.pageItem.css_content || '');
  }

  window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown);
  if (editor) {
    editor.destroy();
    editor = null;
  }
});
</script>
