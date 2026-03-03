<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { computed, ref } from 'vue'
import axios from 'axios'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'
import QuoteForm from '@/components/forms/QuoteForm.vue'

const props = defineProps<{ requestItem: any, invites: any[] }>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Custom Pricing Requests', href: '/admin/custom-pricing-requests' },
  { title: 'Details', href: '#' },
]

// Minimal modal state and actions
const quoteOpen = ref(false)
const creating = ref(false)
const errors = ref<Record<string, string[]>>({})
const invites = ref([...props.invites])
const recentInviteLink = ref<string | null>(null)

const latestInvite = computed(() => invites.value[0] ?? null)

const inviteLink = computed(() => recentInviteLink.value ?? latestInvite.value?.invite_url ?? null)

const form = ref({
  name: props.requestItem?.plan_name || `Custom for ${props.requestItem?.company_name || props.requestItem?.name}`,
  price: '',
  verifications_included: '',
  description: props.requestItem?.requirements || '',
})

const openQuote = () => { quoteOpen.value = true }
const submitQuote = async () => {
  creating.value = true
  errors.value = {}
  recentInviteLink.value = null
  try {
    const { data } = await axios.post(
      route('admin.custom-pricing-requests.quote', props.requestItem.id),
      form.value
    )
    if (data?.invite) {
      invites.value = [data.invite, ...invites.value]
      recentInviteLink.value = data.invite.invite_url
    } else {
      recentInviteLink.value = data.signup_url ?? null
    }
    quoteOpen.value = false
  } catch (e: any) {
    if (e?.response?.status === 422) {
      errors.value = e.response.data.errors || {}
    }
  } finally {
    creating.value = false
  }
}

const formatDateTime = (value?: string | null) => {
  if (!value) return '—'
  return new Date(value).toLocaleString()
}

const formatPrice = (value?: number | string | null) => {
  if (value === null || value === undefined || value === '') return '—'
  const numeric = Number(value)
  if (Number.isNaN(numeric)) return value as string
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD' }).format(numeric)
}
</script>

<template>
  <Head title="Custom Pricing Request" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Custom Pricing Request</h1>
        <button class="btn-primary px-4 py-2 rounded-md" @click="openQuote">Create Quote</button>
      </div>

      <div class="rounded-md border bg-white p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <h2 class="text-sm font-semibold text-gray-500">Plan</h2>
            <div class="mt-1">{{ requestItem.plan_name || '—' }} <span v-if="requestItem.plan_slug" class="text-gray-500">({{ requestItem.plan_slug }})</span></div>
          </div>
          <div>
            <h2 class="text-sm font-semibold text-gray-500">Submitted At</h2>
            <div class="mt-1">{{ new Date(requestItem.created_at).toLocaleString() }}</div>
          </div>
          <div>
            <h2 class="text-sm font-semibold text-gray-500">Name</h2>
            <div class="mt-1">{{ requestItem.name }}</div>
          </div>
          <div>
            <h2 class="text-sm font-semibold text-gray-500">Email</h2>
            <div class="mt-1">{{ requestItem.email }}</div>
          </div>
          <div>
            <h2 class="text-sm font-semibold text-gray-500">Company</h2>
            <div class="mt-1">{{ requestItem.company_name || '—' }}</div>
          </div>
          <div>
            <h2 class="text-sm font-semibold text-gray-500">IP Address</h2>
            <div class="mt-1">{{ requestItem.ip_address || '—' }}</div>
          </div>
          <div class="md:col-span-2">
            <h2 class="text-sm font-semibold text-gray-500">User Agent</h2>
            <div class="mt-1 break-words text-sm text-gray-700">{{ requestItem.user_agent || '—' }}</div>
          </div>
        </div>

        <div>
          <h2 class="text-sm font-semibold text-gray-500">Requirements</h2>
          <div class="mt-2 whitespace-pre-wrap rounded-md border bg-gray-50 p-4">{{ requestItem.requirements }}</div>
        </div>
      </div>

      <div class="rounded-md border bg-white p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-semibold">Invites</h2>
          <span class="text-sm text-gray-500">{{ invites.length }} total</span>
        </div>

        <div v-if="inviteLink" class="rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm">
          <div class="font-medium text-emerald-800">Invite Link Created</div>
          <div class="mt-1 text-emerald-700 break-all"><a :href="inviteLink" target="_blank" rel="noopener" class="underline">{{ inviteLink }}</a></div>
        </div>

        <div v-if="invites.length" class="overflow-x-auto">
          <table class="min-w-full divide-y text-sm">
            <thead>
              <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                <th class="px-4 py-2">Plan</th>
                <th class="px-4 py-2">Status</th>
                <th class="px-4 py-2">Sent</th>
                <th class="px-4 py-2">Expires</th>
                <th class="px-4 py-2">Registered</th>
                <th class="px-4 py-2">Link</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="invite in invites" :key="invite.id" class="hover:bg-gray-50">
                <td class="px-4 py-3">
                  <div class="font-medium text-gray-900">{{ invite.plan?.name || 'Custom Plan' }}</div>
                  <div class="text-xs text-gray-500">{{ formatPrice(invite.plan?.price) }}</div>
                </td>
                <td class="px-4 py-3">
                  <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', invite.status === 'Registered' ? 'bg-green-100 text-green-700' : invite.status === 'Expired' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700']">{{ invite.status }}</span>
                  <div class="text-xs text-gray-500" v-if="invite.uses !== undefined">Uses: {{ invite.uses }} / {{ invite.max_uses ?? '∞' }}</div>
                </td>
                <td class="px-4 py-3">{{ formatDateTime(invite.sent_at) }}</td>
                <td class="px-4 py-3">{{ formatDateTime(invite.expires_at) }}</td>
                <td class="px-4 py-3">
                  <div v-if="invite.used_at">
                    <div>{{ formatDateTime(invite.used_at) }}</div>
                    <div v-if="invite.used_by" class="text-xs text-gray-500">{{ invite.used_by.name }} ({{ invite.used_by.email }})</div>
                  </div>
                  <div v-else>—</div>
                </td>
                <td class="px-4 py-3">
                  <a :href="invite.invite_url" target="_blank" rel="noopener" class="text-primary underline text-sm">Open</a>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-500">
          No invites have been sent yet. Create a quote to generate an invite link.
        </div>
      </div>
    </div>
  </AppLayout>

  <!-- Create Quote Modal -->
  <Dialog v-model:open="quoteOpen">
    <DialogContent class="sm:max-w-lg">
      <DialogHeader>
        <DialogTitle>Create Custom Quote</DialogTitle>
        <DialogDescription>Define a private plan and send a pay-per-verification signup link.</DialogDescription>
      </DialogHeader>

      <form @submit.prevent="submitQuote" class="space-y-4">
        <QuoteForm v-model="form" :errors="errors" />

        <DialogFooter class="gap-2">
          <button type="button" class="px-4 py-2 rounded-md border" @click="quoteOpen = false">Cancel</button>
          <button type="submit" class="btn-primary px-4 py-2 rounded-md" :disabled="creating">
            <span v-if="creating">Creating…</span>
            <span v-else>Create & Send Invite</span>
          </button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
