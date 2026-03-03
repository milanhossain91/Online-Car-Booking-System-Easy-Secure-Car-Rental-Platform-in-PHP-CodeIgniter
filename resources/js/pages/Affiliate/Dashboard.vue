<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  affiliate: {
    id: number
    code: string
    status: string
    referral_url: string
    commission_rate: number
  }
  stats: {
    lifetime_earnings: string
    pending_balance: string
    paid_out_total: string
    clicks_30d: number
    conversions_30d: number
    total_clicks: number
    total_conversions: number
  }
  recentConversions: Array<{
    id: number
    date: string
    order_id: string
    order_type: string
    order_amount: string
    commission: string
    status: string
  }>
  earningsChart: Array<{ date: string; earnings: number }>
  canRequestPayout: boolean
  minPayout: number
}>()

const copied = ref(false)

const copyReferralUrl = async () => {
  await navigator.clipboard.writeText(props.affiliate.referral_url)
  copied.value = true
  setTimeout(() => copied.value = false, 2000)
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
</script>

<template>
  <Head title="Affiliate Dashboard" />
  <AffiliateLayout>
    <div class="space-y-6">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Earnings</p>
              <p class="text-2xl font-bold text-gray-900">${{ stats.lifetime_earnings }}</p>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
              <i class="fa-solid fa-dollar-sign text-green-600 text-xl"></i>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Available Balance</p>
              <p class="text-2xl font-bold text-gray-900">${{ stats.pending_balance }}</p>
            </div>
            <div class="w-12 h-12 bg-sky-100 rounded-full flex items-center justify-center">
              <i class="fa-solid fa-wallet text-sky-600 text-xl"></i>
            </div>
          </div>
          <Link 
            v-if="canRequestPayout" 
            :href="route('affiliate.payouts')" 
            class="mt-2 text-sm text-sky-600 hover:text-sky-500"
          >
            Request Payout →
          </Link>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Clicks (30d)</p>
              <p class="text-2xl font-bold text-gray-900">{{ stats.clicks_30d }}</p>
            </div>
            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
              <i class="fa-solid fa-mouse-pointer text-purple-600 text-xl"></i>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Conversions (30d)</p>
              <p class="text-2xl font-bold text-gray-900">{{ stats.conversions_30d }}</p>
            </div>
            <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
              <i class="fa-solid fa-chart-line text-orange-600 text-xl"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Referral Link -->
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Your Referral Link</h3>
        <div class="flex items-center gap-4">
          <div class="flex-1 bg-gray-50 border rounded-lg px-4 py-3 font-mono text-sm text-gray-700 truncate">
            {{ affiliate.referral_url }}
          </div>
          <button 
            @click="copyReferralUrl"
            class="px-4 py-3 bg-sky-600 text-white rounded-lg hover:bg-sky-700 transition flex items-center gap-2"
          >
            <i :class="['fa-solid', copied ? 'fa-check' : 'fa-copy']"></i>
            {{ copied ? 'Copied!' : 'Copy' }}
          </button>
        </div>
        <p class="mt-2 text-sm text-gray-500">
          Commission Rate: <span class="font-semibold">{{ affiliate.commission_rate }}%</span>
        </p>
      </div>

      <!-- Recent Conversions -->
      <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-lg font-semibold text-gray-900">Recent Conversions</h3>
          <Link :href="route('affiliate.conversions')" class="text-sm text-sky-600 hover:text-sky-500">
            View All →
          </Link>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Commission</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="conversion in recentConversions" :key="conversion.id">
                <td class="px-6 py-4 text-sm text-gray-900">{{ conversion.date }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ conversion.order_id }}</td>
                <td class="px-6 py-4 text-sm text-gray-900">${{ conversion.order_amount }}</td>
                <td class="px-6 py-4 text-sm font-medium text-green-600">${{ conversion.commission }}</td>
                <td class="px-6 py-4">
                  <span :class="['px-2 py-1 text-xs rounded-full', statusColor(conversion.status)]">
                    {{ conversion.status }}
                  </span>
                </td>
              </tr>
              <tr v-if="recentConversions.length === 0">
                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                  No conversions yet. Share your referral link to get started!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
