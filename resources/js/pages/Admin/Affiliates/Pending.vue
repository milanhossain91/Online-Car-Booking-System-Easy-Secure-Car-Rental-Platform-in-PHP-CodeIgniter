<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  affiliates: {
    data: Array<{
      id: number
      code: string
      user: { id: number; name: string; email: string } | null
      created_at: string
    }>
    links: any
    meta: any
  }
}>()

const approve = (id: number) => {
  router.post(route('admin.affiliates.approve', id))
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: 'Pending Approvals', href: '#' },
]
</script>

<template>
  <Head title="Pending Affiliates" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Pending Approvals</h1>
        <Link :href="route('admin.affiliates.index')" class="text-sky-600 hover:text-sky-500">
          ← Back to All
        </Link>
      </div>

      <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Applicant</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Applied</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="affiliate in affiliates.data" :key="affiliate.id">
              <td class="px-6 py-4">
                <div v-if="affiliate.user">
                  <p class="font-medium text-gray-900">{{ affiliate.user.name }}</p>
                  <p class="text-sm text-gray-500">{{ affiliate.user.email }}</p>
                </div>
              </td>
              <td class="px-6 py-4 font-mono text-sm text-gray-500">{{ affiliate.code }}</td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ affiliate.created_at }}</td>
              <td class="px-6 py-4 text-right space-x-2">
                <button 
                  @click="approve(affiliate.id)" 
                  class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700"
                >
                  Approve
                </button>
                <Link 
                  :href="route('admin.affiliates.show', affiliate.id)" 
                  class="px-3 py-1 bg-gray-100 text-gray-700 text-sm rounded hover:bg-gray-200"
                >
                  Review
                </Link>
              </td>
            </tr>
            <tr v-if="affiliates.data.length === 0">
              <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                No pending applications.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>
