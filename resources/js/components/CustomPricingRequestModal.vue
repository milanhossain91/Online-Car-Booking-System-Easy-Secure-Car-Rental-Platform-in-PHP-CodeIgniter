<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'

interface Plan {
  id?: number | string
  name?: string
  slug?: string
}

const props = withDefaults(defineProps<{
  open: boolean
  plan?: Plan | null
}>(), {
  open: false,
  plan: null,
})

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'submitted'): void
}>()

const internalOpen = ref(props.open)
watch(() => props.open, (val) => { internalOpen.value = val })
watch(internalOpen, (val) => emit('update:open', val))

const submitting = ref(false)
const errors = ref<Record<string, string[]>>({})

const form = ref({
  name: '',
  email: '',
  company_name: '',
  requirements: '',
})

const planName = computed(() => props.plan?.name || 'Custom Plan')

const close = () => {
  internalOpen.value = false
}

const resetForm = () => {
  form.value = { name: '', email: '', company_name: '', requirements: '' }
  errors.value = {}
}

const submit = async () => {
  submitting.value = true
  errors.value = {}
  try {
    await axios.post('/api/custom-pricing-request', {
      ...form.value,
      plan_id: props.plan?.id || null,
      plan_name: props.plan?.name || null,
      plan_slug: props.plan?.slug || null,
    })
    Swal.fire({
      icon: 'success',
      title: 'Request received',
      text: 'Thanks! We will contact you shortly with a tailored quote.',
    })
    resetForm()
    emit('submitted')
    close()
  } catch (error: any) {
    if (error.response && error.response.status === 422) {
      errors.value = error.response.data.errors || {}
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Something went wrong',
        text: 'Please try again later.',
      })
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="internalOpen">
    <DialogContent class="sm:max-w-lg">
      <DialogHeader>
        <DialogTitle>Request Custom Pricing</DialogTitle>
        <DialogDescription>
          Tell us a bit about your needs for <strong>{{ planName }}</strong> and we’ll get back with a quote.
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-foreground/80">Full Name</label>
          <input v-model="form.name" type="text" class="mt-1 w-full rounded-lg border bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition" :class="{'border-red-500': errors.name}" required />
          <p v-if="errors.name" class="mt-1 text-sm text-red-500">{{ errors.name[0] }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-foreground/80">Email</label>
          <input v-model="form.email" type="email" class="mt-1 w-full rounded-lg border bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition" :class="{'border-red-500': errors.email}" required />
          <p v-if="errors.email" class="mt-1 text-sm text-red-500">{{ errors.email[0] }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-foreground/80">Company</label>
          <input v-model="form.company_name" type="text" class="mt-1 w-full rounded-lg border bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition" :class="{'border-red-500': errors.company_name}" placeholder="Optional" />
          <p v-if="errors.company_name" class="mt-1 text-sm text-red-500">{{ errors.company_name[0] }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-foreground/80">Requirements</label>
          <textarea v-model="form.requirements" rows="5" class="mt-1 w-full rounded-lg border bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition" :class="{'border-red-500': errors.requirements}" required placeholder="Describe your estimated verifications per month, integration needs, SLAs, etc."></textarea>
          <p v-if="errors.requirements" class="mt-1 text-sm text-red-500">{{ errors.requirements[0] }}</p>
        </div>

        <DialogFooter>
          <button type="button" class="px-4 py-2 rounded-md border" @click="close">Cancel</button>
          <button type="submit" class="btn-primary px-4 py-2 rounded-md" :disabled="submitting">
            <span>{{ submitting ? 'Submitting…' : 'Submit Request' }}</span>
          </button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
