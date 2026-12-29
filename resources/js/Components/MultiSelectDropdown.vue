<template>
  <div class="relative w-full" ref="wrap">
    <button
      type="button"
      @click="open = !open"
      class="kt-input w-full min-h-[38px] h-auto py-1.5 px-3 flex items-center justify-between gap-2 text-start cursor-pointer bg-background"
    >
      <div class="flex flex-wrap items-center gap-1 flex-1 min-w-0">
        <template v-if="selectedOptions.length">
          <span
            v-for="opt in selectedOptions.slice(0, maxChips)"
            :key="opt[valueKey]"
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-primary/10 text-primary text-xs font-medium max-w-[200px]"
          >
            <span class="truncate">{{ opt[labelKey] }}</span>
            <button
              type="button"
              @click.stop="toggleOption(opt[valueKey])"
              class="hover:text-destructive leading-none text-sm"
              title="Remove"
            >
              &times;
            </button>
          </span>
          <span
            v-if="selectedOptions.length > maxChips"
            class="px-2 py-0.5 rounded bg-accent text-secondary-foreground text-xs font-medium"
          >
            +{{ selectedOptions.length - maxChips }} more
          </span>
        </template>
        <span v-else class="text-sm text-secondary-foreground truncate">{{ placeholder }}</span>
      </div>
      <i :class="['ki-filled ki-down text-xs text-muted-foreground transition-transform shrink-0', open ? 'rotate-180' : '']"></i>
    </button>

    <div
      v-if="open"
      class="absolute start-0 end-0 mt-1.5 bg-background border border-border rounded-xl shadow-xl z-50 overflow-hidden"
    >
      <div class="p-2 border-b border-border flex items-center gap-2">
        <label class="kt-input kt-input-sm w-full">
          <i class="ki-filled ki-magnifier text-xs"></i>
          <input
            v-model="query"
            type="text"
            class="text-xs"
            placeholder="Search..."
            @click.stop
          />
        </label>
        <button
          v-if="modelValue.length"
          type="button"
          @click.stop="emit('update:modelValue', [])"
          class="text-xs text-destructive hover:underline shrink-0 px-1"
        >
          Clear
        </button>
        <button
          type="button"
          @click.stop="open = false"
          class="text-xs font-medium text-primary hover:underline shrink-0 px-1"
        >
          Done
        </button>
      </div>

      <div class="max-h-52 overflow-y-auto p-1.5 space-y-0.5">
        <label
          v-for="opt in filteredOptions"
          :key="opt[valueKey]"
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs hover:bg-accent cursor-pointer"
        >
          <input
            type="checkbox"
            class="kt-checkbox kt-checkbox-sm shrink-0"
            :checked="isSelected(opt[valueKey])"
            @change="toggleOption(opt[valueKey])"
          />
          <span class="text-foreground truncate">{{ opt[labelKey] }}</span>
        </label>

        <div v-if="!filteredOptions.length" class="py-4 text-center text-xs text-secondary-foreground">
          No matching options
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  options: { type: Array, default: () => [] },
  valueKey: { type: String, default: 'id' },
  labelKey: { type: String, default: 'name' },
  placeholder: { type: String, default: '-- Select options --' },
  maxChips: { type: Number, default: 2 },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const query = ref('');
const wrap = ref(null);

const selectedOptions = computed(() => {
  const set = new Set((props.modelValue || []).map((v) => String(v)));
  return (props.options || []).filter((o) => set.has(String(o[props.valueKey])));
});

const filteredOptions = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return props.options || [];
  return (props.options || []).filter((o) => String(o[props.labelKey] || '').toLowerCase().includes(q));
});

const isSelected = (val) => (props.modelValue || []).some((v) => String(v) === String(val));

const toggleOption = (val) => {
  const current = [...(props.modelValue || [])];
  const idx = current.findIndex((v) => String(v) === String(val));
  if (idx >= 0) current.splice(idx, 1);
  else current.push(val);
  emit('update:modelValue', current);
};

const onDocClick = (e) => {
  if (wrap.value && !wrap.value.contains(e.target)) {
    open.value = false;
  }
};

onMounted(() => document.addEventListener('click', onDocClick));
onBeforeUnmount(() => document.removeEventListener('click', onDocClick));
</script>
