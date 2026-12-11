<template>
  <v-card-text class="py-6">
    <v-form ref="formRef" class="banner-form-grid" @submit.prevent="onSubmit">
      <div class="mb-4">
        <div class="image-picker rounded" role="button" tabindex="0" @click="openImagePicker" @keydown.enter="openImagePicker">
          <v-img v-if="imagePreview" :src="imagePreview" contain />
          <div v-else class="image-picker-empty">
            <v-icon size="36" color="grey-darken-1">mdi-image-plus-outline</v-icon>
            <div class="text-body-2 text-medium-emphasis mt-2">
              {{ hasExistingImage ? 'Select a new banner image' : 'Select banner image' }}
            </div>
          </div>
        </div>
        <div v-if="isEditMode && hasExistingImage" class="text-caption text-medium-emphasis mt-2">
          Keep the current image if you do not select a new one.
        </div>
        <div v-if="imageError" class="text-caption text-error mt-1">{{ imageError }}</div>
        <div v-if="imageInfo.length" class="image-info mt-2">
          <div v-for="info in imageInfo" :key="info.label" class="image-info-item">
            <span class="image-info-label">{{ info.label }}:</span>
            <span class="image-info-value">{{ info.value }}</span>
          </div>
        </div>
        <v-file-input
          ref="imageInputRef"
          v-model="form.image"
          class="d-none"
          variant="outlined"
          density="comfortable"
          accept="image/*"
          prepend-icon=""
          label="Upload Image"
          :rules="[rules.image]"
          @update:model-value="onImageChange"
        />
      </div>

      <v-row>
        <v-col cols="12" class="py-0">
          <app-field-label label="Redirect URL" />
          <v-text-field
            v-model="form.redirectUrl"
            variant="outlined"
            density="comfortable"
            :rules="[rules.url]"
            placeholder="/emi or https://fatafatsewa.com/offer"
            hint="Where the banner and its button go. Leave empty to scroll to the brand's products."
            persistent-hint
          />
        </v-col>

        <v-col cols="12" class="py-0 mt-3">
          <app-field-label label="Heading (optional)" />
          <v-text-field
            v-model="form.heading"
            variant="outlined"
            density="comfortable"
            counter="120"
            :rules="[rules.max(120)]"
            placeholder="Defaults to '<Brand> Price in Nepal.'"
          />
        </v-col>

        <v-col cols="12" class="py-0">
          <app-field-label label="Subtitle (optional)" />
          <v-textarea
            v-model="form.subtitle"
            variant="outlined"
            density="comfortable"
            rows="2"
            auto-grow
            counter="240"
            :rules="[rules.max(240)]"
            placeholder="Defaults to 'Explore <Brand> products in Nepal…'"
          />
        </v-col>

        <v-col cols="12" md="6" class="py-0">
          <app-field-label label="Button text (optional)" />
          <v-text-field
            v-model="form.ctaLabel"
            variant="outlined"
            density="comfortable"
            counter="40"
            :rules="[rules.max(40)]"
            placeholder="Explore products"
          />
        </v-col>

        <v-col cols="12" md="6" class="py-0">
          <app-field-label label="Phone image (optional)" />
          <v-file-input
            v-model="form.mobileImage"
            variant="outlined"
            density="comfortable"
            accept="image/*"
            prepend-icon=""
            prepend-inner-icon="mdi-cellphone"
            :label="currentMobileUrl && !form.removeMobileImage ? 'Replace phone image' : 'Select phone image'"
            hint="Shown on screens up to 600px wide instead of the main image."
            persistent-hint
          />
          <div v-if="currentMobileUrl && !getImageFile(form.mobileImage)" class="d-flex align-center ga-2 mt-2">
            <v-img :src="currentMobileUrl" max-width="72" max-height="72" contain :class="{ 'opacity-40': form.removeMobileImage }" />
            <v-checkbox v-model="form.removeMobileImage" label="Remove phone image" density="compact" hide-details />
          </div>
        </v-col>

        <v-col cols="4" class="py-0">
          <app-field-label label="Start Date" />
          <v-date-input
            v-model="form.startDate"
            :min="today"
            :max="form.endDate ? form.endDate : null"
            prepend-icon=""
            prepend-inner-icon="mdi-calendar"
            variant="outlined"
            density="comfortable"
          />
        </v-col>

        <v-col cols="4" class="py-0">
          <app-field-label label="End Date" />
          <v-date-input
            v-model="form.endDate"
            :min="form.startDate ? form.startDate : null"
            prepend-icon=""
            prepend-inner-icon="mdi-calendar"
            variant="outlined"
            density="comfortable"
          />
        </v-col>

        <v-col cols="4" class="py-0">
          <app-field-label label="Status" />
          <v-select
            v-model="form.status"
            :items="statusOptions"
            variant="outlined"
            density="comfortable"
            :rules="[rules.required]"
          />
        </v-col>
      </v-row>
    </v-form>
  </v-card-text>

  <v-divider />

  <v-card-actions class="pb-4 px-6">
    <v-spacer />
    <v-btn variant="text" :disabled="saving" @click="emit('close')">Cancel</v-btn>
    <v-btn v-if="auth.can('edit-brand')" color="primary" variant="flat" :loading="saving" :disabled="saving" @click="onSubmit">
      {{ submitLabel }}
    </v-btn>
  </v-card-actions>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { saveBrandBanner, updateBrandBanner } from '@/api/brands.api';
