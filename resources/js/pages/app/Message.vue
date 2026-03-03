<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Ticket {
  id: number;
  ticket_number: string;
  subject: string;
  status: string;
  priority: string;
  replies_count: number;
  created_at: string;
  last_reply_at: string | null;
  can_reply: boolean;
}

const props = defineProps<{
  tickets: Ticket[];
  contact: { email: string };
}>();

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [{ title: 'Messages', href: '/application/messages' }];

const activeTab = ref<'submit' | 'tickets'>('tickets');

const form = useForm({
  subject: '',
  message: '',
});

const submit = () => {
  form.post(route('app.messages.store'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      activeTab.value = 'tickets';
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
    low: 'text-blue-600',
    medium: 'text-yellow-600',
    high: 'text-orange-600',
    urgent: 'text-red-600',
  };
  return colors[priority as keyof typeof colors] || colors.medium;
};
</script>

<template>
  <Head title="Messages" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6 space-y-6 max-w-6xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">Messages</h1>
            <p class="text-gray-600 mt-1">View and manage your support messages</p>
          </div>
        </div>

        <!-- Success/Error Messages -->
        <div v-if="$page.props.flash?.success" class="rounded-lg border border-green-300 bg-green-50 p-4 text-green-900 flex items-center gap-3">
          <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
          </svg>
          <span>{{ $page.props.flash.success }}</span>
        </div>

        <div v-if="$page.props.errors?.message" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900 flex items-center gap-3">
          <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
          <span>{{ $page.props.errors.message }}</span>
        </div>

        <!-- Message Tickets -->
          <div class="bg-white rounded-lg border shadow-sm">
            <!-- Tabs -->
            <div class="border-b">
              <nav class="flex -mb-px">
                <button
                  @click="activeTab = 'tickets'"
                  :class="[
                    'flex-1 py-4 px-6 text-center font-medium text-sm transition-all relative',
                    activeTab === 'tickets'
                      ? 'border-b-2 border-blue-600 text-blue-600 bg-blue-50'
                      : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
                  ]"
                >
                  <div class="flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span>My Messages</span>
                    <span v-if="tickets && tickets.length > 0" class="ml-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-600 text-white">
                      {{ tickets.length }}
                    </span>
                  </div>
                </button>
                <button
                  @click="activeTab = 'submit'"
                  :class="[
                    'flex-1 py-4 px-6 text-center font-medium text-sm transition-all',
                    activeTab === 'submit'
                      ? 'border-b-2 border-blue-600 text-blue-600 bg-blue-50'
                      : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
                  ]"
                >
                  <div class="flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>New Message</span>
                  </div>
                </button>
              </nav>
            </div>

            <!-- Tab Content -->
            <div class="p-6">
              <!-- Submit Ticket Tab -->
              <div v-show="activeTab === 'submit'" class="space-y-4">
                <div class="mb-4">
                  <h3 class="text-lg font-semibold text-gray-900">Send New Message</h3>
                  <p class="text-sm text-gray-600 mt-1">Describe your issue and we'll get back to you soon</p>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                  <div>
                    <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                    <input
                      v-model="form.subject"
                      type="text"
                      id="subject"
                      placeholder="Brief description of your issue"
                      class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                      :class="{'border-red-500 focus:ring-red-500': form.errors.subject}"
                      required
                    />
                    <p v-if="form.errors.subject" class="text-red-600 text-xs mt-1.5 flex items-center gap-1">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                      </svg>
                      {{ form.errors.subject }}
                    </p>
                  </div>

                  <div>
                    <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                    <textarea
                      v-model="form.message"
                      id="message"
                      placeholder="Describe your issue in detail..."
                      rows="8"
                      class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition resize-none"
                      :class="{'border-red-500 focus:ring-red-500': form.errors.message}"
                      required
                    ></textarea>
                    <p v-if="form.errors.message" class="text-red-600 text-xs mt-1.5 flex items-center gap-1">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                      </svg>
                      {{ form.errors.message }}
                    </p>
                  </div>

                  <div class="flex items-center justify-between pt-2">
                    <p class="text-xs text-gray-500">
                      Need immediate help? Email us at 
                      <a :href="`mailto:${contact.email}`" class="text-blue-600 hover:text-blue-700 font-medium">{{ contact.email }}</a>
                    </p>
                    <button
                      type="submit"
                      :disabled="form.processing"
                      class="inline-flex items-center gap-2 px-6 py-2.5 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                      <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                      </svg>
                      <span v-if="form.processing">Sending...</span>
                      <span v-else>Send Message</span>
                    </button>
                  </div>
                </form>
              </div>

              <!-- My Tickets Tab -->
              <div v-show="activeTab === 'tickets'">
                <div class="mb-4">
                  <h3 class="text-lg font-semibold text-gray-900">Your Messages</h3>
                  <p class="text-sm text-gray-600 mt-1">View and manage your messages</p>
                </div>

                <div v-if="tickets && tickets.length > 0" class="space-y-3 max-h-[600px] overflow-y-auto">
                  <Link
                    v-for="ticket in tickets"
                    :key="ticket.id"
                    :href="route('app.messages.show', ticket.id)"
                    class="block p-4 border rounded-lg hover:border-blue-300 hover:shadow-md transition-all duration-200 group"
                  >
                    <div class="flex items-start justify-between gap-4">
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                          <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-1 rounded">
                            {{ ticket.ticket_number }}
                          </span>
                          <span :class="['text-xs font-medium px-2 py-1 rounded-full border', getStatusColor(ticket.status)]">
                            {{ ticket.status.replace('_', ' ').toUpperCase() }}
                          </span>
                        </div>
                        <h4 class="font-semibold text-gray-900 group-hover:text-blue-600 transition mb-1 truncate">
                          {{ ticket.subject }}
                        </h4>
                        <div class="flex items-center gap-4 text-xs text-gray-500">
                          <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                            </svg>
                            {{ ticket.replies_count }} {{ ticket.replies_count === 1 ? 'reply' : 'replies' }}
                          </span>
                          <span :class="['flex items-center gap-1 font-medium', getPriorityColor(ticket.priority)]">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                              <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd" />
                            </svg>
                            {{ ticket.priority }}
                          </span>
                          <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            {{ ticket.created_at }}
                          </span>
                        </div>
                      </div>
                      <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 transition flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                      </svg>
                    </div>
                  </Link>
                </div>

                <div v-else class="text-center py-16">
                  <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                  </div>
                  <h3 class="text-lg font-semibold text-gray-900 mb-2">No messages yet</h3>
                  <p class="text-gray-600 mb-4">You haven't sent any messages</p>
                  <button
                    @click="activeTab = 'submit'"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition"
                  >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Send Your First Message
                  </button>
                </div>
              </div>
            </div>
        </div>
      </div>
    </CustomerLayout>
  </component>
</template>
