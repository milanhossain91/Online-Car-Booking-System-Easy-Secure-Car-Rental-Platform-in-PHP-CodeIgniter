<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue'
import { decodeAndStrip } from '@/utils/strings'
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

defineProps<{ submissions: any, filters: { search: string } }>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Onboarding Submissions', href: '/admin/onboarding-submissions' },
];

// Search
const search = ref('')
const performSearch = () => {
  router.get(route('admin.onboarding-submissions.index'), { search: search.value }, { preserveState: true, replace: true })
}
</script>

<template>
  <Head title="Onboarding Submissions" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Onboarding Submissions</h1>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2">
        <input v-model="search" @keyup.enter="performSearch" type="text" placeholder="Search by name or email" class="rounded border px-3 py-2" />
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-white">Search</button>
      </div>

      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead>
            <tr class="text-left">
              <th class="px-4 py-2">Name</th>
              <th class="px-4 py-2">Email</th>
              <th class="px-4 py-2">Phone</th>
              <th class="px-4 py-2">Submitted At</th>
              <th class="px-4 py-2 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="submission in submissions.data" :key="submission.id" class="hover:bg-gray-50">
                <td class="px-4 py-3">{{ submission.first_name }} {{ submission.last_name }}</td>
                <td class="px-4 py-3">{{ submission.email }}</td>
                <td class="px-4 py-3">{{ submission.phone_number }}</td>
                <td class="px-4 py-3">{{ new Date(submission.created_at).toLocaleString() }}</td>
                <td class="px-4 py-3 text-right">
                    <Link :href="route('admin.onboarding-submissions.show', submission.id)" class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white">View</Link>
                </td>
            </tr>
            <tr v-if="submissions.data.length === 0">
                <td colspan="5" class="px-6 py-4 text-center text-gray-500">No submissions found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex items-center gap-2" v-if="submissions.links">
        <Link
          v-for="link in submissions.links"
          :key="link.url + link.label"
          :href="link.url || '#'"
          :class="['px-3 py-1 rounded', { 'bg-gray-200': link.active, 'opacity-50 pointer-events-none': !link.url }]"
        >
          {{ decodeAndStrip(link.label) }}
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
