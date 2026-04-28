<script setup>
import { useLexicon } from '@vuetools/useLexicon'
import Button from 'primevue/button'
import Card from 'primevue/card'
import Column from 'primevue/column'
import ConfirmDialog from 'primevue/confirmdialog'
import DataTable from 'primevue/datatable'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Toast from 'primevue/toast'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import { onMounted, ref } from 'vue'

import request from '../../request.js'
import ActionsColumn from '../ActionsColumn.vue'

const props = defineProps({
  productId: {
    type: Number,
    required: true,
  },
})

const { _ } = useLexicon()
const toast = useToast()
const confirm = useConfirm()

const loading = ref(false)
const saving = ref(false)
const variants = ref([])
const variantDialogVisible = ref(false)
const isNewVariant = ref(true)
const editingVariant = ref(null)

function createEmptyVariant() {
  return {
    name: '',
    article: '',
    price: 0,
    old_price: null,
    ext_id: '',
  }
}

function normalizeVariantPayload(variant) {
  return {
    name: variant.name?.trim() || '',
    article: variant.article?.trim() || null,
    price: Number(variant.price || 0),
    old_price:
      variant.old_price === '' || variant.old_price === null || variant.old_price === undefined
        ? null
        : Number(variant.old_price),
    ext_id: variant.ext_id?.trim() || null,
  }
}

function validateVariant(variant) {
  if (!variant.name?.trim()) {
    return _('ms3_variant_name_required')
  }
  if (variant.price === null || variant.price === undefined || Number(variant.price) < 0) {
    return _('ms3_variant_price_invalid')
  }
  if (
    variant.old_price !== null &&
    variant.old_price !== '' &&
    variant.old_price !== undefined &&
    Number(variant.old_price) < 0
  ) {
    return _('ms3_variant_old_price_invalid')
  }
  return null
}

async function loadVariants() {
  loading.value = true
  try {
    const response = await request.get(`/api/mgr/products/${props.productId}/variants`)
    variants.value = response?.results || []
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: _('error'),
      detail: error.message || _('error_loading_data'),
      life: 5000,
    })
  } finally {
    loading.value = false
  }
}

function openCreateDialog() {
  isNewVariant.value = true
  editingVariant.value = createEmptyVariant()
  variantDialogVisible.value = true
}

function openEditDialog(variant) {
  isNewVariant.value = false
  editingVariant.value = {
    ...variant,
  }
  variantDialogVisible.value = true
}

async function saveVariant() {
  if (!editingVariant.value) return

  const validationError = validateVariant(editingVariant.value)
  if (validationError) {
    toast.add({
      severity: 'warn',
      summary: _('warning'),
      detail: validationError,
      life: 3500,
    })
    return
  }

  saving.value = true
  try {
    const payload = normalizeVariantPayload(editingVariant.value)
    if (isNewVariant.value) {
      await request.post(`/api/mgr/products/${props.productId}/variants`, payload)
    } else {
      await request.put(`/api/mgr/products/${props.productId}/variants/${editingVariant.value.id}`, payload)
    }

    toast.add({
      severity: 'success',
      summary: _('success'),
      detail: isNewVariant.value ? _('ms3_variant_created') : _('ms3_variant_updated'),
      life: 2500,
    })
    variantDialogVisible.value = false
    await loadVariants()
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: _('error'),
      detail: error.message || _('error_saving_data'),
      life: 5000,
    })
  } finally {
    saving.value = false
  }
}

function removeVariant(variant) {
  confirm.require({
    message: _('ms3_variant_remove_confirm'),
    header: _('confirm_delete'),
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: _('delete'),
    rejectLabel: _('cancel'),
    accept: async () => {
      try {
        await request.delete(`/api/mgr/products/${props.productId}/variants/${variant.id}`)
        toast.add({
          severity: 'success',
          summary: _('success'),
          detail: _('ms3_variant_deleted'),
          life: 2500,
        })
        await loadVariants()
      } catch (error) {
        toast.add({
          severity: 'error',
          summary: _('error'),
          detail: error.message || _('error_deleting_data'),
          life: 5000,
        })
      }
    },
  })
}

