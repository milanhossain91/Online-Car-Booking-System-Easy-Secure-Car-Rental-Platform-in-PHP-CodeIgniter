<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  package: any
}>()

const form = useForm({
  title: props.package.title,
  details: props.package.details || '',
  price: props.package.price,
  discount_price: props.package.discount_price,
  sort_order: props.package.sort_order,
  status: props.package.status,
})

const submit = () => {
  form.put(route('admin.background-checking-packages.update', props.package.id))
}
</script>

<template>
  <Head title="Edit Background Checking Package" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Background Checking Packages', href: route('admin.background-checking-packages.index') },
    { title: 'Edit', href: route('admin.background-checking-packages.edit', package.id) }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Edit Package</h1>
        <Link :href="route('admin.background-checking-packages.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50">
          ← Back to Packages
        </Link>
      </div>

      <form @submit.prevent="submit" class="bg-white rounded-md border p-6 space-y-6 max-w-2xl">
        <!-- Title -->
        <div>
          <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
            Package Title <span class="text-red-500">*</span>
          </label>
          <input
            v-model="form.title"
            type="text"
            id="title"
            placeholder="e.g., Basic Background Check"
            class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
            :class="{'border-red-500': form.errors.title}"
            required
          />
          <p v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</p>
        </div>

        <!-- Details -->
        <div>
          <label for="details" class="block text-sm font-medium text-gray-700 mb-1">
            Details / Description
          </label>
          <textarea
            v-model="form.details"
            id="details"
            rows="4"
            placeholder="Describe what this package includes..."
            class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
            :class="{'border-red-500': form.errors.details}"
          ></textarea>
          <p v-if="form.errors.details" class="text-red-500 text-xs mt-1">{{ form.errors.details }}</p>
        </div>

        <!-- Price and Discount -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="price" class="block text-sm font-medium text-gray-700 mb-1">
              Price ($) <span class="text-red-500">*</span>
            </label>
            <input
              v-model.number="form.price"
              type="number"
              id="price"
              step="0.01"
              min="0"
              placeholder="99.00"
              class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
              :class="{'border-red-500': form.errors.price}"
              required
            />
            <p v-if="form.errors.price" class="text-red-500 text-xs mt-1">{{ form.errors.price }}</p>
          </div>
          <div>
            <label for="discount_price" class="block text-sm font-medium text-gray-700 mb-1">
              Discount Price ($)
            </label>
            <input
              v-model.number="form.discount_price"
              type="number"
              id="discount_price"
              step="0.01"
              min="0"
              placeholder="Optional"
              class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
              :class="{'border-red-500': form.errors.discount_price}"
            />
            <p v-if="form.errors.discount_price" class="text-red-500 text-xs mt-1">{{ form.errors.discount_price }}</p>
            <p class="text-xs text-gray-500 mt-1">Leave empty for no discount</p>
          </div>
        </div>

        <!-- Sort Order -->
        <div>
          <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-1">
            Sort Order
          </label>
          <input
            v-model.number="form.sort_order"
            type="number"
            id="sort_order"
            min="0"
            placeholder="0"
            class="w-full max-w-xs rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
            :class="{'border-red-500': form.errors.sort_order}"
          />
          <p v-if="form.errors.sort_order" class="text-red-500 text-xs mt-1">{{ form.errors.sort_order }}</p>
          <p class="text-xs text-gray-500 mt-1">Lower numbers appear first. You can also drag & drop to reorder.</p>
        </div>

        <!-- Status -->
        <div class="flex items-center gap-2">
          <input
            v-model="form.status"
            type="checkbox"
            id="status"
            class="rounded border-gray-300 text-primary focus:ring-primary"
          />
          <label for="status" class="text-sm font-medium text-gray-700 cursor-pointer">
            Active (visible to users)
          </label>
        </div>

        <!-- Actions -->
        <div class="flex items-center gap-3 pt-4 border-t">
          <button
            type="submit"
            :disabled="form.processing"
            class="inline-flex items-center rounded-md bg-primary px-6 py-2 text-white hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <span v-if="form.processing">Updating...</span>
            <span v-else>Update Package</span>
          </button>
          <Link 
            :href="route('admin.background-checking-packages.index')" 
            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-6 py-2 text-sm hover:bg-gray-50"
          >
            Cancel
          </Link>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
