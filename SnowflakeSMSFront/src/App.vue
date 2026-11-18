<template>
  <router-view />
</template>

<script lang="ts">
export default {
  name: "App",
};
</script>

<script lang="ts" setup>
import { onMounted } from 'vue';
import { setThemeColor } from './utils/theme';

const debounce = (fn, delay) => {
  let timer = null;
  return function () {
    let context = this;
    let args = arguments;
    clearTimeout(timer);
    timer = setTimeout(function () {
      fn.apply(context, args);
    }, delay);
  }
}

const _ResizeObserver = window.ResizeObserver;
window.ResizeObserver = class ResizeObserver extends _ResizeObserver {
  constructor(callback) {
    callback = debounce(callback, 16);
    super(callback);
  }
}
onMounted(() => {
  setThemeColor({
    primary: "#3491fa",
    warning: "#F7BA1E",
    success: "#029b5e",
    danger: "#eb4d4b"
  })
})
</script>
<style lang="scss">
:deep(.el-select) {
  width: 200px;
}
</style>