<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/AuthLayout.vue'

defineProps<{
  status: string
  createdAt: string
}>()
</script>

<template>
  <Head title="Application Pending" />
  <AuthLayout>
    <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
      <div class="max-w-md w-full text-center space-y-6">
        <Link href="/">
          <img src="/images/insureverify-ai-logo.png" alt="InsureVerifyAI" class="mx-auto h-12 w-auto" />
        </Link>

        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-8">
          <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-clock text-yellow-600 text-2xl"></i>
          </div>
          <h2 class="text-2xl font-bold text-gray-900 mb-2">Application Under Review</h2>
          <p class="text-gray-600 mb-4">
            Your affiliate application submitted on {{ createdAt }} is currently being reviewed by our team.
          </p>
          <p class="text-sm text-gray-500">
            We typically review applications within 1-2 business days. You'll receive an email once your application has been processed.
          </p>
        </div>

        <div class="space-y-3">
          <Link href="/" class="block text-sky-600 hover:text-sky-500">
            Return to Home
          </Link>
          <Link :href="route('affiliate.logout')" method="post" as="button" class="text-gray-500 hover:text-gray-700">
            Sign out
          </Link>
        </div>
      </div>
    </div>
  </AuthLayout>
</template>
