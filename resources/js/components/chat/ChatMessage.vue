<template>
    <div class="flex" :class="isFromMe ? 'justify-end' : 'justify-start'">
        <div class="flex max-w-[75%] gap-2" :class="isFromMe ? 'flex-row-reverse' : 'flex-row'">
            <!-- Avatar -->
            <div
                class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full text-sm font-semibold text-white"
                :class="isFromMe ? 'bg-purple-600' : 'bg-blue-600'"
            >
                {{ initials }}
            </div>

            <!-- Message Bubble -->
            <div class="flex flex-col gap-1">
                <div
                    class="rounded-2xl px-4 py-2 shadow-sm"
                    :class="
                        isFromMe
                            ? 'rounded-tr-none bg-gradient-to-r from-purple-600 to-blue-600 text-white'
                            : 'rounded-tl-none bg-white text-gray-800'
                    "
                >
                    <p class="text-sm leading-relaxed break-words whitespace-pre-wrap">
                        {{ message?.message || message }}
                    </p>
                </div>

                <!-- Timestamp & Read Status -->
                <div class="flex items-center gap-1 px-2 text-xs" :class="isFromMe ? 'justify-end' : 'justify-start'">
                    <span class="text-gray-500">{{ formattedTime }}</span>
                   
                    <!-- <span class="text-gray-500">{{ message?.created_at }}</span> -->
                    <Check v-if="isFromMe && message.is_read" :size="12" class="text-blue-600" />
                </div>
                
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import type { ChatMessage } from '@/types/chat';
import { usePage } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    message: ChatMessage;
}

const props = defineProps<Props>();
const page = usePage();

// Get current user ID from localStorage
const currentUserId = computed(() => {
    if (typeof window === 'undefined') return null;
    try {
        const user = JSON.parse(localStorage.getItem('user') || '{}');
        return user?.id || null;
    } catch {
        return null;
    }
});

const isFromMe = computed(() => {
    // Message is from me if user_id matches current user ID
    // If user_id is null/undefined, it's from admin (not from me)
    return props.message?.user_id === currentUserId.value;
});

const initials = computed(() => {
    if (isFromMe.value) {
        // Current user's initials
        const user = typeof window !== 'undefined' ? JSON.parse(localStorage.getItem('user') || '{}') : {};
        const name = user?.name || user?.first_name || 'U';
        return name
            .split(' ')
            .map((n: string) => n[0])
            .join('')
            .toUpperCase()
            .slice(0, 2);
    } else {
        // Admin's initials
        return 'AD';
    }
});

// const formattedTime = computed(() => {
//     const date = new Date(props?.message?.created_at);
//     const now = new Date();
//     const diff = now.getTime() - date.getTime();
//     const minutes = Math.floor(diff / 60000);
//     const hours = Math.floor(diff / 3600000);
//     const days = Math.floor(diff / 86400000);

//     if (minutes < 1) return 'Just now';
//     if (minutes < 60) return `${minutes}m ago`;
//     if (hours < 24) return `${hours}h ago`;
//     if (days < 7) return `${days}d ago`;

//     return date.toLocaleDateString('en-US', {
//         month: 'short',
//         day: 'numeric',
//     });
// });

const formattedTime = computed(() => {
  const now = new Date();
  return now.toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
  });
});

</script>
