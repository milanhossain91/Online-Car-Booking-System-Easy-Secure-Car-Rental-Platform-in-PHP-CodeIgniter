<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'

type ContentType = { class: string; name: string; searchable: boolean }

function handlePanelClick(cls: string) {
  // Determine if the clicked panel will open or close
  const willOpen = !openPanels.value[cls]
  // Close all panels
  Object.keys(openPanels.value).forEach(k => { openPanels.value[k] = false })
  // Open only the clicked one (if it was not open)
  if (willOpen) openPanels.value[cls] = true
  // Always set active class to clicked one (triggers search via watcher)
  activeClass.value = cls
}
type ContentItem = { id: number|string; name: string; url: string; item_model: string }

const emit = defineEmits<{ (e: 'add-items', items: any[]): void }>()

const types = ref<ContentType[]>([])
const activeClass = ref<string>('')
const search = ref('')
const results = ref<ContentItem[]>([])
const loading = ref(false)
const errorMsg = ref('')
const openPanels = ref<Record<string, boolean>>({})
const selected = ref<Record<string, Set<string>>>({})
// Simple per-class fly animation state
const flyAnim = ref<Record<string, { count: number; key: number; active: boolean }>>({})
// Custom URL state
const customLabel = ref('')
const customUrl = ref('')

async function fetchTypes() {
  const res = await fetch(route('admin.menu.content_types', {}, false), { credentials: 'same-origin' })
  types.value = await res.json()
  activeClass.value = types.value[0]?.class || ''
  // initialize accordion state
  types.value.forEach(t => {
    openPanels.value[t.class] = t.class === activeClass.value
    selected.value[t.class] = new Set<string>()
    flyAnim.value[t.class] = { count: 0, key: 0, active: false }
  })
}

async function doSearch() {
  if (!activeClass.value) return
  loading.value = true
  errorMsg.value = ''
  try {
    const url = route('admin.menu.search_content', { class: activeClass.value, q: search.value }, false)
    const res = await fetch(url, {
      method: 'GET',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })
    if (!res.ok) {
      errorMsg.value = `Search failed (${res.status})`
      results.value = []
      return
    }
    results.value = await res.json()
  } finally {
    loading.value = false
  }
}

// bulkAdd and addCustomUrl emit to parent

function toggleSelect(cls: string, item: ContentItem, checked: boolean) {
  const key = `${item.item_model}:${item.id}`
  const set = selected.value[cls] ?? new Set<string>()
  if (checked) set.add(key)
  else set.delete(key)
  selected.value[cls] = set
}

function isSelected(cls: string, item: ContentItem) {
  return !!selected.value[cls]?.has(`${item.item_model}:${item.id}`)
}

function onRowClick(cls: string, item: ContentItem) {
  const next = !isSelected(cls, item)
  toggleSelect(cls, item, next)
}

function bulkAdd(cls: string) {
  const keys = Array.from(selected.value[cls] || [])
  const toAdd = results.value.filter(r => keys.includes(`${r.item_model}:${r.id}`))
  if (toAdd.length) emit('add-items', toAdd)
  // Trigger a simple fly '+N' animation and reset selection
  const cur = flyAnim.value[cls] || { count: 0, key: 0, active: false }
  flyAnim.value[cls] = { count: toAdd.length, key: cur.key + 1, active: true }
  // Reset selection for this class
  selected.value[cls] = new Set<string>()
  setTimeout(() => {
    if (flyAnim.value[cls]) flyAnim.value[cls].active = false
  }, 700)
}

function addCustomUrl() {
  if (!customLabel.value || !customUrl.value) return
  emit('add-items', [{ id: `custom:${Date.now()}`, name: customLabel.value, url: customUrl.value, item_model: 'custom' }])
  customLabel.value = ''
  customUrl.value = ''
}

// Divider state
function addDivider() {
  emit('add-items', [{
    id: `divider:${Date.now()}`,
    name: 'Divider',
    item_model: 'divider',
    width: 1,
    gap_top: 8,
    gap_bottom: 8,
    divider_color: '#e5e7eb'
  }])
}

// Heading state
const headingText = ref('')
function addHeading() {
  if (!headingText.value) return
  emit('add-items', [{
    id: `heading:${Date.now()}`,
    name: headingText.value,
    item_model: 'heading',
    text_color: '#ffffff',
    bg_color: 'transparent',
    font_size: 14
  }])
  headingText.value = ''
}

onMounted(() => {
  fetchTypes()
})

// Auto search when active type changes
watch(activeClass, () => {
  doSearch()
})

// Debounce search input
let searchTimer: any
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => doSearch(), 300)
})
</script>

