<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  errors?: Record<string, any>
  processing?: boolean
  onSubmit: () => void
  submitLabel?: string
}>()

// Per-field v-models to work seamlessly with Inertia useForm
const name = defineModel<string>('name')
const slug = defineModel<string>('slug')
const description = defineModel<string>('description')
const sort_order = defineModel<number>('sort_order')
const is_active = defineModel<boolean>('is_active')

const submitText = computed(() => props.submitLabel ?? 'Save')

// Slug auto-generation logic
const slugManuallyEdited = ref(false)
const slugify = (val: string) =>
  (val || '')
    .toString()
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .replace(/-{2,}/g, '-')

watch(name, (val) => {
  if (!slugManuallyEdited.value) {
    slug.value = slugify((val as unknown as string) || '')
  }
})
</script>

<template>
  <div class="rounded-lg border bg-white p-6 shadow-sm">
    <form @submit.prevent="props.onSubmit" class="space-y-6">
      <!-- Row: Name & Slug -->
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
          <label class="block text-sm font-medium">Name</label>
          <input v-model="name" type="text" class="mt-1 w-full rounded border px-3 py-2" />
          <div v-if="props.errors?.name" class="text-sm text-red-600">{{ props.errors.name }}</div>
        </div>
        <div>
          <label class="block text-sm font-medium">Slug</label>
          <input v-model="slug" readonly @input="slugManuallyEdited = true" type="text" class="mt-1 w-full rounded border px-3 py-2" />
          <div v-if="props.errors?.slug" class="text-sm text-red-600">{{ props.errors.slug }}</div>
        </div>
      </div>

      <!-- Full width: Description -->
      <div>
        <label class="block text-sm font-medium">Description</label>
        <textarea v-model="description" rows="3" class="mt-1 w-full rounded border px-3 py-2"></textarea>
        <div v-if="props.errors?.description" class="text-sm text-red-600">{{ props.errors.description }}</div>
      </div>

      <!-- Row: Sort Order & Active -->
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
          <label class="block text-sm font-medium">Sort Order</label>
          <input v-model.number="sort_order" type="number" class="mt-1 w-full rounded border px-3 py-2" />
          <div v-if="props.errors?.sort_order" class="text-sm text-red-600">{{ props.errors.sort_order }}</div>
        </div>
        <div class="flex items-center gap-2 md:mt-6">
          <input id="is_active" v-model="is_active" type="checkbox" class="h-4 w-4" />
          <label for="is_active" class="text-sm">Active</label>
        </div>
      </div>

      <div>
        <button :disabled="props.processing" type="submit" class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-white cursor-pointer">{{ submitText }}</button>
      </div>
    </form>
  </div>
</template>
