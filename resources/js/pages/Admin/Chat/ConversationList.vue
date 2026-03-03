<template>
  <div v-if="loading" class="p-8 text-center">
    <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-purple-600 border-t-transparent" />
  </div>

  <div v-else-if="conversations.length === 0" class="p-8 text-center">
    <MessageCircle class="mx-auto h-12 w-12 text-gray-400" />
    <p class="mt-3 text-sm text-gray-600">No conversations found</p>
  </div>

  <div v-else class="divide-y divide-gray-200">
    <button
      v-for="conversation in conversations"
      :key="conversation.id"
      @click="$emit('select', conversation)"
      class="w-full p-4 text-left transition-colors hover:bg-gray-50"
      :class="{
        'bg-purple-50': conversation.id === selectedId,
        'bg-blue-50': conversation.unread_count_admin > 0 && conversation.id !== selectedId,
      }"
    >
      <div class="flex items-start gap-3">
        <!-- Avatar -->
        <div
          class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-blue-600 text-sm font-semibold text-white"
        >
          {{ getInitials(conversation.user?.name) }}
        </div>

        <!-- Content -->
        <div class="min-w-0 flex-1">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <p
                class="truncate text-sm font-semibold text-gray-900"
                :class="{ 'font-bold': conversation.unread_count_admin > 0 }"
              >
                {{ conversation.user?.name }}
              </p>
              <p class="truncate text-xs text-gray-600">
                {{ conversation.user?.email }}
              </p>
            </div>

            <!-- Unread Badge -->
            <div
              v-if="conversation.unread_count_admin > 0"
              class="flex h-5 min-w-5 flex-shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-bold text-white"
            >
              {{ conversation.unread_count_admin > 9 ? '9+' : conversation.unread_count_admin }}
            </div>
          </div>

          <!-- Last Message Preview -->
          <p
            v-if="conversation.last_message"
            class="mt-1 line-clamp-1 text-sm text-gray-600"
          >
            {{ conversation.last_message.message }}
          </p>

          <!-- Status & Time -->
          <div class="mt-1 flex items-center gap-2 text-xs text-gray-500">
            <span
              class="inline-flex items-center gap-1 rounded-full px-2 py-0.5"
              :class="getStatusClass(conversation.status)"
            >
              {{ conversation.status }}
            </span>
            <span v-if="conversation.last_message_at">
              {{ formatTime(conversation.last_message_at) }}
            </span>
          </div>
        </div>
      </div>
    </button>
  </div>
</template>

<script setup lang="ts">
import { MessageCircle } from 'lucide-vue-next'
import type { ChatConversation } from '@/types/chat'

interface Props {
  conversations: ChatConversation[]
  selectedId?: number
  loading?: boolean
}

defineProps<Props>()
defineEmits<{
  select: [conversation: ChatConversation]
}>()

const getInitials = (name?: string) => {
  if (!name) return 'U'
  return name
    .split(' ')
    .map((n) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

const getStatusClass = (status: string) => {
  switch (status) {
    case 'active':
      return 'bg-green-100 text-green-700'
    case 'open':
      return 'bg-blue-100 text-blue-700'
    case 'closed':
      return 'bg-gray-100 text-gray-700'
    default:
      return 'bg-gray-100 text-gray-700'
  }
}

const formatTime = (dateString: string) => {
  const date = new Date(dateString)
  const now = new Date()
  const diff = now.getTime() - date.getTime()
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes}m ago`
  if (hours < 24) return `${hours}h ago`
  if (days < 7) return `${days}d ago`

  return date.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
  })
}
</script>
