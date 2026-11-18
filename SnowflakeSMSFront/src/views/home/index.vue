<template>
  <keep-alive>
    <div class="home flex flex-col gap-y-6">
      <el-card class="p-3">
        <div class="user-box">
          <div class="avatar">
            <img class=" rounded-full" :src="logo1733" alt="" />
          </div>
          <div class="user-info">
            <h2 class="text-2xl mb-2">你好，{{ username || '--' }}</h2>
            <div class="flex gap-x-6" style="color:#4E5969">
              <div class="flex items-center gap-x-2">
                <span>UID: {{ id }}</span>
                <el-image class="!size-5 cursor-pointer" :src="copy" @click="handleCopy(id)"></el-image>
              </div>
              <div class="flex items-center gap-x-2">
                <span>API秘钥: {{ api_key || '--' }}</span>
                <el-image class="!size-5 cursor-pointer" :src="copy" @click="handleCopy(api_key || '--')"></el-image>
              </div>
            </div>
            <el-button class="download !border-primary !text-primary" @click="downloadApi">API文档下载</el-button>
          </div>
        </div>
      </el-card>
      <div class="flex gap-x-6">
        <el-card class="flex-1 !p-1">
          <div class="integral flex flex-col justify-center items-center">
            <div class="flex items-center gap-x-2 mb-5">
              <img class="!size-8" :src="balance" alt="" />
              <span class=" text-warning">积分余额</span>
            </div>
            <h2 class="text-3xl font-medium">{{ integral }}</h2>
          </div>
        </el-card>
        <el-card class="flex-1 !p-1">
          <div class="integral flex flex-col justify-center items-center">
            <div class="flex items-center gap-x-2 mb-5">
              <img class="!size-8" :src="freeze" alt="" />
              <span class="text-[#3491FA]">冻结积分</span>
            </div>
            <h2 class="text-3xl font-medium">{{ freezing_integral }}</h2>
          </div>
        </el-card>
      </div>
    </div>
  </keep-alive>
</template>

<script lang="ts">
export default {
  name: "XHome",
};
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue";
import { useUserInfoStore } from "@/stores/userInfo";
import { CopyDocument, Delete } from "@element-plus/icons-vue";
import logo1733 from "@/assets/logo1733@2x.png";
import balance from "@/assets/balance.png";
import freeze from "@/assets/freeze.png";
import copy from "@/assets/copy.svg";
import { ElMessage } from "element-plus";
import { addOrderApi, phoneCodeApi, releasePhoneApi } from "@/api/home/index";
import { getCountryListApi, getProductsListApi } from "@/api/acl/user";
const BASE_URL = import.meta.env.VITE_API_URL;
const userInfoStore = useUserInfoStore();
const username = userInfoStore.name;
const id = ref(userInfoStore.id);
const api_key = userInfoStore.api_token;
const integral = ref(userInfoStore.integral);
const freezing_integral = ref(userInfoStore.freezing_integral);
const api_down_url = userInfoStore.api_down_url;

// onMounted(() => {
//   numberList.value = JSON.parse(localStorage.getItem("numberList")) || []
//   if (numberList.value.length > 0) {
//     numberList.value.forEach(item => {
//       getPhoneCode(item.task_id, item.index)
//     })
//   }
// })

// //清除记录
// const deleteRecord = () => {
//   localStorage.removeItem("numberList")
//   numberList.value = JSON.parse(localStorage.getItem("numberList")) || []
//   if (numberList.value.length > 0) {
//     numberList.value.forEach(item => {
//       cancelGetCode(item, item.index)
//     })
//   }
// }

//获取积分
const getIntegral = async () => {
  await userInfoStore.getIntegral();
  integral.value = userInfoStore.integral;
  freezing_integral.value = userInfoStore.freezing_integral;
};
// onActivated(getIntegral)

//取消取码
const cancelGetCode = async (row, index) => {
  numberList.value[index].isreleasing = true;
  try {
    const res = await releasePhoneApi({
      uid: getCodeFormData.uid,
      token: getCodeFormData.token,
      task_id: row.task_id,
      phone: row.phone,
    });
    if (res.data.Code === 1023) {
      ElMessage({
        type: "error",
        message: "当前号码不支持释放",
      });
    }
    clearInterval(numberList.value[index].timer);
    clearInterval(numberList.value[index].countdown);
    numberList.value[index].gettingCode = 3;
    numberList.value[index].isreleasing = false;
  } catch (error) { }
};

//取消取号
const isCancel = ref(false);
const cancelGetPhone = () => {
  isCancel.value = true;
  num.value = 0;
  isDisable.value = false;
};

