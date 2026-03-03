<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'

defineProps<{ requests: any, filters: { search?: string } }>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Custom Pricing Requests', href: '/admin/custom-pricing-requests' },
]

const search = ref('')
const performSearch = () => {
  router.get(route('admin.custom-pricing-requests.index'), { search: search.value }, { preserveState: true, replace: true })
}
</script>

<template>
  <Head title="Custom Pricing Requests" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Custom Pricing Requests</h1>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2">
        <input v-model="search" @keyup.enter="performSearch" type="text" placeholder="Search by name, email, or company" class="rounded border px-3 py-2" />
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-white">Search</button>
      </div>

      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead>
            <tr class="text-left">
              <th class="px-4 py-2">Plan</th>
              <th class="px-4 py-2">Name</th>
              <th class="px-4 py-2">Email</th>
              <th class="px-4 py-2">Company</th>
              <th class="px-4 py-2">Last Invite</th>
              <th class="px-4 py-2">Submitted At</th>
              <th class="px-4 py-2 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="item in requests.data" :key="item.id" class="hover:bg-gray-50">
              <td class="px-4 py-3">{{ item.plan_name || '—' }}</td>
              <td class="px-4 py-3">{{ item.name }}</td>
              <td class="px-4 py-3">{{ item.email }}</td>
              <td class="px-4 py-3">{{ item.company_name || '—' }}</td>
              <td class="px-4 py-3">
                <div v-if="item.latest_invite">
                  <div class="text-sm font-medium text-gray-900">{{ item.latest_invite.plan?.name || 'Custom Plan' }}</div>
                  <div class="text-xs text-gray-500">{{ item.latest_invite.status }}</div>
                  <div class="text-xs text-gray-400">{{ item.latest_invite.sent_at ? new Date(item.latest_invite.sent_at).toLocaleString() : '—' }}</div>
                </div>
                <div v-else class="text-sm text-gray-500">No invite</div>
              </td>
              <td class="px-4 py-3">{{ new Date(item.created_at).toLocaleString() }}</td>
              <td class="px-4 py-3 text-right">
                <Link :href="route('admin.custom-pricing-requests.show', item.id)" class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white">View</Link>
              </td>
            </tr>
            <tr v-if="requests.data.length === 0">
              <td colspan="7" class="px-6 py-4 text-center text-gray-500">No requests found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex items-center gap-2" v-if="requests.links">
        <Link
          v-for="link in requests.links"
          :key="link.url + link.label"
          :href="link.url || '#'"
          :class="['px-3 py-1 rounded', { 'bg-gray-200': link.active, 'opacity-50 pointer-events-none': !link.url }]"
        >
          <span v-html="link.label" />
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