function getActionsConfig() {
  return [
    { name: 'edit', handler: 'edit', icon: 'pi-pencil', label: _('edit') },
    { name: 'delete', handler: 'delete', icon: 'pi-trash', label: _('delete'), severity: 'danger' },
  ]
}

function formatPrice(value) {
  if (value === null || value === undefined || value === '') {
    return '0'
  }
  return new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(value)
}

onMounted(() => {
  loadVariants()
})
</script>

<template>
  <div class="product-variants-tab">
    <Toast />
    <ConfirmDialog append-to="self" />

    <Card>
      <template #title>
        <div class="variants-header">
          <span>{{ _('ms3_tab_product_variants') }}</span>
          <Button :label="_('ms3_btn_create')" icon="pi pi-plus" severity="success" @click="openCreateDialog" />
        </div>
      </template>

      <template #content>
        <DataTable :value="variants" :loading="loading" striped-rows data-key="id" responsive-layout="scroll">
          <Column field="id" :header="_('ms3_id')" style="width: 5rem" />
          <Column field="name" :header="_('ms3_name')" />
          <Column field="article" :header="_('ms3_article')" style="width: 10rem" />
          <Column field="price" :header="_('ms3_price')" style="width: 8rem">
            <template #body="{ data }">
              {{ formatPrice(data.price) }}
            </template>
          </Column>
          <Column field="old_price" :header="_('ms3_old_price')" style="width: 8rem">
            <template #body="{ data }">
              {{ data.old_price === null ? '-' : formatPrice(data.old_price) }}
            </template>
          </Column>
          <Column field="ext_id" :header="_('ms3_variant_ext_id')" style="width: 10rem" />
          <Column :header="_('ms3_actions')" style="width: 7rem">
            <template #body="{ data }">
              <ActionsColumn
                :data="data"
                :actions="getActionsConfig()"
                grid-id="product-variants"
                @edit="openEditDialog"
                @delete="removeVariant"
                @refresh="loadVariants"
              />
            </template>
          </Column>
        </DataTable>
      </template>
    </Card>

    <Dialog
      v-model:visible="variantDialogVisible"
      :header="isNewVariant ? _('ms3_variant_create') : _('ms3_variant_update')"
      :modal="true"
      :style="{ width: '40rem' }"
      append-to="self"
    >
      <div v-if="editingVariant" class="variant-form">
        <div class="form-row">
          <label>{{ _('ms3_name') }} *</label>
          <InputText v-model="editingVariant.name" />
        </div>
        <div class="form-row">
          <label>{{ _('ms3_article') }}</label>
          <InputText v-model="editingVariant.article" />
        </div>
        <div class="form-row">
          <label>{{ _('ms3_price') }} *</label>
          <InputNumber
            v-model="editingVariant.price"
            :min="0"
            mode="decimal"
            :min-fraction-digits="0"
            :max-fraction-digits="2"
          />
        </div>
        <div class="form-row">
          <label>{{ _('ms3_old_price') }}</label>
          <InputNumber
            v-model="editingVariant.old_price"
            :min="0"
            mode="decimal"
            :min-fraction-digits="0"
            :max-fraction-digits="2"
          />
        </div>
        <div class="form-row">
          <label>{{ _('ms3_variant_ext_id') }}</label>
          <InputText v-model="editingVariant.ext_id" />
        </div>
      </div>

      <template #footer>
        <Button :label="_('cancel')" severity="secondary" icon="pi pi-times" @click="variantDialogVisible = false" />
        <Button :label="_('save')" icon="pi pi-check" :loading="saving" @click="saveVariant" />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.product-variants-tab {
  padding: 0.5rem;
}

.variants-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.variant-form {
  display: flex;
  flex-direction: column;
  gap: 0.875rem;
}

.form-row {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
}
</style>
