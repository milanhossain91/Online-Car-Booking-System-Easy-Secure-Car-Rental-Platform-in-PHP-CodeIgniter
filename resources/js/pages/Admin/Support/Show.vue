<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  message: any
  replies: any[]
}>()

const updateForm = useForm({
  status: props.message.status,
  priority: props.message.priority,
  assigned_to: props.message.assigned_to,
})

const replyForm = useForm({
  message: '',
})

const updateMessage = () => {
  updateForm.put(route('admin.messages.update', props.message.id), {
    preserveScroll: true,
  })
}

const submitReply = () => {
  replyForm.post(route('admin.messages.reply', props.message.id), {
    preserveScroll: true,
    onSuccess: () => {
      replyForm.reset()
    },
  })
}

const getPriorityColor = (priority: string) => {
  const colors = {
    low: 'bg-blue-100 text-blue-800',
    medium: 'bg-yellow-100 text-yellow-800',
    high: 'bg-orange-100 text-orange-800',
    urgent: 'bg-red-100 text-red-800',
  }
  return colors[priority as keyof typeof colors] || colors.medium
}

const getStatusColor = (status: string) => {
  const colors = {
    open: 'bg-green-100 text-green-800',
    in_progress: 'bg-blue-100 text-blue-800',
    resolved: 'bg-yellow-100 text-yellow-800',
    closed: 'bg-gray-100 text-gray-800',
  }
  return colors[status as keyof typeof colors] || colors.open
}

const markAsRead = () => {
  fetch(route('admin.messages.mark-read', props.message.id), {
    method: 'POST',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
    }
  }).then(() => {
    router.reload({ only: ['message'] })
  })
}
</script>

