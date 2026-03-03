<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/AuthLayout.vue'

defineProps<{
  status: string
  reason?: string
}>()
</script>

<template>
  <Head title="Account Suspended" />
  <AuthLayout>
    <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
      <div class="max-w-md w-full text-center space-y-6">
        <Link href="/">
          <img src="/images/insureverify-ai-logo.png" alt="InsureVerifyAI" class="mx-auto h-12 w-auto" />
        </Link>

        <div class="bg-red-50 border border-red-200 rounded-lg p-8">
          <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-ban text-red-600 text-2xl"></i>
          </div>
          <h2 class="text-2xl font-bold text-gray-900 mb-2">
            {{ status === 'rejected' ? 'Application Rejected' : 'Account Suspended' }}
          </h2>
          <p v-if="reason" class="text-gray-600 mb-4">
            {{ reason }}
          </p>
          <p v-else class="text-gray-600 mb-4">
            Your affiliate account is currently not active. If you believe this is an error, please contact support.
          </p>
        </div>

        <div class="space-y-3">
          <a href="mailto:support@insureverify.ai" class="block text-sky-600 hover:text-sky-500">
            Contact Support
          </a>
          <Link href="/" class="block text-gray-500 hover:text-gray-700">
            Return to Home
          </Link>
        </div>
      </div>
    </div>
  </AuthLayout>
</template>
