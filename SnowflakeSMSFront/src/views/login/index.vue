<template>
  <div class="size-full flex bg-green-950">
    <div class="flex items-center login-left">
      <el-image class="h-full" :src="loginBg"></el-image>
    </div>
    <div class="bg-white flex-1 flex justify-center items-center">
      <div class="flex flex-col px-6">
        <el-image class="w-[457px] mb-6" :src="logo"></el-image>
        <span class="text-[#A9AEB8]">欢迎回来</span>
        <h1 class=" font-semibold text-3xl my-1 mb-6">登录你的账户</h1>
        <el-form ref="formRef" :model="loginForm" :rules="loginRules" class="login-form flex flex-col gap-2"
          auto-complete="on" label-position="left">
          <el-form-item prop="username">
            <el-input ref="username" v-model="loginForm.username" placeholder="请输入用户名" name="username" type="text"
              tabindex="1" auto-complete="on" clearable>
              <template #prefix>
                <el-image class="size-6" :src="user"></el-image>
              </template>
            </el-input>
          </el-form-item>
          <el-form-item prop="password">
            <el-input :key="passwordType" ref="passwordRef" v-model="loginForm.password" :type="passwordType"
              placeholder="请输入密码" show-password name="password" tabindex="2" auto-complete="on" clearable>
              <template #prefix>
                <el-image class="size-6" :src="password"></el-image>
              </template>
            </el-input>
          </el-form-item>
          <el-form-item prop="code">
            <div class="flex gap-x-3 w-full">
              <el-input class="!w-[244px]" v-model="loginForm.code" placeholder="验证码" name="code" type="text"
                tabindex="2" auto-complete="on" @keyup.enter.native="handleLogin" clearable>
                <template #prefix>
                  <el-image class="size-6" :src="code"></el-image>
                </template>
              </el-input>
              <div class="flex-1 h-[56px] flex justify-between items-center">
                <img class="h-full w-[140px]" :src="codeUrl" alt="验证码" />
                <span class="text-sm text-primary cursor-pointer" @click="getCode">换一张</span>
              </div>
            </div>
          </el-form-item>
          <el-button class="!w-[456px] !h-[68px] !text-xl" :loading="loading" type="primary"
           @click.native.prevent="handleLogin">登 录</el-button>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
export default {
  name: 'Login',
}
</script>

<script lang="ts" setup>
import { useUserInfoStore } from '@/stores/userInfo';
import { ElMessage, type FormInstance } from 'element-plus';
import { getSign } from "@/utils/sign-utils";
import { nextTick, ref, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import user from "@/assets/login/user.svg";
import password from "@/assets/login/password.svg";
import code from "@/assets/login/code.svg";
import loginBg from "@/assets/login-bg.jpg";
import logo from "@/assets/logo.png";
import axios from "axios";
const BASE_URL = import.meta.env.VITE_API_URL;
const userInfoStore = useUserInfoStore()
let codeUrl = ref("")

const route = useRoute()
const router = useRouter()
const loginForm = ref({
  username: "",
  password: "",
  code: ""
})
const loading = ref(false)
const passwordType = ref('password')
const redirect = ref('')
const passwordRef = ref<HTMLInputElement>()
const formRef = ref<FormInstance>()
const getCode = async () => {
  try {
    axios
      .request({
        url: `${BASE_URL}/api/login/refreshCode`, //这里是你的请求url
        responseType: "blob", //这里最重要,不要去掉
        method: "get", //请求方式,看后台的需求,可能是get,post等方式
        headers: {
          appkey: import.meta.env.VITE_APP_KEY,
          sign: getSign(),
          t: sessionStorage.getItem("Stamp")
        }
      })
      .then((res) => {
        const { data, headers } = res
        let blob = new Blob([data], { type: headers['content-type'] });
        codeUrl.value = window.URL.createObjectURL(blob);
      });
  } catch (error) {
    ElMessage({
      type: "error",
      message: error,
    });
  }
}

onMounted(getCode)

watch(() => route, () => {
  if (route.path === "/login") {
    getCode()
  }
})

const validateUsername = (rule: any, value: any, callback: any) => {
  if (value.length === 0) {
    callback(new Error('请输入用户名'))
  } else {
    callback()
  }
}
const validatePassword = (rule: any, value: any, callback: any) => {
  if (value.length < 2) {
    callback(new Error('密码长度不能小于2位'))
  } else {
    callback()
  }
}
const validateCode = (rule: any, value: any, callback: any) => {
  if (Number.isNaN(parseInt(value))) {
    callback(new Error('请输入正确的验证码'))
  }
  if (value.length != 4) {
    callback(new Error('请输入4位的验证码'))
  } else {
    callback()
  }
}

const loginRules = {
  username: [{ required: true, validator: validateUsername }],
  password: [{ required: true, trigger: 'blur', validator: validatePassword }],
  code: [{ required: true, trigger: 'blur', validator: validateCode }]
}

watch(route, () => {
  redirect.value = route.query && route.query.redirect as string
}, { immediate: true })


/* 
切换密码的显示/隐藏
*/
const showPwd = () => {
  if (passwordType.value === 'password') {
    passwordType.value = 'text'
  } else {
    passwordType.value = 'password'
  }
  nextTick(() => {
    passwordRef.value?.focus()
  })
}

/* 
点击登陆的回调
*/
const handleLogin = async () => {
  await formRef.value?.validate()
  loading.value = true
  const { username, password, code } = loginForm.value
  try {
    await userInfoStore.login(username, password, code)
    router.push({ path: redirect.value || '/' })
    ElMessage({
      type: "success",
      message: "登录成功"
    })
  } catch (error) {
    getCode()
  } finally {
    loading.value = false
  }
}
</script>

<style lang="scss" scoped>
.login-left {
  background: linear-gradient(to Bottom, #CAF0BB, #9ADEC5);
}

:deep(.el-input) {
  width: 456px;
  height: 56px;
  font-size: 16px !important;
}

:deep(.el-input__wrapper) {
  box-shadow: none;
  background: #F2F3F5;
}
</style>