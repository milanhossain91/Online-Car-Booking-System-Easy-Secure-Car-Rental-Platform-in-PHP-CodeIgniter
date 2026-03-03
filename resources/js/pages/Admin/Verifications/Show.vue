<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import type { BreadcrumbItem } from '@/types'

const props = defineProps<{
  verification: any
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Verifications', href: '/admin/verifications' },
  { title: `Verification #${props.verification.id}`, href: '#' },
]

const showApproveModal = ref(false)
const showRejectModal = ref(false)

// Separate forms for face vs license/insurance
const isFaceVerification = props.verification.type === 'face'

const approveForm = useForm({
  status: 'success',
  admin_message: '',
  verification_data: isFaceVerification ? {
    face_data: {
      confidence_score: 0,
      face_match_percentage: 0,
      liveness_check: 'passed',
      quality_score: 0,
    },
    checks: [
      { label: 'Document Quality', status: 'passed' },
      { label: 'Liveness Check', status: 'passed' },
      { label: 'Face Match', status: 'passed' },
      { label: 'Fraud Detection', status: 'clear' },
    ],
  } : {
    policy: {
      policy_number: '',
      provider: '',
      insured_name: '',
      coverage: '',
      effective_date: '',
      expiration_date: '',
      premium: 0,
      currency: 'USD',
      status: 'Active',
    },
    checks: [
      { label: 'Document OCR', status: 'passed' },
      { label: 'Policy Lookup', status: 'passed' },
      { label: 'Fraud Signals', status: 'clear' },
      { label: 'Name Match', status: 'passed' },
    ],
  },
})

const rejectForm = useForm({
  status: 'fail',
  admin_message: '',
  verification_data: null,
})

const getStatusBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    success: 'bg-green-100 text-green-800',
    fail: 'bg-red-100 text-red-800',
  }
  return classes[status?.toLowerCase()] || 'bg-gray-100 text-gray-800'
}

const markAsProcessing = () => {
  router.put(route('admin.verifications.update', props.verification.id), {
    status: 'processing',
  }, {
    preserveState: false,
  })
}

const submitApproval = () => {
  approveForm.put(route('admin.verifications.update', props.verification.id), {
    onSuccess: () => {
      showApproveModal.value = false
    },
  })
}

const submitRejection = () => {
  rejectForm.put(route('admin.verifications.update', props.verification.id), {
    onSuccess: () => {
      showRejectModal.value = false
    },
  })
}
</script>

