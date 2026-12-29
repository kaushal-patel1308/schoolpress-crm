<template>
  <div class="w-full min-w-0">
    <div ref="calendarEl" class="w-full min-w-0"></div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  events: { type: Array, default: () => [] },
  initialView: { type: String, default: 'dayGridMonth' },
  selectable: { type: Boolean, default: false },
});

const emit = defineEmits(['date-click', 'event-click']);

const calendarEl = ref(null);
let calendar = null;

const initCalendar = () => {
  if (!calendarEl.value || typeof window.FullCalendar === 'undefined') return;

  calendar = new window.FullCalendar.Calendar(calendarEl.value, {
    initialView: props.initialView,
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
    },
    buttonText: {
      today: 'today',
      month: 'month',
      week: 'week',
      day: 'day',
      list: 'list',
    },
    height: 'auto',
    dayMaxEvents: 4,
    navLinks: true,
    selectable: props.selectable,
    slotMinTime: '07:00:00',
    slotMaxTime: '21:00:00',
    events: props.events,
    dateClick: (info) => {
      if (props.selectable) {
        emit('date-click', info.dateStr);
      }
    },
    eventClick: (info) => {
      info.jsEvent.preventDefault();
      emit('event-click', info.event);
    },
    eventContent: (arg) => {
      const sub = arg.event.extendedProps?.subtitle || '';
      const time = arg.timeText ? `<span class="opacity-85 me-1 font-normal">${arg.timeText}</span>` : '';
      return {
        html:
          `<div class="flex flex-col px-1.5 py-0.5 overflow-hidden leading-tight">` +
          `<div class="truncate text-xs font-medium">${time}${arg.event.title}</div>` +
          (sub ? `<div class="truncate text-[10px] opacity-85">${sub}</div>` : '') +
          `</div>`,
      };
    },
    eventDidMount: (arg) => {
      const desc = arg.event.extendedProps?.description || '';
      const bg = arg.event.backgroundColor;
      const border = arg.event.borderColor || bg;
      if (bg) {
        arg.el.style.setProperty('background-color', bg, 'important');
        arg.el.style.setProperty('border-color', border, 'important');
        arg.el.style.setProperty('color', arg.event.textColor || '#ffffff', 'important');
      }
      arg.el.setAttribute('title', desc ? `${arg.event.title} — ${desc}` : arg.event.title);
      arg.el.style.cursor = 'pointer';
    },
  });

  calendar.render();
};

watch(
  () => props.events,
  (newEvents) => {
    if (!calendar) {
      initCalendar();
      return;
    }
    calendar.removeAllEvents();
    calendar.addEventSource(newEvents || []);
  },
  { deep: true }
);

onMounted(() => {
  initCalendar();
});

onBeforeUnmount(() => {
  if (calendar) {
    calendar.destroy();
    calendar = null;
  }
});
</script>
