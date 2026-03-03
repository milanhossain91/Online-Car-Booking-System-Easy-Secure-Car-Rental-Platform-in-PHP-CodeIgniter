<template>
    <div class="fixed right-4 bottom-20 z-50 flex h-[600px] w-[380px] flex-col rounded-lg bg-white shadow-2xl">
        <!-- Header -->
        <div class="flex items-center justify-between rounded-t-lg bg-gradient-to-r from-purple-600 to-blue-600 px-4 py-3 text-white">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                        <MessageCircle :size="20" />
                    </div>
                    <div v-if="isAdminOnline" class="absolute right-0 bottom-0 h-3 w-3 rounded-full border-2 border-white bg-green-500" />
                </div>
                <div>
                    <h3 class="font-semibold">Chat Support</h3>
                    <p class="text-xs opacity-90">
                        {{ isAdminOnline ? "We're online" : 'Leave a message' }}
                    </p>
                </div>
            </div>
            <button @click="close" class="rounded-full p-1 transition-colors hover:bg-white/20">
                <X :size="20" />
            </button>
        </div>

        <!-- Messages Area -->
        <div ref="messagesContainer" class="flex-1 space-y-3 overflow-y-auto bg-gray-50 p-4">
            <div v-if="isLoading" class="flex items-center justify-center py-8">
                <div class="h-8 w-8 animate-spin rounded-full border-4 border-purple-600 border-t-transparent" />
            </div>

            <div v-else-if="allMessages.length === 0" class="py-8 text-center">
                <MessageCircle :size="48" class="mx-auto mb-3 text-gray-400" />
                <p class="text-gray-600">Start a conversation</p>
                <p class="text-sm text-gray-500">Send us a message!</p>
            </div>



            <TransitionGroup v-else name="message" tag="div" class="space-y-3">
                <ChatMessage v-for="message in allMessages" :key="getMessageKey(message)" :message="message" />
            </TransitionGroup>

            <!-- Typing Indicator -->
            <div v-if="isTyping" class="flex items-center gap-2 text-sm text-gray-600">
                <div class="flex gap-1">
                    <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 0ms" />
                    <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 150ms" />
                    <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 300ms" />
                </div>
                <span>Admin is typing...</span>
            </div>
        </div>

        <!-- Input Area -->
        <div class="border-t border-gray-200 bg-white p-4">
            <form @submit.prevent="handleSendMessage" class="flex gap-2">
                <input
                    v-model="messageInput"
                    type="text"
                    placeholder="Type your message..."
                    class="flex-1 rounded-lg border border-gray-300 px-4 py-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                    :disabled="isSending"
                    @input="handleTyping"
                />
                <button
                    type="submit"
                    :disabled="!messageInput.trim() || isSending"
                    class="flex items-center justify-center rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-4 py-2 text-white transition-all hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Send v-if="!isSending" :size="20" />
                    <div v-else class="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent" />
                </button>
            </form>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useChatNotifications, useChatSound } from '@/composables/useChat';
import type { ChatConversation, ChatMessage as ChatMessageType } from '@/types/chat';
import axios from 'axios';
import { MessageCircle, Send, X } from 'lucide-vue-next';
import { io, type Socket } from 'socket.io-client';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import ChatMessage from './ChatMessage.vue';

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const close = () => {
  emit('close');
};

const messagesContainer = ref<HTMLDivElement | null>(null);
const messageInput = ref('');
const conversation = ref<ChatConversation | null>(null);
const messages = ref<ChatMessageType[]>([]);
const incomingMessages = ref<ChatMessageType[]>([]);
const incomingName = ref();
const isLoading = ref(false);
const isSending = ref(false);
const isAdminOnline = ref(false);
const isTyping = ref(false);
const socket = ref<Socket | null>(null);
let typingTimeout: ReturnType<typeof setTimeout> | null = null;
let adminTypingTimeout: ReturnType<typeof setTimeout> | null = null;

const { play: playSound } = useChatSound();
const { requestPermission, show: showNotification } = useChatNotifications();

const user = JSON.parse(localStorage.getItem('user') || '{}');

