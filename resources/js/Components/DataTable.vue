<template>
  <div class="kt-card kt-card-grid w-full min-w-0 max-w-full">
    <div class="kt-card-header flex-wrap py-5 gap-3">
      <div class="flex flex-wrap items-center gap-3 min-w-0">
        <h3 v-if="title" class="kt-card-title">{{ title }}</h3>
        <slot name="filters" />
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <label v-if="searchable" class="kt-input w-56 max-w-full">
          <i class="ki-filled ki-magnifier"></i>
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="searchPlaceholder"
          />
        </label>
        <slot name="toolbar" />
      </div>
    </div>

    <div class="kt-card-content min-w-0">
      <div class="kt-scrollable-x-auto">
        <table class="kt-table table-auto kt-table-border">
          <thead>
            <tr>
              <th v-if="selectable" class="w-[52px] text-center">
                <input
                  type="checkbox"
                  class="kt-checkbox kt-checkbox-sm"
                  :checked="allPageSelected"
                  @change="toggleAllOnPage($event.target.checked)"
                />
              </th>
              <th
                v-for="col in columns"
                :key="col.key"
                :class="col.thClass"
                :aria-sort="sortKey === col.key ? sortDir : null"
              >
                <span
                  :class="['kt-table-col', col.sortable !== false ? 'cursor-pointer select-none' : '']"
                  @click="col.sortable !== false && toggleSort(col.key)"
                >
                  <span class="kt-table-col-label">{{ col.label }}</span>
                  <span v-if="col.sortable !== false" class="kt-table-col-sort"></span>
                </span>
              </th>
              <th v-if="$slots.actions" :class="actionsClass">
                {{ actionsLabel }}
              </th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(row, idx) in paginatedRows" :key="row[rowKey] ?? idx">
              <td v-if="selectable" class="text-center">
                <input
                  type="checkbox"
                  class="kt-checkbox kt-checkbox-sm"
                  :value="row[rowKey]"
                  v-model="selectedIds"
                />
              </td>

              <slot name="row" :row="row" :index="startOffset + idx" />

              <td v-if="$slots.actions" :class="actionsTdClass">
                <slot name="actions" :row="row" />
              </td>
            </tr>

            <tr v-if="!paginatedRows.length">
              <td :colspan="totalColumns" class="text-center text-secondary-foreground py-8">
                {{ emptyText }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="kt-card-footer justify-center md:justify-between flex-col md:flex-row gap-5 text-secondary-foreground text-sm font-medium">
        <div class="flex items-center gap-2 order-2 md:order-1">
          Show
          <select v-model.number="perPage" class="kt-select w-16">
            <option v-for="opt in pageSizeOptions" :key="opt" :value="opt">{{ opt }}</option>
          </select>
          per page
        </div>

        <div class="flex items-center gap-4 order-1 md:order-2">
          <span>
            {{ totalRows ? `${startOffset + 1}-${endOffset} of ${totalRows}` : '0 of 0' }}
          </span>
          <div class="kt-datatable-pagination">
            <button
              type="button"
              class="kt-datatable-pagination-button kt-datatable-pagination-prev"
              :disabled="currentPage <= 1"
              @click="goToPage(currentPage - 1)"
            >
              <i class="ki-filled ki-black-left rtl:rotate-180 text-xs"></i>
            </button>

            <button
              v-for="p in pageNumbers"
              :key="p"
              type="button"
              :class="['kt-datatable-pagination-button text-xs font-medium', p === currentPage ? 'active font-semibold' : '']"
              @click="goToPage(p)"
            >
              {{ p }}
            </button>

            <button
              type="button"
              class="kt-datatable-pagination-button kt-datatable-pagination-next"
              :disabled="currentPage >= totalPages"
              @click="goToPage(currentPage + 1)"
            >
              <i class="ki-filled ki-black-right rtl:rotate-180 text-xs"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, useSlots, watch } from 'vue';

const slots = useSlots();

