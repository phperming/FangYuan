<template>
  <div class=" !bg-[#FAFAFA] py-6 sidebar" :class="[isCollapse ? '' : '!w-[248px]']">
    <el-scrollbar wrap-class="scrollbar-wrapper">
      <el-menu :default-active="activeMenu" :collapse="isCollapse" :unique-opened="false" :collapse-transition="false"
        mode="vertical">
        <sidebar-item v-for="route in userInfoStore.menuRoutes" :key="route.path" :item="route"
          :base-path="route.path" />
      </el-menu>
    </el-scrollbar>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import SidebarItem from './SidebarItem.vue'
import { useAppStore } from '@/stores/app'
import { useUserInfoStore } from '@/stores/userInfo'

const route = useRoute()
const appStore = useAppStore()
const userInfoStore = useUserInfoStore()

const activeMenu = computed(() => {
  const { meta, path } = route
  if (meta.activeMenu) {
    return meta.activeMenu as string
  }
  return path
})
const isCollapse = computed(() => !appStore.sidebar.opened)

</script>

<style lang="scss" scoped>
.sidebar {
  box-shadow: 1px 0px 0px 0px rgba(0, 0, 0, 0.08);
}

.el-scrollbar__view {
  border: none !important;
}

:deep(.el-menu) {
  border: none;
  background-color: #FAFAFA !important;
}

:deep(.el-sub-menu__title),
:deep(.el-menu-item) {
  color: #4E5969;
}

:deep(.el-menu) {
  .is-active {
    background: #E6F2FF !important;
    position: relative;
  }

  .el-menu-item.is-active {
    &::after {
      content: '' !important;
      position: absolute !important;
      top: 0 !important;
      right: 0 !important;
      width: 4px !important;
      height: 100% !important;
      background: var(--el-color-primary) !important;
    }
  }
}
</style>
