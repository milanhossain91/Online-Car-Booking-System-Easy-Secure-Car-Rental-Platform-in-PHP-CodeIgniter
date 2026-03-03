<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  payouts: {
    data: Array<{
      id: number
      payout_number: string
      amount: string
      fee: string
      net_amount: string
      method: string
      status: string
      requested_at: string
      completed_at: string | null
      transaction_reference: string | null
    }>
    links: any
    meta: any
  }
  stats: {
    pending_balance: string
    paid_out_total: string
    pending_payouts: number
  }
  canRequestPayout: boolean
  minPayout: number
}>()

const showRequestModal = ref(false)
const form = useForm({
  amount: '',
})

const requestPayout = () => {
  form.post(route('affiliate.payouts.request'), {
    onSuccess: () => {
      showRequestModal.value = false
      form.reset()
    }
  })
}

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
    failed: 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <Head title="Payouts" />
  <AffiliateLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Payouts</h1>
        <button 
          v-if="canRequestPayout"
          @click="showRequestModal = true"
          class="px-4 py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700 transition"
        >
          <i class="fa-solid fa-plus mr-2"></i>
          Request Payout
        </button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-sky-600">${{ stats.pending_balance }}</p>
          <p class="text-sm text-gray-500">Available Balance</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">${{ stats.paid_out_total }}</p>
          <p class="text-sm text-gray-500">Total Paid Out</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-yellow-600">{{ stats.pending_payouts }}</p>
          <p class="text-sm text-gray-500">Pending Payouts</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payout #</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requested</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Completed</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="payout in payouts.data" :key="payout.id">
                <td class="px-6 py-4 text-sm font-mono text-gray-900">{{ payout.payout_number }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ payout.requested_at }}</td>
                <td class="px-6 py-4 text-sm font-medium text-gray-900">${{ payout.amount }}</td>
                <td class="px-6 py-4 text-sm text-gray-500 capitalize">{{ payout.method?.replace('_', ' ') }}</td>
                <td class="px-6 py-4">
                  <span :class="['px-2 py-1 text-xs rounded-full', statusColor(payout.status)]">
                    {{ payout.status }}
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                  {{ payout.completed_at || '-' }}
                </td>
              </tr>
              <tr v-if="payouts.data.length === 0">
                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                  No payouts yet.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Request Payout Modal -->
      <div v-if="showRequestModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Request Payout</h3>
          <form @submit.prevent="requestPayout">
            <div class="mb-4">
              <label class="block text-sm font-medium text-gray-700 mb-1">Amount ($)</label>
              <input
                v-model="form.amount"
                type="number"
                :min="minPayout"
                step="0.01"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
                :placeholder="`Minimum: $${minPayout}`"
              />
              <p v-if="form.errors.amount" class="mt-1 text-sm text-red-600">{{ form.errors.amount }}</p>
              <p class="mt-1 text-sm text-gray-500">Available: ${{ stats.pending_balance }}</p>
            </div>
            <div class="flex justify-end gap-3">
              <button 
                type="button" 
                @click="showRequestModal = false"
                class="px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50"
              >
                Cancel
              </button>
              <button 
                type="submit"
                :disabled="form.processing"
                class="px-4 py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700 disabled:opacity-50"
              >
                {{ form.processing ? 'Requesting...' : 'Request Payout' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
