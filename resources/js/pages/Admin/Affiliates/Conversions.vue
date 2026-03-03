<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  conversions: {
    data: Array<{
      id: number
      date: string
      affiliate: string | null
      affiliate_id: number
      customer: { name: string; email: string } | null
      order_id: string
      order_type: string
      order_amount: string
      commission_amount: string
      status: string
    }>
    links: any
    meta: any
  }
  stats: {
    total: number
    pending: number
    approved: number
    paid: number
    total_commission: string
  }
  filters: {
    status?: string
    affiliate_id?: number
  }
}>()

const selectedIds = ref<number[]>([])
const showRejectModal = ref(false)
const rejectId = ref<number | null>(null)
const rejectReason = ref('')

const approve = (id: number) => {
  router.post(route('admin.affiliates.conversions.approve', id))
}

const openReject = (id: number) => {
  rejectId.value = id
  showRejectModal.value = true
}

const reject = () => {
  if (!rejectId.value) return
  router.post(route('admin.affiliates.conversions.reject', rejectId.value), {
    reason: rejectReason.value,
  }, {
    onSuccess: () => {
      showRejectModal.value = false
      rejectReason.value = ''
    },
  })
}

const bulkApprove = () => {
  if (selectedIds.value.length === 0) return
  router.post(route('admin.affiliates.conversions.bulk-approve'), {
    ids: selectedIds.value,
  }, {
    onSuccess: () => selectedIds.value = [],
  })
}

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    paid: 'bg-blue-100 text-blue-800',
    rejected: 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: 'Conversions', href: '#' },
]
</script>

<template>
  <Head title="Affiliate Conversions" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Conversions</h1>
        <button 
          v-if="selectedIds.length > 0" 
          @click="bulkApprove"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700"
        >
          Approve Selected ({{ selectedIds.length }})
        </button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-5 gap-4">
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-gray-900">{{ stats.total }}</p>
          <p class="text-sm text-gray-500">Total</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-yellow-600">{{ stats.pending }}</p>
          <p class="text-sm text-gray-500">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ stats.approved }}</p>
          <p class="text-sm text-gray-500">Approved</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-blue-600">{{ stats.paid }}</p>
          <p class="text-sm text-gray-500">Paid</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">${{ stats.total_commission }}</p>
          <p class="text-sm text-gray-500">Commission</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left">
                <input type="checkbox" class="rounded" />
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Affiliate</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Commission</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="conv in conversions.data" :key="conv.id">
              <td class="px-6 py-4">
                <input 
                  v-if="conv.status === 'pending'"
                  type="checkbox" 
                  :value="conv.id"
                  v-model="selectedIds"
                  class="rounded" 
                />
              </td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ conv.date }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ conv.affiliate }}</td>
              <td class="px-6 py-4">
                <div v-if="conv.customer">
                  <p class="text-sm text-gray-900">{{ conv.customer.name }}</p>
                  <p class="text-xs text-gray-500">{{ conv.customer.email }}</p>
                </div>
              </td>
              <td class="px-6 py-4 text-sm font-mono text-gray-500">{{ conv.order_id }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">${{ conv.order_amount }}</td>
              <td class="px-6 py-4 text-sm font-medium text-green-600">${{ conv.commission_amount }}</td>
              <td class="px-6 py-4">
                <span :class="['px-2 py-1 text-xs rounded-full', statusColor(conv.status)]">
                  {{ conv.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <template v-if="conv.status === 'pending'">
                  <button @click="approve(conv.id)" class="text-green-600 hover:text-green-700 text-sm">
                    Approve
                  </button>
                  <button @click="openReject(conv.id)" class="text-red-600 hover:text-red-700 text-sm">
                    Reject
                  </button>
                </template>
              </td>
            </tr>
            <tr v-if="conversions.data.length === 0">
              <td colspan="9" class="px-6 py-8 text-center text-gray-500">No conversions found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Reject Modal -->
      <div v-if="showRejectModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Reject Conversion</h3>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
            <textarea v-model="rejectReason" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showRejectModal = false" class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-50">Cancel</button>
            <button @click="reject" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Reject</button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
