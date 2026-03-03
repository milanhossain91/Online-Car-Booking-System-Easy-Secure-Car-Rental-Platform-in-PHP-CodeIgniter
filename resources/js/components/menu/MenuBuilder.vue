<script setup lang="ts">
import { ref, watch } from 'vue'
import Draggable from 'vuedraggable'
import MenuItemForm from './MenuItemForm.vue'

export interface MenuItem {
  id: number | string
  name: string
  url?: string
  item_model?: string
  model_id?: number
  target?: '_blank' | '_self'
  class?: string
  icon?: string
  children?: MenuItem[]
  mega_menu?: { enabled: boolean; columns: number }
  custom_fields?: Record<string, any>
}

const MAX_DEPTH = 3

const props = defineProps<{ modelValue: MenuItem[] }>()
const emit = defineEmits<{ (e: 'update:modelValue', value: MenuItem[]): void }>()

const items = ref<MenuItem[]>([])
const openIds = ref<Set<MenuItem['id']>>(new Set())

// Flag to prevent emit loop when items is updated from props
let skipNextEmit = false

// Initialize items from props
function initFromProps(val: MenuItem[] | undefined) {
  skipNextEmit = true
  items.value = Array.isArray(val) ? JSON.parse(JSON.stringify(val)) : []
}

watch(() => props.modelValue, initFromProps, { immediate: true, deep: true })

function toggleOpen(id: MenuItem['id']) {
  const s = new Set(openIds.value)
  if (s.has(id)) s.delete(id)
  else s.add(id)
  openIds.value = s
}

// Emit cleaned items to parent
function emitItems() {
  const cleanItems = (list: MenuItem[]): MenuItem[] => {
    return list.map(item => {
      const cleaned: MenuItem = { ...item }
      if (item.children && item.children.length > 0) {
        cleaned.children = cleanItems(item.children)
      } else {
        delete cleaned.children
      }
      return cleaned
    })
  }
  const cleaned = cleanItems(items.value)
  console.log('[MenuBuilder] Emitting items:', JSON.stringify(cleaned, null, 2))
  emit('update:modelValue', cleaned)
}

// Get item by path
function getItemByPath(path: number[]): MenuItem | null {
  let current: MenuItem[] = items.value
  let item: MenuItem | null = null
  for (const idx of path) {
    if (!current || !current[idx]) return null
    item = current[idx]
    current = item.children || []
  }
  return item
}

// Update item at path
function updateItemAtPath(path: number[], value: MenuItem) {
  let current: MenuItem[] = items.value
  for (let i = 0; i < path.length - 1; i++) {
    current = current[path[i]].children || []
  }
  // Preserve children from original item
  const original = current[path[path.length - 1]]
  current[path[path.length - 1]] = { ...value, children: original?.children }
  emitItems()
}

// Remove item at path
function removeItemAtPath(path: number[]) {
  let current: MenuItem[] = items.value
  for (let i = 0; i < path.length - 1; i++) {
    current = current[path[i]].children || []
  }
  current.splice(path[path.length - 1], 1)
  emitItems()
}

// Move item to be a child of the previous sibling
function nestItem(path: number[]) {
  const idx = path[path.length - 1]
  if (idx === 0) return // Can't nest first item
  
  let current: MenuItem[] = items.value
  for (let i = 0; i < path.length - 1; i++) {
    current = current[path[i]].children || []
  }
  
  // Get the item to nest and the target parent
  const itemToNest = current[idx]
  const targetParent = current[idx - 1]
  
  // Check depth limit
  const currentDepth = path.length
  if (currentDepth >= MAX_DEPTH) return
  
  // Remove from current position
  current.splice(idx, 1)
  
  // Add to target parent's children
  if (!targetParent.children) {
    targetParent.children = []
  }
  targetParent.children.push({ ...itemToNest })
  
  emitItems()
}

// Move item to parent level (un-nest)
function unnestItem(path: number[]) {
  if (path.length < 2) return // Already at top level
  
  const parentPath = path.slice(0, -1)
  const childIdx = path[path.length - 1]
  const parentIdx = parentPath[parentPath.length - 1]
  
  // Get parent's container
  let parentContainer: MenuItem[] = items.value
  for (let i = 0; i < parentPath.length - 1; i++) {
    parentContainer = parentContainer[parentPath[i]].children || []
  }
  
  // Get the parent item
  const parent = parentContainer[parentIdx]
  
  // Get the item to unnest
  const itemToMove = parent.children![childIdx]
  
  // Remove from parent's children
  parent.children!.splice(childIdx, 1)
  
  // Add after parent
  parentContainer.splice(parentIdx + 1, 0, { ...itemToMove, children: itemToMove.children || undefined })
  
  emitItems()
}

