import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const LOADING_ATTRIBUTE = 'data-cross-odoo-report-loading';

export function useCrossOdooReportNavigation() {
  const isLoading = ref(false);

  function navigate(startVisit, options) {
    if (isLoading.value) return false;

    isLoading.value = true;
    document.body.setAttribute(LOADING_ATTRIBUTE, '');

    try {
      startVisit({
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

  function visit(url, params, options = {}) {
    return navigate((visitOptions) => router.get(url, params, visitOptions), options);
  }

  function reload(options = {}) {
    return navigate((visitOptions) => router.reload(visitOptions), options);
  }

  return { isLoading, visit, reload };
}
