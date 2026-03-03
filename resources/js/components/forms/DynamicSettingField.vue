<script setup lang="ts">
import { ref, watch } from 'vue'
import RichTextEditor from '@/components/RichTextEditor.vue'
import ImagePicker from '@/components/filemanager/ImagePicker.vue'

interface Props {
  modelValue: any
  field: {
    id: number
    label: string
    key: string
    type: 'input' | 'textarea' | 'file' | 'ck_editor' | 'toggle' | 'checkbox' | 'select'
    meta?: Record<string, any> | null
  }
}

const props = defineProps<Props>()
const emit = defineEmits(['update:modelValue'])
const local = ref<any>(props.modelValue)

watch(() => props.modelValue, (v) => (local.value = v))
watch(local, (v) => emit('update:modelValue', v))
</script>

<template>
  <div class="space-y-1">
    <label class="block text-sm font-medium text-gray-700">{{ field.label }}</label>

    <input v-if="field.type === 'input'" v-model="local" type="text" :placeholder="field.meta?.placeholder || ''"
      class="w-full rounded border px-3 py-2" />

    <textarea v-else-if="field.type === 'textarea'" v-model="local" rows="4"
      :placeholder="field.meta?.placeholder || ''" class="w-full rounded border px-3 py-2"></textarea>

    <div v-else-if="field.type === 'file'" class="max-w-xs">
      <ImagePicker v-model="local" :name="field.key" :placeholder="field.meta?.placeholder || '/storage/placeholder.png'" />
    </div>

    <div v-else-if="field.type === 'toggle'" class="flex items-center space-x-3">
      <label class="relative inline-flex items-center cursor-pointer">
        <input type="checkbox" :checked="local === '1' || local === 1 || local === true" @change="local = ($event.target as HTMLInputElement).checked ? '1' : '0'" class="sr-only peer">
        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
      </label>
      <span class="text-sm text-gray-600">{{ local === '1' || local === 1 || local === true ? 'Enabled' : 'Disabled' }}</span>
    </div>
    <p v-if="field.type === 'toggle' && field.meta?.help" class="text-xs text-gray-500 mt-1">{{ field.meta.help }}</p>

    <div v-else-if="field.type === 'checkbox'" class="space-y-2">
      <label class="flex items-center space-x-2">
        <input 
          type="checkbox" 
          :checked="local === '1' || local === 1 || local === true || local === 'true'"
          @change="local = ($event.target as HTMLInputElement).checked ? '1' : '0'"
          class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
        >
        <span class="text-sm text-gray-700">{{ field.meta?.checkboxLabel || 'Enable this option' }}</span>
      </label>
      <p v-if="field.meta?.help" class="text-xs text-gray-500">{{ field.meta.help }}</p>
    </div>

    <div v-else-if="field.type === 'select'">
      <select 
        v-model="local"
        class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
      >
        <option value="" disabled>{{ field.meta?.placeholder || 'Select an option' }}</option>
        <option 
          v-for="option in field.meta?.options || []" 
          :key="option.value" 
          :value="option.value"
        >
          {{ option.label }}
        </option>
      </select>
      <p v-if="field.meta?.help" class="text-xs text-gray-500 mt-1">{{ field.meta.help }}</p>
    </div>

    <RichTextEditor v-else-if="field.type === 'ck_editor'" v-model="local" />
  </div>
</template>