<template>
  <Head :title="`Message: ${message.subject}`" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' },
    { title: 'Messages', href: route('admin.messages.index') },
    { title: message.subject, href: route('admin.messages.show', message.id) }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Message</h1>
        <Link
          :href="route('admin.messages.index')"
          class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50"
        >
          ← Back to Messages
        </Link>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Message Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Message Details -->
          <div class="bg-white rounded-md border p-6 space-y-4">
            <div class="flex items-start justify-between">
              <div>
                <h2 class="text-lg font-semibold">{{ message.subject }}</h2>
                <div class="mt-1 flex items-center gap-2">
                  <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getStatusColor(message.status)]">
                    {{ message.status.replace('_', ' ') }}
                  </span>
                  <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getPriorityColor(message.priority)]">
                    {{ message.priority }}
                  </span>
                  <span v-if="!message.read_at" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-blue-100 text-blue-800">
                    Unread
                  </span>
                </div>
              </div>
            </div>

            <div class="border-t pt-4">
              <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary font-semibold">
                  {{ message.user?.name?.charAt(0).toUpperCase() }}
                </div>
                <div class="flex-1">
                  <div class="font-medium">{{ message.user?.name }}</div>
                  <div class="text-sm text-gray-500">{{ message.user?.email }}</div>
                  <div class="text-xs text-gray-400 mt-1">
                    Submitted on {{ new Date(message.created_at).toLocaleString() }}
                  </div>
                </div>
              </div>
            </div>

            <div class="border-t pt-4">
              <div class="text-sm font-medium text-gray-700 mb-2">Message:</div>
              <div class="bg-gray-50 rounded p-4 text-sm whitespace-pre-line">{{ message.message }}</div>
            </div>

            <div v-if="message.assigned_to" class="border-t pt-4">
              <div class="text-sm text-gray-500">
                Assigned to: <span class="font-medium text-gray-700">{{ message.assigned_to?.name }}</span>
              </div>
            </div>

            <div class="border-t pt-4 grid grid-cols-2 gap-4 text-sm">
              <div>
                <span class="text-gray-500">Created:</span>
                <span class="ml-2 font-medium">{{ new Date(message.created_at).toLocaleString() }}</span>
              </div>
              <div>
                <span class="text-gray-500">Read:</span>
                <span class="ml-2 font-medium">
                  {{ message.read_at ? new Date(message.read_at).toLocaleString() : 'Not yet' }}
                </span>
              </div>
              <div v-if="message.resolved_at">
                <span class="text-gray-500">Resolved:</span>
                <span class="ml-2 font-medium">{{ new Date(message.resolved_at).toLocaleString() }}</span>
              </div>
            </div>

            <div v-if="!message.read_at" class="border-t pt-4">
              <button
                @click="markAsRead"
                class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700"
              >
                Mark as Read
              </button>
            </div>
          </div>

          <!-- Conversation Timeline -->
          <div v-if="replies && replies.length > 0" class="bg-white rounded-md border p-6">
            <h3 class="font-semibold mb-4 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
              </svg>
              Conversation ({{ replies.length }} {{ replies.length === 1 ? 'reply' : 'replies' }})
            </h3>
            
            <div class="space-y-4">
              <div 
                v-for="reply in replies" 
                :key="reply.id"
                :class="[
                  'p-4 rounded-lg border',
                  reply.is_admin 
                    ? 'bg-green-50 border-green-200 ml-8' 
                    : 'bg-blue-50 border-blue-200 mr-8'
                ]"
              >
                <div class="flex items-start gap-3">
                  <div 
                    :class="[
                      'w-8 h-8 rounded-full flex items-center justify-center text-white text-sm font-semibold flex-shrink-0',
                      reply.is_admin ? 'bg-green-600' : 'bg-blue-600'
                    ]"
                  >
                    {{ reply.user_name.charAt(0).toUpperCase() }}
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-2">
                      <div class="flex items-center gap-2">
                        <span class="font-medium text-sm">{{ reply.user_name }}</span>
                        <span v-if="reply.is_admin" class="text-xs px-2 py-0.5 rounded-full bg-green-600 text-white font-medium">
                          Admin
                        </span>
                      </div>
                      <span class="text-xs text-gray-500">{{ reply.created_at }}</span>
                    </div>
                    <p class="text-sm text-gray-800 whitespace-pre-line">{{ reply.message }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Reply Form -->
          <div class="bg-white rounded-md border p-6">
            <h3 class="font-semibold mb-4 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
              </svg>
              Reply to Ticket
            </h3>

            <div v-if="$page.props.flash?.success" class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-green-900 text-sm">
              {{ $page.props.flash.success }}
            </div>

            <form @submit.prevent="submitReply" class="space-y-4">
              <div>
                <label for="replyMessage" class="block text-sm font-medium text-gray-700 mb-2">Your Reply</label>
                <textarea
                  v-model="replyForm.message"
                  id="replyMessage"
                  rows="6"
                  placeholder="Type your reply to the user..."
                  class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none"
                  :class="{'border-red-500': replyForm.errors.message}"
                  required
                ></textarea>
                <p v-if="replyForm.errors.message" class="text-red-600 text-xs mt-1">
                  {{ replyForm.errors.message }}
                </p>
              </div>

              <div class="flex items-center justify-between">
                <p class="text-xs text-gray-500">
                  User will be notified about your reply via in-app notification
                </p>
                <button
                  type="submit"
                  :disabled="replyForm.processing"
                  class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-6 py-2 text-sm text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <svg v-if="replyForm.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <span v-if="replyForm.processing">Sending...</span>
                  <span v-else>Send Reply</span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Sidebar - Update Form -->
        <div class="lg:col-span-1">
          <div class="bg-white rounded-md border p-6 space-y-4">
            <h3 class="font-semibold">Manage Message</h3>

            <form @submit.prevent="updateMessage" class="space-y-4">
              <!-- Status -->
              <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">
                  Status
                </label>
                <select
                  v-model="updateForm.status"
                  id="status"
                  class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary"
                >
                  <option value="open">Open</option>
                  <option value="in_progress">In Progress</option>
                  <option value="resolved">Resolved</option>
                  <option value="closed">Closed</option>
                </select>
              </div>

              <!-- Priority -->
              <div>
                <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">
                  Priority
                </label>
                <select
                  v-model="updateForm.priority"
                  id="priority"
                  class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary"
                >
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                  <option value="urgent">Urgent</option>
                </select>
              </div>

              <!-- Update Button -->
              <button
                type="submit"
                :disabled="updateForm.processing"
                class="w-full inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90 disabled:opacity-50"
              >
                <span v-if="updateForm.processing">Updating...</span>
                <span v-else>Update Message</span>
              </button>
            </form>

            <!-- User Info Card -->
            <div class="border-t pt-4 mt-4 space-y-2">
              <h4 class="text-sm font-semibold text-gray-700">User Information</h4>
              <div class="text-sm space-y-1">
                <div>
                  <span class="text-gray-500">Name:</span>
                  <span class="ml-2 font-medium">{{ message.user?.name }}</span>
                </div>
                <div>
                  <span class="text-gray-500">Email:</span>
                  <a :href="`mailto:${message.user?.email}`" class="ml-2 text-primary hover:underline">
                    {{ message.user?.email }}
                  </a>
                </div>
                <div>
                  <span class="text-gray-500">User ID:</span>
                  <Link
                    :href="`/admin/subscribers/${message.user?.id}`"
                    class="ml-2 text-primary hover:underline"
                  >
                    #{{ message.user?.id }}
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
