<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{ 
  submissions: any
  filters?: any
  statusOptions: Record<string, string>
}>()

const search = ref(props.filters?.search || '')
const status = ref(props.filters?.status || '')
const paymentStatus = ref(props.filters?.payment_status || '')

const performSearch = () => {
  router.get(route('admin.background-checkings.index'), { 
    search: search.value,
    status: status.value,
    payment_status: paymentStatus.value,
  }, { preserveState: true, replace: true })
}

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
  <Head title="Background Check Submissions" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Background Check Submissions', href: route('admin.background-checkings.index') }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Background Check Submissions</h1>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-2 bg-white p-4 rounded-md border">
        <input 
          v-model="search" 
          type="text" 
          placeholder="Search by reference, name, email, phone..." 
          class="flex-1 min-w-[200px] rounded border px-3 py-2 text-sm"
          @keyup.enter="performSearch"
        />
        <select v-model="status" class="rounded border px-3 py-2 text-sm">
          <option value="">All Status</option>
          <option v-for="(label, value) in statusOptions" :key="value" :value="value">{{ label }}</option>
        </select>
        <select v-model="paymentStatus" class="rounded border px-3 py-2 text-sm">
          <option value="">All Payment</option>
          <option value="pending">Pending</option>
          <option value="paid">Paid</option>
          <option value="failed">Failed</option>
          <option value="refunded">Refunded</option>
        </select>
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">
          Search
        </button>
      </div>

      <!-- Submissions Table -->
      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead class="bg-gray-50">
            <tr class="text-left">
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Reference</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Customer</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Package</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Price</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Payment</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Date</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="item in submissions.data" :key="item.id" class="hover:bg-gray-50">
              <td class="px-4 py-3 text-sm font-mono text-primary">
                <Link :href="route('admin.background-checkings.show', item.id)" class="hover:underline">
                  {{ item.reference_number }}
                </Link>
              </td>
              <td class="px-4 py-3">
                <div class="text-sm font-medium">{{ item.first_name }} {{ item.last_name }}</div>
                <div class="text-xs text-gray-500">{{ item.email }}</div>
              </td>
              <td class="px-4 py-3 text-sm">
                {{ item.package?.title || 'N/A' }}
              </td>
              <td class="px-4 py-3 text-sm">
                <span class="font-medium">{{ formatPrice(item.price_paid) }}</span>
                <span v-if="item.discount_applied > 0" class="text-xs text-green-600 block">
                  -{{ formatPrice(item.discount_applied) }} discount
                </span>
              </td>
              <td class="px-4 py-3">
                <span :class="[
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                  getPaymentStatusClass(item.payment_status)
                ]">
                  {{ item.payment_status }}
                </span>
              </td>
              <td class="px-4 py-3">
                <span :class="[
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                  getStatusClass(item.status)
                ]">
                  {{ statusOptions[item.status] || item.status }}
                </span>
              </td>
              <td class="px-4 py-3 text-sm text-gray-500">
                {{ formatDate(item.created_at) }}
              </td>
              <td class="px-4 py-3 text-right">
                <Link 
                  :href="route('admin.background-checkings.show', item.id)" 
                  class="inline-flex items-center gap-1 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                >
                  View
                </Link>
              </td>
            </tr>
            <tr v-if="!submissions.data || submissions.data.length === 0">
              <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">
                No submissions found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination (only show if more than 1 page) -->
      <div class="flex items-center gap-2" v-if="submissions.links && submissions.last_page > 1">
        <Link 
          v-for="link in submissions.links" 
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
  </AppLayout>
</template>
