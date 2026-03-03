<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  notification: any
}>()

const form = useForm({
  type: props.notification.type,
  title: props.notification.title,
  message: props.notification.message,
  action_text: props.notification.action_text || '',
  action_url: props.notification.action_url || '',
  user_id: props.notification.user_id || null,
  expires_at: props.notification.expires_at ? new Date(props.notification.expires_at).toISOString().slice(0, 16) : '',
  is_published: props.notification.is_published,
})

const submit = () => {
  form.put(route('admin.notifications.update', props.notification.id), {
    preserveScroll: true,
    onSuccess: () => {
      // Redirect handled by controller
    }
  })
}
</script>

<template>
  <Head title="Edit Notification" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Notifications', href: route('admin.notifications.index') },
    { title: 'Edit', href: '#' }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Edit Notification</h1>
      </div>

      <form @submit.prevent="submit" class="bg-white rounded-lg border p-6 space-y-6">
        <!-- Type -->
        <div>
          <label for="type" class="block text-sm font-medium text-gray-700 mb-1">
            Type <span class="text-red-600">*</span>
          </label>
          <select 
            id="type"
            v-model="form.type" 
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.type }"
          >
            <option value="announcement">📢 Announcement</option>
            <option value="info">ℹ️ Info</option>
            <option value="warning">⚠️ Warning</option>
            <option value="success">✓ Success</option>
            <option value="error">✗ Error</option>
          </select>
          <p v-if="form.errors.type" class="mt-1 text-sm text-red-600">{{ form.errors.type }}</p>
        </div>

        <!-- Title -->
        <div>
          <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
            Title <span class="text-red-600">*</span>
          </label>
          <input 
            id="title"
            v-model="form.title" 
            type="text" 
            placeholder="Enter notification title"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.title }"
          />
          <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title }}</p>
        </div>

        <!-- Message -->
        <div>
          <label for="message" class="block text-sm font-medium text-gray-700 mb-1">
            Message <span class="text-red-600">*</span>
          </label>
          <textarea 
            id="message"
            v-model="form.message" 
            rows="4" 
            placeholder="Enter notification message"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.message }"
          ></textarea>
          <p v-if="form.errors.message" class="mt-1 text-sm text-red-600">{{ form.errors.message }}</p>
        </div>

        <!-- Action Text -->
        <div>
          <label for="action_text" class="block text-sm font-medium text-gray-700 mb-1">
            Action Button Text <span class="text-gray-500">(Optional)</span>
          </label>
          <input 
            id="action_text"
            v-model="form.action_text" 
            type="text" 
            placeholder="e.g., View Details, Learn More"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.action_text }"
          />
          <p v-if="form.errors.action_text" class="mt-1 text-sm text-red-600">{{ form.errors.action_text }}</p>
        </div>

        <!-- Action URL -->
        <div>
          <label for="action_url" class="block text-sm font-medium text-gray-700 mb-1">
            Action URL <span class="text-gray-500">(Optional)</span>
          </label>
          <input 
            id="action_url"
            v-model="form.action_url" 
            type="text" 
            placeholder="/application/dashboard"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.action_url }"
          />
          <p v-if="form.errors.action_url" class="mt-1 text-sm text-red-600">{{ form.errors.action_url }}</p>
          <p class="mt-1 text-xs text-gray-500">Leave empty for no action button</p>
        </div>

        <!-- User ID -->
        <div>
          <label for="user_id" class="block text-sm font-medium text-gray-700 mb-1">
            Target User ID <span class="text-gray-500">(Optional)</span>
          </label>
          <input 
            id="user_id"
            v-model="form.user_id" 
            type="number" 
            placeholder="Leave empty for all users"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.user_id }"
          />
          <p v-if="form.errors.user_id" class="mt-1 text-sm text-red-600">{{ form.errors.user_id }}</p>
          <p class="mt-1 text-xs text-gray-500">Leave empty to show this notification to all users (system-wide)</p>
        </div>

        <!-- Expires At -->
        <div>
          <label for="expires_at" class="block text-sm font-medium text-gray-700 mb-1">
            Expires At <span class="text-gray-500">(Optional)</span>
          </label>
          <input 
            id="expires_at"
            v-model="form.expires_at" 
            type="datetime-local" 
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50"
            :class="{ 'border-red-500': form.errors.expires_at }"
          />
          <p v-if="form.errors.expires_at" class="mt-1 text-sm text-red-600">{{ form.errors.expires_at }}</p>
          <p class="mt-1 text-xs text-gray-500">Leave empty for no expiration</p>
        </div>

        <!-- Published -->
        <div class="flex items-center gap-2">
          <input 
            id="is_published"
            v-model="form.is_published" 
            type="checkbox" 
            class="rounded border-gray-300 text-primary focus:ring-primary"
          />
          <label for="is_published" class="text-sm font-medium text-gray-700">
            Published
          </label>
        </div>
        <p class="text-xs text-gray-500 -mt-4 ml-6">If unchecked, the notification will be saved as draft</p>

        <!-- Submit Button -->
        <div class="flex items-center gap-3 pt-4 border-t">
          <button 
            type="submit" 
            :disabled="form.processing"
            class="inline-flex items-center rounded-md bg-primary px-6 py-2 text-white hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <span v-if="form.processing">Updating...</span>
            <span v-else>Update Notification</span>
          </button>
          <a :href="route('admin.notifications.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-6 py-2 text-gray-700 hover:bg-gray-50">
            Cancel
          </a>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