const props = defineProps({
  title: { type: String, default: '' },
  rows: { type: Array, default: () => [] },
  columns: { type: Array, required: true },
  rowKey: { type: String, default: 'id' },
  searchable: { type: Boolean, default: true },
  searchPlaceholder: { type: String, default: 'Search...' },
  searchKeys: { type: Array, default: () => [] },
  selectable: { type: Boolean, default: false },
  initialPageSize: { type: Number, default: 10 },
  pageSizeOptions: { type: Array, default: () => [5, 10, 25, 50, 100] },
  emptyText: { type: String, default: 'No matching records found.' },
  actionsLabel: { type: String, default: '' },
  actionsClass: { type: String, default: 'w-[100px] text-end' },
  actionsTdClass: { type: String, default: 'text-end whitespace-nowrap' },
});

const emit = defineEmits(['update:selected']);

const searchQuery = ref('');
const sortKey = ref('');
const sortDir = ref('asc');
const perPage = ref(props.initialPageSize);
const currentPage = ref(1);
const selectedIds = ref([]);

watch(selectedIds, (val) => emit('update:selected', val), { deep: true });

const getNestedValue = (obj, path) => {
  if (!path) return '';
  return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : ''), obj);
};

const flattenRowText = (row) => {
  if (props.searchKeys.length) {
    return props.searchKeys
      .map((key) => {
        const val = getNestedValue(row, key);
        if (Array.isArray(val)) return val.map((item) => JSON.stringify(item)).join(' ');
        return val ?? '';
      })
      .join(' ')
      .toLowerCase();
  }
  return JSON.stringify(row).toLowerCase();
};

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  let list = props.rows || [];
  if (q) {
    list = list.filter((row) => flattenRowText(row).includes(q));
  }
  if (sortKey.value) {
    const colDef = props.columns.find((c) => c.key === sortKey.value);
    const dir = sortDir.value === 'asc' ? 1 : -1;
    list = [...list].sort((a, b) => {
      const va = colDef?.sortValue ? colDef.sortValue(a) : getNestedValue(a, sortKey.value);
      const vb = colDef?.sortValue ? colDef.sortValue(b) : getNestedValue(b, sortKey.value);
      const na = Number(va);
      const nb = Number(vb);
      if (!Number.isNaN(na) && !Number.isNaN(nb) && va !== '' && vb !== '' && va !== null && vb !== null) {
        return (na - nb) * dir;
      }
      return String(va ?? '').localeCompare(String(vb ?? ''), undefined, { numeric: true, sensitivity: 'base' }) * dir;
    });
  }
  return list;
});

watch([searchQuery, perPage, () => props.rows?.length], () => {
  currentPage.value = 1;
});

const totalRows = computed(() => filteredRows.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalRows.value / perPage.value)));
const startOffset = computed(() => (currentPage.value - 1) * perPage.value);
const endOffset = computed(() => Math.min(totalRows.value, startOffset.value + perPage.value));

const paginatedRows = computed(() => {
  return filteredRows.value.slice(startOffset.value, endOffset.value);
});

const pageNumbers = computed(() => {
  const total = totalPages.value;
  const cur = currentPage.value;
  const maxShown = 5;
  let start = Math.max(1, cur - Math.floor(maxShown / 2));
  let end = Math.min(total, start + maxShown - 1);
  start = Math.max(1, end - maxShown + 1);
  const pages = [];
  for (let i = start; i <= end; i++) pages.push(i);
  return pages;
});

const totalColumns = computed(() => {
  return props.columns.length + (props.selectable ? 1 : 0) + (Boolean(slots.actions) ? 1 : 0);
});

const allPageSelected = computed(() => {
  if (!paginatedRows.value.length) return false;
  return paginatedRows.value.every((r) => selectedIds.value.includes(r[props.rowKey]));
});

const toggleAllOnPage = (checked) => {
  const pageIds = paginatedRows.value.map((r) => r[props.rowKey]);
  if (checked) {
    selectedIds.value = Array.from(new Set([...selectedIds.value, ...pageIds]));
  } else {
    selectedIds.value = selectedIds.value.filter((id) => !pageIds.includes(id));
  }
};

const toggleSort = (key) => {
  if (sortKey.value === key) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortKey.value = key;
    sortDir.value = 'asc';
  }
};

const goToPage = (page) => {
  if (page < 1 || page > totalPages.value) return;
  currentPage.value = page;
};
</script>
