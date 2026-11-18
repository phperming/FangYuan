<template>
  <div>
    <el-card v-permission="6">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="参数名称">
            <el-input
              v-model="formData.config_name"
              placeholder="请输入参数名称"
            ></el-input>
          </el-form-item>
          <el-form-item label="参数键名" style="margin-left: 20px">
            <el-input
              v-model="formData.config_key"
              placeholder="请输入参数键名"
            ></el-input>
          </el-form-item>
          <el-form-item label="系统内置" style="margin-left: 20px">
            <el-select v-model="formData.config_type" placeholder="系统内置">
              <el-option
                v-for="item in isDefaultOptions"
                :key="item.value"
                :value="item.value"
                :label="item.label"
              >
              </el-option>
            </el-select>
          </el-form-item>
          <el-form-item label="创建时间" style="margin-left: 20px">
            <el-date-picker
              style="width: 240px"
              v-model="timeList"
              type="daterange"
              start-placeholder="开始时间"
              end-placeholder="结束时间"
              @change="getStampDate"
            />
          </el-form-item>
        </el-row>
      </el-form>
      <el-row>
        <el-button type="primary" :icon="Search" @click="getParameterList"
          >查询</el-button
        >
        <el-button :icon="Refresh" @click="reset">重置</el-button>
        <el-button
          type="success"
          :icon="FolderAdd"
          @click="
            showAddOrUpdateDialog({
              config_id: '',
              config_name: '',
              config_key: '',
              config_value: '',
              config_type: 0,
              remark: '',
            })
          "
          v-permission="7"
          >新增参数</el-button
        >
        <el-popconfirm
          title="确定删除选中的参数吗?"
          width="200"
          @confirm="deleteCheckedParameter"
        >
          <template #reference>
            <el-button type="danger" :icon="Delete" v-permission="8"
              >删除参数</el-button
            >
          </template>
        </el-popconfirm>
      </el-row>
      <el-table
        class="parameter__table"
        ref="multipleTableRef"
        :data="parameterList"
        style="width: 100%"
        :row-style="{ height: '80px' }"
        @selection-change="handleSelectionChange"
        v-loading="isLoading"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column property="config_id" label="参数主键">
        </el-table-column>
        <el-table-column property="config_name" label="参数名称" />
        <el-table-column property="config_key" label="参数键名" />
        <el-table-column property="config_value" label="参数键值" />
        <el-table-column label="系统内置">
          <template v-slot="{ row }">
            {{ row.config_type == 0 ? "否" : "是" }}
          </template>
        </el-table-column>
        <el-table-column property="remark" label="备注" />
        <el-table-column property="create_time" label="创建时间" />
        <el-table-column label="操作">
          <template v-slot="{ row }">
            <el-button
              size="small"
              text
              @click="showAddOrUpdateDialog(row)"
              style="color: #409eff"
              v-permission="7"
              >修改</el-button
            >
            <el-popconfirm
              title="确定重置所有用户的参数吗?"
              width="200"
              @confirm="resetParameter(row)"
            >
              <template #reference>
                <el-button
                  size="small"
                  text
                  style="color: #409eff"
                  v-if="row.config_id === 1"
                  v-permission="9"
                  >重置</el-button
                >
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        v-model:current-page="currentPage"
        v-model:page-size="pageSize"
        :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes"
        :total="total"
        @size-change="getParameterList"
        @current-change="getParameterList"
      />
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="`${dialogFormData.config_id ? '修改' : '添加'}参数`"
      width="768"
    >
      <el-form
        label-width="80px"
        ref="formRef"
        :model="dialogFormData"
        :rules="formRules"
        :validate-on-rule-change="false"
      >
        <el-form-item label="参数名称" prop="config_name">
          <el-input
            style="width: 240px"
            placeholder="请输入参数名称"
            v-model="dialogFormData.config_name"
          ></el-input>
        </el-form-item>
        <el-form-item label="参数键名" prop="config_key">
          <el-input
            style="width: 240px"
            placeholder="请输入参数键名"
            v-model="dialogFormData.config_key"
          ></el-input>
        </el-form-item>
        <el-form-item
          label="参数键值"
          v-if="
            dialogFormData.config_id !== 2 &&
            dialogFormData.config_key !== 'smsWsWhiteUser'
          "
        >
          <el-input
            placeholder="请输入参数键值"
            v-model="dialogFormData.config_value"
            type="textarea"
            :rows="5"
          ></el-input>
        </el-form-item>
        <el-form-item
          label="参数键值"
          v-if="
            dialogFormData.config_id === 2 &&
            dialogFormData.config_key !== 'smsWsWhiteUser'
          "
        >
          <el-radio-group v-model="dialogFormData.config_value">
            <el-radio :label="0" size="small">提前拿号</el-radio>
            <el-radio :label="1" size="small">同时拿号</el-radio>
            <el-radio :label="2" size="small">转发拿号</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item
          label="参数键值"
          v-if="
            dialogFormData.config_id !== 2 &&
            dialogFormData.config_key === 'smsWsWhiteUser'
          "
        >
          <el-select
            v-model="dialogFormData.config_value"
            class="m-2"
            placeholder="请选择用户"
            filterable
            multiple
          >
            <el-option
              v-for="item in userList"
              :key="item.id"
              :label="item.username"
              :value="item.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="系统内置" prop="config_type">
          <el-radio-group v-model="dialogFormData.config_type">
            <el-radio :label="1" size="small">是</el-radio>
            <el-radio :label="0" size="small">否</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注">
          <el-input
            v-model="dialogFormData.remark"
            type="textarea"
            placeholder="请输入备注"
            :rows="5"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="cancel">取消</el-button>
          <el-button type="primary" @click="addOrUpdageParameter">
            {{ `${dialogFormData.config_id ? "修改" : "添加"}` }}
          </el-button>
        </span>
      </template>
    </el-dialog>
  </div>