import AppFieldLabel from '@/components/shared/AppFieldLabel.vue';
import { getErrorMessage } from '@/shared/errors';
import { useSnackbarStore } from '@/stores/snackbar.store';
import { useAuthStore } from '@/stores/auth.store';

const auth = useAuthStore();

type BrandBannerItem = {
  id: number | string;
  url?: string | null;
  title?: string | null;
  alt_text?: string | null;
  meta?: {
    type?: string | null;
    status?: string | null;
    end_date?: string | null;
    is_default?: boolean;
    start_date?: string | null;
    redirect_url?: string | null;
    heading?: string | null;
    subtitle?: string | null;
    cta_label?: string | null;
    mobile_url?: string | null;
  } | null;
  size_info?: string | null;
};

const props = defineProps<{
  brandId: number | string | null;
  banner?: BrandBannerItem | null;
  mode?: 'create' | 'edit';
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', payload?: unknown): void;
}>();

const formRef = ref();
const imageInputRef = ref();
const saving = ref(false);
const imagePreviewUrl = ref('');
const imageDimensions = ref<{ width: number; height: number } | null>(null);
const imageError = ref('');
const today = new Date();
const snackbar = useSnackbarStore();

const isEditMode = computed(() => props.mode === 'edit' && Boolean(props.banner?.id));
const hasExistingImage = computed(() => Boolean(props.banner?.url));
const submitLabel = computed(() => (isEditMode.value ? 'Update Banner' : 'Save Banner'));

const form = reactive({
  image: null as File | File[] | null,
  redirectUrl: '',
  startDate: null as Date | null,
  endDate: null as Date | null,
  status: 'active',
  heading: '',
  subtitle: '',
  ctaLabel: '',
  mobileImage: null as File | File[] | null,
  removeMobileImage: false,
});

const currentMobileUrl = computed(() => String(props.banner?.meta?.mobile_url ?? '').trim());

const statusOptions = [
  { title: 'Active', value: 'active' },
  { title: 'Inactive', value: 'inactive' },
];

const rules = {
  required: (value: unknown) => (String(value ?? '').trim() ? true : 'Required'),
  image: (value: File | File[] | null) => (getImageFile(value) || hasExistingImage.value) ? true : 'Image is required',
  url: (value: string) => {
    const text = String(value ?? '').trim();
    if (!text) return true;
    return /^(https?:\/\/\S+|\/(?!\/)\S*)$/i.test(text)
      ? true
      : 'Enter a full http(s) URL or a site path starting with /';
  },
  max: (limit: number) => (value: string) => String(value ?? '').trim().length <= limit || `Maximum ${limit} characters`,
};

const imagePreview = computed(() => imagePreviewUrl.value || String(props.banner?.url ?? '').trim());
const imageInfo = computed(() => {
  const file = getImageFile(form.image);
  if (!file) return [];

  const items = [
    { label: 'Name', value: file.name },
    { label: 'Type', value: file.type || 'Unknown type' },
    { label: 'Size', value: formatBytes(file.size) },
  ];

  if (imageDimensions.value) {
    const { width, height } = imageDimensions.value;
    items.push({ label: 'Dimensions', value: `${width}x${height}` });
    items.push({ label: 'Aspect Ratio', value: formatAspectRatio(width, height) });
  }

  return items;
});

watch(
  () => props.banner,
  (banner) => {
    form.image = null;
    form.redirectUrl = String(banner?.meta?.redirect_url ?? '').trim();
    form.startDate = toDate(banner?.meta?.start_date ?? null);
    form.endDate = toDate(banner?.meta?.end_date ?? null);
    form.status = String(banner?.meta?.status ?? 'active') === 'inactive' ? 'inactive' : 'active';
    form.heading = String(banner?.meta?.heading ?? '');
    form.subtitle = String(banner?.meta?.subtitle ?? '');
    form.ctaLabel = String(banner?.meta?.cta_label ?? '');
    form.mobileImage = null;
    form.removeMobileImage = false;
    imageError.value = '';
    if (imagePreviewUrl.value.startsWith('blob:')) {
      URL.revokeObjectURL(imagePreviewUrl.value);
    }
    imagePreviewUrl.value = '';
    imageDimensions.value = null;
  },
  { immediate: true },
);

