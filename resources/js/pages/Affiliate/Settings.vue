<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { computed } from 'vue'

const props = defineProps<{
  affiliate: {
    id: number
    payout_method: string | null
    payout_details: Record<string, any> | null
  }
  availableMethods: string[]
}>()

const methodForm = useForm({
  payout_method: props.affiliate.payout_method || '',
})

const detailsForm = useForm({
  paypal_email: props.affiliate.payout_details?.paypal_email || '',
  bank_name: props.affiliate.payout_details?.bank_name || '',
  account_name: props.affiliate.payout_details?.account_name || '',
  account_number: props.affiliate.payout_details?.account_number || '',
  routing_number: props.affiliate.payout_details?.routing_number || '',
  swift_code: props.affiliate.payout_details?.swift_code || '',
})

const selectedMethod = computed(() => methodForm.payout_method || props.affiliate.payout_method)

const updateMethod = () => {
  methodForm.put(route('affiliate.settings.update'))
}

const updateDetails = () => {
  detailsForm.put(route('affiliate.payout-details.update'))
}

const methodLabels: Record<string, string> = {
  bank_transfer: 'Bank Transfer',
  paypal: 'PayPal',
  check: 'Check',
  other: 'Other',
}
</script>

<template>
  <Head title="Settings" />
  <AffiliateLayout>
    <div class="space-y-6">
      <h1 class="text-2xl font-bold text-gray-900">Payout Settings</h1>

      <!-- Payout Method -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Payout Method</h2>
        <form @submit.prevent="updateMethod" class="space-y-4">
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <label 
              v-for="method in availableMethods" 
              :key="method"
              :class="[
                'flex items-center gap-3 p-4 border rounded-lg cursor-pointer transition',
                methodForm.payout_method === method ? 'border-sky-500 bg-sky-50' : 'border-gray-200 hover:border-gray-300'
              ]"
            >
              <input
                v-model="methodForm.payout_method"
                type="radio"
                :value="method"
                class="text-sky-600"
              />
              <span>{{ methodLabels[method] || method }}</span>
            </label>
          </div>
          <button
            type="submit"
            :disabled="methodForm.processing"
            class="px-4 py-2 bg-sky-600 text-white rounded-md hover:bg-sky-700 disabled:opacity-50"
          >
            {{ methodForm.processing ? 'Saving...' : 'Save Method' }}
          </button>
        </form>
      </div>

      <!-- PayPal Details -->
      <div v-if="selectedMethod === 'paypal'" class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">PayPal Details</h2>
        <form @submit.prevent="updateDetails" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">PayPal Email</label>
            <input
              v-model="detailsForm.paypal_email"
              type="email"
              required
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
            />
            <p v-if="detailsForm.errors.paypal_email" class="mt-1 text-sm text-red-600">
              {{ detailsForm.errors.paypal_email }}
            </p>
          </div>
          <button
            type="submit"
            :disabled="detailsForm.processing"
            class="px-4 py-2 bg-sky-600 text-white rounded-md hover:bg-sky-700 disabled:opacity-50"
          >
            {{ detailsForm.processing ? 'Saving...' : 'Save Details' }}
          </button>
        </form>
      </div>

      <!-- Bank Transfer Details -->
      <div v-if="selectedMethod === 'bank_transfer'" class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Bank Account Details</h2>
        <form @submit.prevent="updateDetails" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Bank Name</label>
              <input
                v-model="detailsForm.bank_name"
                type="text"
                required
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Account Name</label>
              <input
                v-model="detailsForm.account_name"
                type="text"
                required
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Account Number</label>
              <input
                v-model="detailsForm.account_number"
                type="text"
                required
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Routing Number</label>
              <input
                v-model="detailsForm.routing_number"
                type="text"
                required
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">SWIFT/BIC (Optional)</label>
              <input
                v-model="detailsForm.swift_code"
                type="text"
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
          </div>
          <button
            type="submit"
            :disabled="detailsForm.processing"
            class="px-4 py-2 bg-sky-600 text-white rounded-md hover:bg-sky-700 disabled:opacity-50"
          >
            {{ detailsForm.processing ? 'Saving...' : 'Save Bank Details' }}
          </button>
        </form>
      </div>
    </div>
  </AffiliateLayout>
</template>
