<script setup>
import { useLexicon } from '@vuetools/useLexicon'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Textarea from 'primevue/textarea'
import ToggleSwitch from 'primevue/toggleswitch'
import { ref, watch } from 'vue'

const { _ } = useLexicon()

const props = defineProps({
  modelValue: {
    type: [Object, Array, String, null],
    default: null,
  },
})

const emit = defineEmits(['update:modelValue'])

const isJsonMode = ref(false)
const jsonText = ref('')
const jsonError = ref('')
const rows = ref([])

function normalizeToObject(value) {
  if (value == null || value === '') {
    return {}
  }
  if (typeof value === 'string') {
    try {
      const parsed = JSON.parse(value)
      return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {}
    } catch {
      return {}
    }
  }
  if (Array.isArray(value)) {
    return {}
  }
  if (typeof value === 'object') {
    return { ...value }
  }
  return {}
}

function valueToRowString(value) {
  if (value == null) {
    return ''
  }
  if (typeof value === 'string') {
    return value
  }
  try {
    return JSON.stringify(value)
  } catch {
    return String(value)
  }
}

function objectToRows(obj) {
  return Object.entries(obj).map(([key, value]) => ({
    key,
    value: valueToRowString(value),
  }))
}

function rowsToObject(list) {
  const result = {}
  for (const row of list) {
    const key = String(row.key || '').trim()
    if (!key) {
      continue
    }
    const raw = row.value
    if (typeof raw === 'string') {
      const trimmed = raw.trim()
      if (
        (trimmed.startsWith('{') && trimmed.endsWith('}')) ||
        (trimmed.startsWith('[') && trimmed.endsWith(']')) ||
        trimmed === 'true' ||
        trimmed === 'false' ||
        trimmed === 'null' ||
        /^-?\d+(\.\d+)?$/.test(trimmed)
      ) {
        try {
          result[key] = JSON.parse(trimmed)
          continue
        } catch {
          // keep as string
        }
      }
      result[key] = raw
    } else {
      result[key] = raw
    }
  }
  return result
}

function syncFromModel(value) {
  const obj = normalizeToObject(value)
  rows.value = objectToRows(obj)
  jsonText.value = JSON.stringify(obj, null, 2)
  jsonError.value = ''
}

function emitObject(obj) {
  emit('update:modelValue', obj)
}

function emitFromRows() {
  if (isJsonMode.value) {
    return
  }
  emitObject(rowsToObject(rows.value))
}

function switchToJsonMode() {
  const obj = rowsToObject(rows.value)
  jsonText.value = JSON.stringify(obj, null, 2)
  jsonError.value = ''
  isJsonMode.value = true
}

function switchToVisualMode() {
  try {
    const parsed = jsonText.value.trim() === '' ? {} : JSON.parse(jsonText.value)
    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
      jsonError.value = _('properties_json_object_required')
      isJsonMode.value = true
      return
    }
    rows.value = objectToRows(parsed)
    jsonError.value = ''
    isJsonMode.value = false
    emitObject(parsed)
  } catch (e) {
    jsonError.value = e.message || _('properties_json_invalid')
    isJsonMode.value = true
  }
}

function onJsonChange() {
  try {
    if (jsonText.value.trim() === '') {
      jsonError.value = ''
      return
    }
    const parsed = JSON.parse(jsonText.value)
    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
      jsonError.value = _('properties_json_object_required')
      return
    }
    jsonError.value = ''
  } catch (e) {
    jsonError.value = e.message || _('properties_json_invalid')
  }
}

function applyJsonChanges() {
  if (jsonError.value) {
    return
  }
  try {
    const parsed = jsonText.value.trim() === '' ? {} : JSON.parse(jsonText.value)
    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
      jsonError.value = _('properties_json_object_required')
      return
    }
    rows.value = objectToRows(parsed)
    emitObject(parsed)
  } catch (e) {
    jsonError.value = e.message || _('properties_json_invalid')
  }
}

function addRow() {
  rows.value.push({ key: '', value: '' })
}

function removeRow(index) {
  rows.value.splice(index, 1)
  emitFromRows()
}

watch(
  () => props.modelValue,
  value => {
    if (isJsonMode.value) {
      return
    }
    syncFromModel(value)
  },
  { immediate: true, deep: true }
)
</script>

<template>
  <div class="properties-editor">
    <div class="mode-toggle">
      <span class="mode-label">{{ _('validation_mode_visual') }}</span>
      <ToggleSwitch
        :model-value="isJsonMode"
        @update:model-value="val => (val ? switchToJsonMode() : switchToVisualMode())"
      />
      <span class="mode-label">{{ _('validation_mode_json') }}</span>
    </div>

    <div v-if="isJsonMode" class="json-editor">
      <Textarea
        v-model="jsonText"
        :placeholder="_('properties_json_placeholder')"
        rows="10"
        class="w-full json-textarea"
        @update:model-value="onJsonChange"
      />
      <small v-if="jsonError" class="json-error">{{ jsonError }}</small>
      <div class="json-actions">
        <Button
          :label="_('apply')"
          size="small"
          :disabled="!!jsonError"
          @click="applyJsonChanges"
        />
      </div>
    </div>

    <div v-else class="properties-list">
      <div v-for="(row, index) in rows" :key="index" class="property-row">
        <InputText
          v-model="row.key"
          class="property-key"
          :placeholder="_('ms3_property_key')"
          @update:model-value="emitFromRows"
        />
        <InputText
          v-model="row.value"
          class="property-value"
          :placeholder="_('ms3_property_value')"
          @update:model-value="emitFromRows"
        />
        <Button
          v-tooltip="_('remove')"
          icon="pi pi-times"
          severity="danger"
          text
          rounded
          size="small"
          @click="removeRow(index)"
        />
      </div>

      <Button
        icon="pi pi-plus"
        :label="_('ms3_add_property')"
        size="small"
        severity="secondary"
        outlined
        class="add-property-btn"
        @click="addRow"
      />
    </div>
  </div>
</template>

<style scoped>
.properties-editor {
  width: 100%;
}

.mode-toggle {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}

.mode-label {
  font-size: 0.85rem;
  color: var(--p-text-muted-color, #6c757d);
}

.json-textarea {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New',
    monospace;
  font-size: 0.85rem;
}

.json-error {
  display: block;
  color: var(--p-red-500, #ef4444);
  margin-top: 0.35rem;
}

.json-actions {
  margin-top: 0.5rem;
}

.properties-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.property-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.property-key {
  flex: 0 0 36%;
  min-width: 7rem;
}

.property-value {
  flex: 1 1 auto;
  min-width: 8rem;
}

.add-property-btn {
  align-self: flex-start;
  margin-top: 0.25rem;
}
</style>
