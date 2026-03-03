<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import Swal from 'sweetalert2'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{ 
  packages: any
  filters?: any 
}>()

const search = ref(props.filters?.search || '')
const status = ref(props.filters?.status || '')

const performSearch = () => {
  router.get(route('admin.background-checking-packages.index'), { 
    search: search.value,
    status: status.value 
  }, { preserveState: true, replace: true })
}

const confirmDelete = async (id: number) => {
  const result = await Swal.fire({
    title: 'Delete this package?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
  })
  if (result.isConfirmed) {
    router.delete(route('admin.background-checking-packages.destroy', id), { preserveScroll: true })
  }
}

// Drag and drop sorting
const draggingItem = ref<any>(null)
const handleDragStart = (item: any) => {
  draggingItem.value = item
}
const handleDragOver = (e: DragEvent) => {
  e.preventDefault()
}
const handleDrop = async (targetItem: any) => {
  if (!draggingItem.value || draggingItem.value.id === targetItem.id) return
  
  const items = [...props.packages.data]
  const fromIndex = items.findIndex(i => i.id === draggingItem.value.id)
  const toIndex = items.findIndex(i => i.id === targetItem.id)
  
  items.splice(fromIndex, 1)
  items.splice(toIndex, 0, draggingItem.value)
  
  const updates = items.map((item, index) => ({
    id: item.id,
    sort_order: index
  }))
  
  try {
    await fetch(route('admin.background-checking-packages.update-order'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({ packages: updates })
    })
    router.reload({ only: ['packages'] })
  } catch (error) {
    console.error('Failed to update order:', error)
  }
  
  draggingItem.value = null
}

const formatPrice = (price: number) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price)
}
</script>

<template>
  <Head title="Background Checking Packages" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Background Checking Packages', href: route('admin.background-checking-packages.index') }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Background Checking Packages</h1>
        <Link :href="route('admin.background-checking-packages.create')" class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-white hover:bg-primary/90">
          + Add New Package
        </Link>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-2 bg-white p-4 rounded-md border">
        <input 
          v-model="search" 
          type="text" 
          placeholder="Search packages..." 
          class="flex-1 min-w-[200px] rounded border px-3 py-2 text-sm"
          @keyup.enter="performSearch"
        />
        <select v-model="status" class="rounded border px-3 py-2 text-sm">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">
          Search
        </button>
      </div>

      <!-- Packages Table -->
      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead class="bg-gray-50">
            <tr class="text-left">
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Order</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Title</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Price</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Discount</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr 
              v-for="pkg in packages.data" 
              :key="pkg.id" 
              class="hover:bg-gray-50 cursor-move"
              draggable="true"
              @dragstart="handleDragStart(pkg)"
              @dragover="handleDragOver"
              @drop="handleDrop(pkg)"
            >
              <td class="px-4 py-3 text-sm text-gray-500">
                <span class="inline-flex items-center">
                  <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"></path>
                  </svg>
                  #{{ pkg.sort_order }}
                </span>
              </td>
              <td class="px-4 py-3">
                <Link :href="route('admin.background-checking-packages.edit', pkg.id)" class="text-sm font-medium text-primary hover:underline">
                  {{ pkg.title }}
                </Link>
                <p v-if="pkg.details" class="text-xs text-gray-500 truncate max-w-xs">{{ pkg.details }}</p>
              </td>
              <td class="px-4 py-3 text-sm">
                <span :class="{'line-through text-gray-400': pkg.discount_price}">{{ formatPrice(pkg.price) }}</span>
              </td>
              <td class="px-4 py-3 text-sm">
                <span v-if="pkg.discount_price" class="text-green-600 font-medium">{{ formatPrice(pkg.discount_price) }}</span>
                <span v-else class="text-gray-400">-</span>
              </td>
              <td class="px-4 py-3">
                <span :class="[
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                  pkg.status ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                ]">
                  {{ pkg.status ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="px-4 py-3 text-right space-x-2">
                <Link 
                  :href="route('admin.background-checking-packages.edit', pkg.id)" 
                  class="inline-flex items-center gap-1 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                >
                  Edit
                </Link>
                <button 
                  @click="confirmDelete(pkg.id)" 
                  class="inline-flex items-center gap-1 rounded border border-red-300 bg-white px-3 py-1.5 text-sm text-red-600 hover:bg-red-50"
                >
                  Delete
                </button>
              </td>
            </tr>
            <tr v-if="!packages.data || packages.data.length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                No packages found. <Link :href="route('admin.background-checking-packages.create')" class="text-primary hover:underline">Create your first package</Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination (only show if more than 1 page) -->
      <div class="flex items-center gap-2" v-if="packages.links && packages.last_page > 1">
        <Link 
          v-for="link in packages.links" 
          :key="link.url + link.label" 
          :href="link.url || '#'" 
          :class="[
            'px-3 py-1.5 rounded text-sm',
            { 
              'bg-primary text-white': link.active, 
              'bg-white border border-gray-300 hover:bg-gray-50': !link.active && link.url,
              'opacity-50 pointer-events-none bg-gray-100': !link.url 
            }
          ]"
          v-html="link.label"
        >
        </Link>
      </div>

      <div class="bg-blue-50 border border-blue-200 rounded-md p-4 text-sm text-blue-800">
        <strong>💡 Tip:</strong> Drag and drop rows to reorder packages. The order will be saved automatically.
      </div>
    </div>
  </AppLayout>
</template>
