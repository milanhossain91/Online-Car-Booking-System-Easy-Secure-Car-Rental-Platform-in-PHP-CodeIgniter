<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  affiliate: {
    id: number
    code: string
    slug: string
    referral_url: string
    status: string
    commission_rate: number | null
    effective_rate: number
    lifetime_earnings: string
    pending_balance: string
    paid_out_total: string
    total_clicks: number
    total_conversions: number
    payout_method: string | null
    notes: string | null
    created_at: string
    approved_at: string | null
    approved_by: string | null
    user: { id: number; name: string; email: string; phone: string | null }
  }
  recentConversions: Array<{
    id: number
    date: string
    order_id: string
    order_amount: string
    commission_amount: string
    status: string
    customer: string | null
  }>
  recentPayouts: Array<{
    id: number
    payout_number: string
    amount: string
    status: string
    requested_at: string
  }>
}>()

const showRejectModal = ref(false)
const showSuspendModal = ref(false)
const rejectReason = ref('')
const suspendReason = ref('')

const updateForm = useForm({
  commission_rate: props.affiliate.commission_rate || '',
  notes: props.affiliate.notes || '',
})

const saveChanges = () => {
  updateForm.put(route('admin.affiliates.update', props.affiliate.id))
}

const approve = () => {
  router.post(route('admin.affiliates.approve', props.affiliate.id))
}

const reject = () => {
  router.post(route('admin.affiliates.reject', props.affiliate.id), {
    reason: rejectReason.value,
  }, {
    onSuccess: () => showRejectModal.value = false,
  })
}

const suspend = () => {
  router.post(route('admin.affiliates.suspend', props.affiliate.id), {
    reason: suspendReason.value,
  }, {
    onSuccess: () => showSuspendModal.value = false,
  })
}

const reactivate = () => {
  router.post(route('admin.affiliates.reactivate', props.affiliate.id))
}

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    suspended: 'bg-red-100 text-red-800',
    rejected: 'bg-gray-100 text-gray-800',
    paid: 'bg-blue-100 text-blue-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: props.affiliate.user.name, href: '#' },
]
</script>

<template>
  <Head :title="`Affiliate: ${affiliate.user.name}`" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">{{ affiliate.user.name }}</h1>
          <p class="text-gray-500">{{ affiliate.user.email }}</p>
        </div>
        <div class="flex items-center gap-3">
          <span :class="['px-3 py-1 rounded-full text-sm font-medium', statusColor(affiliate.status)]">
            {{ affiliate.status }}
          </span>
          <div v-if="affiliate.status === 'pending'" class="flex gap-2">
            <button @click="approve" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
              Approve
            </button>
            <button @click="showRejectModal = true" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
              Reject
            </button>
          </div>
          <div v-else-if="affiliate.status === 'approved'">
            <button @click="showSuspendModal = true" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
              Suspend
            </button>
          </div>
          <div v-else-if="affiliate.status === 'suspended'">
            <button @click="reactivate" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
              Reactivate
            </button>
          </div>
        </div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Lifetime Earnings</p>
          <p class="text-2xl font-bold text-green-600">${{ affiliate.lifetime_earnings }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Pending Balance</p>
          <p class="text-2xl font-bold text-yellow-600">${{ affiliate.pending_balance }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Total Paid</p>
          <p class="text-2xl font-bold text-blue-600">${{ affiliate.paid_out_total }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Conversions</p>
          <p class="text-2xl font-bold text-gray-900">{{ affiliate.total_conversions }}</p>
          <p class="text-xs text-gray-500">{{ affiliate.total_clicks }} clicks</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Details -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Affiliate Details</h2>
          <dl class="space-y-3">
            <div class="flex justify-between">
              <dt class="text-gray-500">Affiliate Code</dt>
              <dd class="font-mono text-gray-900">{{ affiliate.code }}</dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-gray-500">Referral URL</dt>
              <dd class="text-gray-900 text-sm truncate max-w-xs">{{ affiliate.referral_url }}</dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-gray-500">Commission Rate</dt>
              <dd class="text-gray-900">{{ affiliate.effective_rate }}%</dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-gray-500">Payout Method</dt>
              <dd class="text-gray-900 capitalize">{{ affiliate.payout_method?.replace('_', ' ') || 'Not set' }}</dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-gray-500">Joined</dt>
              <dd class="text-gray-900">{{ affiliate.created_at }}</dd>
            </div>
            <div v-if="affiliate.approved_at" class="flex justify-between">
              <dt class="text-gray-500">Approved</dt>
              <dd class="text-gray-900">{{ affiliate.approved_at }} by {{ affiliate.approved_by }}</dd>
            </div>
          </dl>
        </div>

        <!-- Settings -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Settings</h2>
          <form @submit.prevent="saveChanges" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Custom Commission Rate (%)</label>
              <input
                v-model="updateForm.commission_rate"
                type="number"
                step="0.01"
                min="0"
                max="100"
                placeholder="Leave empty for default rate"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500"
              />
              <p class="text-xs text-gray-500 mt-1">Default: {{ affiliate.effective_rate }}%</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Admin Notes</label>
              <textarea
                v-model="updateForm.notes"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500"
              ></textarea>
            </div>
            <button
              type="submit"
              :disabled="updateForm.processing"
              class="w-full py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700 disabled:opacity-50"
            >
              {{ updateForm.processing ? 'Saving...' : 'Save Changes' }}
            </button>
          </form>
        </div>
      </div>

      <!-- Recent Conversions -->
      <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b flex justify-between items-center">
          <h2 class="text-lg font-semibold text-gray-900">Recent Conversions</h2>
          <Link :href="route('admin.affiliates.conversions.index') + '?affiliate_id=' + affiliate.id" class="text-sm text-sky-600 hover:text-sky-500">
            View All
          </Link>
        </div>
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
            <tr v-for="conv in recentConversions" :key="conv.id">
              <td class="px-6 py-4 text-sm text-gray-500">{{ conv.date }}</td>
              <td class="px-6 py-4 text-sm font-mono text-gray-900">{{ conv.order_id }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">${{ conv.order_amount }}</td>
              <td class="px-6 py-4 text-sm font-medium text-green-600">${{ conv.commission_amount }}</td>
              <td class="px-6 py-4">
                <span :class="['px-2 py-1 text-xs rounded-full', statusColor(conv.status)]">{{ conv.status }}</span>
              </td>
            </tr>
            <tr v-if="recentConversions.length === 0">
              <td colspan="5" class="px-6 py-4 text-center text-gray-500">No conversions yet.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Reject Modal -->
      <div v-if="showRejectModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Reject Affiliate</h3>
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

      <!-- Suspend Modal -->
      <div v-if="showSuspendModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Suspend Affiliate</h3>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
            <textarea v-model="suspendReason" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showSuspendModal = false" class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-50">Cancel</button>
            <button @click="suspend" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Suspend</button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