// Normalize message structure
const normalizeMessage = (raw: any, fallbackUserId?: number | null): ChatMessageType | null => {
    if (!raw) return null;

    const base = typeof raw === 'string' ? { message: raw } : { ...raw };

    // Ensure message field exists
    if (!base.message && base.text) {
        base.message = base.text;
    }

    // Set user_id - only if not explicitly null (admin messages should have null user_id)
    if (base.user_id === undefined && fallbackUserId !== undefined) {
        base.user_id = base.senderId ?? base.sender_id ?? fallbackUserId;
    }

    // Handle timestamp
    if (!base.created_at) {
        if (base.timestamp) {
            base.created_at = base.timestamp instanceof Date ? base.timestamp.toISOString() : base.timestamp;
        } else {
            base.created_at = new Date().toISOString();
        }
    }

    // Generate ID if missing
    if (!base.id) {
        base.id = `msg-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    }

    return base as ChatMessageType;
};

// Merge and sort all messages chronologically
const allMessages = computed(() => {
    const merged = [...messages.value, ...incomingMessages.value];
    
    // Remove duplicates based on ID
    const unique = merged.reduce((acc, msg) => {
        const key = msg.id || `${msg.user_id}-${msg.created_at}`;
        if (!acc.has(key)) {
            acc.set(key, msg);
        }
        return acc;
    }, new Map());

    // Sort by created_at timestamp
    return Array.from(unique.values()).sort((a, b) => {
        const timeA = a.created_at ? new Date(a.created_at).getTime() : 0;
        const timeB = b.created_at ? new Date(b.created_at).getTime() : 0;
        return timeA - timeB;
    });
});

// Generate unique key for message
const getMessageKey = (message: ChatMessageType) => {
    return message.id || `msg-${message.user_id}-${message.created_at}-${Math.random()}`;
};

const scrollToBottom = (force = false) => {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTo({
                top: messagesContainer.value.scrollHeight,
                behavior: force ? 'auto' : 'smooth',
            });
        }
    });
};

const SOCKET_URL = import.meta.env.VITE_SOCKET_URL;

const SOCKET_EVENTS = {
    join: 'set user',
    send: 'client message sent',
    receive: 'client message receive',
    typing: 'chat:typing',
    messageSent: 'message.sent',
    adminTyping: 'admin.typing',
    adminOnline: 'admin.online',
    chatMessage: 'chat message',
};

const cleanupTypingTimers = () => {
    if (typingTimeout) {
        clearTimeout(typingTimeout);
        typingTimeout = null;
    }
    if (adminTypingTimeout) {
        clearTimeout(adminTypingTimeout);
        adminTypingTimeout = null;
    }
};

const connectSocket = () => {
    if (!SOCKET_URL || typeof window === 'undefined') return;

    // Reset previous connection
    if (socket.value) {
        socket.value.removeAllListeners();
        socket.value.disconnect();
    }

    socket.value = io(SOCKET_URL, {
        transports: ['websocket', 'polling'],
        withCredentials: true,
    });

    socket.value.on('connect', () => {
        console.log('user set here', user?.id);

        if (user?.id) {
            socket.value?.emit(SOCKET_EVENTS.join, user?.id);
        }
        console.log('Socket connected');
    });
    socket.value.on(SOCKET_EVENTS.chatMessage, (data: any) => {
        const normalized = normalizeMessage(data?.message, user?.id);
        if (normalized) {
            const exists = incomingMessages.value.some(m => m.id === normalized.id);
            if (!exists) {
                incomingMessages.value.push(normalized);
                scrollToBottom();
            }
        }
    });

    socket.value.on(SOCKET_EVENTS.adminTyping, (data: any) => {
        isTyping.value = data?.is_typing;
    });

    socket.value.on(SOCKET_EVENTS.adminOnline, (status: boolean) => {
        isAdminOnline.value = status;
    });

    // Listen for "client message receive" event from server
    socket.value.on(SOCKET_EVENTS.receive, (data: any) => {
        console.log('🔵 Received admin message event:', data);
        console.log('🔵 Current user ID:', user?.id);
        console.log('🔵 Current incomingMessages count:', incomingMessages.value.length);
        
        // Server sends: { user_id, message } based on socket-server.js line 65-68
        // The server emits: { user_id, message } where user_id is the admin's ID (senderId)
        let messageData: any;
        
        if (data?.message && typeof data.message === 'object' && !data.message.message) {
            // Nested object structure
            messageData = data.message;
        } else if (data?.message && typeof data.message === 'string') {
            // Flat structure: { user_id, message: "text" } - this is what server sends
            messageData = {
                user_id: data.user_id || null, // Admin's user_id (from server)
                message: data.message, // The message text
                created_at: new Date().toISOString(),
            };
        } else if (data?.message) {
            // Already has message object
            messageData = data.message;
        } else {
            // Direct structure: { user_id, message }
            messageData = {
                user_id: data.user_id || null,
                message: data.message || data,
                created_at: new Date().toISOString(),
            };
        }
        
        console.log('🔵 Normalized messageData:', messageData);
        
        const normalized = normalizeMessage(messageData, null);
        console.log('🔵 Normalized result:', normalized);
        
        if (normalized) {
            // Admin messages have user_id from admin (not current user)
            // If user_id matches current user, it's not from admin - skip it
            if (normalized.user_id === user?.id) {
                console.warn('⚠️ Received message with own user_id, skipping');
                return;
            }
            
            // Admin messages should have admin's user_id (not null, but admin's ID)
            // But we want to display it as "not from me", so keep the user_id as is
            
            // Generate ID if missing
            if (!normalized.id) {
                (normalized as any).id = `admin-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
            }
            
            // Generate timestamp if missing
            if (!normalized.created_at) {
                normalized.created_at = new Date().toISOString();
            }
            
            // Check for duplicates
            const exists = incomingMessages.value.some(m => {
                const sameId = m.id === normalized.id;
                const sameContent = m.message === normalized.message && 
                    m.user_id === normalized.user_id &&
                    Math.abs(new Date(m.created_at || 0).getTime() - new Date(normalized.created_at || 0).getTime()) < 2000;
                return sameId || sameContent;
            });
            
            if (!exists) {
                console.log('✅ Adding admin message to UI:', normalized);
                console.log('✅ Message will be from admin (user_id !== current user):', normalized.user_id !== user?.id);
                incomingMessages.value.push(normalized);
                console.log('✅ New incomingMessages count:', incomingMessages.value.length);
                playSound();
                scrollToBottom();
            } else {
                console.log('⏭️ Admin message already exists, skipping');
            }
        } else {
            console.error('❌ Failed to normalize admin message:', data);
        }
    });
};

