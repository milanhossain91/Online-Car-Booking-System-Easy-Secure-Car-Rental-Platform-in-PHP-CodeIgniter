<script setup lang="ts">
import { ref, watch, toRefs, nextTick } from 'vue'
import RichTextEditor from '@/components/RichTextEditor.vue'
import ImagePicker from '@/components/filemanager/ImagePicker.vue'

const props = defineProps<{ node: any; block: any; thumbEndpoint?: string }>()
const { node, block } = toRefs(props)

const emit = defineEmits<{ (e: 'update:node', payload: any): void }>()

const model = ref<any>({ ...(node.value?.model || {}) })
// Prevent feedback loop when parent replaces node and we mirror it into local model
let syncingFromParent = false
watch(model, (v) => {
  if (syncingFromParent) return
  if (node.value) emit('update:node', { ...node.value, model: { ...v } })
}, { deep: true })

watch(node, (n) => {
  syncingFromParent = true
  model.value = { ...(n?.model || {}) }
  nextTick(() => { syncingFromParent = false })
})

function initField(s: any) {
  const id = s.id
  if (model.value[id] === undefined) {
    model.value[id] = s.std ?? (s.type === 'listItem' ? [] : '')
  }
}

// Initialize fields whenever block.settings changes (and on mount)
watch(block, (b) => {
  ; (b?.settings || []).forEach((s: any) => initField(s))
}, { immediate: true, deep: true })

// Auto-generate field_key from field_label (convert to snake_case)
function autoGenerateFieldKey(item: any, event: Event) {
  const label = (event.target as HTMLInputElement).value
  // Only auto-generate if field_key is empty or was auto-generated before
  if (!item.field_key || item._autoKey) {
    item.field_key = label
      .toLowerCase()
      .replace(/[^a-z0-9\s]/g, '')
      .replace(/\s+/g, '_')
      .replace(/_+/g, '_')
      .replace(/^_|_$/g, '')
    item._autoKey = true
  }
}

// Add new list item with proper defaults and field_order at the end
function addListItem(setting: any) {
  const arr = (model.value[setting.id] = (model.value[setting.id] || []))
  const defaults: any = {}

    // Set defaults from setting config
    ; (setting.settings || []).forEach((cs: any) => {
      defaults[cs.id] = cs.std ?? ''
    })

  // Calculate next field_order (max existing + 1)
  if (setting.id === 'form_fields') {
    const maxOrder = arr.reduce((max: number, item: any) => {
      const order = parseInt(item.field_order) || 0
      return Math.max(max, order)
    }, 0)
    defaults.field_order = String(maxOrder + 1)
  }

  arr.push(defaults)
}




</script>

<template>
  <div class="space-y-3" v-if="block">

    <template v-for="s in (block.settings || [])" :key="s.id">
      <div>
        <label class="block text-sm">{{ s.label || s.id }} {{ s.type }}</label>

        <template v-if="s.type === 'input'">
          <input v-model="model[s.id]" :type="s.inputType || 'text'" class="mt-1 w-full rounded border px-3 py-2" />
        </template>

        <template v-else-if="s.type === 'select'">
          <select v-model="model[s.id]" class="mt-1 w-full rounded border px-3 py-2 bg-white">
            <option value="" disabled>Select {{ s.label || s.id }}</option>
            <template v-if="Array.isArray(s.values)">
              <option v-for="v in s.values" :key="v" :value="v">{{ v }}</option>
            </template>
            <template v-else>
              <option v-for="(label, key) in s.values" :key="key" :value="key">{{ label }}</option>
            </template>
          </select>
        </template>

        <template v-else-if="s.type === 'editor'">
          <RichTextEditor v-model="model[s.id]" />
        </template>

        <template v-else-if="s.type === 'uploader'">
          <ImagePicker v-model="model[s.id]"
            :placeholder="model['placeholder'] || s.placeholder || '/storage/placeholder.png'" />
        </template>


        <template v-else-if="s.type === 'radios'">
          <div class="mt-1 flex flex-wrap gap-2">
            <label v-for="v in (s.values || [])" :key="v" class="inline-flex items-center gap-1 text-sm">
              <input type="radio" :name="`r_${s.id}`" :value="v" v-model="model[s.id]" /> {{ v }}
            </label>
          </div>
        </template>

        <template v-else-if="s.type === 'switch'">
          <div class="mt-1 flex items-center space-x-3">
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" :checked="model[s.id] === true || model[s.id] === 1 || model[s.id] === '1'"
                @change="model[s.id] = ($event.target as HTMLInputElement).checked" class="sr-only peer">
              <div
                class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600">
              </div>
            </label>
            <span class="text-sm text-gray-600">{{ model[s.id] ? 'Enabled' : 'Disabled' }}</span>
          </div>
        </template>

        <template v-else-if="s.type === 'listItem'">
          <div class="mt-2 space-y-3">
            <div v-for="(it, idx) in (model[s.id] || [])" :key="idx" class="rounded border p-3 space-y-2">
              <div class="flex items-center justify-between">
                <div class="text-sm text-gray-600">Item {{ idx + 1 }}</div>
                <button type="button" class="text-red-600 text-xs"
                  @click="(model[s.id] = (model[s.id] || []).filter((_: any, i: number) => i !== idx))">Remove</button>
              </div>

              <template v-for="cs in (s.settings || [])" :key="cs.id">
                <div>
                  <label class="block text-xs">{{ cs.label || cs.id }}</label>
                  <template v-if="cs.type === 'input'">
                    <input v-model="it[cs.id]" :type="cs.inputType || 'text'"
                      class="mt-1 w-full rounded border px-3 py-2"
                      @input="cs.id === 'field_label' && autoGenerateFieldKey(it, $event)" />
                  </template>
                  <template v-else-if="cs.type === 'select'">
                    <select v-model="it[cs.id]" class="mt-1 w-full rounded border px-3 py-2 bg-white">
                      <option value="" disabled>Select {{ cs.label || cs.id }}</option>
                      <template v-if="Array.isArray(cs.values)">
                        <option v-for="v in cs.values" :key="v" :value="v">{{ v }}</option>
                      </template>
                      <template v-else>
                        <option v-for="(label, key) in cs.values" :key="key" :value="key">{{ label }}</option>
                      </template>
                    </select>
                  </template>
                  <template v-else-if="cs.type === 'editor'">
                    <RichTextEditor v-model="it[cs.id]" />
                  </template>
                  <template v-else-if="cs.type === 'uploader'">
                    <ImagePicker v-model="it[cs.id]"
                      :placeholder="it[cs.id + '_path'] || cs.placeholder || '/storage/placeholder.png'" />
                  </template>
                  <template v-else-if="cs.type === 'radios'">
                    <div class="mt-1 flex flex-wrap gap-2">
                      <label v-for="v in (cs.values || [])" :key="v" class="inline-flex items-center gap-1 text-sm">
                        <input type="radio" :name="`r_${s.id}_${idx}_${cs.id}`" :value="v" v-model="it[cs.id]" /> {{ v
                        }}
                      </label>
                    </div>
                  </template>
                  <template v-else>
                    <input v-model="it[cs.id]" type="text" class="mt-1 w-full rounded border px-3 py-2" />
                  </template>
                </div>
              </template>
            </div>

            <div>
              <button type="button" class="rounded border px-3 py-1 text-sm" @click="addListItem(s)">
                + Add Item
              </button>
            </div>
          </div>
        </template>

        <template v-else>
          <input v-model="model[s.id]" type="text" class="mt-1 w-full rounded border px-3 py-2" />
        </template>
      </div>
    </template>
  </div>
</template>