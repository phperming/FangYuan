<template>
  <div>
    <el-card v-permission="22">
      <el-form>
        <el-row>
          <el-form-item label="关键字">
            <el-input v-model="userFormData.username" placeholder="请输入用户账号或姓名"></el-input>
          </el-form-item>
          <el-form-item label="状态" style="margin-left: 20px">
            <el-select v-model="userFormData.status">
              <el-option v-for="item in searchUseroptions" :key="item.value" :value="item.value"
                :label="item.label"></el-option>
            </el-select>
          </el-form-item>
          <el-form-item label="创建时间" style="margin-left: 20px">
            <el-date-picker v-model="timeList" type="daterange" start-placeholder="开始日期" end-placeholder="结束日期"
              @change="getStampDate" style="width: 300px" />
          </el-form-item>
          <el-form-item style="margin-right: 20px"></el-form-item>
          <el-button type="primary" :icon="Search" @click="getUserList">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button type="success" :icon="FolderAdd" v-permission="25" @click="
            showAddOrUpdateDialog({
              user_id: '',
              username: '',
              password: '',
              role_id: '',
              status: true,
              type: 2,
              remark: '',
              platform_id: '',
            })
            ">新增用户</el-button>
          <el-button @click="userListExport" v-permission="56">导出用户</el-button>
        </el-row>
      </el-form>
      <el-table style="margin: 20px 0" :data="userList" :row-style="{ height: '80px' }" v-loading="isLoading">
        <el-table-column type="selection" width="55" />
        <el-table-column type="index" label="序号" width="80" align="center">
        </el-table-column>
        <el-table-column property="username" label="账户名称" />
        <el-table-column property="rolename" label="角色名称" />
        <el-table-column property="id" label="用户ID" />
        <el-table-column property="integral" label="积分" />
        <el-table-column property="status" label="用户状态">
          <template v-slot="{ row }">
            <el-tag size="large" v-if="row.status" class="ml-2" type="success">启用</el-tag>
            <el-tag size="large" v-else class="ml-2" type="danger">禁用</el-tag>
          </template>
        </el-table-column>
        <el-table-column property="create_time" label="创建时间" />
        <el-table-column label="操作" width="200">
          <template v-slot="{ row }">
            <el-button size="small" text style="color: #409eff; margin-left: 12px" @click="showAddIntegralDialog(row)"
              v-permission="26">添加积分</el-button>
            <el-button size="small" text style="color: #409eff" @click="showAddItemDialog(row)"
              v-permission="29">添加项目</el-button>
            <el-button size="small" text style="color: #409eff" @click="showAddOrUpdateDialog(row)"
              v-permission="25">修改用户</el-button>
            <el-button size="small" text style="color: #409eff" @click="showUpdatePasswordDialog(row)"
              v-permission="23">修改密码</el-button>
            <el-button size="small" text style="color: #409eff" @click="showUpdateRateDialog(row)"
              v-permission="31">修改汇率</el-button>
            <el-popconfirm title="确定删除该用户吗?" width="200" @confirm="userDelete(row)">
              <template #reference>
                <el-button size="small" text style="color: #409eff" v-permission="30">删除用户</el-button>
              </template>
            </el-popconfirm>
            <el-button v-if="userInfoStore.role_id === 1" size="small" text style="color: #409eff"
              @click="showKeyDialog(row)" v-permission="32">秘钥设置</el-button>
            <el-button size="small" text style="color: #409eff" @click="showOperationDialog(row)"
              v-permission="102">精细运营</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getUserList"
        @current-change="getUserList" />
    </el-card>

    <el-dialog v-model="dialogVisible" :title="`${addUserFormData.user_id ? '修改' : '新增'}用户`" width="761">
      <el-form label-width="80px" ref="addUserFormRef" :model="addUserFormData" :rules="userFormRules">
        <el-row>
          <el-form-item label="用户名" prop="username">
            <el-input style="width: 240px" placeholder="请输入用户名称" v-model="addUserFormData.username"></el-input>
          </el-form-item>
          <el-form-item v-if="!addUserFormData.user_id" label="账户密码" prop="password">
            <el-input placeholder="请输入用户密码" v-model="addUserFormData.password"></el-input>
          </el-form-item>
        </el-row>
        <el-row>
          <el-form-item label="关联角色" prop="role_id">
            <el-select v-model="addUserFormData.role_id" placeholder="请选择关联角色" style="width: 240px">
              <el-option v-for="item in roleList" :key="item.id" :label="item.rolename" :value="item.id" />
            </el-select>
          </el-form-item>
          <el-form-item label="用户状态">
            <el-switch v-model="addUserFormData.status"></el-switch>
          </el-form-item>
        </el-row>
        <el-form-item label="用户描述">
          <el-input placeholder="请输入用户描述" v-model="addUserFormData.remark" type="textarea"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="cancel">取消</el-button>
          <el-button type="primary" @click="addOrUpdageUser">
            {{ addUserFormData.user_id ? "修改" : "添加" }}
          </el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog v-model="addIntegralVisable" title="添加积分" width="769">
      <el-form label-width="120px" ref="integralFormRef" :model="addIntegralFormData" :rules="integralFormRules">
        <el-form-item label="充值金额(美元)" prop="money" @input="computedIntegral">
          <el-input placeholder="请输入充值金额" v-model="addIntegralFormData.money" type="number"></el-input>
        </el-form-item>
        <el-row>
          <el-form-item label="汇率">
            <el-input placeholder="请输入汇率" style="margin-right: 20px" v-model="addIntegralFormData.rate"
              disabled></el-input>
          </el-form-item>
          <el-button type="primary" @click="convertRate">转换</el-button>
        </el-row>
        <el-form-item label="充值积分" prop="integral">
          <el-input placeholder="请输入充值积分" v-model="addIntegralFormData.integral" type="number"></el-input>
        </el-form-item>
        <el-form-item label="赠送积分">
          <el-input placeholder="请输入赠送积分" v-model="addIntegralFormData.give_integral" type="number"></el-input>
        </el-form-item>
        <el-form-item label="充值备注">
          <el-input placeholder="充值备注" type="textarea" v-model="addIntegralFormData.remark"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="closeIntegral">取消</el-button>
          <el-button type="primary" @click="submitAddIntegral">
            添加
          </el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog v-model="passwordDialogVisible" title="修改密码" width="769">
      <el-form label-width="80px" ref="updatePasswordRef" :model="updatePasswordFormData" :rules="updatePasswordRules">
        <el-form-item label="新密码" prop="password">
          <el-input v-model="updatePasswordFormData.password" placeholder="请输入新密码"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="passwordDialogVisible = false">取消</el-button>
          <el-button type="primary" @click="updatePassword"> 修改 </el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog v-model="rateDialogVisible" title="修改汇率" width="769">
      <el-form label-width="80px" ref="rateFormRef" :rules="updateRateRules" :model="rateFormData">
        <el-form-item label="汇率" prop="rate">
          <el-input v-model="rateFormData.rate"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="rateDialogVisible = false">取消</el-button>
          <el-button type="primary" @click="updateRate"> 确认 </el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog v-model="keyDialogVisible" title="秘钥设置" width="769">
      <el-form label-width="80px" ref="keyFormRef">
        <el-form-item label="App Key:">
          {{ keyFormData.api_token ? keyFormData.api_token : "未生成" }}
        </el-form-item>
        <el-form-item>
          <el-popconfirm title="确定重置该用户的密钥吗?" width="220" @confirm="resetKey">
            <template #reference>
              <el-button v-if="userInfoStore.role_id === 1" size="small"
                style="color: #409eff; margin-top: 20px">重置秘钥</el-button>
            </template>
          </el-popconfirm>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="keyDialogVisible = false">取消</el-button>
          <el-button type="primary" @click="keyDialogVisible = false">
            确认
          </el-button>
        </span>
      </template>
    </el-dialog>
    <Operation ref="operRef" @success="handleSuccess"></Operation>
    <Project ref="projectRef" @success="getUserList" :productList="productList" :channelList="channelList" :countryList="countryList"></Project>
  </div>
