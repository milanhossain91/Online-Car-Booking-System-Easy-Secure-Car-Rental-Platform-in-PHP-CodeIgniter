<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import PlanCategoryForm from './PlanCategoryForm.vue'

const form = useForm({
  name: '',
  slug: '',
  description: '',
  sort_order: 0,
  is_active: true,
});

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Plan Categories', href: '/admin/plan-categories' },
  { title: 'Create', href: '/admin/plan-categories/create' },
];

const submit = () => {
  form.post(route('admin.plan-categories.store'));
};
</script>

<template>
  <Head title="Create Plan Category" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Create Plan Category</h1>
        <Link :href="route('admin.plan-categories.index')" class="text-sm">Back</Link>
      </div>

      <PlanCategoryForm
        v-model:name="form.name"
        v-model:slug="form.slug"
        v-model:description="form.description"
        v-model:sort_order="form.sort_order"
        v-model:is_active="form.is_active"
        :errors="form.errors"
        :processing="form.processing"
        :on-submit="submit"
        submit-label="Create"
      />
    </div>
  </AppLayout>
</template>
