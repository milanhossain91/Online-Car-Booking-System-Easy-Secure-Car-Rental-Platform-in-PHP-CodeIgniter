<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import SiteLayout from '@/layouts/SiteLayout.vue'

type Props = {
  title: string
  message: string
}

const props = defineProps<Props>()
</script>

<template>
  <Head :title="props.title" />
  <SiteLayout>
    <section class="bg-gray-50 py-24 px-6 md:px-12 my-12">
      <div class="mx-auto max-w-3xl">
        <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
          <div class="flex flex-col items-start gap-4">
            <div class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-sm font-medium text-red-600">
              <span class="inline-block h-2.5 w-2.5 rounded-full bg-red-500" />
              Invite Issue
            </div>
            <h1 class="text-3xl font-bold text-gray-900">{{ props.title }}</h1>
            <p class="text-gray-600 text-lg leading-relaxed">{{ props.message }}</p>
          </div>

          <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="/contact" class="inline-flex items-center rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
              Contact Support
            </a>
            <a href="/" class="inline-flex items-center rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90">
              Back to Home
            </a>
          </div>
        </div>
      </div>
    </section>
  </SiteLayout>
</template>