</template>

<script lang="ts">
export default {
  name: "XUser",
};
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted, watch } from "vue";
import { Search, Refresh, FolderAdd } from "@element-plus/icons-vue";
import {
  addOrUpdateUserApi,
  addIntegralApi,
  getUserListApi,
  updatePasswordApi,
  getRoleListApi,
  setExchangeRateApi,
  setUserPriceApi,
  userDeleteApi,
  generateSecretApi,
  getProductsListApi,
  getChannelListApi,
  userListExportApi,
    getCountryListApi,
} from "@/api/acl/user";
import { ElMessage } from "element-plus";
import { useUserInfoStore } from "@/stores/userInfo";
import { Delete, Plus } from "@element-plus/icons-vue";
// 添加项目
import Project from "./dialog/project.vue";
// 精细运营
import Operation from "./dialog/operation.vue";
const projectRef = ref();
const operRef = ref();
const expands = ref([]);
watch(() => expands.value, (newVal) => {
  console.log('newVal:', newVal)
}, {
  immediate: true,
  deep: true
})
//导出用户
const userListExport = async () => {
  await userListExportApi(userFormData);
};
//设置秘钥
const keyDialogVisible = ref(false);
const keyFormData = reactive({
  user_id: "",
  api_token: "",
});
const showKeyDialog = (row) => {
  keyDialogVisible.value = true;
  keyFormData.user_id = row.id;
  keyFormData.api_token = row.api_token;
};
const resetKey = async () => {
  try {
    await generateSecretApi({ user_id: keyFormData.user_id });
    ElMessage({
      type: "success",
      message: "重置秘钥成功",
    });
    await getUserList();
    const res = userList.value.find((item) => item.id === keyFormData.user_id);
    keyFormData.api_token = res.api_token;
  } catch (error) { }
};
//删除用户
const userDelete = async (row) => {
  try {
    await userDeleteApi({ user_id: row.id });
    ElMessage({
      type: "success",
      message: "删除用户成功",
    });
    getUserList();
  } catch (error) { }
};

