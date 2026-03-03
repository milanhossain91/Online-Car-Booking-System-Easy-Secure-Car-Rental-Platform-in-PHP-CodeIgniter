<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue'
import { decodeAndStrip } from '@/utils/strings'
import Swal from 'sweetalert2'
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

defineProps<{ categories: any }>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Plan Categories', href: '/admin/plan-categories' },
];

// Delete single
const destroyForm = useForm({});
const destroyCategory = (id: number) => {
  destroyForm.delete(route('admin.plan-categories.destroy', id), { preserveScroll: true })
}

const confirmDelete = async (id: number) => {
  const result = await Swal.fire({
    title: 'Are you sure?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#dc2626',
  })
  if (result.isConfirmed) {
    destroyCategory(id)
  }
}

// Search
const search = ref('')
const performSearch = () => {
  router.get(route('admin.plan-categories.index'), { search: search.value }, { preserveState: true, replace: true })
}
</script>

<template>
  <Head title="Plan Categories" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Plan Categories</h1>
        <Link :href="route('admin.plan-categories.create')" class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-white">Create Category</Link>
      </div>

      <!-- Toolbar: search only -->
      <div class="flex flex-wrap items-center justify-end gap-2">
        <input v-model="search" type="text" placeholder="Search by name" class="rounded border px-3 py-2" />
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-white">Search</button>
      </div>

      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead>
            <tr class="text-left">
              <th class="px-4 py-2">Name</th>
              <th class="px-4 py-2">Slug</th>
              <th class="px-4 py-2">Plans</th>
              <th class="px-4 py-2">Sort Order</th>
              <th class="px-4 py-2">Status</th>
              <th class="px-4 py-2">Date</th>
              <th class="px-4 py-2 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="category in categories.data" :key="category.id" class="hover:bg-gray-50">
              <td class="px-4 py-3">
                <Link :href="route('admin.plan-categories.edit', category.id)" class="text-primary hover:underline">{{ category.name }}</Link>
              </td>
              <td class="px-4 py-3">{{ category.slug }}</td>
              <td class="px-4 py-3">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-blue-100 text-blue-700">
                  {{ category.plans_count }}
                </span>
              </td>
              <td class="px-4 py-3">{{ category.sort_order }}</td>
              <td class="px-4 py-3">
                <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', category.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700']">
                  {{ category.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="px-4 py-3">{{ category.created_at ? new Date(category.created_at).toLocaleDateString() : '' }}</td>
              <td class="px-4 py-3 text-right space-x-2">
                <div class="">
                  <Link :href="route('admin.plan-categories.edit', category.id)" class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path d="M15.586 3.586a2 2 0 0 1 2.828 2.828l-9.193 9.193a4 4 0 0 1-1.414.94l-3.122 1.104a.5.5 0 0 1-.632-.632l1.104-3.122a4 4 0 0 1 .94-1.414l9.193-9.193ZM12 5l3 3"/></svg>
                  </Link>
                  <button @click="confirmDelete(category.id)" class="ml-2 inline-flex items-center gap-2 rounded border border-red-200 bg-red-50 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M9 2a1 1 0 0 0-1 1v1H5.5a1 1 0 1 0 0 2H6v13a3 3 0 0 0 3 3h6a3 3 0 0 0 3-3V6h.5a1 1 0 1 0 0-2H16V3a1 1 0 0 0-1-1H9Zm2 5a1 1 0 0 0-1 1v9a1 1 0 1 0 2 0V8a1 1 0 0 0-1-1Zm4 0a1 1 0 0 0-1 1v9a1 1 0 1 0 2 0V8a1 1 0 0 0-1-1Z" clip-rule="evenodd"/></svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex items-center gap-2" v-if="categories.links">
        <Link
          v-for="link in categories.links"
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
