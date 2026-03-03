<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  user: {
    id: number
    name: string
    first_name: string
    last_name: string
    email: string
    phone: string | null
  }
  affiliate: {
    id: number
    code: string
    slug: string
    referral_url: string
    status: string
    created_at: string
  }
}>()

const form = useForm({
  first_name: props.user.first_name,
  last_name: props.user.last_name,
  phone: props.user.phone || '',
})

const copied = ref(false)

const copyReferralUrl = async () => {
  await navigator.clipboard.writeText(props.affiliate.referral_url)
  copied.value = true
  setTimeout(() => copied.value = false, 2000)
}

const submit = () => {
  form.put(route('affiliate.profile.update'))
}
</script>

<template>
  <Head title="Profile" />
  <AffiliateLayout>
    <div class="space-y-6">
      <h1 class="text-2xl font-bold text-gray-900">Profile</h1>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Personal Info -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Personal Information</h2>
          <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">First Name</label>
                <input
                  v-model="form.first_name"
                  type="text"
                  required
                  class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Last Name</label>
                <input
                  v-model="form.last_name"
                  type="text"
                  required
                  class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
                />
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Email</label>
              <input
                :value="user.email"
                type="email"
                readonly
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Phone</label>
              <input
                v-model="form.phone"
                type="tel"
                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
            </div>

            <button
              type="submit"
              :disabled="form.processing"
              class="w-full py-2 bg-sky-600 text-white rounded-md hover:bg-sky-700 disabled:opacity-50"
            >
              {{ form.processing ? 'Saving...' : 'Save Changes' }}
            </button>
          </form>
        </div>

        <!-- Affiliate Info -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Affiliate Details</h2>
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-500">Affiliate Code</label>
              <p class="mt-1 font-mono text-gray-900">{{ affiliate.code }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-500">Referral URL</label>
              <div class="mt-1 flex items-center gap-2">
                <input
                  :value="affiliate.referral_url"
                  readonly
                  class="flex-1 px-3 py-2 border border-gray-300 rounded-md bg-gray-50 font-mono text-sm"
                />
                <button 
                  @click="copyReferralUrl"
                  class="px-3 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200"
                >
                  <i :class="['fa-solid', copied ? 'fa-check' : 'fa-copy']"></i>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-500">Status</label>
              <span class="mt-1 inline-block px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                {{ affiliate.status }}
              </span>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-500">Member Since</label>
              <p class="mt-1 text-gray-900">{{ affiliate.created_at }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