//新增或修改用户
const addUserFormRef = ref();
const userInfoStore = useUserInfoStore();
const dialogVisible = ref(false);
const roleList = ref([]);
const itemDataForm = reactive<any>({
  user_id: "",
  config: [
    {
      product_id: "",
      channel_ids: "",
      price: "",
    },
  ],
});
const cancel = () => {
  dialogVisible.value = false;
  checkedRoleList.value = [];
};
const addUserFormData = reactive<any>({
  user_id: "",
  username: "",
  password: "",
  role_id: 0,
  status: true,
  remark: "",
});
const checkedRoleList = ref([]);
const showAddOrUpdateDialog = (row) => {
  addUserFormRef.value?.clearValidate();
  getRoleList();
  addUserFormData.user_id = row.id;
  addUserFormData.role_id = row.role_id;
  addUserFormData.status = row.status;
  addUserFormData.remark = row.remark;
  addUserFormData.username = row.username;
  dialogVisible.value = true;
};
const getRoleList = async () => {
  const res = await getRoleListApi();
  roleList.value = res.data.data;
};

const addOrUpdageUser = async () => {
  await addUserFormRef.value.validate();
  try {
    let flag = addUserFormData.status ? 1 : 2;
    addUserFormData.status = flag;
    addUserFormData.username = addUserFormData.username.trim();
    addUserFormData.password = addUserFormData.password.trim();
    await addOrUpdateUserApi(addUserFormData);
    ElMessage({
      type: "success",
      message: `${addUserFormData.user_id ? "修改" : "添加"}用户成功`,
    });
    getUserList();
    dialogVisible.value = false;
  } catch (error) {
    ElMessage({
      type: "error",
      message: `${addUserFormData.user_id ? "修改" : "添加"}用户失败`,
    });
  }
};
const userFormRules = reactive<any>({
  username: [{ required: true, message: "请输入用户名", trigger: "blur" }],
  password: [
    { required: true, message: "请输入密码", trigger: "blur" },
    {
      min: 8,
      max: 20,
      message: "长度在 8 到 20 个字符",
      trigger: "blur",
    },
    {
      pattern: /^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z0-9_!@#$%^&*]{8,20}$/,
      message: "密码长度8-20位，须同时包含字母和数字，只能包含字符!@#$%^&*_",
      trigger: "blur",
    },
  ],
  role_id: [{ required: true, message: "请选择关联角色", trigger: "blur" }],
});
const cancelAddItem = () => {
  getUserList();
  addItemDialogVisible.value = false;
};
//添加积分
const integralFormRef = ref();
const addIntegralVisable = ref(false);
const addIntegralFormData = reactive<any>({
  user_id: "",
  money: 0,
  rate: 0,
  integral: 0,
  give_integral: 0,
  remark: "",
});

