/**
 * Chat TypeScript Type Definitions
 * Types for the live chat system
 */

export interface User {
  id: number
  name: string
  email: string
  roles?: string[]
}

export interface ChatMessage {
  id: number
  conversation_id: number
  user_id: number
  message: string
  is_read: boolean
  read_at: string | null
  created_at: string
  updated_at: string
  user?: User
}

export type ConversationStatus = 'open' | 'active' | 'closed' | 'archived'

export interface ChatConversation {
  id: number
  user_id: number
  admin_id: number | null
  status: ConversationStatus
  last_message_at: string | null
  unread_count_user: number
  unread_count_admin: number
  closed_at: string | null
  created_at: string
  updated_at: string
  user?: User
  admin?: User | null
  messages?: ChatMessage[]
  last_message?: ChatMessage
}

export type ChatAvailabilityMode = 'admin_online_only' | 'always_available'

export interface ChatSettings {
  enabled: boolean
  availability_mode: ChatAvailabilityMode
  sound_enabled: boolean
  auto_close_days?: number
  notification_emails?: string[]
}

export interface ChatStats {
  total: number
  unread: number
  active: number
  open: number
  closed?: number
}

export interface TypingUser {
  user_id: number
  user_name: string
  is_typing: boolean
  conversation_id: number
}

export interface MessageSentEvent {
  message: ChatMessage
  conversation: {
    id: number
    unread_count_user: number
    unread_count_admin: number
    last_message_at: string
  }
}

export interface UserTypingEvent {
  user_id: number
  user_name: string
  is_typing: boolean
  conversation_id: number
}

export interface AdminStatusEvent {
  admin_id: number
  admin_name: string
  is_online: boolean
}

// Pagination response
export interface PaginatedResponse<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number
  to: number
}

// API Response types
export interface ApiResponse<T> {
  success: boolean
  message?: string
  data?: T
  errors?: Record<string, string[]>
}

// Chat filter options
export type ChatFilter = 'all' | 'unread' | 'active' | 'open' | 'closed'
