<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import SiteLayout from '@/layouts/SiteLayout.vue'
import CustomerLayout from '@/layouts/customer/Layout.vue'

const props = defineProps<{
  backgroundCheck: any
  statusOptions: Record<string, string>
}>()

const page = usePage()
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout)
const breadcrumbItems = [
  { title: 'Dashboard', href: '/application' }, 
  { title: 'Background Checks', href: '/application/background-checks' },
  { title: props.backgroundCheck.reference_number, href: '#' }
]

const formatPrice = (price: number) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price)
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const getStatusClass = (status: string) => {
  switch (status) {
    case 'pending': return 'bg-yellow-100 text-yellow-800 border-yellow-200'
    case 'in_progress': return 'bg-blue-100 text-blue-800 border-blue-200'
    case 'completed': return 'bg-green-100 text-green-800 border-green-200'
    case 'rejected': return 'bg-red-100 text-red-800 border-red-200'
    default: return 'bg-gray-100 text-gray-800 border-gray-200'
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

const getStatusBorderColor = (status: string) => {
  switch (status) {
    case 'pending': return 'border-yellow-400'
    case 'in_progress': return 'border-blue-400'
    case 'completed': return 'border-green-400'
    case 'rejected': return 'border-red-400'
    default: return 'border-gray-400'
  }
}
</script>

<template>
  <Head :title="`Background Check - ${backgroundCheck.reference_number}`" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-3">
              <h1 class="text-2xl font-semibold">{{ backgroundCheck.reference_number }}</h1>
              <span :class="[
                'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium border',
                getStatusClass(backgroundCheck.status)
              ]">
                {{ statusOptions[backgroundCheck.status] || backgroundCheck.status }}
              </span>
            </div>
            <p class="text-sm text-muted-foreground mt-1">
              Submitted {{ formatDate(backgroundCheck.created_at) }}
            </p>
          </div>
          <Link href="/application/background-checks" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50">
            ← Back to List
          </Link>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
          <!-- Main Content -->
          <div class="lg:col-span-2 space-y-6">
            <!-- Submitted Information -->
            <div class="bg-white rounded-lg border p-6">
              <h2 class="text-lg font-semibold mb-4">Submitted Information</h2>
              <dl class="grid sm:grid-cols-2 gap-4">
                <div>
                  <dt class="text-sm text-gray-500">Full Name</dt>
                  <dd class="text-sm font-medium">
                    {{ backgroundCheck.first_name }} 
                    {{ backgroundCheck.middle_name || '' }} 
                    {{ backgroundCheck.last_name }}
                  </dd>
                </div>
                <div>
                  <dt class="text-sm text-gray-500">Photo ID Name</dt>
                  <dd class="text-sm font-medium">{{ backgroundCheck.photo_id_name }}</dd>
                </div>
                <div>
                  <dt class="text-sm text-gray-500">Email</dt>
                  <dd class="text-sm font-medium">{{ backgroundCheck.email }}</dd>
                </div>
                <div>
                  <dt class="text-sm text-gray-500">Phone</dt>
                  <dd class="text-sm font-medium">{{ backgroundCheck.phone }}</dd>
                </div>
                <div v-if="backgroundCheck.driving_license_photo" class="sm:col-span-2">
                  <dt class="text-sm text-gray-500 mb-2">Driving Licence Front Side Photo</dt>
                  <dd>
                    <a :href="`/storage/${backgroundCheck.driving_license_photo}`" target="_blank" class="block">
                      <img :src="`/storage/${backgroundCheck.driving_license_photo}`" alt="Driving License" class="max-w-xs h-32 object-cover rounded-lg border hover:opacity-90 transition cursor-pointer" />
                    </a>
                  </dd>
                </div>
              </dl>
            </div>

            <!-- Admin Note (if any) -->
            <div v-if="backgroundCheck.admin_note" class="bg-white rounded-lg border p-6">
              <h2 class="text-lg font-semibold mb-4">Note from Administrator</h2>
              <div class="bg-gray-50 rounded-lg p-4 border-l-4 border-primary">
                <p class="text-sm text-gray-700">{{ backgroundCheck.admin_note }}</p>
              </div>
            </div>

            <!-- Status History -->
            <div class="bg-white rounded-lg border p-6">
              <h2 class="text-lg font-semibold mb-4">Status History</h2>
              <div v-if="backgroundCheck.status_histories?.length" class="space-y-4">
                <div 
                  v-for="(history, index) in backgroundCheck.status_histories" 
                  :key="history.id" 
                  class="relative pl-6"
                >
                  <!-- Timeline line -->
                  <div 
                    v-if="index !== backgroundCheck.status_histories.length - 1" 
                    class="absolute left-[11px] top-6 bottom-0 w-0.5 bg-gray-200"
                  ></div>
                  
                  <!-- Timeline dot -->
                  <div :class="[
                    'absolute left-0 top-1.5 w-[22px] h-[22px] rounded-full border-4 bg-white',
                    getStatusBorderColor(history.new_status)
                  ]"></div>
                  
                  <div class="pb-6">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span :class="[
                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                        getStatusClass(history.new_status)
                      ]">
                        {{ statusOptions[history.new_status] || history.new_status }}
                      </span>
                      <span class="text-xs text-gray-500">
                        {{ formatDate(history.created_at) }}
                      </span>
                    </div>
                    <p v-if="history.note" class="mt-2 text-sm text-gray-700">{{ history.note }}</p>
                  </div>
                </div>
              </div>
              <p v-else class="text-sm text-gray-500">No status updates yet.</p>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-6">
            <!-- Current Status Card -->
            <div :class="[
              'rounded-lg border-2 p-6',
              getStatusClass(backgroundCheck.status)
            ]">
              <h3 class="text-sm font-medium opacity-75 mb-2">Current Status</h3>
              <p class="text-xl font-bold">
                {{ statusOptions[backgroundCheck.status] || backgroundCheck.status }}
              </p>
              
              <div class="mt-4 pt-4 border-t border-current/20">
                <p v-if="backgroundCheck.status === 'pending'" class="text-sm opacity-75">
                  Your request is waiting to be reviewed.
                </p>
                <p v-else-if="backgroundCheck.status === 'in_progress'" class="text-sm opacity-75">
                  Our team is currently processing your background check.
                </p>
                <p v-else-if="backgroundCheck.status === 'completed'" class="text-sm opacity-75">
                  Your background check has been completed.
                </p>
                <p v-else-if="backgroundCheck.status === 'rejected'" class="text-sm opacity-75">
                  Your background check could not be completed. Please see the notes for details.
                </p>
              </div>
            </div>

            <!-- Package & Payment -->
            <div class="bg-white rounded-lg border p-6">
              <h3 class="text-sm font-medium text-gray-500 mb-3">Package & Payment</h3>
              <div class="space-y-3">
                <div class="flex justify-between text-sm">
                  <span class="text-gray-600">Package</span>
                  <span class="font-medium">{{ backgroundCheck.package?.title || 'N/A' }}</span>
                </div>
                <div class="flex justify-between text-sm">
                  <span class="text-gray-600">Original Price</span>
                  <span>{{ formatPrice(backgroundCheck.original_price) }}</span>
                </div>
                <div v-if="backgroundCheck.discount_applied > 0" class="flex justify-between text-sm text-green-600">
                  <span>Discount</span>
                  <span>-{{ formatPrice(backgroundCheck.discount_applied) }}</span>
                </div>
                <div class="flex justify-between text-sm font-bold pt-2 border-t">
                  <span>Amount Paid</span>
                  <span>{{ formatPrice(backgroundCheck.price_paid) }}</span>
                </div>
                <div class="flex justify-between text-sm pt-2">
                  <span class="text-gray-600">Payment Status</span>
                  <span :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                    getPaymentStatusClass(backgroundCheck.payment_status)
                  ]">
                    {{ backgroundCheck.payment_status }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Refund Info (if applicable) -->
            <div v-if="backgroundCheck.refund_status" class="bg-white rounded-lg border p-6">
              <h3 class="text-sm font-medium text-gray-500 mb-3">Refund Information</h3>
              <div class="space-y-2">
                <div class="flex justify-between text-sm">
                  <span class="text-gray-600">Refund Status</span>
                  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-purple-100 text-purple-800 capitalize">
                    {{ backgroundCheck.refund_status }}
                  </span>
                </div>
                <p v-if="backgroundCheck.refund_reason" class="text-sm text-gray-600 mt-2">
                  {{ backgroundCheck.refund_reason }}
                </p>
              </div>
            </div>

            <!-- Need Help? -->
            <div class="bg-gray-50 rounded-lg border p-6">
              <h3 class="text-sm font-medium text-gray-700 mb-2">Need Help?</h3>
              <p class="text-sm text-gray-600 mb-4">
                If you have questions about your background check, please contact our support team.
              </p>
              <Link href="/application/support" class="inline-flex items-center text-sm text-primary hover:underline">
                Contact Support →
              </Link>
            </div>
          </div>
        </div>
      </div>
    </CustomerLayout>
  </component>
</template>
