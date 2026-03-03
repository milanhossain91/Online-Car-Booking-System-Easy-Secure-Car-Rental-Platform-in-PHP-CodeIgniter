<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { decodeAndStrip } from '@/utils/strings'
import AppLayout from '@/layouts/AppLayout.vue'
import type { BreadcrumbItem } from '@/types'

const props = defineProps<{
  items: any,
  metrics: Record<string, number>,
  filters: { search?: string | null }
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Subscribers', href: '/admin/subscribers' },
]

const search = ref(props.filters?.search || '')
const performSearch = () => {
  router.get(route('admin.subscribers.index'), { search: search.value }, { preserveState: true, replace: true })
}

const totalCount = computed(() => props.items?.total || 0)

// Status badge helper
const getStatusBadgeClass = (status: string | null | undefined) => {
  const s = status?.toLowerCase() || ''
  if (s === 'active') return 'bg-green-100 text-green-700'
  if (s === 'trialing') return 'bg-blue-100 text-blue-700'
  if (s === 'past_due') return 'bg-orange-100 text-orange-700'
  if (s === 'canceled' || s === 'cancelled') return 'bg-red-100 text-red-700'
  return 'bg-gray-100 text-gray-700'
}

const getStatusLabel = (status: string | null | undefined) => {
  if (!status) return 'None'
  return status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ')
}
</script>

<template>
  <Head title="Subscribers" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Subscribers</h1>
        <div class="text-sm text-gray-600">
          Total: {{ totalCount }},
          Active: {{ metrics?.active || 0 }},
          Trialing: {{ metrics?.trialing || 0 }},
          Past due: {{ metrics?.past_due || 0 }}
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2">
        <input
          v-model="search"
          type="text"
          placeholder="Search by name or email"
          class="rounded border px-3 py-2"
          @keyup.enter="performSearch"
        />
        <button @click="performSearch" class="rounded bg-sky-600 px-4 py-2 text-white hover:bg-sky-700 transition">
          Search
        </button>
      </div>

      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead class="bg-gray-50">
            <tr class="text-left text-sm font-medium text-gray-600">
              <th class="px-4 py-3">Name</th>
              <th class="px-4 py-3">Email</th>
              <th class="px-4 py-3">Phone</th>
              <th class="px-4 py-3">Address</th>
              <th class="px-4 py-3">Plan</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3">Period End</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="u in items.data" :key="u.id" class="hover:bg-gray-50">
              <td class="px-4 py-3">
                <Link :href="route('admin.subscribers.show', u.id)" class="text-sky-600 hover:underline font-medium">
                  {{ u.name || '-' }}
                </Link>
              </td>
              <td class="px-4 py-3 text-gray-600">{{ u.email || '-' }}</td>
              <td class="px-4 py-3 text-gray-600">{{ u.phone || '-' }}</td>
              <td class="px-4 py-3 text-gray-600">{{ u.address || '-' }}</td>
              <td class="px-4 py-3">
                <span v-if="u.plan" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-purple-100 text-purple-700">
                  {{ u.plan }}
                </span>
                <span v-else class="text-gray-400">-</span>
              </td>
              <td class="px-4 py-3">
                <span
                  :class="[
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                    getStatusBadgeClass(u.status)
                  ]"
                >
                  {{ getStatusLabel(u.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-gray-600">{{ u.periodEnd || '-' }}</td>
              <td class="px-4 py-3 text-right">
                <Link
                  :href="route('admin.subscribers.show', u.id)"
                  class="inline-flex items-center gap-2 rounded bg-sky-600 px-3 py-1.5 text-sm text-white hover:bg-sky-700 transition"
                >
                  View
                </Link>
              </td>
            </tr>

            <!-- Empty State -->
            <tr v-if="!items.data?.length">
              <td colspan="8" class="px-4 py-12 text-center text-gray-500">
                No subscribers found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="flex items-center gap-2" v-if="items.links?.length > 3">
        <Link
          v-for="link in items.links"
          :key="link.url + link.label"
          :href="link.url || '#'"
          :class="[
            'px-3 py-1.5 rounded text-sm',
            link.active
              ? 'bg-sky-600 text-white'
              : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50',
            !link.url && 'opacity-50 pointer-events-none'
          ]"
        >
          {{ decodeAndStrip(link.label) }}
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
