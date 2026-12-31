<template>
  <Head title="Payments" />
  <AdminLayout title="Payments Document Management">
    <!-- ==================== STUDENT PORTAL ==================== -->
    <div v-if="isStudentPortal" class="kt-card">
      <div class="kt-card-header">
        <div>
          <h3 class="kt-card-title">Student Payment Documents</h3>
          <p class="text-xs text-muted-foreground mt-1">
            Upload 1 file per box (PDF, PNG, or JPEG — max 10 MB), then click "Submit Files" below.
          </p>
        </div>
      </div>

      <div class="kt-card-content">
        <div v-if="localNotice" :class="['mb-4 p-3 rounded-lg text-sm border', localError ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700']">
          {{ localNotice }}
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4">
          <div
            v-for="box in boxes"
            :key="box.id"
            :class="[
              'rounded-xl border p-4 flex flex-col justify-between min-h-[225px] min-w-0 transition-colors',
              box.file ? 'border-emerald-300 bg-emerald-50/30' : 'border-border bg-white'
            ]"
          >
            <!-- Top Date + Green Circle -->
            <div class="flex items-center justify-between border-b border-border pb-2 mb-3">
              <span v-if="box.file" class="text-xs font-semibold text-foreground">
                <i class="ki-filled ki-calendar text-xs me-1"></i>
                {{ formatDate(box.file.uploaded_at) }}
              </span>
              <span v-else class="text-xs italic text-muted-foreground">Empty</span>

              <span
                :class="[
                  'size-3.5 rounded-full inline-block',
                  box.file ? 'bg-emerald-500 ring-4 ring-emerald-500/20' : 'bg-slate-200'
                ]"
              ></span>
            </div>

            <!-- Box Title + File Info -->
            <div>
              <div class="flex items-center justify-between gap-2 mb-2">
                <span class="font-bold text-sm text-foreground">{{ box.box_label }}</span>
                <span v-if="box.file" :class="['px-2 py-0.5 text-[10px] font-semibold rounded-full', statusBadgeClass(box)]">
                  {{ statusLabel(box) }}
                </span>
              </div>

              <div v-if="box.file" class="p-2.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 text-xs mb-3 min-w-0">
                <div class="font-semibold text-foreground break-all">{{ box.file.file_name }}</div>
                <a
                  :href="$url(`/admin/payments/file/${box.file.id}?mode=inline`)"
                  target="_blank"
                  class="inline-flex items-center gap-1 mt-1.5 text-primary hover:underline font-medium"
                >
                  <i class="ki-filled ki-eye text-xs"></i> View File
                </a>
              </div>

              <div v-else class="p-4 rounded-lg border border-dashed border-slate-300 text-center text-xs text-muted-foreground mb-3">
                No file uploaded yet
              </div>
            </div>

            <!-- Upload Controls -->
            <div class="space-y-2">
              <template v-if="canStudentUpload(box)">
                <button
                  type="button"
                  @click="toggleMenu(box.id)"
                  :disabled="uploadingBoxId === box.id"
                  class="kt-btn kt-btn-primary kt-btn-sm w-full justify-center"
                >
                  {{ uploadingBoxId === box.id ? 'Uploading...' : (box.file ? 'Replace File (Mistake)' : '+ Add File / Document') }}
                </button>

                <div v-if="openPickerBoxId === box.id" class="p-2 rounded-lg border border-border bg-slate-50 space-y-1.5">
                  <button
                    type="button"
                    @click="openCamera(box)"
                    class="kt-btn kt-btn-sm w-full justify-center bg-emerald-600 text-white hover:bg-emerald-700"
                  >
                    <i class="ki-filled ki-camera"></i> Take Photo (Camera)
                  </button>
                  <button
                    type="button"
                    @click="triggerFilePicker(box.id)"
                    class="kt-btn kt-btn-sm kt-btn-outline w-full justify-center bg-white text-foreground"
                  >
                    <i class="ki-filled ki-folder-up"></i> Choose PDF / PNG / JPEG
                  </button>
                </div>

                <input
                  :ref="(el) => setFileRef(box.id, el)"
                  type="file"
                  accept=".pdf,application/pdf,image/png,image/jpeg"
                  class="hidden"
                  @change="onFileChosen(box, $event)"
                />
                <input
                  :ref="(el) => setCamRef(box.id, el)"
                  type="file"
                  accept="image/*"
                  capture="environment"
                  class="hidden"
                  @change="onFileChosen(box, $event)"
                />
              </template>
              <div v-else class="text-center text-xs text-muted-foreground py-1.5">
                <i class="ki-filled ki-lock text-xs me-1"></i> Locked after submission
              </div>
            </div>
          </div>
        </div>

        <!-- Single Submit Bar -->
        <div class="mt-6 p-4 rounded-xl bg-accent/50 border border-border flex flex-wrap items-center justify-between gap-4">
          <div class="text-sm">
            Pending files ready to submit:
            <span class="font-bold text-primary ms-1">{{ draftCount }}</span>
          </div>
          <button
            type="button"
            @click="submitAll"
            :disabled="draftCount === 0 || submitting"
            class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700 px-6"
          >
            {{ submitting ? 'Submitting...' : '✓ Submit Files' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ==================== ADMIN / SCHOOL MANAGER DETAIL VIEW ==================== -->
    <div v-else-if="studentDetail" class="kt-card">
      <div class="kt-card-header flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="kt-card-title">
            {{ studentDetail.name }}
            <span class="text-sm font-normal text-muted-foreground ms-1">
              (Roll: {{ studentDetail.student_profile?.roll_no || '-' }})
            </span>
          </h3>
        </div>
        <div class="flex flex-wrap gap-2">
          <Link :href="$url(`/admin/payments?class_id=${selectedClass || 0}`)" class="kt-btn kt-btn-outline kt-btn-sm">
            ← Back to Students
          </Link>
          <a
            v-if="hasAnyFile && $can('payments.download')"
            :href="$url(`/admin/payments/zip?student_id=${studentDetail.id}`)"
            class="kt-btn kt-btn-primary kt-btn-sm"
          >
            Download Student ZIP
          </a>
        </div>
      </div>

      <div class="kt-card-content">
        <!-- Admin Only: Add New Box -->
        <div v-if="$can('payments.create_box')" class="mb-5 p-4 rounded-xl bg-accent/40 border border-border flex flex-wrap items-center justify-between gap-3">
          <span class="text-sm font-semibold">Create New Payment Box for This Student (Admin)</span>
          <form @submit.prevent="addCustomBox" class="flex items-center gap-2">
            <input v-model="newBoxLabel" type="text" class="kt-input w-52" :placeholder="`Payment ${boxes.length + 1}`" />
            <button type="submit" class="kt-btn kt-btn-primary kt-btn-sm">+ Add Box</button>
          </form>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4">
          <div
            v-for="box in boxes"
            :key="box.id"
            :class="[
              'rounded-xl border p-4 flex flex-col justify-between min-h-[200px]',
              box.file ? 'border-emerald-300 bg-emerald-50/30' : 'border-border bg-white'
            ]"
          >
            <div class="flex items-center justify-between border-b border-border pb-2 mb-3">
              <span v-if="box.file" class="text-xs font-semibold">{{ formatDate(box.file.uploaded_at) }}</span>
              <span v-else class="text-xs italic text-muted-foreground">Empty</span>
              <span :class="['size-3.5 rounded-full inline-block', box.file ? 'bg-emerald-500 ring-4 ring-emerald-500/20' : 'bg-slate-200']"></span>
            </div>

            <div>
              <div class="flex items-center justify-between gap-2 mb-2">
                <span class="font-bold text-sm">{{ box.box_label }}</span>
                <span v-if="box.file" :class="['px-2 py-0.5 text-[10px] font-semibold rounded-full', statusBadgeClass(box)]">
                  {{ statusLabel(box) }}
                </span>
              </div>

              <div v-if="box.file" class="p-2.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 text-xs mb-3 break-words">
                {{ box.file.file_name }}
              </div>
              <div v-else class="p-4 rounded-lg border border-dashed border-slate-200 text-center text-xs text-muted-foreground mb-3">
                Waiting for student upload
              </div>
            </div>

            <div v-if="box.file" class="flex flex-wrap gap-1.5">
              <a
                v-if="$can('payments.download')"
                :href="$url(`/admin/payments/file/${box.file.id}?mode=inline`)"
                target="_blank"
                class="kt-btn kt-btn-xs kt-btn-outline"
              >
                View
              </a>
              <a
                v-if="$can('payments.download')"
                :href="$url(`/admin/payments/file/${box.file.id}?mode=attachment`)"
                class="kt-btn kt-btn-xs kt-btn-primary"
              >
                Download
              </a>
              <button
                v-if="$can('payments.allow_reupload') && box.file.status === 'submitted'"
                type="button"
                @click="toggleReupload(box)"
                class="kt-btn kt-btn-xs bg-amber-500 text-white hover:bg-amber-600"
              >
                {{ box.reupload_allowed ? 'Lock Re-upload' : 'Allow Re-upload' }}
              </button>
              <button
                v-if="$can('payments.delete')"
                type="button"
                @click="deleteFile(box.file)"
                class="kt-btn kt-btn-xs kt-btn-destructive"
              >
                Delete
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== ADMIN / SCHOOL MANAGER STUDENTS LIST ==================== -->
    <DataTable
      v-else
      title="Student Payment Documents"
      :rows="students"
      :columns="paymentStudentColumns"
      search-placeholder="Search student or roll..."
      :search-keys="['roll_no', 'name', 'last_upload']"
      actions-class="w-[180px] text-end"
    >
      <template #filters>
        <select v-model="filterClass" @change="applyFilters" class="kt-select w-48">
          <option :value="0">All Classes</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </template>

      <template #toolbar>
        <a
          v-if="$can('payments.download')"
          :href="$url(`/admin/payments/zip?class_id=${filterClass}`)"
          class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700 kt-btn-sm"
        >
          Download All Students (ZIP)
        </a>
      </template>

      <template #row="{ row: st }">
        <td class="text-sm font-mono">{{ st.roll_no }}</td>
        <td class="font-medium text-sm text-mono">{{ st.name }}</td>
        <td class="text-center">
          <span :class="['px-2.5 py-0.5 text-xs font-semibold rounded-full', st.files_count > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700']">
            {{ st.files_count }} / {{ st.boxes_count }}
          </span>
        </td>
        <td class="text-sm text-foreground">{{ st.last_upload }}</td>
      </template>

      <template #actions="{ row: st }">
        <div class="inline-flex items-center gap-2">
          <Link :href="$url(`/admin/payments?student_id=${st.id}&class_id=${filterClass}`)" class="kt-btn kt-btn-xs kt-btn-primary">
            View Files
          </Link>
          <a v-if="st.files_count > 0 && $can('payments.download')" :href="$url(`/admin/payments/zip?student_id=${st.id}`)" class="kt-btn kt-btn-xs kt-btn-outline">
            ZIP
          </a>
        </div>
      </template>
    </DataTable>

    <!-- WebRTC Live Camera Modal (Laptop Webcam & Smartphone Camera) -->
    <div v-if="cameraModalOpen" class="fixed inset-0 z-50 bg-black/65 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-lg w-full overflow-hidden shadow-xl">
        <div class="px-5 py-3.5 bg-primary text-white flex items-center justify-between">
          <strong class="text-sm">Take Photo</strong>
          <button type="button" @click="closeCamera" class="text-xl leading-none">&times;</button>
        </div>
        <div class="p-5 text-center">
          <video v-show="!capturedPreviewUrl" ref="videoEl" autoplay playsinline class="w-full max-h-80 bg-black rounded-lg object-cover"></video>
          <img v-if="capturedPreviewUrl" :src="capturedPreviewUrl" class="w-full max-h-80 bg-black rounded-lg object-contain mx-auto" />
          <canvas ref="canvasEl" class="hidden"></canvas>

          <div class="mt-4 flex justify-center gap-2.5 flex-wrap">
            <button v-if="!capturedPreviewUrl" type="button" @click="captureSnapshot" class="kt-btn kt-btn-primary">Capture Photo</button>
            <button v-if="capturedPreviewUrl" type="button" @click="retakeSnapshot" class="kt-btn kt-btn-outline">Retake</button>
            <button v-if="capturedPreviewUrl" type="button" @click="useCapturedPhoto" class="kt-btn bg-emerald-600 text-white hover:bg-emerald-700">Use Photo</button>
            <button type="button" @click="closeCamera" class="kt-btn kt-btn-outline">Cancel</button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';

const paymentStudentColumns = [
  { key: 'roll_no', label: 'Roll No.', thClass: 'w-[120px]' },
  { key: 'name', label: 'Student Name', thClass: 'min-w-[200px]' },
  { key: 'files_count', label: 'Uploaded Boxes', thClass: 'text-center w-[160px]' },
  { key: 'last_upload', label: 'Last Upload Date', thClass: 'w-[170px]' },
];

const props = defineProps({
  isStudentPortal: Boolean,
  boxes: { type: Array, default: () => [] },
  studentDetail: Object,
  students: { type: Array, default: () => [] },
  classes: { type: Array, default: () => [] },
  filters: Object,
  selectedClass: Number,
});

const page = usePage();
const base = () => page.props.base_url || '';

const filterClass = ref(props.filters?.class_id || 0);
const filterSearch = ref(props.filters?.search || '');
const newBoxLabel = ref('');

const openPickerBoxId = ref(null);
const uploadingBoxId = ref(null);
const submitting = ref(false);
const localNotice = ref('');
const localError = ref(false);

const fileRefs = {};
const camRefs = {};
const setFileRef = (id, el) => { if (el) fileRefs[id] = el; };
const setCamRef = (id, el) => { if (el) camRefs[id] = el; };

const draftCount = computed(() => props.boxes.filter((b) => b.file && b.file.status === 'draft').length);
const hasAnyFile = computed(() => props.boxes.some((b) => b.file));

const canStudentUpload = (box) => !box.file || box.file.status === 'draft' || box.reupload_allowed;
const statusLabel = (box) => {
  if (!box.file) return '';
  if (box.file.status === 'draft') return 'Ready to Submit';
  return box.reupload_allowed ? 'Re-upload Allowed' : 'Submitted';
};
const statusBadgeClass = (box) => {
  if (!box.file) return '';
  if (box.file.status === 'draft') return 'bg-amber-100 text-amber-800';
  return box.reupload_allowed ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700';
};
const formatDate = (d) => (d ? new Date(d).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : '');

const toggleMenu = (boxId) => {
  openPickerBoxId.value = openPickerBoxId.value === boxId ? null : boxId;
};
const triggerFilePicker = (boxId) => {
  openPickerBoxId.value = null;
  fileRefs[boxId]?.click();
};

// WebRTC Camera State
const cameraModalOpen = ref(false);
const videoEl = ref(null);
const canvasEl = ref(null);
const capturedPreviewUrl = ref('');
let activeStream = null;
let activeBox = null;
let capturedBlob = null;

const openCamera = async (box) => {
  openPickerBoxId.value = null;
  activeBox = box;
  capturedBlob = null;
  capturedPreviewUrl.value = '';

  if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    try {
      activeStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
      cameraModalOpen.value = true;
      await nextTick();
      if (videoEl.value) videoEl.value.srcObject = activeStream;
      return;
    } catch {
      // Fall back to native input
    }
  }
  camRefs[box.id]?.click();
};

