<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'

const props = defineProps<{
  referrals: {
    data: Array<{
      id: number
      date: string
      landing_page: string
      converted: boolean
      converted_at: string | null
      expired: boolean
      utm_source: string | null
      utm_medium: string | null
      utm_campaign: string | null
    }>
    links: any
    meta: any
  }
  stats: {
    total: number
    converted: number
    active: number
  }
}>()
</script>

<template>
  <Head title="Referrals" />
  <AffiliateLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Referrals</h1>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-gray-900">{{ stats.total }}</p>
          <p class="text-sm text-gray-500">Total Referrals</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ stats.converted }}</p>
          <p class="text-sm text-gray-500">Converted</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-sky-600">{{ stats.active }}</p>
          <p class="text-sm text-gray-500">Active (Not Expired)</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Landing Page</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Source</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Converted</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="referral in referrals.data" :key="referral.id">
                <td class="px-6 py-4 text-sm text-gray-900">{{ referral.date }}</td>
                <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate">{{ referral.landing_page }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">
                  <span v-if="referral.utm_source">{{ referral.utm_source }}</span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4">
                  <span v-if="referral.expired" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">
                    Expired
                  </span>
                  <span v-else class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                    Active
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span v-if="referral.converted" class="text-green-600">
                    <i class="fa-solid fa-check mr-1"></i> {{ referral.converted_at }}
                  </span>
                  <span v-else class="text-gray-400">-</span>
                </td>
              </tr>
              <tr v-if="referrals.data.length === 0">
                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                  No referrals yet. Share your link to start tracking!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
