<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';

interface Verification {
  id: number;
  filename: string;
  thumbnail: string;
  thumbnail_back?: string;
  verified_at: string;
  timestamp: string;
  status: string;
  file_path: string;
  file_path_back?: string;
}

interface VerificationDetail {
  id: number;
  filename: string;
  thumbnail: string;
  thumbnail_back?: string;
  verified_at: string;
  processed_at?: string;
  verified: boolean;
  status: string;
  type?: string;
  type_name?: string;
  file_path: string;
  file_path_back?: string;
  admin_message?: string;
  can_retry?: boolean;
  face_data?: {
    confidence_score: number;
    face_match_percentage: number;
    quality_score: number;
    liveness_check: string;
  };
  policy?: {
    policy_number: string;
    provider: string;
    insured_name: string;
    coverage: string;
    effective_date: string;
    expiration_date: string;
    premium: number;
    currency: string;
    status: string;
  };
  checks?: Array<{
    label: string;
    status: string;
  }>;
}

const props = defineProps<{
  verifications: Verification[];
  pagination?: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  empty: boolean;
}>();

const view = ref<'grid' | 'list'>('grid');
const search = ref('');
const showModal = ref(false);
const selectedVerification = ref<VerificationDetail | null>(null);
const loading = ref(false);

const filtered = computed(() => 
  props.verifications.filter(v => 
    !search.value || v.filename.toLowerCase().includes(search.value.toLowerCase())
  )
);

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [{ title: 'Verification Library', href: '/application/library' }];

const viewDetails = async (verification: Verification) => {
  loading.value = true;
  try {
    const response = await axios.get(`/application/library/${verification.id}`);
    selectedVerification.value = response.data;
    showModal.value = true;
  } catch (error) {
    console.error('Failed to load verification details:', error);
    alert('Failed to load verification details. Please try again.');
  } finally {
    loading.value = false;
  }
};

const closeModal = () => {
  showModal.value = false;
  selectedVerification.value = null;
};

const getStatusBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    passed: 'bg-green-100 text-green-800',
    clear: 'bg-blue-100 text-blue-800',
    failed: 'bg-red-100 text-red-800',
    pending: 'bg-yellow-100 text-yellow-800',
    success: 'bg-green-100 text-green-800',
    fail: 'bg-red-100 text-red-800',
    processing: 'bg-blue-100 text-blue-800',
  };
  return classes[status.toLowerCase()] || 'bg-gray-100 text-gray-800';
};

const getVerificationBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    success: 'bg-green-100 text-green-800',
    fail: 'bg-red-100 text-red-800',
  };
  return classes[status.toLowerCase()] || 'bg-gray-100 text-gray-800';
};
</script>

