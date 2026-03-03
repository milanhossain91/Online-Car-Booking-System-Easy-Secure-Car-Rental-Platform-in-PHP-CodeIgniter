<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  affiliate: {
    code: string
    referral_url: string
  }
  banners: Array<{
    size: string
    name: string
    url: string
  }>
}>()

const copied = ref(false)

const copyUrl = async () => {
  await navigator.clipboard.writeText(props.affiliate.referral_url)
  copied.value = true
  setTimeout(() => copied.value = false, 2000)
}
</script>

<template>
  <Head title="Marketing Materials" />
  <AffiliateLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Marketing Materials</h1>
        <Link :href="route('affiliate.link-generator')" class="px-4 py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700">
          <i class="fa-solid fa-link mr-2"></i>
          Link Generator
        </Link>
      </div>

      <!-- Quick Copy -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Your Referral Link</h2>
        <div class="flex items-center gap-4">
          <div class="flex-1 bg-gray-50 border rounded-lg px-4 py-3 font-mono text-sm">
            {{ affiliate.referral_url }}
          </div>
          <button 
            @click="copyUrl"
            class="px-4 py-3 bg-sky-600 text-white rounded-lg hover:bg-sky-700 flex items-center gap-2"
          >
            <i :class="['fa-solid', copied ? 'fa-check' : 'fa-copy']"></i>
            {{ copied ? 'Copied!' : 'Copy' }}
          </button>
        </div>
      </div>

      <!-- Banner Ads section hidden for now -->

      <!-- Email Templates -->
      <div class="bg-white rounded-lg shadow p-6 hidden">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Email Templates</h2>
        <p class="text-gray-500">Coming soon - Pre-written email templates to share with your audience.</p>
      </div>
    </div>
  </AffiliateLayout>
</template>
