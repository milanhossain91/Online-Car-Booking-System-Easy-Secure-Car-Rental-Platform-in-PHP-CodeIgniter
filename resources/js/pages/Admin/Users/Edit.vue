<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3'
import { ArrowLeft, Save, User as UserIcon } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'

interface User {
  id: number
  name: string
  email: string
  roles: string[]
}

const props = defineProps<{
  user: User
  availableRoles: string[]
  canManageAdmins: boolean
}>()

const form = useForm({
  name: props.user.name,
  email: props.user.email,
})

const submit = () => {
  form.put(route('admin.users.update', props.user.id), {
    preserveScroll: true,
  })
}
</script>

<template>
  <AppLayout
    :breadcrumbs="[
      { title: 'Admin', href: '/admin' },
      { title: 'Users', href: '/admin/users' },
      { title: 'Edit User', href: '#' },
    ]"
  >
    <Head :title="`Edit User - ${user.name}`" />

    <div class="py-6">
      <!-- Header -->
      <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-4">
          <Link
            :href="route('admin.users.index')"
            class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition-colors hover:bg-gray-50"
          >
            <ArrowLeft class="h-5 w-5" />
          </Link>
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit User</h1>
            <p class="mt-1 text-sm text-gray-600">
              Update user information
            </p>
          </div>
        </div>
      </div>

      <!-- Form Card -->
      <div class="mx-auto max-w-2xl">
        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
          <!-- User Avatar Header -->
          <div class="border-b border-gray-200 bg-gradient-to-r from-blue-600 to-purple-600 px-6 py-8">
            <div class="flex items-center gap-4">
              <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-2xl font-bold text-blue-600">
                {{ user.name.charAt(0).toUpperCase() }}
              </div>
              <div>
                <h2 class="text-xl font-semibold text-white">{{ user.name }}</h2>
                <p class="text-sm text-blue-100">{{ user.email }}</p>
                <div class="mt-2 flex flex-wrap gap-1">
                  <span
                    v-for="role in user.roles"
                    :key="role"
                    class="inline-flex rounded-full bg-white/20 px-2 py-1 text-xs font-semibold text-white"
                  >
                    {{ role }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Form -->
          <form @submit.prevent="submit" class="p-6">
            <div class="space-y-6">
              <!-- Name Field -->
              <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                  Full Name <span class="text-red-500">*</span>
                </label>
                <input
                  id="name"
                  v-model="form.name"
                  type="text"
                  required
                  class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                  :class="{ 'border-red-500': form.errors.name }"
                  placeholder="Enter full name"
                />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Email Field -->
              <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                  Email Address <span class="text-red-500">*</span>
                </label>
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                  :class="{ 'border-red-500': form.errors.email }"
                  placeholder="Enter email address"
                />
                <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Info Box -->
              <div class="rounded-lg bg-blue-50 p-4">
                <div class="flex items-start gap-3">
                  <UserIcon class="h-5 w-5 text-blue-600 mt-0.5" />
                  <div>
                    <h4 class="text-sm font-medium text-blue-900 mb-1">User Information</h4>
                    <p class="text-sm text-blue-700">
                      Changes to email address will require the user to verify their new email.
                      Use the password change feature from the users list to update passwords.
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Form Actions -->
            <div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-200 pt-6">
              <Link
                :href="route('admin.users.index')"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50"
              >
                Cancel
              </Link>
              <button
                type="submit"
                :disabled="form.processing"
                class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-purple-600 px-4 py-2 text-sm font-medium text-white transition-all hover:from-blue-700 hover:to-purple-700 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <Save class="h-4 w-4" />
                <span v-if="form.processing">Saving...</span>
                <span v-else>Save Changes</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
