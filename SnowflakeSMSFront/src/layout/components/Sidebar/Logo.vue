<template>
  <div>
    <!-- <img v-if="logo1738" :src="logo1738" class="sidebar-logo"> -->
    <div class="sidebar-logo-container" :class="{ 'collapse': collapse }">
      <transition name="sidebarLogoFade">
        <router-link v-if="collapse" key="collapse" class="sidebar-logo-link" to="/">
          <img v-if="logo1738" :src="logo1738" class="sidebar-logo">
        </router-link>
        <router-link v-else key="expand" class="sidebar-logo-link" to="/">
          <img v-if="logo1940" :src="logo1940" class="sidebar-logo">
        </router-link>
      </transition>
    </div>
  </div>
</template>

<script lang="ts">
export default {
  name: 'SidebarLogo'
}
</script>

<script lang="ts" setup>
import { ref } from 'vue'
import settings from '@/settings'
import logo1940 from "@/assets/logo1940@2x.png"
import logo1738 from "@/assets/logo1738@2x.png"
defineProps({
  collapse: {
    type: Boolean,
    required: true
  }
})

const title = ref(settings.title)
</script>

<style lang="scss" scoped>
.sidebarLogoFade-enter-active {
  transition: opacity 1.5s;
}

.sidebarLogoFade-enter,
.sidebarLogoFade-leave-to {
  opacity: 0;
}

.sidebar-logo-container {
  position: relative;
  width: 100%;
  height: 50px;
  line-height: 50px;
  background: #00162A;
  text-align: center;

  & .sidebar-logo-link {
    height: 100%;
    width: 100%;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;

    & .sidebar-logo {
      height: 22px;
      vertical-align: middle;
      margin-right: 12px;
    }

    & .sidebar-title {
      display: inline-block;
      margin: 0;
      color: #fff;
      font-weight: 600;
      line-height: 50px;
      font-size: 14px;
      font-family: Avenir, Helvetica Neue, Arial, Helvetica, sans-serif;
      vertical-align: middle;
    }
  }

  &.collapse {
    .sidebar-logo {
      margin-right: 0px;
    }
  }
}
</style>