const loadMessages = async () => {
    isLoading.value = true;
    try {
        const response = await axios.get<{
            messages: { data: ChatMessageType[] };
            conversation: ChatConversation;
        }>('/chat/messages');

        // Normalize loaded messages
        messages.value = Object.values(response.data.messages).map(msg => 
            normalizeMessage(msg, user?.id) || msg
        ).filter(Boolean) as ChatMessageType[];
        
        conversation.value = response.data.conversation;
        connectSocket();
        scrollToBottom(true);
    } catch (error) {
        console.error('Failed to load messages:', error);
    } finally {
        isLoading.value = false;
    }
};

const sendTypingIndicator = (typing: boolean) => {
    socket.value?.emit(SOCKET_EVENTS.typing, {
        conversationId: conversation.value?.id,
        is_typing: typing,
    });
};

const handleSendMessage = async () => {
    if (!messageInput.value.trim() || isSending.value) return;

    isSending.value = true;
    const payload = {
        conversationId: conversation.value?.id,
        senderId: user?.id,
        message: messageInput.value,
    };

    console.log(payload);

    try {
        socket.value?.emit(SOCKET_EVENTS.send, payload, (response: any) => {
            console.log('Message send response:', response);

            if (response?.success && response.message) {
                const normalized = normalizeMessage(response.message, user?.id);
                if (normalized) {
                    // Ensure it's marked as from current user
                    normalized.user_id = normalized.user_id || user?.id;
                    messages.value.push(normalized);
                    messageInput.value = '';
                    sendTypingIndicator(false);
                    scrollToBottom();
                }
            }
        });
    } catch (socketError) {
        console.error('Socket send failed:', socketError);
    } finally {
        isSending.value = false;
    }
};

const handleTyping = () => {
    sendTypingIndicator(true);

    if (typingTimeout) {
        clearTimeout(typingTimeout);
    }

    typingTimeout = setTimeout(() => {
        sendTypingIndicator(false);
    }, 3000);
};

// Watch for new messages and auto-scroll
watch(allMessages, () => {
    scrollToBottom();
}, { deep: true });

onMounted(async () => {
    await loadMessages();
});

onUnmounted(() => {
    cleanupTypingTimers();
    socket.value?.removeAllListeners();
    socket.value?.disconnect();
});
</script>

<style scoped>
.message-enter-active {
    transition: all 0.3s ease;
}

.message-enter-from {
    opacity: 0;
    transform: translateY(10px);
}
</style>
 