<template>
  <Head title="Verification Library" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6 space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-2xl font-semibold">Verification Library</h1>
            <p class="text-sm text-gray-600 mt-1">View your verification history and results</p>
          </div>
          <div class="flex items-center gap-2">
            <input 
              v-model="search" 
              type="text" 
              placeholder="Search by filename..." 
              class="h-9 rounded border px-3 text-sm w-64"
            />
            <div class="ml-2 inline-flex overflow-hidden rounded border">
              <button 
                :class="['px-3 py-1 text-sm', view === 'grid' ? 'bg-gray-100' : '']" 
                @click="view = 'grid'"
              >
                Grid
              </button>
              <button 
                :class="['px-3 py-1 text-sm', view === 'list' ? 'bg-gray-100' : '']" 
                @click="view = 'list'"
              >
                List
              </button>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="empty || !filtered.length" class="rounded border p-10 text-center">
          <div class="text-gray-400 mb-2">
            <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </div>
          <p class="text-sm text-gray-600 mb-3">
            {{ empty ? 'No verification history yet' : 'No results found' }}
          </p>
          <a 
            :href="route('app.verification')" 
            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition"
          >
            Start Verification
          </a>
        </div>

        <!-- Grid View -->
        <div v-else-if="view === 'grid'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          <div 
            v-for="item in filtered" 
            :key="item.id" 
            class="group rounded-lg border bg-white hover:shadow-md transition cursor-pointer"
            @click="viewDetails(item)"
          >
            <div class="aspect-video w-full overflow-hidden rounded-t-lg bg-gray-100">
              <img 
                :src="item.thumbnail" 
                :alt="item.filename" 
                class="w-full h-full object-cover group-hover:scale-105 transition"
              />
            </div>
            <div class="p-3">
              <div class="truncate text-sm font-medium mb-1">{{ item.filename }}</div>
              <div class="flex items-center justify-between text-xs text-gray-500">
                <span>{{ item.verified_at }}</span>
                <span :class="['px-2 py-0.5 rounded font-medium', getVerificationBadgeClass(item.status)]">
                  {{ item.status.charAt(0).toUpperCase() + item.status.slice(1) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- List View -->
        <div v-else class="rounded-lg border bg-white overflow-hidden">
          <div class="divide-y">
            <div 
              v-for="item in filtered" 
              :key="item.id" 
              class="flex items-center justify-between p-4 hover:bg-gray-50 transition cursor-pointer"
              @click="viewDetails(item)"
            >
              <div class="flex items-center gap-4 min-w-0 flex-1">
                <img 
                  :src="item.thumbnail" 
                  :alt="item.filename" 
                  class="h-16 w-16 rounded object-cover flex-shrink-0"
                />
                <div class="min-w-0 flex-1">
                  <div class="truncate text-sm font-medium mb-1">{{ item.filename }}</div>
                  <div class="text-xs text-gray-500">
                    Verified on {{ item.verified_at }}
                  </div>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span :class="['px-3 py-1 rounded text-xs font-medium', getVerificationBadgeClass(item.status)]">
                  {{ item.status.charAt(0).toUpperCase() + item.status.slice(1) }}
                </span>
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="pagination && pagination.last_page > 1" class="flex justify-center gap-2 mt-6">
          <button 
            v-for="page in pagination.last_page" 
            :key="page"
            :class="[
              'px-3 py-1 rounded text-sm',
              page === pagination.current_page 
                ? 'bg-blue-600 text-white' 
                : 'bg-white border hover:bg-gray-50'
            ]"
            @click="() => router.visit(`/application/library?page=${page}`)"
          >
            {{ page }}
          </button>
        </div>
      </div>

      <!-- Modal for Verification Details -->
      <Teleport to="body">
        <div 
          v-if="showModal && selectedVerification" 
          class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
          @click.self="closeModal"
        >
          <div class="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="sticky top-0 bg-white border-b px-6 py-4 flex items-center justify-between">
              <h2 class="text-xl font-semibold">Verification Details</h2>
              <button 
                @click="closeModal"
                class="text-gray-400 hover:text-gray-600 transition"
              >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 space-y-6">
              <!-- File Info -->
              <div class="space-y-4">
                <div class="flex items-start gap-4">
                  <div class="flex gap-3">
                    <div class="text-center">
                      <img 
                        :src="selectedVerification.thumbnail" 
                        :alt="selectedVerification.filename"
                        class="rounded-lg border"
                      />
                      <p class="text-xs text-gray-500 mt-1">Front</p>
                    </div>
                    <div v-if="selectedVerification.thumbnail_back" class="text-center">
                      <img 
                        :src="selectedVerification.thumbnail_back" 
                        :alt="`${selectedVerification.filename} (Back)`"
                        class="rounded-lg border"
                      />
                      <p class="text-xs text-gray-500 mt-1">Back</p>
                    </div>
                  </div>
                  <div class="flex-1">
                    <h3 class="font-semibold text-lg mb-2">{{ selectedVerification.filename }}</h3>
                    <p class="text-sm text-gray-600 mb-1">
                      <span class="font-medium">Submitted:</span> {{ selectedVerification.verified_at }}
                    </p>
                    <p v-if="selectedVerification.processed_at" class="text-sm text-gray-600 mb-1">
                      <span class="font-medium">Processed:</span> {{ selectedVerification.processed_at }}
                    </p>
                    <div :class="['inline-flex items-center gap-2 px-3 py-1 rounded-full text-sm font-medium', getVerificationBadgeClass(selectedVerification.status)]">
                      <svg v-if="selectedVerification.status === 'success'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                      </svg>
                      <svg v-else-if="selectedVerification.status === 'pending'" class="w-4 h-4 animate-spin" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 3a7 7 0 100 14 7 7 0 000-14zm0-2a9 9 0 110 18 9 9 0 010-18z" opacity="0.3"></path>
                        <path d="M10 1a9 9 0 019 9h-2a7 7 0 00-7-7V1z"></path>
                      </svg>
                      <svg v-else-if="selectedVerification.status === 'fail'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                      </svg>
                      <span>{{ selectedVerification.status.charAt(0).toUpperCase() + selectedVerification.status.slice(1) }}</span>
                    </div>
                    <p v-if="selectedVerification.admin_message" class="mt-3 text-sm text-gray-700 bg-gray-50 p-3 rounded">
                      <span class="font-medium">Message from Admin:</span><br>
                      {{ selectedVerification.admin_message }}
                    </p>
                  </div>
                </div>
              </div>

              <!-- Face Verification Data -->
              <div v-if="selectedVerification.face_data" class="border rounded-lg p-4 bg-gray-50">
                <h4 class="font-semibold mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  Face Verification Results
                </h4>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-xs text-gray-500 mb-1">Confidence Score</p>
                    <p class="text-sm font-medium">{{ selectedVerification.face_data.confidence_score }}%</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 mb-1">Face Match</p>
                    <p class="text-sm font-medium">{{ selectedVerification.face_data.face_match_percentage }}%</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 mb-1">Quality Score</p>
                    <p class="text-sm font-medium">{{ selectedVerification.face_data.quality_score }}%</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 mb-1">Liveness Check</p>
                    <p class="text-sm font-medium capitalize">
                      <span :class="selectedVerification.face_data.liveness_check === 'passed' ? 'text-green-600' : 'text-red-600'">
                        {{ selectedVerification.face_data.liveness_check }}
                      </span>
                    </p>
                  </div>
                </div>
              </div>

              <!-- Policy Information (License/Insurance) -->
              <div v-if="selectedVerification.policy" class="border rounded-lg p-4 bg-gray-50">
                <h4 class="font-semibold mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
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
              <div v-if="selectedVerification.checks" class="border rounded-lg p-4">
                <h4 class="font-semibold mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  Verification Checks
                </h4>
                <div class="space-y-2">
                  <div 
                    v-for="(check, index) in selectedVerification.checks" 
                    :key="index"
                    class="flex items-center justify-between p-3 bg-gray-50 rounded"
                  >
                    <span class="text-sm font-medium">{{ check.label }}</span>
                    <span 
                      :class="[
                        'px-3 py-1 rounded-full text-xs font-medium',
                        getStatusBadgeClass(check.status)
                      ]"
                    >
                      {{ check.status }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Modal Footer -->
            <div class="border-t px-6 py-4 flex justify-end gap-3">
              <button 
                v-if="selectedVerification.can_retry"
                @click="() => { closeModal(); router.visit(route('app.verification')); }"
                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition text-sm"
              >
                <i class="fas fa-redo mr-2"></i>
                Retry Verification
              </button>
              <button 
                @click="closeModal"
                class="px-4 py-2 border rounded hover:bg-gray-50 transition text-sm"
              >
                Close
              </button>
            </div>
          </div>
        </div>
      </Teleport>

      <!-- Loading Overlay -->
      <Teleport to="body">
        <div 
          v-if="loading" 
          class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50"
        >
          <div class="bg-white rounded-lg p-6 flex items-center gap-3">
            <svg class="animate-spin h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm">Loading verification details...</span>
          </div>
        </div>
      </Teleport>
    </CustomerLayout>
  </component>
</template>
