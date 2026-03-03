<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, router, Link } from '@inertiajs/vue3'
import { useDebounceFn } from '@vueuse/core'
import { Search, Filter, Key, UserCog, UserMinus, Edit, Trash2, Users as UsersIcon } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import PasswordChangeModal from './PasswordChangeModal.vue'

interface User {
  id: number
  name: string
  email: string
  roles: string[]
  plan?: string | null
  status?: string | null
  created_at?: string
}

interface PaginatedUsers {
  data: User[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  links: Array<{ url: string | null; label: string; active: boolean }>
}

const props = defineProps<{
  users: PaginatedUsers
  availableRoles: string[]
  filters: {
    search: string
    role: string
  }
  canManageAdmins: boolean
}>()

// Search and filters
const search = ref(props.filters.search)
const selectedRole = ref(props.filters.role)

// Password change modal
const passwordModalOpen = ref(false)
const selectedUser = ref<User | null>(null)

// Watch search with debounce
const debouncedSearch = useDebounceFn(() => {
  updateFilters()
}, 500)

watch(search, () => {
  debouncedSearch()
})

watch(selectedRole, () => {
  updateFilters()
})

const updateFilters = () => {
  router.get(
    route('admin.users.index'),
    {
      search: search.value,
      role: selectedRole.value,
    },
    {
      preserveState: true,
      preserveScroll: true,
    }
  )
}

const isAdmin = (roles: string[]) => roles.includes('admin') || roles.includes('super-admin')

const promote = (id: number) => {
  if (confirm('Are you sure you want to promote this user to admin?')) {
    router.post(
      route('admin.users.makeAdmin', id),
      {},
      {
        preserveScroll: true,
        onSuccess: () => {
          router.reload({ only: ['users'] })
        },
      }
    )
  }
}

const demote = (id: number) => {
  if (confirm('Are you sure you want to remove admin role from this user?')) {
    router.post(
      route('admin.users.removeAdmin', id),
      {},
      {
        preserveScroll: true,
        onSuccess: () => {
          router.reload({ only: ['users'] })
        },
      }
    )
  }
}

const openPasswordModal = (user: User) => {
  selectedUser.value = user
  passwordModalOpen.value = true
}

const closePasswordModal = () => {
  passwordModalOpen.value = false
  selectedUser.value = null
}

const deleteUser = (user: User) => {
  if (confirm(`Are you sure you want to delete ${user.name}? This action cannot be undone.`)) {
    router.delete(route('admin.users.destroy', user.id), {
      preserveScroll: true,
    })
  }
}

const getRoleBadgeColor = (roles: string[]) => {
  if (roles.includes('super-admin')) return 'bg-purple-100 text-purple-800'
  if (roles.includes('admin')) return 'bg-blue-100 text-blue-800'
  return 'bg-gray-100 text-gray-800'
}

const getStatusBadgeColor = (status: string | null) => {
  if (!status) return 'bg-gray-100 text-gray-600'
  if (status === 'active') return 'bg-green-100 text-green-800'
  if (status === 'trialing') return 'bg-blue-100 text-blue-800'
  if (status === 'canceled') return 'bg-red-100 text-red-800'
  return 'bg-gray-100 text-gray-600'
}
</script>

<template>
  <AppLayout :breadcrumbs="[{ title: 'Admin', href: '/admin' }, { title: 'Users', href: '/admin/users' }]">
    <Head title="Users Management" />

    <div class="py-6">
      <!-- Header -->
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Users Management</h1>
          <p class="mt-1 text-sm text-gray-600">
            Manage all users, roles, and permissions
          </p>
        </div>
        <div class="flex items-center gap-2">
          <span class="rounded-lg bg-blue-50 px-3 py-2 text-sm font-medium text-blue-700">
            <UsersIcon class="inline h-4 w-4 mr-1" />
            {{ users.total }} Total Users
          </span>
        </div>
      </div>

      <!-- Filters -->
      <div class="mb-6 rounded-lg bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <!-- Search Input -->
          <div class="relative">
            <Search class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
            <input
              v-model="search"
              type="text"
              placeholder="Search by name or email..."
              class="w-full rounded-lg border border-gray-300 py-2 pl-10 pr-4 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
            />
          </div>

