import { onScopeDispose, ref } from 'vue';
import { router } from '@inertiajs/vue3';

export function useGmiitLoading() {
  const isLoading = ref(false);
  const removeStartListener = router.on('start', (event) => {
    const visitUrl = event.detail.visit.url;
    isLoading.value = new URL(visitUrl, window.location.origin).pathname.startsWith('/gmiit/');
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
