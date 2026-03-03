<script setup lang="ts">
import { reactive, ref, watch, nextTick } from 'vue'

const props = defineProps<{ modelValue: any }>()
const emit = defineEmits<{ (e: 'update:modelValue', value: any): void; (e: 'delete'): void }>()

const local = reactive<any>({})
const syncing = ref(false)

// Store original item to preserve properties not in the form (like children)
const originalItem = ref<any>({})

function assignFrom(src: any) {
  const v = src ?? {}
  originalItem.value = v // Store original to preserve children and other properties
  // reset keys
  for (const k of Object.keys(local)) delete (local as any)[k]
  // assign incoming
  syncing.value = true
  Object.assign(local, JSON.parse(JSON.stringify(v)))
  nextTick(() => { syncing.value = false })
}

assignFrom(props.modelValue)

watch(() => props.modelValue, (v) => assignFrom(v), { deep: true })

// When emitting, merge local changes with original item to preserve children
watch(local, (v) => {
  if (!syncing.value) {
    // Merge local changes with original item, preserving children and other properties
    const updated = {
      ...JSON.parse(JSON.stringify(originalItem.value)), // Start with original (preserves children)
      ...JSON.parse(JSON.stringify(v)) // Overlay with form changes
    }
    emit('update:modelValue', updated)
  }
}, { deep: true })
</script>

<template>
  <div class="space-y-3">
    <!-- Divider Settings -->
    <template v-if="local.item_model === 'divider'">
      <div class="bg-purple-50 border border-purple-200 rounded p-3 space-y-3">
        <p class="text-xs text-purple-700 font-medium">Divider Settings</p>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs text-gray-600 mb-1">Width (px)</label>
            <input v-model.number="local.width" type="number" min="1" max="10" class="w-full border rounded px-2 py-1 text-sm" />
          </div>
          <div>
            <label class="block text-xs text-gray-600 mb-1">Color</label>
            <div class="flex gap-2">
              <input v-model="local.divider_color" type="color" class="w-10 h-8 border rounded cursor-pointer" />
              <input v-model="local.divider_color" type="text" class="flex-1 border rounded px-2 py-1 text-sm" placeholder="#e5e7eb" />
            </div>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs text-gray-600 mb-1">Gap Top (px)</label>
            <input v-model.number="local.gap_top" type="number" min="0" max="50" class="w-full border rounded px-2 py-1 text-sm" />
          </div>
          <div>
            <label class="block text-xs text-gray-600 mb-1">Gap Bottom (px)</label>
            <input v-model.number="local.gap_bottom" type="number" min="0" max="50" class="w-full border rounded px-2 py-1 text-sm" />
          </div>
        </div>
      </div>
    </template>

    <!-- Heading Settings -->
    <template v-else-if="local.item_model === 'heading'">
      <div class="bg-teal-50 border border-teal-200 rounded p-3 space-y-3">
        <p class="text-xs text-teal-700 font-medium">Heading Settings</p>
        <div>
          <label class="block text-xs text-gray-600 mb-1">Heading Text</label>
          <input v-model="local.name" type="text" class="w-full border rounded px-2 py-1 text-sm" />
        </div>
        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-xs text-gray-600 mb-1">Text Color</label>
            <div class="flex gap-1">
              <input v-model="local.text_color" type="color" class="w-8 h-7 border rounded cursor-pointer" />
              <input v-model="local.text_color" type="text" class="flex-1 border rounded px-1 py-1 text-xs" placeholder="#1f2937" />
            </div>
          </div>
          <div>
            <label class="block text-xs text-gray-600 mb-1">Bg Color</label>
            <div class="flex gap-1">
              <input v-model="local.bg_color" type="color" class="w-8 h-7 border rounded cursor-pointer" />
              <input v-model="local.bg_color" type="text" class="flex-1 border rounded px-1 py-1 text-xs" placeholder="transparent" />
            </div>
          </div>
          <div>
            <label class="block text-xs text-gray-600 mb-1">Font Size</label>
            <input v-model.number="local.font_size" type="number" min="10" max="32" class="w-full border rounded px-2 py-1 text-sm" />
          </div>
        </div>
      </div>
    </template>

    <!-- Regular Item Settings -->
    <template v-else>
      <div>
        <label class="block text-sm text-gray-700 mb-1">Label</label>
        <input v-model="local.name" type="text" class="w-full border rounded px-3 py-2" />
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-sm text-gray-700 mb-1">Class</label>
          <input v-model="local.class" type="text" class="w-full border rounded px-3 py-2" />
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">Target</label>
          <select v-model="local.target" class="w-full border rounded px-3 py-2">
            <option value="_self">Normal</option>
            <option value="_blank">New tab</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-700 mb-1">Icon <a href="https://fontawesome.com/v4/icons/" target="_blank" class="text-blue-600 underline">(FontAwesome Icon Library)</a></label>
        <input v-model="local.icon" type="text" class="w-full border rounded px-3 py-2" placeholder="fa fa-folder-o" />
      </div>
    </template>

    <div class="flex items-center justify-between">
      <button type="button" class="text-red-600" @click="emit('delete')">Delete</button>
    </div>
  </div>
</template>
