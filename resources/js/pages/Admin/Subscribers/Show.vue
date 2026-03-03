<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { BreadcrumbItem } from '@/types'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'
import RichTextEditor from '@/components/RichTextEditor.vue'
import axios from 'axios'

interface Email {
  id: number
  from_email: string
  to_email: string
  subject: string
  body: string
  sent_at: string
}

interface Verification {
  id: number
  filename: string
  thumbnail: string
  thumbnail_back?: string
  verified_at: string
  timestamp: string
  status: string
  file_path: string
  file_path_back?: string
}

interface VerificationDetail {
  id: number
  filename: string
  thumbnail: string
  thumbnail_back?: string
  verified_at: string
  verified: boolean
  file_path: string
  file_path_back?: string
  policy: {
    policy_number: string
    provider: string
    insured_name: string
    coverage: string
    effective_date: string
    expiration_date: string
    premium: number
    currency: string
    status: string
  }
  checks: Array<{
    label: string
    status: string
  }>
}

interface BackgroundCheck {
  id: number
  reference_number: string
  package_title: string
  status: string
  status_label: string
  payment_status: string
  price_paid: number
  created_at: string
  admin_note: string | null
}

const props = defineProps<{
  user: { id: number; name: string; email: string; phone: string; address: string },
  subscription: any | null,
  invoices: any[] | undefined,
  emails: Email[] | undefined,
  verifications: Verification[] | undefined,
  backgroundChecks: BackgroundCheck[] | undefined,
  defaultFromEmail: string,
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Subscribers', href: '/admin/subscribers' },
  { title: props.user?.name || 'Subscriber', href: '#' },
]

// Email modal state
const showEmailModal = ref(false)
const emailForm = useForm({
  from_email: props.defaultFromEmail || '',
  to_email: props.user?.email || '',
  subject: '',
  body: '',
})

const sendEmail = () => {
  emailForm.post(route('admin.subscribers.send-email', props.user.id), {
    preserveScroll: true,
    onSuccess: () => {
      showEmailModal.value = false
      emailForm.reset()
      emailForm.from_email = props.defaultFromEmail || ''
      emailForm.to_email = props.user?.email || ''
    },
  })
}

// Email detail modal state
const showEmailDetailModal = ref(false)
const selectedEmail = ref<Email | null>(null)

const viewEmail = (email: Email) => {
  selectedEmail.value = email
  showEmailDetailModal.value = true
}

const closeEmailDetail = () => {
  showEmailDetailModal.value = false
  selectedEmail.value = null
}

// Tab state
const activeTab = ref<'verifications' | 'emails' | 'background_checks'>('verifications')

const getBgCheckStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    in_progress: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

const getPaymentStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    paid: 'bg-green-100 text-green-800',
    pending: 'bg-yellow-100 text-yellow-800',
    failed: 'bg-red-100 text-red-800',
    refunded: 'bg-purple-100 text-purple-800',
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

// Verification modal state
const showVerificationModal = ref(false)
const selectedVerification = ref<VerificationDetail | null>(null)
const loadingVerification = ref(false)

// Invoice modal state
const showInvoiceModal = ref(false)
const selectedInvoice = ref<any>(null)

const viewInvoice = (invoice: any) => {
  selectedInvoice.value = invoice
  showInvoiceModal.value = true
}

const closeInvoiceModal = () => {
  showInvoiceModal.value = false
  selectedInvoice.value = null
}

const viewVerification = async (verification: Verification) => {
  loadingVerification.value = true
  try {
    const response = await axios.get(`/admin/subscribers/${props.user.id}/verifications/${verification.id}`)
    selectedVerification.value = response.data
    showVerificationModal.value = true
  } catch (error) {
    console.error('Failed to load verification details:', error)
    alert('Failed to load verification details. Please try again.')
  } finally {
    loadingVerification.value = false
  }
}

const closeVerificationModal = () => {
  showVerificationModal.value = false
  selectedVerification.value = null
}

const getStatusBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    passed: 'bg-green-100 text-green-800',
    clear: 'bg-blue-100 text-blue-800',
    failed: 'bg-red-100 text-red-800',
    pending: 'bg-yellow-100 text-yellow-800',
  }
  return classes[status.toLowerCase()] || 'bg-gray-100 text-gray-800'
}
</script>