const captureSnapshot = () => {
  const v = videoEl.value;
  const c = canvasEl.value;
  if (!v || !v.videoWidth) return;
  c.width = v.videoWidth;
  c.height = v.videoHeight;
  c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
  c.toBlob((blob) => {
    if (!blob) return;
    capturedBlob = blob;
    capturedPreviewUrl.value = URL.createObjectURL(blob);
  }, 'image/jpeg', 0.92);
};

const retakeSnapshot = () => {
  capturedBlob = null;
  capturedPreviewUrl.value = '';
};

const closeCamera = () => {
  if (activeStream) {
    activeStream.getTracks().forEach((t) => t.stop());
    activeStream = null;
  }
  cameraModalOpen.value = false;
  capturedBlob = null;
  capturedPreviewUrl.value = '';
};

const useCapturedPhoto = async () => {
  if (!capturedBlob || !activeBox) return;
  const box = activeBox;
  const blob = capturedBlob;
  closeCamera();
  await uploadBlobOrFile(box, blob, `camera-${Date.now()}.jpg`);
};

const onFileChosen = async (box, event) => {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;
  await uploadBlobOrFile(box, file);
};

const uploadBlobOrFile = async (box, fileOrBlob, filename = null) => {
  uploadingBoxId.value = box.id;
  localNotice.value = '';
  const fd = new FormData();
  fd.append('box_id', box.id);
  if (filename) fd.append('payment_file', fileOrBlob, filename);
  else fd.append('payment_file', fileOrBlob);

  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  try {
    const res = await fetch(`${base()}/admin/payments/upload`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
      body: fd,
    });
    const data = await res.json();
    if (res.ok) {
      localError.value = false;
      localNotice.value = data.message || 'Uploaded.';
      router.reload({ only: ['boxes'] });
    } else {
      localError.value = true;
      localNotice.value = data.message || 'Upload failed.';
    }
  } catch {
    localError.value = true;
    localNotice.value = 'Network error while uploading.';
  } finally {
    uploadingBoxId.value = null;
  }
};

const submitAll = () => {
  submitting.value = true;
  router.post(`${base()}/admin/payments/submit`, {}, {
    onFinish: () => (submitting.value = false),
  });
};

const applyFilters = () => {
  router.get(`${base()}/admin/payments`, { class_id: filterClass.value, search: filterSearch.value });
};

const toggleReupload = (box) => {
  router.post(`${base()}/admin/payments/box/${box.id}/reupload`, { allow: !box.reupload_allowed });
};

const deleteFile = (file) => {
  if (!confirm('Delete this payment file permanently?')) return;
  router.delete(`${base()}/admin/payments/file/${file.id}`);
};

const addCustomBox = () => {
  router.post(`${base()}/admin/payments/box`, {
    student_id: props.studentDetail.id,
    box_label: newBoxLabel.value,
  }, { onSuccess: () => (newBoxLabel.value = '') });
};
</script>