// Handle drag end for reordering within the same list
function onDragEnd() {
  emitItems()
}

// Drag options (same-list reordering only)
const dragOptions = {
  animation: 200,
  handle: '.drag-handle',
  ghostClass: 'ghost-item'
}

function getItemTypeLabel(item: MenuItem): string {
  if (item.item_model === 'divider') return 'Divider'
  if (item.item_model === 'heading') return 'Heading'
  if (item.item_model === 'custom') return 'Custom'
  if (item.item_model) return item.item_model.split('\\').pop() || 'Item'
  return 'Item'
}

function getItemBgClass(depth: number): string {
  if (depth === 1) return 'bg-gray-100'
  if (depth === 2) return 'bg-blue-50'
  return 'bg-purple-50'
}

function getBorderClass(depth: number): string {
  if (depth === 1) return 'border-gray-300'
  if (depth === 2) return 'border-blue-300'
  return 'border-purple-300'
}

function canNest(path: number[], idx: number): boolean {
  return idx > 0 && path.length < MAX_DEPTH
}

function isDivider(item: MenuItem): boolean {
  return item.item_model === 'divider'
}

function isHeading(item: MenuItem): boolean {
  return item.item_model === 'heading'
}

function isSpecialItem(item: MenuItem): boolean {
  return isDivider(item) || isHeading(item)
}
</script>