<template>
  <Head :title="`Verification #${verification.id}`" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-semibold">Verification Request #{{ verification.id }}</h1>
          <p class="text-sm text-gray-600 mt-1">{{ verification.type_name }}</p>
        </div>
        <div class="flex items-center gap-3">
          <span :class="['inline-flex items-center rounded-full px-3 py-1 text-sm font-medium', getStatusBadgeClass(verification.status)]">
            {{ verification.status.charAt(0).toUpperCase() + verification.status.slice(1) }}
          </span>
          <Link :href="route('admin.verifications.index')" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-2"></i>Back to List
          </Link>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- User Information -->
          <div class="bg-white rounded-lg border p-6">
            <h2 class="text-lg font-semibold mb-4">User Information</h2>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-sm text-gray-500">Name</p>
                <p class="font-medium">{{ verification.user.name }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Email</p>
                <p class="font-medium">{{ verification.user.email }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">User ID</p>
                <p class="font-medium">#{{ verification.user.id }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Subscription Status</p>
                <p class="font-medium">{{ verification.subscription?.status || 'N/A' }}</p>
              </div>
            </div>
          </div>

          <!-- Document Preview -->
          <div class="bg-white rounded-lg border p-6">
            <h2 class="text-lg font-semibold mb-4">Uploaded Documents</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div v-if="verification.file_url">
                <p class="text-sm text-gray-500 mb-2">Front / Main Document</p>
                <img :src="verification.file_url" alt="Document Front" class="w-full rounded-lg border" />
                <a 
                  :href="route('admin.verifications.download', [verification.id, 'front'])" 
                  class="mt-2 inline-flex items-center text-sm text-primary hover:underline"
                  target="_blank"
                >
                  <i class="fas fa-download mr-2"></i>Download
                </a>
              </div>
              <div v-if="verification.file_url_back">
                <p class="text-sm text-gray-500 mb-2">Back Document</p>
                <img :src="verification.file_url_back" alt="Document Back" class="w-full rounded-lg border" />
                <a 
                  :href="route('admin.verifications.download', [verification.id, 'back'])" 
                  class="mt-2 inline-flex items-center text-sm text-primary hover:underline"
                  target="_blank"
                >
                  <i class="fas fa-download mr-2"></i>Download
                </a>
              </div>
            </div>
          </div>

          <!-- Verification Data (if processed) -->
          <div v-if="verification.verification_data" class="bg-white rounded-lg border p-6">
            <h2 class="text-lg font-semibold mb-4">Verification Results</h2>
            
            <!-- Face Verification Data -->
            <div v-if="verification.verification_data.face_data" class="space-y-3">
              <h3 class="font-medium">Face Verification Data</h3>
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <p class="text-gray-500">Confidence Score</p>
                  <p class="font-medium">{{ verification.verification_data.face_data.confidence_score }}%</p>
                </div>
                <div>
                  <p class="text-gray-500">Face Match</p>
                  <p class="font-medium">{{ verification.verification_data.face_data.face_match_percentage }}%</p>
                </div>
                <div>
                  <p class="text-gray-500">Quality Score</p>
                  <p class="font-medium">{{ verification.verification_data.face_data.quality_score }}%</p>
                </div>
                <div>
                  <p class="text-gray-500">Liveness Check</p>
                  <p class="font-medium capitalize">{{ verification.verification_data.face_data.liveness_check }}</p>
                </div>
              </div>
            </div>

            <!-- Policy Information (License/Insurance) -->
            <div v-if="verification.verification_data.policy" class="space-y-3">
              <h3 class="font-medium">Policy Information</h3>
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div v-for="(value, key) in verification.verification_data.policy" :key="key">
                  <p class="text-gray-500">{{ String(key).split('_').map((w: string) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') }}</p>
                  <p class="font-medium">{{ value }}</p>
                </div>
              </div>
            </div>
            <div v-if="verification.verification_data.checks" class="mt-4">
              <h3 class="font-medium mb-2">Checks</h3>
              <div class="space-y-2">
                <div v-for="(check, index) in verification.verification_data.checks" :key="index" class="flex items-center justify-between text-sm">
                  <span>{{ check.label }}</span>
                  <span :class="['px-2 py-0.5 rounded text-xs font-medium', getStatusBadgeClass(check.status)]">
                    {{ check.status }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Admin Message -->
          <div v-if="verification.admin_message" class="bg-white rounded-lg border p-6">
            <h2 class="text-lg font-semibold mb-4">Admin Message</h2>
            <p class="text-gray-700">{{ verification.admin_message }}</p>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Timeline -->
          <div class="bg-white rounded-lg border p-6">
            <h2 class="text-lg font-semibold mb-4">Timeline</h2>
            <div class="space-y-4">
              <div>
                <p class="text-sm text-gray-500">Submitted</p>
                <p class="font-medium">{{ verification.submitted_at }}</p>
              </div>
              <div v-if="verification.processed_at">
                <p class="text-sm text-gray-500">Processed</p>
                <p class="font-medium">{{ verification.processed_at }}</p>
              </div>
              <div v-if="verification.processed_by">
                <p class="text-sm text-gray-500">Processed By</p>
                <p class="font-medium">{{ verification.processed_by.name }}</p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="bg-white rounded-lg border p-6" v-if="verification.status === 'pending' || verification.status === 'processing'">
            <h2 class="text-lg font-semibold mb-4">Actions</h2>
            <div class="space-y-3">
              <button 
                v-if="verification.status === 'pending'"
                @click="markAsProcessing"
                class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"
              >
                <i class="fas fa-hourglass-half mr-2"></i>
                Mark as Processing
              </button>
              <button 
                @click="showApproveModal = true"
                class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition"
              >
                <i class="fas fa-check-circle mr-2"></i>
                Approve Verification
              </button>
              <button 
                @click="showRejectModal = true"
                class="w-full px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition"
              >
                <i class="fas fa-times-circle mr-2"></i>
                Reject Verification
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Approve Modal -->
    <Teleport to="body">
      <div v-if="showApproveModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="showApproveModal = false">
        <div class="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
          <div class="sticky top-0 bg-white border-b px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold">Approve Verification</h2>
            <button @click="showApproveModal = false" class="text-gray-400 hover:text-gray-600">
              <i class="fas fa-times text-xl"></i>
            </button>
          </div>
          
          <form @submit.prevent="submitApproval" class="p-6 space-y-4">
            <!-- Face Verification Fields -->
            <template v-if="isFaceVerification">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium mb-2">Confidence Score (%)</label>
                  <input v-model.number="approveForm.verification_data.face_data.confidence_score" type="number" min="0" max="100" step="0.1" class="w-full border rounded px-3 py-2" required />
                  <p class="text-xs text-gray-500 mt-1">Overall confidence in face verification</p>
                </div>
                <div>
                  <label class="block text-sm font-medium mb-2">Face Match (%)</label>
                  <input v-model.number="approveForm.verification_data.face_data.face_match_percentage" type="number" min="0" max="100" step="0.1" class="w-full border rounded px-3 py-2" required />
                  <p class="text-xs text-gray-500 mt-1">Face matching accuracy</p>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium mb-2">Quality Score (%)</label>
                  <input v-model.number="approveForm.verification_data.face_data.quality_score" type="number" min="0" max="100" step="0.1" class="w-full border rounded px-3 py-2" required />
                  <p class="text-xs text-gray-500 mt-1">Image quality assessment</p>
                </div>
                <div>
                  <label class="block text-sm font-medium mb-2">Liveness Check</label>
                  <select v-model="approveForm.verification_data.face_data.liveness_check" class="w-full border rounded px-3 py-2" required>
                    <option value="passed">Passed</option>
                    <option value="failed">Failed</option>
                    <option value="warning">Warning</option>
                  </select>
                  <p class="text-xs text-gray-500 mt-1">Real person detection</p>
                </div>
              </div>
            </template>

            <!-- License/Insurance Policy Fields -->
            <template v-else>
              <div>
                <label class="block text-sm font-medium mb-2">Policy Number</label>
                <input v-model="approveForm.verification_data.policy.policy_number" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
            
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium mb-2">Provider</label>
                <input v-model="approveForm.verification_data.policy.provider" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
              <div>
                <label class="block text-sm font-medium mb-2">Insured Name</label>
                <input v-model="approveForm.verification_data.policy.insured_name" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium mb-2">Coverage</label>
                <input v-model="approveForm.verification_data.policy.coverage" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
              <div>
                <label class="block text-sm font-medium mb-2">Status</label>
                <input v-model="approveForm.verification_data.policy.status" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium mb-2">Effective Date</label>
                <input v-model="approveForm.verification_data.policy.effective_date" type="date" class="w-full border rounded px-3 py-2" required />
              </div>
              <div>
                <label class="block text-sm font-medium mb-2">Expiration Date</label>
                <input v-model="approveForm.verification_data.policy.expiration_date" type="date" class="w-full border rounded px-3 py-2" required />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium mb-2">Premium</label>
                <input v-model="approveForm.verification_data.policy.premium" type="number" step="0.01" class="w-full border rounded px-3 py-2" required />
              </div>
              <div>
                <label class="block text-sm font-medium mb-2">Currency</label>
                <input v-model="approveForm.verification_data.policy.currency" type="text" class="w-full border rounded px-3 py-2" required />
              </div>
            </div>
            </template>

            <div>
              <label class="block text-sm font-medium mb-2">Message to User (Optional)</label>
              <textarea v-model="approveForm.admin_message" rows="3" class="w-full border rounded px-3 py-2" placeholder="Add any notes for the user..."></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
              <button type="button" @click="showApproveModal = false" class="px-4 py-2 border rounded hover:bg-gray-50">
                Cancel
              </button>
              <button type="submit" :disabled="approveForm.processing" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 disabled:opacity-50">
                <i v-if="approveForm.processing" class="fas fa-spinner fa-spin mr-2"></i>
                Approve & Send Email
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Reject Modal -->
    <Teleport to="body">
      <div v-if="showRejectModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="showRejectModal = false">
        <div class="bg-white rounded-lg max-w-md w-full">
          <div class="border-b px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold">Reject Verification</h2>
            <button @click="showRejectModal = false" class="text-gray-400 hover:text-gray-600">
              <i class="fas fa-times text-xl"></i>
            </button>
          </div>
          
          <form @submit.prevent="submitRejection" class="p-6 space-y-4">
            <div>
              <label class="block text-sm font-medium mb-2">Reason for Rejection</label>
              <textarea v-model="rejectForm.admin_message" rows="4" class="w-full border rounded px-3 py-2" placeholder="Explain why this verification was rejected..." required></textarea>
              <p class="text-xs text-gray-500 mt-1">This message will be sent to the user.</p>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
              <button type="button" @click="showRejectModal = false" class="px-4 py-2 border rounded hover:bg-gray-50">
                Cancel
              </button>
              <button type="submit" :disabled="rejectForm.processing" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 disabled:opacity-50">
                <i v-if="rejectForm.processing" class="fas fa-spinner fa-spin mr-2"></i>
                Reject & Send Email
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