<template>

  <Head :title="`Subscriber - ${user?.name || ''}`" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-start justify-between">
        <div>
          <h1 class="text-xl font-semibold">{{ user.name }}</h1>
          <p class="text-gray-600">{{ user.email }}</p>
          <p class="text-gray-600">{{ user.phone }}</p>
          <p class="text-gray-600">{{ user.address }}</p>
        </div>
        <div class="flex gap-2">
          <button @click="showEmailModal = true"
            class="rounded border bg-blue-600 text-white px-4 py-1.5 hover:bg-blue-700">
            Send Mail
          </button>
          <Link :href="route('admin.subscribers.login-as', user.id)" method="post" as="button"
            class="rounded border bg-green-600 text-white px-4 py-1.5 hover:bg-green-700">
            Login as User
          </Link>
          <Link :href="route('admin.subscribers.index')" class="rounded border px-3 py-1.5">Back</Link>
        </div>
      </div>

      <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded border bg-white p-4">
          <h2 class="mb-3 text-base font-semibold">Subscription</h2>
          <div v-if="subscription" class="space-y-1 text-sm">
            <div><span class="text-gray-500">Status:</span> {{ subscription.status }}</div>
            <div><span class="text-gray-500">Plan:</span> {{ subscription.plan }}</div>
            <div><span class="text-gray-500">Period:</span> {{ subscription.period.start }} → {{ subscription.period.end
              }}</div>
            <div><span class="text-gray-500">Included:</span> {{ subscription.included }}</div>
            <div><span class="text-gray-500">Used:</span> {{ subscription.used }}</div>
            <div><span class="text-gray-500">Price (monthly):</span> ${{ subscription.priceMonthly.toFixed(2) }}</div>
          </div>
          <div v-else class="text-sm text-gray-600">No active subscription.</div>
        </div>

        <div class="rounded border bg-white p-4">
          <h2 class="mb-3 text-base font-semibold">Recent Invoices</h2>
          <div class="overflow-x-auto rounded-md border bg-white">
            <table class="min-w-full divide-y">
              <thead>
                <tr class="text-left">
                  <th class="px-4 py-2">Number</th>
                  <th class="px-4 py-2">Status</th>
                  <th class="px-4 py-2">Total</th>
                  <th class="px-4 py-2">Issued</th>
                </tr>
              </thead>
              <tbody class="divide-y">
                <tr v-for="inv in invoices" :key="inv.number" @click="viewInvoice(inv)"
                  class="hover:bg-gray-50 cursor-pointer transition">
                  <td class="px-4 py-3 font-medium">{{ inv.number }}</td>
                  <td class="px-4 py-3">
                    <span :class="[
                      'inline-flex items-center rounded-full px-2 py-1 text-xs font-medium',
                      inv.status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'
                    ]">
                      {{ inv.status }}
                    </span>
                  </td>
                  <td class="px-4 py-3 font-semibold">${{ inv.total.toFixed(2) }}</td>
                  <td class="px-4 py-3 text-gray-600">{{ inv.issued_at_formatted || inv.issued_at }}</td>
                </tr>
                <tr v-if="!invoices || invoices.length === 0">
                  <td colspan="4" class="px-4 py-6 text-center text-gray-500">No invoices</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tabbed History Section -->
      <div class="rounded border bg-white overflow-hidden">
        <!-- Tab Navigation -->
        <div class="border-b bg-gray-50">
          <nav class="flex -mb-px">
            <button @click="activeTab = 'verifications'" :class="[
              'relative px-6 py-3 text-sm font-medium transition-colors',
              activeTab === 'verifications'
                ? 'text-blue-600 border-b-2 border-blue-600 bg-white'
                : 'text-gray-600 hover:text-gray-800 hover:bg-gray-100'
            ]">
              <span class="flex items-center gap-2">
                Verification History
                <span :class="[
                  'inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold',
                  activeTab === 'verifications'
                    ? 'bg-blue-100 text-blue-700'
                    : 'bg-gray-200 text-gray-700'
                ]">
                  {{ verifications?.length || 0 }}
                </span>
              </span>
            </button>
            <button @click="activeTab = 'emails'" :class="[
              'relative px-6 py-3 text-sm font-medium transition-colors',
              activeTab === 'emails'
                ? 'text-blue-600 border-b-2 border-blue-600 bg-white'
                : 'text-gray-600 hover:text-gray-800 hover:bg-gray-100'
            ]">
              <span class="flex items-center gap-2">
                Email History
                <span :class="[
                  'inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold',
                  activeTab === 'emails'
                    ? 'bg-blue-100 text-blue-700'
                    : 'bg-gray-200 text-gray-700'
                ]">
                  {{ emails?.length || 0 }}
                </span>
              </span>
            </button>
            <button @click="activeTab = 'background_checks'" :class="[
              'relative px-6 py-3 text-sm font-medium transition-colors',
              activeTab === 'background_checks'
                ? 'text-blue-600 border-b-2 border-blue-600 bg-white'
                : 'text-gray-600 hover:text-gray-800 hover:bg-gray-100'
            ]">
              <span class="flex items-center gap-2">
                Background Checks
                <span :class="[
                  'inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold',
                  activeTab === 'background_checks'
                    ? 'bg-blue-100 text-blue-700'
                    : 'bg-gray-200 text-gray-700'
                ]">
                  {{ backgroundChecks?.length || 0 }}
                </span>
              </span>
            </button>
          </nav>
        </div>

        <!-- Tab Content -->
        <div class="p-4">
          <!-- Verification History Tab -->
          <div v-show="activeTab === 'verifications'">
            <div v-if="verifications && verifications.length > 0" class="space-y-2">
              <div v-for="verification in verifications" :key="verification.id" @click="viewVerification(verification)"
                class="p-3 border rounded hover:bg-gray-50 cursor-pointer transition flex items-center gap-3">
                <img :src="verification.thumbnail" :alt="verification.filename"
                  class="h-12 w-12 rounded object-cover flex-shrink-0" />
                <div class="flex-1 min-w-0">
                  <h3 class="font-medium text-sm truncate">{{ verification.filename }}</h3>
                  <p class="text-xs text-gray-500 mt-1">Verified on {{ verification.verified_at }}</p>
                </div>
                <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">
                  {{ verification.status }}
                </span>
              </div>
            </div>
            <div v-else class="text-sm text-gray-500 text-center py-12">
              <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
              <p>No verifications yet</p>
            </div>
          </div>

          <!-- Email History Tab -->
          <div v-show="activeTab === 'emails'">
            <div v-if="emails && emails.length > 0" class="space-y-2">
              <div v-for="email in emails" :key="email.id" @click="viewEmail(email)"
                class="p-3 border rounded hover:bg-gray-50 cursor-pointer transition">
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <h3 class="font-medium text-sm">{{ email.subject }}</h3>
                    <p class="text-xs text-gray-500 mt-1">To: {{ email.to_email }}</p>
                  </div>
                  <span class="text-xs text-gray-400">{{ new Date(email.sent_at).toLocaleString() }}</span>
                </div>
              </div>
            </div>
            <div v-else class="text-sm text-gray-500 text-center py-12">
              <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
              <p>No emails sent yet</p>
            </div>
          </div>

          <!-- Background Checks Tab -->
          <div v-show="activeTab === 'background_checks'">
            <div v-if="backgroundChecks && backgroundChecks.length > 0" class="space-y-2">
              <Link v-for="check in backgroundChecks" :key="check.id" :href="`/admin/background-checkings/${check.id}`"
                class="p-3 border rounded hover:bg-gray-50 cursor-pointer transition block">
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <div class="flex items-center gap-2">
                      <span class="font-mono text-sm font-medium text-blue-600">{{ check.reference_number }}</span>
                      <span
                        :class="['px-2 py-0.5 rounded-full text-xs font-medium', getBgCheckStatusClass(check.status)]">
                        {{ check.status_label }}
                      </span>
                      <span
                        :class="['px-2 py-0.5 rounded-full text-xs font-medium capitalize', getPaymentStatusClass(check.payment_status)]">
                        {{ check.payment_status }}
                      </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">{{ check.package_title }} • ${{ check.price_paid.toFixed(2) }}
                    </p>
                  </div>
                  <span class="text-xs text-gray-400">{{ check.created_at }}</span>
                </div>
                <p v-if="check.admin_note"
                  class="mt-2 text-xs text-gray-600 bg-gray-50 p-2 rounded border-l-2 border-blue-400">
                  {{ check.admin_note }}
                </p>
              </Link>
            </div>
            <div v-else class="text-sm text-gray-500 text-center py-12">
              <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
              <p>No background checks yet</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Send Email Modal -->
    <Dialog v-model:open="showEmailModal">
      <DialogContent class="max-w-3xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Send Email to {{ user.name }}</DialogTitle>
        </DialogHeader>

        <form @submit.prevent="sendEmail" class="space-y-4">
          <div>
            <label class="block text-sm font-medium mb-1">From Email</label>
            <input v-model="emailForm.from_email" type="email" required class="w-full border rounded px-3 py-2 text-sm"
              :class="{ 'border-red-500': emailForm.errors.from_email }" />
            <p v-if="emailForm.errors.from_email" class="text-red-500 text-xs mt-1">{{ emailForm.errors.from_email }}
            </p>
          </div>

          <div>
            <label class="block text-sm font-medium mb-1">To Email</label>
            <input v-model="emailForm.to_email" type="email" required class="w-full border rounded px-3 py-2 text-sm"
              :class="{ 'border-red-500': emailForm.errors.to_email }" />
            <p v-if="emailForm.errors.to_email" class="text-red-500 text-xs mt-1">{{ emailForm.errors.to_email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium mb-1">Subject</label>
            <input v-model="emailForm.subject" type="text" required class="w-full border rounded px-3 py-2 text-sm"
              :class="{ 'border-red-500': emailForm.errors.subject }" />
            <p v-if="emailForm.errors.subject" class="text-red-500 text-xs mt-1">{{ emailForm.errors.subject }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium mb-1">Body</label>
            <RichTextEditor v-model="emailForm.body" placeholder="Write your email message..." min-height="250px" />
            <p v-if="emailForm.errors.body" class="text-red-500 text-xs mt-1">{{ emailForm.errors.body }}</p>
          </div>

          <DialogFooter>
            <button type="button" @click="showEmailModal = false" class="px-4 py-2 border rounded text-sm"
              :disabled="emailForm.processing">
              Cancel
            </button>
            <button type="submit"
              class="px-4 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700 disabled:opacity-50"
              :disabled="emailForm.processing">
              {{ emailForm.processing ? 'Sending...' : 'Send Email' }}
            </button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Email Detail Modal -->
    <Dialog v-model:open="showEmailDetailModal">
      <DialogContent class="max-w-3xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Email Details</DialogTitle>
        </DialogHeader>

        <div v-if="selectedEmail" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-600">From</label>
            <p class="text-sm">{{ selectedEmail.from_email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-600">To</label>
            <p class="text-sm">{{ selectedEmail.to_email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-600">Subject</label>
            <p class="text-sm">{{ selectedEmail.subject }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-600">Sent At</label>
            <p class="text-sm">{{ new Date(selectedEmail.sent_at).toLocaleString() }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-600 mb-2">Body</label>
            <div class="border rounded p-4 bg-gray-50" v-html="selectedEmail.body"></div>
          </div>
        </div>

        <DialogFooter>
          <button @click="closeEmailDetail" class="px-4 py-2 border rounded text-sm">
            Close
          </button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Verification Detail Modal -->
    <Dialog v-model:open="showVerificationModal">
      <DialogContent class="max-w-4xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Verification Details</DialogTitle>
        </DialogHeader>

        <div v-if="selectedVerification" class="space-y-6">
          <!-- File Info -->
          <div class="space-y-4">
            <div>
              <div class="flex gap-3">
                <div class="text-center">
                  <img :src="selectedVerification.thumbnail" :alt="selectedVerification.filename"
                    class="rounded-lg border" />
                  <p class="text-xs text-gray-500 mt-1">Front</p>
                </div>
                <div v-if="selectedVerification.thumbnail_back" class="text-center">
                  <img :src="selectedVerification.thumbnail_back" :alt="`${selectedVerification.filename} (Back)`"
                    class="rounded-lg border" />
                  <p class="text-xs text-gray-500 mt-1">Back</p>
                </div>
              </div>
            </div>
            <div class="flex items-start gap-4">

              <div class="flex-1">
                <h3 class="font-semibold text-lg mb-2">{{ selectedVerification.filename }}</h3>
                <p class="text-sm text-gray-600 mb-1">
                  <span class="font-medium">Verified:</span> {{ selectedVerification.verified_at }}
                </p>
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                      d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                      clip-rule="evenodd" />
                  </svg>
                  <span class="font-medium">Verified Successfully</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Policy Information -->
          <div class="border rounded-lg p-4 bg-gray-50">
            <h4 class="font-semibold mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
              Policy Information
            </h4>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-xs text-gray-500 mb-1">Policy Number</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.policy_number }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Provider</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.provider }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Insured Name</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.insured_name }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Coverage Type</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.coverage }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Effective Date</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.effective_date }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Expiration Date</p>
                <p class="text-sm font-medium">{{ selectedVerification.policy.expiration_date }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Premium</p>
                <p class="text-sm font-medium">
                  {{ selectedVerification.policy.currency }} {{ selectedVerification.policy.premium.toFixed(2) }}
                </p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Status</p>
                <p class="text-sm font-medium">
                  <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs">
                    {{ selectedVerification.policy.status }}
                  </span>
                </p>
              </div>
            </div>
          </div>

          <!-- Verification Checks -->
          <div class="border rounded-lg p-4">
            <h4 class="font-semibold mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              Verification Checks
            </h4>
            <div class="space-y-2">
              <div v-for="(check, index) in selectedVerification.checks" :key="index"
                class="flex items-center justify-between p-3 bg-gray-50 rounded">
                <span class="text-sm font-medium">{{ check.label }}</span>
                <span :class="[
                  'px-3 py-1 rounded-full text-xs font-medium',
                  getStatusBadgeClass(check.status)
                ]">
                  {{ check.status }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <DialogFooter>
          <button @click="closeVerificationModal" class="px-4 py-2 border rounded text-sm">
            Close
          </button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Invoice Detail Modal -->
    <Dialog :open="showInvoiceModal" @update:open="closeInvoiceModal">
      <DialogContent class="max-w-4xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle class="flex items-center gap-2">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Invoice Details
          </DialogTitle>
        </DialogHeader>

        <div v-if="selectedInvoice" class="space-y-6">
          <!-- Invoice Header -->
          <div class="border-b pb-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-sm text-gray-500 mb-1">Invoice Number</p>
                <p class="text-lg font-bold">{{ selectedInvoice.number }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 mb-1">Status</p>
                <span :class="[
                  'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium',
                  selectedInvoice.status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'
                ]">
                  {{ selectedInvoice.status }}
                </span>
              </div>
              <div>
                <p class="text-sm text-gray-500 mb-1">Total Amount</p>
                <p class="text-2xl font-bold text-blue-600">${{ selectedInvoice.total.toFixed(2) }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 mb-1">Issued Date</p>
                <p class="text-sm font-medium">{{ selectedInvoice.issued_at_formatted || selectedInvoice.issued_at }}
                </p>
              </div>
            </div>
          </div>

          <!-- Items -->
          <div v-if="selectedInvoice.items && selectedInvoice.items.length > 0"
            class="border rounded-lg p-4 bg-gray-50">
            <h4 class="font-semibold mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
              </svg>
              Invoice Items
            </h4>
            <div class="space-y-2">
              <div v-for="(item, idx) in selectedInvoice.items" :key="idx"
                class="flex justify-between p-3 bg-white rounded border">
                <div class="flex-1">
                  <p class="font-medium text-sm">{{ item.description }}</p>
                  <p class="text-xs text-gray-500 mt-1">{{ item.type }}</p>
                </div>
                <div class="text-right">
                  <p class="text-sm">{{ item.qty }} × ${{ item.unit.toFixed(2) }}</p>
                  <p class="font-bold text-blue-600">${{ item.amount.toFixed(2) }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Payment Information -->
          <div v-if="selectedInvoice.payments && selectedInvoice.payments.length > 0" class="border rounded-lg p-4">
            <h4 class="font-semibold mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
              </svg>
              Payment Information
            </h4>
            <div class="space-y-3">
              <div v-for="(payment, idx) in selectedInvoice.payments" :key="idx"
                class="grid grid-cols-3 gap-4 p-3 bg-gray-50 rounded">
                <div>
                  <p class="text-xs text-gray-500 mb-1">Provider</p>
                  <p class="font-medium text-sm">{{ payment.provider || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 mb-1">Amount</p>
                  <p class="font-bold text-green-600">${{ payment.amount.toFixed(2) }}</p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 mb-1">Paid At</p>
                  <p class="text-sm">{{ payment.paid_at_formatted || payment.paid_at || 'N/A' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- PayArc Charge Metadata -->
          <div v-if="selectedInvoice.metadata" class="border rounded-lg p-4 bg-blue-50">
            <h4 class="font-semibold mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              Transaction Details
            </h4>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
              <!-- Transaction ID -->
              <div v-if="selectedInvoice.metadata.id" class="bg-white p-3 rounded border">
                <p class="text-xs text-gray-500 mb-1">Transaction ID</p>
                <p class="font-mono text-xs font-medium break-all">{{ selectedInvoice.metadata.id }}</p>
              </div>

              <!-- Amount -->
              <div v-if="selectedInvoice.metadata.amount" class="bg-white p-3 rounded border">
                <p class="text-xs text-gray-500 mb-1">Charged Amount</p>
                <p class="font-bold text-lg text-green-600">${{ (selectedInvoice.metadata.amount / 100).toFixed(2) }}
                </p>
              </div>

              <!-- Status -->
              <div v-if="selectedInvoice.metadata.status" class="bg-white p-3 rounded border">
                <p class="text-xs text-gray-500 mb-1">Transaction Status</p>
                <span :class="[
                  'inline-flex items-center rounded-full px-2 py-1 text-xs font-medium',
                  selectedInvoice.metadata.status === 'settled' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'
                ]">
                  {{ selectedInvoice.metadata.status }}
                </span>
              </div>

              <!-- Card Info -->
              <div v-if="selectedInvoice.metadata.card?.data" class="bg-white p-3 rounded border col-span-2">
                <p class="text-xs text-gray-500 mb-2">Card Information</p>
                <div class="flex items-center gap-2">
                  <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                  </svg>
                  <div>
                    <p class="font-medium text-sm">
                      {{ selectedInvoice.metadata.card.data.brand || 'Card' }} •••• {{
                        selectedInvoice.metadata.card.data.last4digit }}
                    </p>
                    <p class="text-xs text-gray-500">
                      Exp: {{ selectedInvoice.metadata.card.data.exp_month }}/{{
                        selectedInvoice.metadata.card.data.exp_year }}
                    </p>
                  </div>
                </div>
              </div>

              <!-- Auth Code -->
              <div v-if="selectedInvoice.metadata.auth_code" class="bg-white p-3 rounded border">
                <p class="text-xs text-gray-500 mb-1">Auth Code</p>
                <p class="font-mono text-sm font-medium">{{ selectedInvoice.metadata.auth_code }}</p>
              </div>

              <!-- Customer Email -->
              <div v-if="selectedInvoice.metadata.customer_email" class="bg-white p-3 rounded border col-span-2">
                <p class="text-xs text-gray-500 mb-1">Customer Email</p>
                <p class="text-sm font-medium break-all">{{ selectedInvoice.metadata.customer_email }}</p>
              </div>

              <!-- Response Message -->
              <div v-if="selectedInvoice.metadata.host_response_message" class="bg-white p-3 rounded border col-span-3">
                <p class="text-xs text-gray-500 mb-1">Response</p>
                <p class="text-sm font-medium">{{ selectedInvoice.metadata.host_response_message }}</p>
              </div>
            </div>
          </div>
        </div>

        <DialogFooter>
          <button @click="closeInvoiceModal"
            class="px-4 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700 transition">
            Close
          </button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Loading Overlay -->
    <div v-if="loadingVerification" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 flex items-center gap-3">
        <svg class="animate-spin h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
          </path>
        </svg>
        <span class="text-sm">Loading verification details...</span>
      </div>
    </div>
  </AppLayout>
</template>