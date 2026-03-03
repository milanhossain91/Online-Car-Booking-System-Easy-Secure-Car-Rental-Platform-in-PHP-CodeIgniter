<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import SiteLayout from '@/layouts/SiteLayout.vue'
import CustomerLayout from '@/layouts/customer/Layout.vue'

const props = defineProps<{
  backgroundChecks: any
  statusOptions: Record<string, string>
}>()

const page = usePage()
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout)
const breadcrumbItems = [{ title: 'Dashboard', href: '/application' }, { title: 'Background Checks', href: '/application/background-checks' }]

const formatPrice = (price: number) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price)
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  })
}

const getStatusClass = (status: string) => {
  switch (status) {
    case 'pending': return 'bg-yellow-100 text-yellow-800'
    case 'in_progress': return 'bg-blue-100 text-blue-800'
    case 'completed': return 'bg-green-100 text-green-800'
    case 'rejected': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getPaymentStatusClass = (status: string) => {
  switch (status) {
    case 'paid': return 'bg-green-100 text-green-800'
    case 'pending': return 'bg-yellow-100 text-yellow-800'
    case 'failed': return 'bg-red-100 text-red-800'
    case 'refunded': return 'bg-purple-100 text-purple-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}
</script>

<template>
  <Head title="Background Checks" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="space-y-6">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-semibold">Background Checks</h1>
            <p class="text-sm text-muted-foreground mt-1">View and track your background check submissions.</p>
          </div>
        </div>

        <!-- Background Checks List -->
        <div v-if="backgroundChecks.data?.length" class="space-y-4">
          <div 
            v-for="item in backgroundChecks.data" 
            :key="item.id" 
            class="bg-white rounded-lg border p-4 hover:shadow-sm transition"
          >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex-1">
                <div class="flex items-center gap-3 flex-wrap">
                  <span class="font-mono text-sm text-primary font-medium">{{ item.reference_number }}</span>
                  <span :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                    getStatusClass(item.status)
                  ]">
                    {{ statusOptions[item.status] || item.status }}
                  </span>
                  <span :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                    getPaymentStatusClass(item.payment_status)
                  ]">
                    {{ item.payment_status }}
                  </span>
                </div>
                <p class="text-sm text-gray-600 mt-1">
                  {{ item.package?.title || 'Background Check' }} • {{ formatPrice(item.price_paid) }}
                </p>
                <p class="text-xs text-gray-500 mt-1">
                  Submitted {{ formatDate(item.created_at) }}
                </p>
                
                <!-- Admin Note (if any) -->
                <div v-if="item.admin_note" class="mt-2 p-2 bg-gray-50 rounded text-sm text-gray-700 border-l-4 border-primary">
                  <span class="font-medium">Note:</span> {{ item.admin_note }}
                </div>
              </div>
              
              <div class="flex items-center gap-2">
                <Link 
                  :href="route('app.background-checks.show', item.id)" 
                  class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90"
                >
                  View Details
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="bg-white rounded-lg border-2 border-dashed border-gray-300 p-12 text-center">
          <div class="flex justify-center mb-4">
            <div class="rounded-full bg-gray-100 p-4">
              <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
            </div>
          </div>
          <h3 class="text-lg font-medium text-gray-900 mb-1">No background checks yet</h3>
          <p class="text-gray-500 mb-4">You haven't submitted any background check requests.</p>
        </div>

        <!-- Pagination (only show if more than 1 page) -->
        <div class="flex items-center justify-center gap-2" v-if="backgroundChecks.links && backgroundChecks.data?.length && backgroundChecks.last_page > 1">
          <Link 
            v-for="link in backgroundChecks.links" 
            :key="link.url + link.label" 
            :href="link.url || '#'" 
            :class="[
              'px-3 py-1.5 rounded text-sm',
              { 
                'bg-primary text-white': link.active, 
                'bg-white border border-gray-300 hover:bg-gray-50': !link.active && link.url,
                'opacity-50 pointer-events-none bg-gray-100': !link.url 
              }
            ]"
            v-html="link.label"
          >
          </Link>
        </div>
      </div>
    </CustomerLayout>
  </component>
</template>