function getImageFile(value: File | File[] | null): File | null {
  if (Array.isArray(value)) return value[0] ?? null;
  return value ?? null;
}

function onImageChange(value: File | File[] | null) {
  const file = getImageFile(value);
  imageError.value = '';
  if (imagePreviewUrl.value && imagePreviewUrl.value.startsWith('blob:')) {
    URL.revokeObjectURL(imagePreviewUrl.value);
  }
  imageDimensions.value = null;
  imagePreviewUrl.value = file ? URL.createObjectURL(file) : '';
  if (imagePreviewUrl.value) {
    const image = new Image();
    image.onload = () => {
      imageDimensions.value = {
        width: image.naturalWidth,
        height: image.naturalHeight,
      };
    };
    image.src = imagePreviewUrl.value;
  }
}

function openImagePicker() {
  imageInputRef.value?.$el?.querySelector?.('input')?.click?.();
}

function formatBytes(bytes: number): string {
  if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
  const units = ['B', 'KB', 'MB', 'GB'];
  let size = bytes;
  let unitIndex = 0;
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex += 1;
  }
  return `${size.toFixed(size >= 10 || unitIndex === 0 ? 0 : 1)} ${units[unitIndex]}`;
}

function formatAspectRatio(width: number, height: number): string {
  const divisor = gcd(width, height);
  return `${width / divisor}:${height / divisor}`;
}

function gcd(a: number, b: number): number {
  return b === 0 ? a : gcd(b, a % b);
}

function toDate(value: unknown): Date | null {
  if (!value) return null;
  if (value instanceof Date) return value;

  const raw = String(value).trim();
  if (!raw) return null;

  const parsed = new Date(raw);
  return Number.isNaN(parsed.getTime()) ? null : parsed;
}

async function onSubmit() {
  const { valid } = (await formRef.value?.validate?.()) ?? { valid: true };
  if (!valid) return;

  const image = getImageFile(form.image);
  if (!image && !hasExistingImage.value) {
    imageError.value = 'Select image';
    snackbar.show({ message: 'Select image', color: 'error' });
    return;
  }

  const brandId = props.brandId;
  if (brandId === null || brandId === undefined || String(brandId).trim() === '') {
    snackbar.show({ message: 'Brand id is required.', color: 'error' });
    return;
  }

 
  saving.value = true;
  try {
    const payload = new FormData();
    payload.append('redirect_url', String(form.redirectUrl ?? '').trim());
    payload.append('start_date', formatDateToYMD(form.startDate));
    payload.append('end_date', formatDateToYMD(form.endDate));
    payload.append('status', form.status);
    payload.append('heading', form.heading.trim());
    payload.append('subtitle', form.subtitle.trim());
    payload.append('cta_label', form.ctaLabel.trim());
    if (image) {
      payload.append('image', image);
    }
    const mobileImage = getImageFile(form.mobileImage);
    if (mobileImage) {
      payload.append('mobile_image', mobileImage);
    } else if (form.removeMobileImage) {
      payload.append('remove_mobile_image', '1');
    }

    const response = isEditMode.value && props.banner?.id
      ? await updateBrandBanner(brandId, props.banner.id, payload)
      : await saveBrandBanner(brandId, payload);

    snackbar.show({
      message: (response as any)?.message || (isEditMode.value ? 'Brand banner updated successfully.' : 'Brand banner saved successfully.'),
      color: 'success',
    });
    emit('saved', (response as any)?.data ?? { id: props.banner?.id ?? null });
    emit('close');
  } catch (error) {
    snackbar.show({ message: getErrorMessage(error), color: 'error' });
  } finally {
    saving.value = false;
  }
}

function formatDateToYMD(date: Date | null): string {
  if (!date) return '';
  const value = new Date(date);
  if (Number.isNaN(value.getTime())) return '';

  const year = value.getFullYear();
  const month = String(value.getMonth() + 1).padStart(2, '0');
  const day = String(value.getDate()).padStart(2, '0');

  return `${year}-${month}-${day}`;
}
</script>

<style scoped>
.banner-form-grid {
  display: grid;
  gap: 16px;
}

.image-picker {
  width: 100%;
  aspect-ratio: 16 / 9;
  max-height: 250px;
  overflow: hidden;
  cursor: pointer;
  border: 2px dashed #000;
  object-fit: contain;
}

.image-picker-empty {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 20px;
}

.image-info {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 14px;
}

.image-info-item {
  font-size: 0.75rem;
  line-height: 1.35;
}

.image-info-label {
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
  margin-right: 4px;
}

.image-info-value {
  color: rgba(var(--v-theme-on-surface), 0.7);
}
</style>
