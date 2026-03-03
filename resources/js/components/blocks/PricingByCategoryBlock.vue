<script setup lang="ts">
import { ref } from 'vue'
import TextLink from '@/components/TextLink.vue'
import CustomPricingRequestModal from '@/components/CustomPricingRequestModal.vue'

const props = defineProps<{ model: Record<string, any> }>()

const modalOpen = ref(false)
const selectedPlan = ref<Record<string, any> | null>(null)

const openCustom = (plan: Record<string, any>) => {
  selectedPlan.value = {
    id: plan.id ?? null,
    name: plan.name ?? null,
    slug: plan.slug ?? null,
  }
  modalOpen.value = true
}
</script>

<template>
  <section class="bg-gray-100 py-20 px-6 md:px-12">
    <div class="container mx-auto">
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl font-bold">{{ props.model.title || 'Pricing' }}</h2>
        <p class="text-foreground/70 mt-2">{{ props.model.subtitle || '' }}</p>
        <!-- <p v-if="props.model.category" class="text-sm text-primary font-medium mt-3">{{ props.model.category.name }}</p> -->
      </div>

      <div v-if="(props.model.plans || []).length > 0" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 mx-auto max-w-6xl">
        <div
          v-for="plan in (props.model.plans || [])"
          :key="plan.id"
          class="border rounded-lg p-6 flex flex-col bg-white transition-all duration-300 ease-out transform hover:-translate-y-1 hover:scale-[1.05] hover:shadow-xl hover:shadow-sky-900/10 hover:border-sky-200/70"
        >
          <div class="flex flex-col gap-1">
            <h3 class="font-semibold text-lg">{{ plan.name }}</h3>
            <span v-if="plan.billing_type === 'one_time'" class="text-xs rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 w-fit">Pay Per Verification</span>
            <span v-else class="text-xs rounded-full bg-blue-100 text-blue-700 px-2 py-0.5 w-fit">Monthly</span>
          </div>
          <div class="mt-2 text-3xl font-extrabold tracking-tight">
            <template v-if="plan.price !== null && plan.price !== undefined">
              ${{ Number(plan.price).toFixed(0) }} <span class="text-base font-medium text-foreground/70">{{ plan.billing_type === 'one_time' ? 'per verification' : '/month' }}</span>
            </template>
            <template v-else>
              Custom Pricing
            </template>
          </div>
          <p v-if="plan.verifications_included" class="text-sm text-foreground/70 mt-2">{{ plan.verifications_included }} verifications included</p>
          <p v-if="plan.description" class="text-sm mt-4 text-foreground/80">{{ plan.description }}</p>
          <ul class="mt-6 space-y-3 text-sm text-foreground/80">
            <li v-for="(feat, idx) in (plan.features || [])" :key="idx" class="flex items-start gap-2">
              <span class="mt-1 w-2 h-2 bg-black rounded-full"></span>
              <span>{{ feat }}</span>
            </li>
          </ul>
          <div class="mt-auto pt-8">
            <template v-if="plan.price !== null && plan.price !== undefined">
              <TextLink :href="route('plan.show', plan.slug)" class="btn-primary w-full text-center px-4 py-3 rounded">{{ plan.cta_label || 'Get Started' }}</TextLink>
            </template>
            <template v-else>
              <button type="button" class="btn-primary w-full text-center px-4 py-3 rounded" @click="openCustom(plan)">
                {{ plan.cta_label || 'Request Custom Pricing' }}
              </button>
            </template>
          </div>
        </div>
      </div>

      <div v-else class="text-center py-12 text-gray-500">
        <p>No plans available in this category.</p>
      </div>
    </div>
  </section>
  <CustomPricingRequestModal v-model:open="modalOpen" :plan="selectedPlan" @submitted="() => {}" />
</template>
