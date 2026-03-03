<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{ 
  submission: any
  statusOptions: Record<string, string>
}>()

const showStatusModal = ref(false)

const statusForm = useForm({
  status: props.submission.status,
  note: '',
})

const openStatusModal = () => {
  statusForm.status = props.submission.status
  statusForm.note = ''
  showStatusModal.value = true
}

const submitStatusChange = () => {
  statusForm.put(route('admin.background-checkings.update-status', props.submission.id), {
    onSuccess: () => {
      showStatusModal.value = false
    },
  })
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
  <Head :title="`Background Check - ${submission.reference_number}`" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Background Check Submissions', href: route('admin.background-checkings.index') },
    { title: submission.reference_number, href: route('admin.background-checkings.show', submission.id) }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-semibold">{{ submission.reference_number }}</h1>
          <p class="text-sm text-gray-500">Submitted {{ formatDate(submission.created_at) }}</p>
        </div>
        <div class="flex gap-2">
          <button 
            @click="openStatusModal" 
            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-white hover:bg-primary/90"
          >
            Update Status
          </button>
          <Link :href="route('admin.background-checkings.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50">
            ← Back
          </Link>
        </div>
      </div>

      <div class="grid lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Customer Details -->
          <div class="bg-white rounded-md border p-6">
            <h2 class="text-lg font-semibold mb-4">Customer Details</h2>
            <dl class="grid sm:grid-cols-2 gap-4">
              <div>
                <dt class="text-sm text-gray-500">Full Name</dt>
                <dd class="text-sm font-medium">{{ submission.first_name }} {{ submission.middle_name || '' }} {{ submission.last_name }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Photo ID Name</dt>
                <dd class="text-sm font-medium">{{ submission.photo_id_name }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Email</dt>
                <dd class="text-sm font-medium">{{ submission.email }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Phone</dt>
                <dd class="text-sm font-medium">{{ submission.phone }}</dd>
              </div>
              <div v-if="submission.driving_license_photo" class="sm:col-span-2">
                <dt class="text-sm text-gray-500 mb-2">Driving Licence Front Side Photo</dt>
                <dd>
                  <a :href="`/storage/${submission.driving_license_photo}`" target="_blank" class="block">
                    <img :src="`/storage/${submission.driving_license_photo}`" alt="Driving License" class="max-w-sm h-40 object-cover rounded-lg border hover:opacity-90 transition cursor-pointer" />
                  </a>
                  <a :href="`/storage/${submission.driving_license_photo}`" target="_blank" class="inline-flex items-center gap-1 text-xs text-primary hover:underline mt-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    View Full Image
                  </a>
                </dd>
              </div>
              <div v-if="submission.user">
                <dt class="text-sm text-gray-500">Registered User</dt>
                <dd class="text-sm font-medium">
                  <Link :href="route('admin.subscribers.show', submission.user.id)" class="text-primary hover:underline">
                    {{ submission.user.name }} (#{{ submission.user.id }})
                  </Link>
                </dd>
              </div>
            </dl>
          </div>

          <!-- Package & Payment -->
          <div class="bg-white rounded-md border p-6">
            <h2 class="text-lg font-semibold mb-4">Package & Payment</h2>
            <dl class="grid sm:grid-cols-2 gap-4">
              <div>
                <dt class="text-sm text-gray-500">Package</dt>
                <dd class="text-sm font-medium">{{ submission.package?.title || 'N/A' }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Original Price</dt>
                <dd class="text-sm font-medium">{{ formatPrice(submission.original_price) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Discount Applied</dt>
                <dd class="text-sm font-medium text-green-600">-{{ formatPrice(submission.discount_applied) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Price Paid</dt>
                <dd class="text-lg font-bold">{{ formatPrice(submission.price_paid) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-gray-500">Payment Status</dt>
                <dd>
                  <span :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                    getPaymentStatusClass(submission.payment_status)
                  ]">
                    {{ submission.payment_status }}
                  </span>
                </dd>
              </div>
              <div v-if="submission.payment_id">
                <dt class="text-sm text-gray-500">Payment ID</dt>
                <dd class="text-sm font-mono">{{ submission.payment_id }}</dd>
              </div>
              <div v-if="submission.paid_at">
                <dt class="text-sm text-gray-500">Paid At</dt>
                <dd class="text-sm">{{ formatDate(submission.paid_at) }}</dd>
              </div>
            </dl>
          </div>

          <!-- Admin Note (visible to user) -->
          <div v-if="submission.admin_note" class="bg-white rounded-md border p-6">
            <h2 class="text-lg font-semibold mb-4">Current Note (Visible to User)</h2>
            <div class="bg-gray-50 rounded p-4 text-sm">
              {{ submission.admin_note }}
            </div>
          </div>

          <!-- Status History -->
          <div class="bg-white rounded-md border p-6">
            <h2 class="text-lg font-semibold mb-4">Status History</h2>
            <div v-if="submission.status_histories?.length" class="space-y-4">
              <div 
                v-for="history in submission.status_histories" 
                :key="history.id" 
                class="border-l-4 pl-4 py-2"
                :class="{
                  'border-yellow-400': history.new_status === 'pending',
                  'border-blue-400': history.new_status === 'in_progress',
                  'border-green-400': history.new_status === 'completed',
                  'border-red-400': history.new_status === 'rejected',
                }"
              >
                <div class="flex items-center gap-2">
                  <span :class="[
                    'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
                    getStatusClass(history.new_status)
                  ]">
                    {{ statusOptions[history.new_status] || history.new_status }}
                  </span>
                  <span v-if="history.old_status" class="text-xs text-gray-400">
                    from {{ statusOptions[history.old_status] || history.old_status }}
                  </span>
                </div>
                <p v-if="history.note" class="mt-1 text-sm text-gray-700">{{ history.note }}</p>
                <div class="mt-1 text-xs text-gray-500">
                  {{ formatDate(history.created_at) }}
                  <span v-if="history.changed_by_user">by {{ history.changed_by_user.name }}</span>
                </div>
              </div>
            </div>
            <p v-else class="text-sm text-gray-500">No status changes recorded yet.</p>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Status Card -->
          <div class="bg-white rounded-md border p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-2">Current Status</h3>
            <span :class="[
              'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium',
              getStatusClass(submission.status)
            ]">
              {{ statusOptions[submission.status] || submission.status }}
            </span>
          </div>

          <!-- Refund Info -->
          <div v-if="submission.refund_status" class="bg-white rounded-md border p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-2">Refund Status</h3>
            <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium bg-purple-100 text-purple-800 capitalize">
              {{ submission.refund_status }}
            </span>
            <p v-if="submission.refund_reason" class="mt-2 text-sm text-gray-600">{{ submission.refund_reason }}</p>
            <p v-if="submission.refunded_at" class="mt-1 text-xs text-gray-500">Refunded: {{ formatDate(submission.refunded_at) }}</p>
          </div>

          <!-- Quick Actions -->
          <div class="bg-white rounded-md border p-6">
            <h3 class="text-sm font-medium text-gray-500 mb-3">Quick Actions</h3>
            <div class="space-y-2">
              <button 
                @click="openStatusModal" 
                class="w-full rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90"
              >
                Update Status
              </button>
              <a 
                :href="`mailto:${submission.email}`" 
                class="block w-full rounded border border-gray-300 px-4 py-2 text-sm text-center hover:bg-gray-50"
              >
                Email Customer
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Status Update Modal -->
      <div v-if="showStatusModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
          <div class="flex items-center justify-between p-4 border-b">
            <h3 class="text-lg font-semibold">Update Status</h3>
            <button @click="showStatusModal = false" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
          <form @submit.prevent="submitStatusChange" class="p-4 space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
              <select 
                v-model="statusForm.status" 
                class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
              >
                <option v-for="(label, value) in statusOptions" :key="value" :value="value">{{ label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Note (visible to user)</label>
              <textarea 
                v-model="statusForm.note" 
                rows="4" 
                placeholder="Add a note about this status change..."
                class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary"
              ></textarea>
              <p class="text-xs text-gray-500 mt-1">This note will be sent to the customer via email and displayed in their dashboard.</p>
            </div>
            <div class="flex justify-end gap-2 pt-4">
              <button 
                type="button" 
                @click="showStatusModal = false" 
                class="rounded border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50"
              >
                Cancel
              </button>
              <button 
                type="submit" 
                :disabled="statusForm.processing"
                class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90 disabled:opacity-50"
              >
                <span v-if="statusForm.processing">Updating...</span>
                <span v-else>Update Status</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
