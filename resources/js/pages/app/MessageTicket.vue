<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Reply {
  id: number;
  message: string;
  is_admin: boolean;
  user_name: string;
  created_at: string;
}

interface Ticket {
  id: number;
  ticket_number: string;
  subject: string;
  message: string;
  status: string;
  priority: string;
  created_at: string;
  can_reply: boolean;
  assigned_to: string | null;
}

const props = defineProps<{
  ticket: Ticket;
  replies: Reply[];
}>();

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [
  { title: 'Messages', href: '/application/messages' },
  { title: props.ticket.ticket_number, href: '#' }
];

const replyForm = useForm({
  message: '',
});

const submitReply = () => {
  replyForm.post(route('app.messages.reply', props.ticket.id), {
    preserveScroll: true,
    onSuccess: () => {
      replyForm.reset();
    },
  });
};

const getStatusColor = (status: string) => {
  const colors = {
    open: 'bg-green-100 text-green-800 border-green-200',
    in_progress: 'bg-blue-100 text-blue-800 border-blue-200',
    resolved: 'bg-yellow-100 text-yellow-800 border-yellow-200',
    closed: 'bg-gray-100 text-gray-800 border-gray-200',
  };
  return colors[status as keyof typeof colors] || colors.open;
};

const getPriorityColor = (priority: string) => {
  const colors = {
    low: 'bg-blue-100 text-blue-700',
    medium: 'bg-yellow-100 text-yellow-700',
    high: 'bg-orange-100 text-orange-700',
    urgent: 'bg-red-100 text-red-700',
  };
  return colors[priority as keyof typeof colors] || colors.medium;
};
</script>

<template>
  <Head :title="`Message: ${ticket.ticket_number}`" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6 max-w-5xl mx-auto space-y-6">
        <!-- Back Button -->
        <Link
          :href="route('app.messages')"
          class="inline-flex items-center gap-2 text-sm text-gray-600 hover:text-gray-900 transition"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
          Back to Messages
        </Link>

        <!-- Ticket Header -->
        <div class="bg-white rounded-lg border shadow-sm p-6">
          <div class="flex items-start justify-between gap-4 mb-4">
            <div class="flex-1">
              <div class="flex items-center gap-3 mb-2">
                <span class="text-sm font-mono text-gray-500 bg-gray-100 px-3 py-1 rounded">
                  {{ ticket.ticket_number }}
                </span>
                <span :class="['text-xs font-medium px-3 py-1 rounded-full border', getStatusColor(ticket.status)]">
                  {{ ticket.status.replace('_', ' ').toUpperCase() }}
                </span>
                <span :class="['text-xs font-medium px-3 py-1 rounded-full', getPriorityColor(ticket.priority)]">
                  {{ ticket.priority.toUpperCase() }}
                </span>
              </div>
              <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ ticket.subject }}</h1>
              <div class="flex items-center gap-4 text-sm text-gray-600">
                <span class="flex items-center gap-1">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  Created {{ ticket.created_at }}
                </span>
                <span v-if="ticket.assigned_to" class="flex items-center gap-1">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  Assigned to {{ ticket.assigned_to }}
                </span>
              </div>
            </div>
          </div>

          <!-- Closed Ticket Warning -->
          <div v-if="!ticket.can_reply" class="mt-4 p-4 bg-gray-50 border border-gray-200 rounded-lg flex items-start gap-3">
            <svg class="w-5 h-5 text-gray-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
            </svg>
            <div>
              <p class="font-medium text-gray-900 text-sm">This message is closed</p>
              <p class="text-sm text-gray-600 mt-1">You cannot add more replies to a closed message. If you need further assistance, please send a new message.</p>
            </div>
          </div>
        </div>

        <!-- Conversation Timeline -->
        <div class="bg-white rounded-lg border shadow-sm">
          <div class="p-6 border-b bg-gray-50">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
              </svg>
              Conversation
            </h2>
          </div>

          <div class="p-6 space-y-6">
            <!-- Initial Message -->
            <div class="flex gap-4">
              <div class="flex-shrink-0">
                <div class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white font-semibold">
                  {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
                </div>
              </div>
              <div class="flex-1">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                  <div class="flex items-center justify-between mb-2">
                    <span class="font-semibold text-gray-900">{{ $page.props.auth.user.name }}</span>
                    <span class="text-xs text-gray-500">{{ ticket.created_at }}</span>
                  </div>
                  <p class="text-gray-800 whitespace-pre-line">{{ ticket.message }}</p>
                </div>
              </div>
            </div>

            <!-- Replies -->
            <div v-for="reply in replies" :key="reply.id" class="flex gap-4" :class="{ 'flex-row-reverse': reply.is_admin }">
              <div class="flex-shrink-0">
                <div 
                  :class="[
                    'w-10 h-10 rounded-full flex items-center justify-center text-white font-semibold',
                    reply.is_admin ? 'bg-green-600' : 'bg-blue-600'
                  ]"
                >
                  {{ reply.user_name.charAt(0).toUpperCase() }}
                </div>
              </div>
              <div class="flex-1 max-w-[80%]">
                <div 
                  :class="[
                    'rounded-lg p-4 border',
                    reply.is_admin 
                      ? 'bg-green-50 border-green-200' 
                      : 'bg-gray-50 border-gray-200'
                  ]"
                >
                  <div class="flex items-center justify-between mb-2" :class="{ 'flex-row-reverse': reply.is_admin }">
                    <div class="flex items-center gap-2">
                      <span class="font-semibold text-gray-900">{{ reply.user_name }}</span>
                      <span v-if="reply.is_admin" class="text-xs font-medium px-2 py-0.5 rounded-full bg-green-600 text-white">
                        Support Team
                      </span>
                    </div>
                    <span class="text-xs text-gray-500">{{ reply.created_at }}</span>
                  </div>
                  <p class="text-gray-800 whitespace-pre-line" :class="{ 'text-right': reply.is_admin }">{{ reply.message }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Reply Form -->
        <div v-if="ticket.can_reply" class="bg-white rounded-lg border shadow-sm p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
            </svg>
            Add Reply
          </h3>

          <!-- Success Message -->
          <div v-if="$page.props.flash?.success" class="mb-4 rounded-lg border border-green-300 bg-green-50 p-4 text-green-900 flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span>{{ $page.props.flash.success }}</span>
          </div>

          <form @submit.prevent="submitReply" class="space-y-4">
            <div>
              <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Your Message *</label>
              <textarea
                v-model="replyForm.message"
                id="message"
                placeholder="Type your reply here..."
                rows="6"
                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition resize-none"
                :class="{'border-red-500 focus:ring-red-500': replyForm.errors.message}"
                required
              ></textarea>
              <p v-if="replyForm.errors.message" class="text-red-600 text-xs mt-1.5 flex items-center gap-1">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                {{ replyForm.errors.message }}
              </p>
            </div>

            <div class="flex items-center justify-between">
              <p class="text-xs text-gray-500">
                Replies are typically answered within 24 hours
              </p>
              <button
                type="submit"
                :disabled="replyForm.processing"
                class="inline-flex items-center gap-2 px-6 py-2.5 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 transition disabled:opacity-50 disabled:cursor-not-allowed"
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
    </CustomerLayout>
  </component>
</template>
