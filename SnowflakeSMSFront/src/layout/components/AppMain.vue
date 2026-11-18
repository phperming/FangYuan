<template>
  <section class="app-main flex flex-col">
    <Tags></Tags>
    <div class="flex-1 overflow-auto p-6">
      <router-view v-slot="{ Component, route }">
        <transition name="fade-transform" mode="out-in">
          <keep-alive :max="10" include="XHome">
            <component :is="Component" :key="route.path" />
          </keep-alive>
        </transition>
      </router-view>
    </div>
  </section>
</template>

<script lang="ts">
export default {
  name: "AppMain",
};
</script>


<script lang="ts" setup>
import Tags from "@/components/Tags/tags.vue"
import { useRoute } from "vue-router";
const route = useRoute()
</script>

<style scoped>
.app-main {
  margin-top: 16px;
  /*50 = navbar  */
  min-height: calc(100vh - 50px);
  width: 100%;
  position: relative;
  overflow: hidden;
}

.app-content {
  padding: 0 20px;
  box-sizing: border-box;
}

.fixed-header+.app-main {
  padding-top: 50px;
}
</style>

<style lang="scss">
// fix css style bug in open el-dialog
.el-popup-parent--hidden {
  .fixed-header {
    padding-right: 15px;
  }
}
</style>