<template>
  <div class="space-y-3">
    <!-- Accordion per type -->
    <div v-for="t in types" :key="t.class" class="border rounded bg-white">
      <button type="button" class="w-full flex items-center justify-between px-3 py-2 border-b" @click="handlePanelClick(t.class)">
        <span class="font-medium">{{ t.name }}</span>
        <span class="text-gray-500"><i class="fa fa-chevron-down" :class="{ 'rotate-180': openPanels[t.class] }"></i></span>
      </button>
      <div v-show="openPanels[t.class]" class="p-3 space-y-2 relative">
        <div class="flex items-center gap-2">
          <input v-model="search" type="text" placeholder="Search..." class="w-full border rounded px-3 py-2" />
          <button type="button" class="px-3 py-2 rounded bg-gray-900 text-white" @click="doSearch" :disabled="loading">Search</button>
        </div>
        <div class="max-h-56 overflow-auto border rounded">
          <div v-if="loading" class="p-3 text-sm text-gray-500">Loading...</div>
          <div v-else-if="errorMsg" class="p-3 text-sm text-red-600">{{ errorMsg }}</div>
          <ul v-else-if="results.length" class="divide-y">
            <li v-for="r in results" :key="`${r.item_model}:${r.id}`" class="p-2 flex items-center gap-2 cursor-pointer select-none" :class="{ 'bg-blue-50': isSelected(t.class, r) }" @click="onRowClick(t.class, r)">
              <input type="checkbox" :value="`${r.item_model}:${r.id}`" :checked="selected[t.class]?.has(`${r.item_model}:${r.id}`)" @click.stop @change="(e:any) => toggleSelect(t.class, r, e.target.checked)" />
              <div class="flex-1">
                <div class="font-medium text-sm">{{ r.name }}</div>
                <div class="text-xs text-gray-500">{{ r.url }}</div>
              </div>
            </li>
          </ul>
          <div v-else class="p-3 text-sm text-gray-500">No items found</div>
        </div>
        <div class="text-right relative">
          <button type="button" class="mt-2 px-3 py-2 rounded bg-blue-600 text-white" @click="bulkAdd(t.class)">Add to Menu</button>
          <!-- Flying '+N' bubble -->
          <div v-if="flyAnim[t.class]?.active" :key="flyAnim[t.class]?.key" class="pointer-events-none absolute right-2 -top-6">
            <span class="inline-block bg-blue-600 text-white text-xs px-2 py-1 rounded-full fly-up-shadow animate-fly">
              +{{ flyAnim[t.class]?.count }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom URL panel -->
    <div class="border rounded bg-white">
      <button type="button" class="w-full flex items-center justify-between px-3 py-2 border-b" @click="openPanels.custom = !openPanels.custom">
        <span class="font-medium">Custom Url</span>
        <span class="text-gray-500"><i class="fa fa-chevron-down" :class="{ 'rotate-180': openPanels.custom }"></i></span>
      </button>
      <div v-show="openPanels.custom" class="p-3 space-y-2">
        <input v-model="customLabel" type="text" placeholder="Label" class="w-full border rounded px-3 py-2" />
        <input v-model="customUrl" type="text" placeholder="https://example.com" class="w-full border rounded px-3 py-2" />
        <div class="text-right">
          <button type="button" class="mt-2 px-3 py-2 rounded bg-blue-600 text-white" @click="addCustomUrl">Add to Menu</button>
        </div>
      </div>
    </div>

    <!-- Divider panel -->
    <div class="border rounded bg-white">
      <button type="button" class="w-full flex items-center justify-between px-3 py-2 border-b" @click="openPanels.divider = !openPanels.divider">
        <span class="font-medium flex items-center gap-2">
          <i class="fa fa-minus text-gray-400"></i>
          Divider
        </span>
        <span class="text-gray-500"><i class="fa fa-chevron-down" :class="{ 'rotate-180': openPanels.divider }"></i></span>
      </button>
      <div v-show="openPanels.divider" class="p-3 space-y-2">
        <p class="text-sm text-gray-500">Add a horizontal divider line to separate menu sections.</p>
        <div class="text-right">
          <button type="button" class="mt-2 px-3 py-2 rounded bg-purple-600 text-white" @click="addDivider">
            <i class="fa fa-plus mr-1"></i>Add Divider
          </button>
        </div>
      </div>
    </div>

    <!-- Heading panel -->
    <div class="border rounded bg-white">
      <button type="button" class="w-full flex items-center justify-between px-3 py-2 border-b" @click="openPanels.heading = !openPanels.heading">
        <span class="font-medium flex items-center gap-2">
          <i class="fa fa-heading text-gray-400"></i>
          Heading
        </span>
        <span class="text-gray-500"><i class="fa fa-chevron-down" :class="{ 'rotate-180': openPanels.heading }"></i></span>
      </button>
      <div v-show="openPanels.heading" class="p-3 space-y-2">
        <p class="text-sm text-gray-500">Add a section heading/title to organize menu items.</p>
        <input v-model="headingText" type="text" placeholder="Heading text..." class="w-full border rounded px-3 py-2" />
        <div class="text-right">
          <button type="button" class="mt-2 px-3 py-2 rounded bg-teal-600 text-white" @click="addHeading" :disabled="!headingText">
            <i class="fa fa-plus mr-1"></i>Add Heading
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
<style scoped>
@keyframes flyUp {
  0% {
    transform: translateY(0) scale(0.95);
    opacity: 0.9;
  }
  100% {
    transform: translateY(-24px) scale(1.05);
    opacity: 0;
  }
}

.animate-fly {
  animation: flyUp 0.7s ease-out forwards;
}

.fly-up-shadow {
  filter: drop-shadow(0 6px 8px rgba(0, 0, 0, 0.15));
}
</style>
