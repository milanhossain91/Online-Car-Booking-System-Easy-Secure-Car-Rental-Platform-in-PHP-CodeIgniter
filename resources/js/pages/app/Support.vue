<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
  faqs: Array<{ q: string; a: string }>;
  contact: { email: string };
}>();

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [{ title: 'Support & Help', href: '/application/support' }];
</script>

<template>
  <Head title="Support & Help" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6 space-y-6 max-w-5xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
          <h1 class="text-4xl font-bold text-gray-900 mb-3">Support & Help Center</h1>
          <p class="text-lg text-gray-600">Find answers to common questions</p>
        </div>

        <!-- FAQs Section -->
        <div class="bg-white rounded-lg border shadow-sm">
          <div class="p-6 border-b bg-gradient-to-r from-blue-50 to-indigo-50">
            <div class="flex items-center justify-center gap-3">
              <div class="p-2 bg-blue-600 rounded-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="text-center">
                <h2 class="text-2xl font-semibold text-gray-900">Frequently Asked Questions</h2>
                <p class="text-sm text-gray-600">Quick answers to common questions</p>
              </div>
            </div>
          </div>
          
          <div class="p-6">
            <div v-if="faqs && faqs.length > 0" class="space-y-3 max-w-4xl mx-auto">
              <details 
                v-for="(faq, i) in faqs" 
                :key="i" 
                class="group rounded-lg border border-gray-200 hover:border-blue-300 transition-all duration-200 hover:shadow-md"
              >
                <summary class="flex items-center justify-between p-5 cursor-pointer select-none">
                  <span class="font-medium text-gray-900 pr-4 text-lg">{{ faq.q }}</span>
                  <svg class="w-6 h-6 text-gray-500 group-open:rotate-180 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </summary>
                <div class="px-5 pb-5 pt-2 text-gray-700 whitespace-pre-line border-t border-gray-100 leading-relaxed">
                  {{ faq.a }}
                </div>
              </details>
            </div>
            <div v-else class="text-center py-16">
              <svg class="w-20 h-20 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <p class="text-gray-500 text-lg">No FAQs available at the moment</p>
            </div>
          </div>
        </div>

        <!-- Contact Support Card -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200 p-8 text-center">
          <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-600 mb-4">
            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <h3 class="text-2xl font-semibold text-gray-900 mb-2">Still Need Help?</h3>
          <p class="text-gray-700 mb-4">
            Didn't find what you're looking for? Contact our support team or send us a message.
          </p>
          <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a
              :href="`mailto:${contact.email}`"
              class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition shadow-sm"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
              Email Us
            </a>
            <a
              href="/application/messages"
              class="inline-flex items-center gap-2 px-6 py-3 bg-white text-blue-600 font-medium rounded-lg hover:bg-gray-50 transition border border-blue-300 shadow-sm"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
              </svg>
              Send a Message
            </a>
          </div>
          <p class="text-sm text-gray-600 mt-4">
            Email: <a :href="`mailto:${contact.email}`" class="text-blue-600 hover:text-blue-700 font-medium">{{ contact.email }}</a>
          </p>
        </div>
      </div>
    </CustomerLayout>
  </component>
</template>