//手动取码
const num = ref(0);
const getCodeRef = ref();
const productList = ref([]);
const countryList = ref([]);
const isDisable = ref(false);
const numberList = ref([]);
const getCodeFormData = reactive({
  uid: "",
  token: "",
  product_id: "",
  country_code: "",
  code_num: "",
});
const getCodeFormRules = reactive<any>({
  uid: [{ required: true, message: "请输入UID", trigger: "blur" }],
  token: [{ required: true, message: "请输入API密钥", trigger: "blur" }],
  product_id: [{ required: true, message: "请选择产品ID", trigger: "blur" }],
  code_num: [
    { required: true, message: "请输入号码数量", trigger: "blur" },
    {
      pattern: /^([1-9]|[1-4][0-9]|50)$/,
      message: "只能输入1到50之间的整数",
      trigger: "blur",
    },
  ],
});
const addOrder = async () => {
  await getCodeRef.value.validate();
  isDisable.value = true;
  isCancel.value = false;
  let had_num = 0;
  let flag = false;
  const target_num = Number(getCodeFormData.code_num);
  const params = new URLSearchParams();
  params.append("uid", getCodeFormData.uid);
  params.append("token", getCodeFormData.token);
  params.append("product_id", getCodeFormData.product_id);
  params.append("country_code", getCodeFormData.country_code);
  params.append("code_num", getCodeFormData.code_num);
  do {
    try {
      num.value++;
      if (num.value > 1000 * target_num) {
        ElMessage({
          type: "error",
          message: "无法获取到号码,请重新点击获取",
        });
        isDisable.value = false;
        num.value = 0;
        break;
      }
      if (isCancel.value) {
        num.value = 0;
        break;
      }
      const res = await addOrderApi(params);
      if (res.data.Code !== 2003 && res.data.Code !== -1) {
        numberList.value.push(res.data.Data);
        getIntegral();
        getPhoneCode(res.data.Data.task_id, numberList.value.length - 1);
        had_num++;
      }
      if (had_num >= target_num) {
        num.value = 0;
        flag = true;
      }
    } catch (error) { }
  } while (!flag);
  isDisable.value = false;
};

const getPhoneCode = async (id, index) => {
  numberList.value[index].gettingCode = 1;
  numberList.value[index].index = index;
  let countdown = setInterval(() => {
    if (numberList.value[index].num === undefined) {
      numberList.value[index].num = 0;
    }
    numberList.value[index].num = numberList.value[index].num + 1;
  }, 1000);
  let timer;
  timer = setInterval(async () => {
    const res = await phoneCodeApi({
      uid: getCodeFormData.uid,
      token: getCodeFormData.token,
      task_id: id,
    });
    if (res.data.Data.phone_code !== "") {
      numberList.value[index].phone_code = res.data.Data.phone_code;
      clearInterval(timer);
      timer = null;
      numberList.value[index].gettingCode = 2;
    }
  }, 10000);
  numberList.value[index].timer = timer;
  numberList.value[index].countdown = countdown;
  setTimeout(() => {
    clearInterval(timer);
    timer = null;
    clearInterval(countdown);
    countdown = null;
    numberList.value[index].gettingCode = 3;
    ElMessage({
      type: "error",
      message: "获取验证码失败",
    });
  }, 300000);
};

const downloadFile = (path, name) => {
  const xhr = new XMLHttpRequest();
  xhr.open("get", path);
  xhr.responseType = "blob";
  xhr.send();
  xhr.onload = function () {
    if (this.status === 200 || this.status === 304) {
      const fileReader = new FileReader();
      fileReader.readAsDataURL(this.response);
      fileReader.onload = function () {
        const a: any = document.createElement("a");
        a.style.display = "none";
        a.href = this.result;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
      };
    }
  };
};
const downloadApi = () => {
  if (api_down_url === "") {
    ElMessage({
      type: "error",
      message: "API文档为空",
    });
    return;
  }
  downloadFile(BASE_URL + api_down_url, "API文档.pdf");
};
const getCountryList = async () => {
  const res = await getCountryListApi({});
  countryList.value = res.data;
  countryList.value.unshift({
    id: "",
    name: "全部",
  });
};
const getProductsList = async () => {
  const res = await getProductsListApi(0);
  productList.value = res.data;
};

onMounted(getCountryList);
onMounted(getProductsList);

const handleCopy = (data) => {
  let url = data;
  let oInput = document.createElement("input");
  oInput.value = url;
  document.body.appendChild(oInput);
  oInput.select(); // 选择对象;
  document.execCommand("Copy"); // 执行浏览器复制命令
  ElMessage({
    message: "复制成功",
    type: "success",
  });
  oInput.remove();
};
window.onerror = function (msg: any, url, lineNo, columnNo, error) {
  var string = msg.toLowerCase();
  var substring = "script error";
  if (string.indexOf(substring) > -1) {
    alert("Script Error: See Browser Console for Detail");
  } else {
    var message = [
      "Message: " + msg,
      "URL: " + url,
      "Line: " + lineNo,
      "Column: " + columnNo,
      "Error object: " + JSON.stringify(error),
    ].join(" - ");
    alert(message);
  }
  return false;
};
</script>

<style lang="scss" scoped>
.home {
  .user-box {
    display: flex;
    align-items: center;
    position: relative;

    .avatar {
      width: 76px;

      img {
        width: 100%;
      }
    }

    .user-info {
      margin-left: 16px;

      .download {
        position: absolute;
        right: 0;
        top: 20px;
        width: 96px;
        height: 36px;
      }
    }
  }

  .title {
    margin-top: 24px;
    font-size: 18px;
    font-weight: 500;
    border-left: 5px solid #097aff;
    padding-left: 10px;
  }

  .code {
    width: 100%;
  }

  .number {
    width: 100%;
    background-color: #f8f8f8;

    .copy {
      width: 64px;
      margin-left: 20px;
      border: 1px solid #0abc64;
      color: #0abc64;
    }

    .cancel {
      width: 64px;
      border: 1px solid #ff7474;
      color: #ff7474;
    }

    .copy_2 {
      color: #fff;
      margin-left: 20px;
    }
  }
}

:deep(.el-card.is-always-shadow) {
  box-shadow: none !important;
  border: none !important;
  box-shadow: 0px 0px 8px 0px rgba(17,17,26,0.1), 0px 1px 0px 0px rgba(17,17,26,0.05) !important;
}
</style>
