<template>
  <div class="flex items-center" style="padding: 0 15px" @click="toggleClick">
    <el-image class="size-6" v-if="isActive" :src="shrink"></el-image>
    <el-image class="size-6" v-else :src="expand"></el-image>
  </div>
</template>

<script lang="ts">
export default {
  name: "Hamburger",
};
</script>

<script lang="ts" setup>
import shrink from '@/assets/shrink.png';
import expand from '@/assets/expand.png';
defineProps({
  isActive: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["toggleClick"]);

const toggleClick = () => {
  emit("toggleClick");
};
</script>

<style scoped>
.hamburger {
  display: inline-block;
  vertical-align: middle;
  width: 20px;
  height: 20px;
}

.hamburger.is-active {
  transform: rotate(90deg);
}
</style>