<template>
  <div class="menu-builder">
    <div class="content-panel p-4 border rounded bg-white">
      <p class="text-sm text-gray-600 mb-3">
        <i class="fa fa-info-circle text-blue-500 mr-1"></i>
        Drag to reorder. Use <span class="font-semibold">→</span> to nest under previous item, <span class="font-semibold">←</span> to move up a level.
      </p>
      
      <div class="menu-items-container">
        <!-- Level 1 (Top level) -->
        <Draggable 
          :list="items" 
          v-bind="dragOptions"
          @end="onDragEnd"
          item-key="id" 
          class="space-y-2 min-h-[60px]"
        >
          <template #item="{ element: item1, index: idx1 }">
            <div class="draggable-item level-1" :data-id="item1.id">
              <div class="bg-white border rounded shadow-sm">
                <!-- Level 1 Header -->
                <div :class="['flex items-center gap-2 px-3 py-2 rounded-t', getItemBgClass(1)]">
                  <span class="drag-handle cursor-move select-none text-gray-400 hover:text-gray-600 text-lg">⋮⋮</span>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="text-sm font-medium text-gray-800 truncate">{{ item1.name }}</span>
                      <span v-if="item1.children?.length" class="text-xs bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">
                        {{ item1.children.length }} sub
                      </span>
                    </div>
                  </div>
                  <button v-if="canNest([idx1], idx1)" type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-gray-100" @click="nestItem([idx1])" title="Nest under previous item">
                    <i class="fa fa-arrow-right text-gray-500"></i>
                  </button>
                  <button type="button" class="flex items-center" @click="toggleOpen(item1.id)">
                    <span class="text-xs px-2 py-1 rounded border bg-white text-gray-700 hover:bg-gray-50">
                      {{ getItemTypeLabel(item1) }}
                      <i class="fa ml-1 text-gray-500" :class="openIds.has(item1.id) ? 'fa-caret-up' : 'fa-caret-down'"></i>
                    </span>
                  </button>
                  <button type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-red-50 hover:text-red-600" @click="removeItemAtPath([idx1])">
                    <i class="fa fa-times"></i>
                  </button>
                </div>

                <!-- Level 1 Collapsible body -->
                <div v-show="openIds.has(item1.id)" class="p-3 border-t">
                  <MenuItemForm :modelValue="item1" @update:modelValue="(v) => updateItemAtPath([idx1], v)" @delete="removeItemAtPath([idx1])" />
                </div>
              </div>

              <!-- Level 2 Children -->
              <div class="ml-8 mt-2" v-if="item1.children && item1.children.length > 0">
                <Draggable
                  :list="item1.children"
                  v-bind="dragOptions"
                  @end="onDragEnd"
                  item-key="id"
                  :class="['space-y-2 border-l-2 border-dashed pl-3', getBorderClass(1)]"
                >
                  <template #item="{ element: item2, index: idx2 }">
                    <div class="draggable-item level-2" :data-id="item2.id">
                      <div class="bg-white border rounded shadow-sm">
                        <!-- Level 2 Header -->
                        <div :class="['flex items-center gap-2 px-3 py-2 rounded-t', getItemBgClass(2)]">
                          <span class="drag-handle cursor-move select-none text-gray-400 hover:text-gray-600 text-lg">⋮⋮</span>
                          <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                              <span class="text-sm font-medium text-gray-800 truncate">{{ item2.name }}</span>
                              <span v-if="item2.children?.length" class="text-xs bg-purple-100 text-purple-700 px-1.5 py-0.5 rounded">
                                {{ item2.children.length }} sub
                              </span>
                            </div>
                          </div>
                          <button v-if="canNest([idx1, idx2], idx2)" type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-gray-100" @click="nestItem([idx1, idx2])" title="Nest under previous item">
                            <i class="fa fa-arrow-right text-gray-500"></i>
                          </button>
                          <button type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-blue-50 text-blue-600" @click="unnestItem([idx1, idx2])" title="Move to parent level">
                            <i class="fa fa-arrow-left"></i>
                          </button>
                          <button type="button" class="flex items-center" @click="toggleOpen(item2.id)">
                            <span class="text-xs px-2 py-1 rounded border bg-white text-gray-700 hover:bg-gray-50">
                              {{ getItemTypeLabel(item2) }}
                              <i class="fa ml-1 text-gray-500" :class="openIds.has(item2.id) ? 'fa-caret-up' : 'fa-caret-down'"></i>
                            </span>
                          </button>
                          <button type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-red-50 hover:text-red-600" @click="removeItemAtPath([idx1, idx2])">
                            <i class="fa fa-times"></i>
                          </button>
                        </div>

                        <!-- Level 2 Collapsible body -->
                        <div v-show="openIds.has(item2.id)" class="p-3 border-t">
                          <MenuItemForm :modelValue="item2" @update:modelValue="(v) => updateItemAtPath([idx1, idx2], v)" @delete="removeItemAtPath([idx1, idx2])" />
                        </div>
                      </div>

                      <!-- Level 3 Children -->
                      <div class="ml-8 mt-2" v-if="item2.children && item2.children.length > 0">
                        <Draggable
                          :list="item2.children"
                          v-bind="dragOptions"
                          @end="onDragEnd"
                          item-key="id"
                          :class="['space-y-2 border-l-2 border-dashed pl-3', getBorderClass(2)]"
                        >
                          <template #item="{ element: item3, index: idx3 }">
                            <div class="draggable-item level-3" :data-id="item3.id">
                              <div class="bg-white border rounded shadow-sm">
                                <!-- Level 3 Header -->
                                <div :class="['flex items-center gap-2 px-3 py-2 rounded-t', getItemBgClass(3)]">
                                  <span class="drag-handle cursor-move select-none text-gray-400 hover:text-gray-600 text-lg">⋮⋮</span>
                                  <div class="flex-1 min-w-0">
                                    <span class="text-sm font-medium text-gray-800 truncate">{{ item3.name }}</span>
                                  </div>
                                  <button type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-purple-50 text-purple-600" @click="unnestItem([idx1, idx2, idx3])" title="Move to parent level">
                                    <i class="fa fa-arrow-left"></i>
                                  </button>
                                  <button type="button" class="flex items-center" @click="toggleOpen(item3.id)">
                                    <span class="text-xs px-2 py-1 rounded border bg-white text-gray-700 hover:bg-gray-50">
                                      {{ getItemTypeLabel(item3) }}
                                      <i class="fa ml-1 text-gray-500" :class="openIds.has(item3.id) ? 'fa-caret-up' : 'fa-caret-down'"></i>
                                    </span>
                                  </button>
                                  <button type="button" class="px-2 py-1 text-xs rounded border bg-white hover:bg-red-50 hover:text-red-600" @click="removeItemAtPath([idx1, idx2, idx3])">
                                    <i class="fa fa-times"></i>
                                  </button>
                                </div>

                                <!-- Level 3 Collapsible body -->
                                <div v-show="openIds.has(item3.id)" class="p-3 border-t">
                                  <MenuItemForm :modelValue="item3" @update:modelValue="(v) => updateItemAtPath([idx1, idx2, idx3], v)" @delete="removeItemAtPath([idx1, idx2, idx3])" />
                                </div>
                              </div>
                            </div>
                          </template>
                        </Draggable>
                      </div>
                    </div>
                  </template>
                </Draggable>
              </div>
            </div>
          </template>
        </Draggable>
      </div>

      <!-- Empty state -->
      <div v-if="!items.length" class="text-center py-8 text-gray-400 border-2 border-dashed rounded mt-4">
        <i class="fa fa-list text-3xl mb-2"></i>
        <p>No menu items yet. Add items from the left panel.</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
.ghost-item {
  opacity: 0.5;
  background: #e0f2fe !important;
  border: 2px dashed #0ea5e9 !important;
}

.level-2::before,
.level-3::before {
  content: '';
  position: absolute;
  left: -12px;
  top: 16px;
  width: 10px;
  height: 2px;
  background: #d1d5db;
}

.level-2,
.level-3 {
  position: relative;
}
</style>
