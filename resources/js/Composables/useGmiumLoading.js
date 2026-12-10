import { onScopeDispose, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const GMIUM_PATHS = ['/gmium/', '/gmisl/listrik', '/gmisl/pdam'];

export function useGmiumLoading() {
  const isLoading = ref(false);
  const removeStartListener = router.on('start', (event) => {
    const visitUrl = event.detail.visit.url;
    const path = new URL(visitUrl, window.location.origin).pathname;
    isLoading.value = GMIUM_PATHS.some((prefix) => (
      prefix.endsWith('/') ? path.startsWith(prefix) : path === prefix
    ));
  });
  const removeFinishListener = router.on('finish', () => {
    isLoading.value = false;
  });

  onScopeDispose(() => {
    removeStartListener();
    removeFinishListener();
  });

  return isLoading;
}
