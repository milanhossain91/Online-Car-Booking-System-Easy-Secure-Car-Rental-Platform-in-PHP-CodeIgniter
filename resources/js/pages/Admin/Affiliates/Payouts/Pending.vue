<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  payouts: {
    data: Array<{
      id: number
      payout_number: string
      affiliate: string | null
      affiliate_email: string | null
      amount: string
      method: string
      payout_details: Record<string, any> | null
      status: string
      requested_at: string
    }>
    links: any
    meta: any
  }
}>()

const showCompleteModal = ref(false)
const showRejectModal = ref(false)
const selectedPayout = ref<any>(null)
const transactionRef = ref('')
const rejectReason = ref('')

const process = (payout: any) => {
  router.post(route('admin.affiliates.payouts.process', payout.id))
}

const openComplete = (payout: any) => {
  selectedPayout.value = payout
  showCompleteModal.value = true
}

const complete = () => {
  if (!selectedPayout.value) return
  router.post(route('admin.affiliates.payouts.complete', selectedPayout.value.id), {
    transaction_reference: transactionRef.value,
  }, {
    onSuccess: () => {
      showCompleteModal.value = false
      transactionRef.value = ''
    },
  })
}

const openReject = (payout: any) => {
  selectedPayout.value = payout
  showRejectModal.value = true
}

const reject = () => {
  if (!selectedPayout.value) return
  router.post(route('admin.affiliates.payouts.reject', selectedPayout.value.id), {
    reason: rejectReason.value,
  }, {
    onSuccess: () => {
      showRejectModal.value = false
      rejectReason.value = ''
    },
  })
}

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: 'Payouts', href: '/admin/affiliates/payouts/list' },
  { title: 'Pending', href: '#' },
]
</script>

<template>
  <Head title="Pending Payouts" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Pending Payouts</h1>
        <Link :href="route('admin.affiliates.payouts.index')" class="text-sky-600 hover:text-sky-500">
          ← Back to All
        </Link>
      </div>

      <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payout #</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Affiliate</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Details</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="payout in payouts.data" :key="payout.id">
              <td class="px-6 py-4 font-mono text-sm text-gray-900">{{ payout.payout_number }}</td>
              <td class="px-6 py-4">
                <p class="text-sm text-gray-900">{{ payout.affiliate }}</p>
                <p class="text-xs text-gray-500">{{ payout.affiliate_email }}</p>
              </td>
              <td class="px-6 py-4 text-sm font-medium text-gray-900">${{ payout.amount }}</td>
              <td class="px-6 py-4 text-sm text-gray-500 capitalize">{{ payout.method?.replace('_', ' ') }}</td>
              <td class="px-6 py-4">
                <div v-if="payout.payout_details" class="text-xs text-gray-500">
                  <template v-if="payout.method === 'paypal'">
                    {{ payout.payout_details.paypal_email }}
                  </template>
                  <template v-else-if="payout.method === 'bank_transfer'">
                    {{ payout.payout_details.bank_name }}<br/>
                    {{ payout.payout_details.account_number }}
                  </template>
                </div>
                <span v-else class="text-xs text-gray-400">Not set</span>
              </td>
              <td class="px-6 py-4">
                <span :class="['px-2 py-1 text-xs rounded-full', statusColor(payout.status)]">
                  {{ payout.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <template v-if="payout.status === 'pending'">
                  <button @click="process(payout)" class="text-blue-600 hover:text-blue-700 text-sm">
                    Process
                  </button>
                </template>
                <template v-if="payout.status === 'processing'">
                  <button @click="openComplete(payout)" class="text-green-600 hover:text-green-700 text-sm">
                    Complete
                  </button>
                </template>
                <button @click="openReject(payout)" class="text-red-600 hover:text-red-700 text-sm">
                  Reject
                </button>
              </td>
            </tr>
            <tr v-if="payouts.data.length === 0">
              <td colspan="7" class="px-6 py-8 text-center text-gray-500">No pending payouts.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Complete Modal -->
      <div v-if="showCompleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Complete Payout</h3>
          <p class="text-gray-600 mb-4">
            Complete payout <strong>{{ selectedPayout?.payout_number }}</strong> for <strong>${{ selectedPayout?.amount }}</strong>
          </p>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Reference (optional)</label>
            <input v-model="transactionRef" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="e.g., PayPal transaction ID" />
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showCompleteModal = false" class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-50">Cancel</button>
            <button @click="complete" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Mark Complete</button>
          </div>
        </div>
      </div>

      <!-- Reject Modal -->
      <div v-if="showRejectModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Reject Payout</h3>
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
