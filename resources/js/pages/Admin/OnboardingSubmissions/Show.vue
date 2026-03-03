<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{ submission: any }>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Onboarding Submissions', href: '/admin/onboarding-submissions' },
  { title: props.submission.company_name, href: '' },
];
</script>

<template>
  <Head :title="`Onboarding Submission: ${submission.company_name}`" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="bg-white shadow-sm sm:rounded-lg p-6">
        <h2 class="text-xl font-semibold mb-4">Submission Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <h3 class="font-semibold text-gray-700">Company Information</h3>
            <dl class="mt-2 space-y-2">
              <div class="flex"><dt class="w-1/3 text-gray-500">Company Name:</dt><dd>{{ submission.company_name }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Address:</dt><dd>{{ submission.business_address }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Website:</dt><dd><a :href="submission.website" target="_blank" class="text-primary hover:underline">{{ submission.website }}</a></dd></div>
            </dl>
          </div>
          <div>
            <h3 class="font-semibold text-gray-700">Contact Person</h3>
            <dl class="mt-2 space-y-2">
              <div class="flex"><dt class="w-1/3 text-gray-500">Name:</dt><dd>{{ submission.first_name }} {{ submission.last_name }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Email:</dt><dd>{{ submission.email }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Phone:</dt><dd>{{ submission.phone_number }}</dd></div>
            </dl>
          </div>
          <div class="md:col-span-2">
            <h3 class="font-semibold text-gray-700">Service Details</h3>
            <dl class="mt-2 space-y-2">
              <div class="flex"><dt class="w-1/3 text-gray-500">Car Types:</dt><dd>{{ submission.car_types.join(', ') }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Service Interest:</dt><dd>{{ submission.service_interest }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Verification Volume:</dt><dd>{{ submission.verification_volume }}</dd></div>
            </dl>
          </div>
          <div class="md:col-span-2">
            <h3 class="font-semibold text-gray-700">Additional Information</h3>
            <dl class="mt-2 space-y-2">
              <div class="flex"><dt class="w-1/3 text-gray-500">Comments:</dt><dd>{{ submission.comments || 'N/A' }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Conviction Disclosure:</dt><dd>{{ submission.conviction_disclosure }}</dd></div>
              <div class="flex"><dt class="w-1/3 text-gray-500">Explanation:</dt><dd>{{ submission.conviction_explanation || 'N/A' }}</dd></div>
            </dl>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