const showAddIntegralDialog = (row) => {
  addIntegralFormData.user_id = row.id;
  addIntegralFormData.rate = row.exchange_rate;
  addIntegralFormData.money = 0;
  addIntegralFormData.integral = 0;
  addIntegralFormData.give_integral = 0;
  addIntegralVisable.value = true;
};
const computedIntegral = () => {
  addIntegralFormData.integral =
    addIntegralFormData.money * addIntegralFormData.rate * 100;
};
const submitAddIntegral = async () => {
  if (addIntegralFormData.money === 0) {
    ElMessage({
      type: "error",
      message: "请输入正确的金额",
    });
    return;
  }
  if (
    addIntegralFormData.money * addIntegralFormData.rate * 100 !==
    addIntegralFormData.integral
  ) {
    ElMessage({
      type: "error",
      message: "积分计算有误",
    });
    return;
  }
  await integralFormRef.value.validate();
  try {
    if (addIntegralFormData.give_integral === "") {
      addIntegralFormData.give_integral = 0;
    }
    await addIntegralApi(addIntegralFormData);
    ElMessage({
      type: "success",
      message: "添加积分成功",
    });
    getUserList();
    addIntegralVisable.value = false;
  } catch (error) { }
};

const convertRate = () => {
  addIntegralFormData.integral =
    addIntegralFormData.rate * addIntegralFormData.money * 100;
};

const closeIntegral = () => {
  integralFormRef?.value.clearValidate();
  addIntegralVisable.value = false;
};

//表单校验规则
const integralFormRules = reactive({
  money: [{ required: true, message: "请输入充值金额", trigger: "blur" }],
  integral: [{ required: true, message: "请输入充值积分" }],
});

//新增项目
const addItemDialogVisible = ref(false);
const addItemRef = ref();
const itemList = ref<any>([]);
const channelList = ref([]);
const productList = ref([]);
const countryList = ref([]);
const getChannelList = async () => {
  const res = await getChannelListApi();
  channelList.value = res.data;
};
const getProductsList = async () => {
  const res = await getProductsListApi();
  productList.value = res.data;
};
const getCountryList = async () => {
  const res = await getCountryListApi({is_used: 1});
  countryList.value = res.data;
};
onMounted(getChannelList);
onMounted(getProductsList);
onMounted(getCountryList);
// const showAddItemDialog = (row) => {
// if (row.price_config.length !== 0) {
//   row.price_config.forEach((item) => {
//     item.channel_ids = item.channel_ids.split(",");
//     const res = item.channel_ids.map((element) => {
//       return Number(element);
//     });
//     item.channel_ids = res;
//   });
// }
// itemList.value = row.price_config;
// itemDataForm.user_id = row.id;
//   addItemDialogVisible.value = true;
// };
const submitAddItem = async () => {
  if (itemList.value.length !== 0) {
    if (
      itemList.value[itemList.value.length - 1].product_id === "" ||
      itemList.value[itemList.value.length - 1].channel_ids === "" ||
      itemList.value[itemList.value.length - 1].price === ""
    ) {
      ElMessage({
        type: "error",
        message: "请正确配置项目",
      });
      return;
    }
    try {
      await addItemRef.value.validate();
      itemList.value.forEach((item) => {
        item.channel_ids = item.channel_ids.join();
      });
      itemDataForm.config = JSON.stringify(itemList.value);
      await setUserPriceApi(itemDataForm);
      ElMessage({
        type: "success",
        message: "新增项目成功",
      });
      addItemDialogVisible.value = false;
    } catch (error) { }
    getUserList();
  } else {
    itemDataForm.config = JSON.stringify(itemList.value);
    await setUserPriceApi(itemDataForm);
    ElMessage({
      type: "success",
      message: "新增项目成功",
    });
    addItemDialogVisible.value = false;
    getUserList();
  }
};

const addItem = () => {
  if (!itemList.value.length) {
    itemList.value.push({
      product_id: "",
      channel_ids: "",
      price: "",
      max_limit: "",
    });
  }
  if (
    !itemList.value[itemList.value.length - 1].product_id ||
    !itemList.value[itemList.value.length - 1].channel_ids ||
    !itemList.value[itemList.value.length - 1].price
  ) {
    return;
  }
  itemList.value.push({
    product_id: "",
    channel_ids: "",
    price: "",
    max_limit: 0,
  });
};

