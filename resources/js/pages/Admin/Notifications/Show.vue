<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  notification: any
}>()

const getTypeColor = (type: string) => {
  const colors: Record<string, string> = {
    announcement: 'bg-blue-100 text-blue-800 border-blue-200',
    info: 'bg-sky-100 text-sky-800 border-sky-200',
    warning: 'bg-orange-100 text-orange-800 border-orange-200',
    success: 'bg-green-100 text-green-800 border-green-200',
    error: 'bg-red-100 text-red-800 border-red-200',
  }
  return colors[type] || 'bg-gray-100 text-gray-800 border-gray-200'
}

const getTypeIcon = (type: string) => {
  const icons: Record<string, string> = {
    announcement: 'fa-bullhorn',
    info: 'fa-circle-info',
    warning: 'fa-triangle-exclamation',
    success: 'fa-circle-check',
    error: 'fa-circle-exclamation',
  }
  return icons[type] || 'fa-bell'
}
</script>

<template>
  <Head title="View Notification" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Notifications', href: route('admin.notifications.index') },
    { title: 'View', href: '#' }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">View Notification</h1>
        <div class="flex items-center gap-2">
          <Link :href="route('admin.notifications.edit', notification.id)" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50">
            <i class="fa-solid fa-edit mr-2"></i>
            Edit
          </Link>
          <Link :href="route('admin.notifications.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50">
            Back to List
          </Link>
        </div>
      </div>

      <div class="bg-white rounded-lg border p-6 space-y-6">
        <!-- Type Badge -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
          <span :class="['inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium border', getTypeColor(notification.type)]">
            <i :class="['fa-solid', getTypeIcon(notification.type)]"></i>
            {{ notification.type.charAt(0).toUpperCase() + notification.type.slice(1) }}
          </span>
        </div>

        <!-- Title -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
          <p class="text-lg font-semibold text-gray-900">{{ notification.title }}</p>
        </div>

        <!-- Message -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
          <div class="rounded-md bg-gray-50 border border-gray-200 p-4">
            <p class="text-gray-900 whitespace-pre-wrap">{{ notification.message }}</p>
          </div>
        </div>

        <!-- Action -->
        <div v-if="notification.action_text || notification.action_url" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-if="notification.action_text">
            <label class="block text-sm font-medium text-gray-700 mb-2">Action Button Text</label>
            <p class="text-gray-900">{{ notification.action_text }}</p>
          </div>
          <div v-if="notification.action_url">
            <label class="block text-sm font-medium text-gray-700 mb-2">Action URL</label>
            <a :href="notification.action_url" class="text-primary hover:underline" target="_blank">{{ notification.action_url }}</a>
          </div>
        </div>

        <!-- Target User -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Target</label>
          <p class="text-gray-900">
            <span v-if="notification.user_id" class="inline-flex items-center gap-2 text-blue-600">
              <i class="fa-solid fa-user"></i>
              User #{{ notification.user_id }}
            </span>
            <span v-else class="inline-flex items-center gap-2 text-gray-600">
              <i class="fa-solid fa-users"></i>
              All Users (System-wide)
            </span>
          </p>
        </div>

        <!-- Status & Expiry -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
            <span v-if="notification.is_published" class="inline-flex items-center gap-2 rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 border border-green-200">
              <i class="fa-solid fa-circle-check"></i> Published
            </span>
            <span v-else class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800 border border-gray-200">
              <i class="fa-solid fa-clock"></i> Draft
            </span>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Expires At</label>
            <p class="text-gray-900">
              {{ notification.expires_at ? new Date(notification.expires_at).toLocaleString() : 'Never' }}
            </p>
          </div>
        </div>

        <!-- Timestamps -->
        <div class="pt-4 border-t grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
          <div>
            <span class="font-medium">Created:</span>
            {{ new Date(notification.created_at).toLocaleString() }}
          </div>
          <div>
            <span class="font-medium">Updated:</span>
            {{ new Date(notification.updated_at).toLocaleString() }}
          </div>
        </div>
      </div>

      <!-- Preview Card -->
      <div class="bg-white rounded-lg border p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Notification Preview</h2>
        <div class="border rounded-lg p-4 bg-gray-50">
          <div class="flex items-start gap-3">
            <div :class="['flex-shrink-0 mt-1', getTypeColor(notification.type).replace('bg-', 'text-').split(' ')[0]]">
              <i :class="['fa-solid text-xl', getTypeIcon(notification.type)]"></i>
            </div>
            <div class="flex-1">
              <h3 class="font-semibold text-gray-900">{{ notification.title }}</h3>
              <p class="text-sm text-gray-600 mt-1">{{ notification.message }}</p>
              <p class="text-xs text-gray-400 mt-2">Just now</p>
            </div>
            <div v-if="!notification.is_published" class="flex-shrink-0">
              <span class="w-2 h-2 bg-blue-600 rounded-full inline-block"></span>
            </div>
          </div>
          <div v-if="notification.action_text && notification.action_url" class="mt-3">
            <a :href="notification.action_url" class="inline-flex items-center text-sm text-primary hover:underline">
              {{ notification.action_text }} <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
