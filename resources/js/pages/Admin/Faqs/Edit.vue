<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  faq: any
}>()

const form = useForm({
  question: props.faq.question,
  answer: props.faq.answer,
  sort_order: props.faq.sort_order,
  is_published: props.faq.is_published,
})

const submit = () => {
  form.put(route('admin.faqs.update', props.faq.id))
}
</script>

<template>
  <Head title="Edit FAQ" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'FAQs', href: route('admin.faqs.index') },
    { title: 'Edit', href: route('admin.faqs.edit', faq.id) }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Edit FAQ</h1>
        <Link :href="route('admin.faqs.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50">
          ← Back to FAQs
        </Link>
      </div>

      <form @submit.prevent="submit" class="bg-white rounded-md border p-6 space-y-6">
        <!-- Question -->
        <div>
          <label for="question" class="block text-sm font-medium text-gray-700 mb-1">
            Question <span class="text-red-500">*</span>
          </label>
          <input
            v-model="form.question"
            type="text"
            id="question"
            placeholder="e.g., How do I get started?"
            class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
            :class="{'border-red-500': form.errors.question}"
            required
          />
          <p v-if="form.errors.question" class="text-red-500 text-xs mt-1">{{ form.errors.question }}</p>
        </div>

        <!-- Answer -->
        <div>
          <label for="answer" class="block text-sm font-medium text-gray-700 mb-1">
            Answer <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="form.answer"
            id="answer"
            rows="6"
            placeholder="Provide a detailed answer..."
            class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
            :class="{'border-red-500': form.errors.answer}"
            required
          ></textarea>
          <p v-if="form.errors.answer" class="text-red-500 text-xs mt-1">{{ form.errors.answer }}</p>
          <p class="text-xs text-gray-500 mt-1">Line breaks will be preserved when displayed.</p>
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

        <!-- Published Status -->
        <div class="flex items-center gap-2">
          <input
            v-model="form.is_published"
            type="checkbox"
            id="is_published"
            class="rounded border-gray-300 text-primary focus:ring-primary"
          />
          <label for="is_published" class="text-sm font-medium text-gray-700 cursor-pointer">
            Publish this FAQ (visible to users)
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
            <span v-else">Update FAQ</span>
          </button>
          <Link 
            :href="route('admin.faqs.index')" 
            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-6 py-2 text-sm hover:bg-gray-50"
          >
            Cancel
          </Link>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
