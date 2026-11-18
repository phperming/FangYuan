<template>
  <div class="navbar flex">
    <div class="w-[248px] flex items-center">
      <el-image class="!w-[205px]" :src="menulogo"></el-image>
    </div>
    <div class="flex-1 flex justify-between">
      <div class="flex items-center">
        <hamburger :is-active="appStore.sidebar.opened" class="hamburger-container" @toggleClick="toggleSideBar" />
        <breadcrumb class="breadcrumb-container" />
      </div>
      <div class="right-menu flex items-center">
        <el-dropdown class="avatar-container" trigger="click">
          <div class="avatar-wrapper">
            <img v-if="userInfoStore.avatar" :src="userInfoStore.avatar" class="user-avatar">
            <div class="right-menu-item">{{ userInfoStore.name }}</div>
            <el-icon class="el-icon-caret-bottom">
              <arrow-down />
            </el-icon>
          </div>
          <template #dropdown>
            <el-dropdown-menu class="user-dropdown">
              <router-link to="/">
                <el-dropdown-item>首页</el-dropdown-item>
              </router-link>
              <el-dropdown-item divided @click="logout">
                <span style="display:block;">退出登录</span>
              </el-dropdown-item>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
export default {
  name: 'Navbar'
}
</script>

<script lang="ts" setup>
import { ArrowDown } from '@element-plus/icons-vue'
import Breadcrumb from '@/components/Breadcrumb/index.vue'
import Hamburger from '@/components/Hamburger/index.vue'
import { useAppStore } from '@/stores/app';
import { useTagsStore } from "@/stores/tags"
import { useUserInfoStore } from '@/stores/userInfo';
import { useRoute, useRouter } from 'vue-router';
import { logoutApi } from '@/api/home/user';
import menulogo from '@/assets/menulogo.png'
const tagsStore = useTagsStore()
const appStore = useAppStore()
const userInfoStore = useUserInfoStore()
const router = useRouter()
const route = useRoute()

const toggleSideBar = () => {
  appStore.toggleSidebar()
}

const logout = async () => {
  await logoutApi()
  await userInfoStore.reset()
  await tagsStore.clearTags()
  router.push(`/login`)
  // router.push(`/login?redirect=${route.fullPath}`)
}

</script>

<style lang="scss" scoped>
.navbar {
  height: 64px;
  overflow: hidden;
  position: relative;
  background: #fff;
  box-shadow: 0px 2px 6px 0px rgba(0, 0, 0, 0.08);

  .hamburger-container {
    line-height: 46px;
    height: 100%;
    float: left;
    cursor: pointer;
    transition: background .3s;
    -webkit-tap-highlight-color: transparent;

    &:hover {
      background: rgba(0, 0, 0, .025)
    }
  }

  .breadcrumb-container {
    float: left;
  }

  .right-menu {
    float: right;
    height: 100%;
    line-height: 50px;

    &:focus {
      outline: none;
    }

    .right-menu-item {
      display: inline-block;
      padding: 0 0 0 8px;
      height: 100%;
      font-size: 18px;
      color: #5a5e66;
      vertical-align: text-bottom;
      line-height: 40px;

      &.hover-effect {
        cursor: pointer;
        transition: background .3s;

        &:hover {
          background: rgba(0, 0, 0, .025)
        }
      }
    }

    .avatar-container {
      margin-right: 30px;

      .avatar-wrapper {
        margin-top: 5px;
        position: relative;
        display: flex;
        align-items: center;

        .user-avatar {
          cursor: pointer;
          width: 32px;
          height: 32px;
          border-radius: 50%;
          margin-bottom: 4px;
        }

        .el-icon-caret-bottom {
          cursor: pointer;
          position: absolute;
          right: -20px;
          top: 15px;
          font-size: 12px;
        }
      }
    }
  }
}
</style>
