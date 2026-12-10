import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const LOADING_ATTRIBUTE = 'data-cross-odoo-report-loading';

export function useCrossOdooReportNavigation() {
  const isLoading = ref(false);

  function visit(url, params, options = {}) {
    if (isLoading.value) return false;

    isLoading.value = true;
    document.body.setAttribute(LOADING_ATTRIBUTE, '');

    try {
      router.get(url, params, {
        ...options,
        onFinish: (event) => {
          isLoading.value = false;
          document.body.removeAttribute(LOADING_ATTRIBUTE);
          options.onFinish?.(event);
        },
      });
    } catch (error) {
      isLoading.value = false;
      document.body.removeAttribute(LOADING_ATTRIBUTE);
      throw error;
    }

    return true;
  }

  return { isLoading, visit };
}