const removeItem = (index) => {
  itemList.value.splice(index, 1);
};

watch(itemList, () => {
  if (itemList.value.length === 0) {
    itemList.value.push({
      product_id: "",
      channel_ids: "",
      price: "",
      max_limit: "",
    });
  }
});
const addItemRules = reactive({
  country_id: [{ required: true, message: "请设置产品", trigger: "blur" }],
  price: [{ required: true, message: "请设置价格", trigger: "blur" }],
});
// 添加项目
function showAddItemDialog(row) {
  projectRef.value.open(row);
}
// 精细运营
function showOperationDialog(row) {
  operRef.value.open(row);
}
// 刷新
async function handleSuccess(id) {
  await getUserList();
  requestAnimationFrame(() => {
    const row = userList.value.find(record => record.id === id);
    operRef.value.open(row);
  })
}
//修改汇率
const rateDialogVisible = ref(false);
const rateFormRef = ref();
const rateFormData = reactive({
  id: "",
  rate: 0,
});
const showUpdateRateDialog = (row) => {
  rateDialogVisible.value = true;
  rateFormData.id = row.id;
  rateFormData.rate = row.exchange_rate;
};
const updateRate = async () => {
  await rateFormRef.value.validate();
  await setExchangeRateApi(rateFormData.id, Number(rateFormData.rate));
  ElMessage({
    type: "success",
    message: "设置成功",
  });
  getUserList();
  rateDialogVisible.value = false;
};
const updateRateRules = reactive({
  rate: [{ required: true, message: "请输入汇率", trigger: "blur" }],
});

//修改密码
const updatePasswordRef = ref();
const passwordDialogVisible = ref(false);
const updatePasswordFormData = reactive({
  id: "",
  password: "",
});
const showUpdatePasswordDialog = (row) => {
  passwordDialogVisible.value = true;
  updatePasswordRef.value?.clearValidate();
  updatePasswordFormData.id = row.id;
};
const updatePassword = async () => {
  await updatePasswordRef.value.validate();
  try {
    await updatePasswordApi(
      updatePasswordFormData.id,
      updatePasswordFormData.password
    );
    ElMessage({
      type: "success",
      message: "修改用户密码成功",
    });
    passwordDialogVisible.value = false;
    getUserList();
  } catch (error) { }
};
const updatePasswordRules = reactive<any>({
  password: [
    { required: true, message: "请输入密码", trigger: "blur" },
    {
      pattern: /^[a-zA-Z0-9_!@#$%^&*]{6,32}$/,
      message: "密码长度6-32位，只能包含数字、字母以及字符!@#$%^&*_",
      trigger: "blur",
    },
  ],
});
//重置查询条件
const reset = () => {
  userFormData.username = "";
  userFormData.status = 0;
  userFormData.platform_id = "";
  userFormData.begin_time = 0;
  userFormData.end_time = 0;
  timeList.value = [];
  getUserList();
};

//分页查询用户列表
const currentPage = ref(1);
const pageSize = ref(999);
const total = ref(0);
const userFormData = reactive({
  username: "",
  status: 0,
  platform_id: "",
  begin_time: 0,
  end_time: 0,
});
const isLoading = ref(false);
const timeList = ref<any>([]);
const userList = ref([]);
// 中国标准时间 转换成 年月日
const getStampDate = () => {
  if (timeList.value === null) {
    userFormData.begin_time = 0;
    userFormData.end_time = 0;
    return;
  }
  const date = timeList;
  const stampList = date.value.map((item) => item.getTime());
  userFormData.begin_time = stampList[0] / 1000;
  userFormData.end_time = stampList[1] / 1000 + 86400;
};

const getUserList = async () => {
  isLoading.value = true;
  try {
    const res = await getUserListApi({
      ...userFormData,
      page: currentPage.value,
      size: pageSize.value,
    });
    userList.value = res.data.data.map((item) => {
      if (item.status === 1) {
        item.status = true;
      } else {
        item.status = false;
      }
      return item;
    });
    total.value = res.data.total;
  } catch (error) { }
  isLoading.value = false;
};
onMounted(getUserList);
const searchUseroptions = [
  {
    value: 0,
    label: "全部",
  },
  {
    value: 1,
    label: "启用",
  },
  {
    value: 2,
    label: "禁用",
  },
];
</script>

<style lang="scss" scoped></style>
