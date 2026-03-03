<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { ref, computed } from 'vue'

const props = defineProps<{
  affiliate: {
    code: string
    slug: string
    base_url: string
  }
}>()

const targetPage = ref('/')
const utmSource = ref('')
const utmMedium = ref('')
const utmCampaign = ref('')
const copied = ref(false)

const generatedUrl = computed(() => {
  let url = `${props.affiliate.base_url}${targetPage.value}`
  const params = new URLSearchParams()
  
  params.set('ref', props.affiliate.slug)
  
  if (utmSource.value) params.set('utm_source', utmSource.value)
  if (utmMedium.value) params.set('utm_medium', utmMedium.value)
  if (utmCampaign.value) params.set('utm_campaign', utmCampaign.value)
  
  return `${url}?${params.toString()}`
})

const copyUrl = async () => {
  await navigator.clipboard.writeText(generatedUrl.value)
  copied.value = true
  setTimeout(() => copied.value = false, 2000)
}

const pages = [
  { value: '/', label: 'Home Page' },
  { value: '/pricing', label: 'Pricing Page' },
  { value: '/features', label: 'Features Page' },
  { value: '/signup', label: 'Sign Up Page' },
]
</script>

<template>
  <Head title="Link Generator" />
  <AffiliateLayout>
    <div class="space-y-6">
      <div class="flex items-center gap-4">
        <Link :href="route('affiliate.materials')" class="text-gray-500 hover:text-gray-700">
          <i class="fa-solid fa-arrow-left"></i>
        </Link>
        <h1 class="text-2xl font-bold text-gray-900">Link Generator</h1>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Options -->
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Target Page</label>
              <select
                v-model="targetPage"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              >
                <option v-for="page in pages" :key="page.value" :value="page.value">
                  {{ page.label }}
                </option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">UTM Source (optional)</label>
              <input
                v-model="utmSource"
                type="text"
                placeholder="e.g., facebook, newsletter"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">UTM Medium (optional)</label>
              <input
                v-model="utmMedium"
                type="text"
                placeholder="e.g., social, email, banner"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">UTM Campaign (optional)</label>
              <input
                v-model="utmCampaign"
                type="text"
                placeholder="e.g., spring-promo, holiday-sale"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>
          </div>

          <!-- Generated Link -->
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Generated Link</label>
              <div class="bg-gray-50 border rounded-lg p-4">
                <p class="font-mono text-sm break-all text-gray-700">{{ generatedUrl }}</p>
              </div>
            </div>

            <button 
              @click="copyUrl"
              class="w-full py-3 bg-sky-600 text-white rounded-lg hover:bg-sky-700 flex items-center justify-center gap-2"
            >
              <i :class="['fa-solid', copied ? 'fa-check' : 'fa-copy']"></i>
              {{ copied ? 'Copied!' : 'Copy Link' }}
            </button>

            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <h4 class="font-medium text-blue-900 mb-2">Tips</h4>
              <ul class="text-sm text-blue-700 space-y-1">
                <li>• Use UTM parameters to track where clicks come from</li>
                <li>• Create different links for different campaigns</li>
                <li>• Monitor your referral stats in the dashboard</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