          <!-- Role Filter -->
          <div class="relative">
            <Filter class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
            <select
              v-model="selectedRole"
              class="w-full appearance-none rounded-lg border border-gray-300 py-2 pl-10 pr-10 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
            >
              <option value="all">All Roles</option>
              <option v-for="role in availableRoles" :key="role" :value="role">
                {{ role.charAt(0).toUpperCase() + role.slice(1) }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <!-- Users Table -->
      <div class="overflow-hidden rounded-lg bg-white shadow-sm">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  User
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Role
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Plan
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Joined
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50">
                <!-- User Info -->
                <td class="px-6 py-4">
                  <div class="flex items-center">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-purple-600 text-white font-semibold">
                      {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ user.name }}</div>
                      <div class="text-sm text-gray-500">{{ user.email }}</div>
                    </div>
                  </div>
                </td>

                <!-- Role -->
                <td class="px-6 py-4">
                  <div class="flex flex-wrap gap-1">
                    <span
                      v-for="role in user.roles"
                      :key="role"
                      :class="getRoleBadgeColor(user.roles)"
                      class="inline-flex rounded-full px-2 py-1 text-xs font-semibold"
                    >
                      {{ role }}
                    </span>
                  </div>
                </td>

                <!-- Plan -->
                <td class="px-6 py-4 text-sm text-gray-900">
                  {{ user.plan || '—' }}
                </td>

                <!-- Status -->
                <td class="px-6 py-4">
                  <span
                    v-if="user.status"
                    :class="getStatusBadgeColor(user.status)"
                    class="inline-flex rounded-full px-2 py-1 text-xs font-semibold capitalize"
                  >
                    {{ user.status }}
                  </span>
                  <span v-else class="text-sm text-gray-400">—</span>
                </td>

                <!-- Joined Date -->
                <td class="px-6 py-4 text-sm text-gray-500">
                  {{ user.created_at || '—' }}
                </td>

                <!-- Actions -->
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <!-- Change Password -->
                    <button
                      @click="openPasswordModal(user)"
                      class="rounded-lg p-2 text-gray-600 transition-colors hover:bg-blue-50 hover:text-blue-600"
                      title="Change Password"
                    >
                      <Key class="h-4 w-4" />
                    </button>

                    <!-- Edit User -->
                    <Link
                      :href="route('admin.users.edit', user.id)"
                      class="rounded-lg p-2 text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900"
                      title="Edit User"
                    >
                      <Edit class="h-4 w-4" />
                    </Link>

                    <!-- Promote/Demote Admin (Super Admin Only) -->
                    <template v-if="canManageAdmins">
                      <button
                        v-if="!isAdmin(user.roles)"
                        @click="promote(user.id)"
                        class="rounded-lg p-2 text-gray-600 transition-colors hover:bg-green-50 hover:text-green-600"
                        title="Promote to Admin"
                      >
                        <UserCog class="h-4 w-4" />
                      </button>
                      <button
                        v-else-if="!user.roles.includes('super-admin')"
                        @click="demote(user.id)"
                        class="rounded-lg p-2 text-gray-600 transition-colors hover:bg-orange-50 hover:text-orange-600"
                        title="Remove Admin Role"
                      >
                        <UserMinus class="h-4 w-4" />
                      </button>
                    </template>

                    <!-- Delete User -->
                    <button
                      @click="deleteUser(user)"
                      class="rounded-lg p-2 text-gray-600 transition-colors hover:bg-red-50 hover:text-red-600"
                      title="Delete User"
                    >
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <!-- Empty State -->
              <tr v-if="users.data.length === 0">
                <td colspan="6" class="px-6 py-12 text-center">
                  <UsersIcon class="mx-auto h-12 w-12 text-gray-400" />
                  <h3 class="mt-2 text-sm font-medium text-gray-900">No users found</h3>
                  <p class="mt-1 text-sm text-gray-500">
                    Try adjusting your search or filter criteria
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="users.last_page > 1" class="border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Showing
              <span class="font-medium">{{ (users.current_page - 1) * users.per_page + 1 }}</span>
              to
              <span class="font-medium">{{ Math.min(users.current_page * users.per_page, users.total) }}</span>
              of
              <span class="font-medium">{{ users.total }}</span>
              results
            </div>
            <div class="flex gap-1">
              <Link
                v-for="link in users.links"
                :key="link.label"
                :href="link.url || '#'"
                :class="[
                  'px-3 py-1 rounded text-sm',
                  link.active
                    ? 'bg-blue-600 text-white'
                    : link.url
                    ? 'bg-white text-gray-700 hover:bg-gray-50 border'
                    : 'bg-gray-100 text-gray-400 cursor-not-allowed',
                ]"
                :disabled="!link.url"
                v-html="link.label"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Password Change Modal -->
    <PasswordChangeModal
      v-if="selectedUser"
      :show="passwordModalOpen"
      :user="selectedUser"
      @close="closePasswordModal"
    />
  </AppLayout>
</template>
