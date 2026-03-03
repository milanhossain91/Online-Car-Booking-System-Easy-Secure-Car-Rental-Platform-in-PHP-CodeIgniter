<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  modelValue: {
    name: string
    price: string | number | null
    verifications_included: string | number | null
    description: string | null
  }
  errors?: Record<string, string[]>
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: any): void
}>()

const update = (patch: Partial<typeof props.modelValue>) => {
  emit('update:modelValue', { ...props.modelValue, ...patch })
}

const name = computed({
  get: () => props.modelValue?.name ?? '',
  set: (v: string) => update({ name: v }),
})

const price = computed({
  get: () => props.modelValue?.price ?? '',
  set: (v: string | number) => update({ price: v }),
})

const verificationsIncluded = computed({
  get: () => props.modelValue?.verifications_included ?? '',
  set: (v: string | number) => update({ verifications_included: v }),
})

const description = computed({
  get: () => props.modelValue?.description ?? '',
  set: (v: string) => update({ description: v }),
})
</script>

<template>
  <div class="space-y-4">
    <div>
      <label class="block text-sm font-medium">Plan Name</label>
      <input v-model="name" type="text" class="mt-1 w-full rounded border px-3 py-2" />
      <p v-if="props.errors?.name" class="mt-1 text-sm text-red-600">{{ props.errors.name[0] }}</p>
    </div>
    <div>
      <label class="block text-sm font-medium">Price (USD / month)</label>
      <input v-model="price" type="number" step="0.01" min="0" class="mt-1 w-full rounded border px-3 py-2" />
      <p v-if="props.errors?.price" class="mt-1 text-sm text-red-600">{{ props.errors.price[0] }}</p>
    </div>
    <div>
      <label class="block text-sm font-medium">Verifications Included (monthly)</label>
      <input v-model="verificationsIncluded" type="number" min="0" class="mt-1 w-full rounded border px-3 py-2" />
      <p v-if="props.errors?.verifications_included" class="mt-1 text-sm text-red-600">{{ props.errors.verifications_included[0] }}</p>
    </div>
    <div>
      <label class="block text-sm font-medium">Description</label>
      <textarea v-model="description" rows="4" class="mt-1 w-full rounded border px-3 py-2"></textarea>
      <p v-if="props.errors?.description" class="mt-1 text-sm text-red-600">{{ props.errors.description[0] }}</p>
    </div>
  </div>
</template>
