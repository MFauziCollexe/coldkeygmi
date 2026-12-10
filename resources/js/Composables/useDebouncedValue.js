import { onScopeDispose, ref, watch } from 'vue';

export function useDebouncedValue(source, delay = 250) {
  const value = ref(source.value);
  let timeout;

  watch(source, (nextValue) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
      value.value = nextValue;
    }, delay);
  });

  onScopeDispose(() => clearTimeout(timeout));

  return value;
}