</template>

<script lang="ts">
export default {
  name: "XParameter",
};
</script>

<script lang="ts" setup>
import { ref, onMounted, reactive } from "vue";
import { Search, Refresh, FolderAdd, Delete } from "@element-plus/icons-vue";
import {
  getParameterApi,
  deleteParameterApi,
  addOrUpdageParameterApi,
  resetParameterApi,
} from "@/api/system/parameter";
import { ElMessage } from "element-plus";
import { getUserListApi } from "@/api/acl/user";

//
const cancel = () => {
  dialogVisible.value = false;
};

//重置参数
const resetParameter = async (row) => {
  try {
    let flag;
    if (row.config_id === 1) {
      flag = "exchangeRate";
    }
    await resetParameterApi({ type: flag });
    ElMessage({
      type: "success",
      message: "重置参数成功",
    });
    getParameterList();
  } catch (error) {}
};

//删除参数
const handleSelectionChange = (val) => {
  multipleSelection.value = val.map((item) => item.config_id);
};

const deleteParameter = async (row) => {
  const id = row.config_id;
  await deleteParameterApi(id);
  ElMessage({
    type: "success",
    message: "删除参数成功",
  });
  getParameterList();
};

const deleteCheckedParameter = async () => {
  if (multipleSelection.value.length === 0) {
    ElMessage({
      type: "error",
      message: "请勾选需要删除的参数",
    });
    return;
  }
  try {
    const checkedList = multipleSelection.value.toString();
    await deleteParameterApi(checkedList);
    ElMessage({
      type: "success",
      message: "删除参数成功",
    });
    getParameterList();
  } catch (error) {}
};

//添加或修改参数
const userList = ref([]);
const isSelect = ref([]);
const dialogVisible = ref(false);
const formRef = ref();
const showAddOrUpdateDialog = async (row) => {
  if (row.config_key === "smsWsWhiteUser") {
    const res = await getUserListApi({ page: 1, size: 999 });
    userList.value = res.data.data;
  }
  dialogVisible.value = true;
  dialogFormData.config_id = row.config_id;
  dialogFormData.config_name = row.config_name;
  dialogFormData.config_key = row.config_key;
  if (row.config_id === 2) {
    dialogFormData.config_value = Number(row.config_value);
  } else {
    if (row.config_key === "smsWsWhiteUser" && row.config_value !== "") {
      dialogFormData.config_value = row.config_value.split(",").map((item) => {
        return Number(item);
      });
    } else {
      dialogFormData.config_value = row.config_value;
    }
  }
  dialogFormData.config_type = row.config_type;
  dialogFormData.remark = row.remark;
  formRef.value?.clearValidate();
};
const dialogFormData = reactive<any>({
  config_id: 0,
  config_name: "",
  config_key: "",
  config_value: "",
  config_type: 0,
  remark: "",
});
//表单校验规则
const formRules = reactive({
  config_name: [{ required: true, message: "请输入参数名称", trigger: "blur" }],
  config_key: [{ required: true, message: "请输入参数键名", trigger: "blur" }],
  config_type: [
    { required: true, message: "请选择是否系统内置", trigger: "blur" },
  ],
});
const addOrUpdageParameter = async () => {
  await formRef.value.validate();
  try {
    if (dialogFormData.config_key === "smsWsWhiteUser") {
      dialogFormData.config_value = dialogFormData.config_value.join() as any;
    }
    const res = await addOrUpdageParameterApi(dialogFormData);
    if (res.result !== 0) {
      ElMessage({
        type: "error",
        message: res.tips,
      });
    }
    ElMessage({
      type: "success",
      message: `${dialogFormData.config_id ? "修改" : "添加"}参数成功`,
    });
    getParameterList();
  } catch (error) {}
  dialogVisible.value = false;
};

//重置功能
const reset = () => {
  (formData.config_name = ""),
    (formData.config_key = ""),
    (formData.begin_time = 0),
    (formData.end_time = 0),
    (formData.config_type = "");
  getParameterList();
};

//查询功能
let formData = reactive({
  config_name: "",
  config_key: "",
  begin_time: 0,
  end_time: 0,
  config_type: "",
});
const timeList = ref<any>([]);

// 中国标准时间 转换成 年月日
const getStampDate = () => {
  if (timeList.value === null) {
    formData.begin_time = 0;
    formData.end_time = 0;
    return;
  }
  const date = timeList;
  const stampList = date.value.map((item) => item.getTime());
  formData.begin_time = stampList[0] / 1000;
  formData.end_time = stampList[1] / 1000 + 86400;
};

//参数列表分页展示
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const parameterList = ref<any>([]);
const isLoading = ref(false);
//获取参数分页展示
const getParameterList = async () => {
  isLoading.value = true;
  try {
    const data = { ...formData, page: currentPage.value, size: pageSize.value };
    const res = await getParameterApi(data);
    parameterList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {
    ElMessage({
      type: "error",
      message: error,
    });
  }
  isLoading.value = false;
};

onMounted(getParameterList);

const multipleTableRef = ref();
const multipleSelection = ref([]);

//下拉菜单选项
const isDefaultOptions = [
  {
    value: 1,
    label: "是",
  },
  {
    value: 0,
    label: "否",
  },
];
</script>

<style lang="scss" scoped>
.parameter__table {
  margin: 20px 0;
}
</style>
