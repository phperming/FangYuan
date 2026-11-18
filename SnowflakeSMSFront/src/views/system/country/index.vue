<template>
  <div>
    <el-card v-permission="82">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="状态" style="margin-left: 20px">
            <el-select v-model="formData.status">
              <el-option
                v-for="item in channelOption"
                :key="item.id"
                :value="item.id"
                :label="item.value"
              >
              </el-option>
            </el-select>
          </el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            style="margin-left: 20px"
            @click="getSourceCountryMachineList"
            >查询</el-button
          >
          <el-button
            type="success"
            :icon="FolderAdd"
            style="margin-left: 20px"
            @click="
              showDialog({
                id: '',
                country_code: [],
                source_type: '',
                machine_id: '',
                status: 1,
              })
            "
            v-permission="83"
            >新增机器国家配置</el-button
          >
        </el-row>
      </el-form>
      <el-table
        class="channel_table"
        ref="multipleTableRef"
        :data="sourceCountryMachineList"
        style="width: 100%"
        :row-style="{ height: '80px' }"
        v-loading="isLoading"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column property="id" label="配置ID"> </el-table-column>
        <el-table-column property="source_type" label="资源方ID" />
        <el-table-column property="machine_id" label="机器ID" />
        <el-table-column property="country" label="国家" />
        <el-table-column property="status" label="状态">
          <template v-slot="{ row }">
            <el-tag
              size="large"
              v-if="row.status === 1"
              class="ml-2"
              type="success"
              >生效</el-tag
            >
            <el-tag
              size="large"
              v-if="row.status === 2"
              class="ml-2"
              type="danger"
              >未生效</el-tag
            >
          </template>
        </el-table-column>
        <el-table-column property="create_time" label="创建时间" />
        <el-table-column label="操作">
          <template v-slot="{ row }">
            <el-button
              text
              @click="showDialog(row)"
              v-permission="83"
              size="small"
              style="color: #409eff"
              >编辑</el-button
            >
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        v-model:current-page="currentPage"
        v-model:page-size="pageSize"
        :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes"
        :total="total"
        @size-change="getSourceCountryMachineList"
        @current-change="getSourceCountryMachineList"
      />
    </el-card>

    <el-dialog
      :title="`${addCountryFormData.id === '' ? '新增' : '修改'}机器国家配置`"
      width="768px"
      v-model="dialogVisible"
      :close-on-click-modal="false"
    >
      <el-form
        label-width="80"
        ref="channelRef"
        :model="addCountryFormData"
        :rules="poolFormRules"
      >
        <el-form-item label="机器ID" prop="machine_id">
          <el-input
            style="width: 240px"
            v-model="addCountryFormData.machine_id"
            placeholder="请输入机器ID"
          ></el-input>
        </el-form-item>
        <el-form-item label="资源方ID" prop="source_type">
          <el-input
            style="width: 240px"
            v-model="addCountryFormData.source_type"
            placeholder="请输入资源方ID"
          ></el-input>
        </el-form-item>
        <el-form-item label="国家编码" prop="country_code">
          <el-select
            v-model="addCountryFormData.country_code"
            class="m-2"
            placeholder="请选择国家"
            filterable
            multiple
            style="width: 400px"
          >
            <el-option
              v-for="item in countryList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            /> </el-select
          ><el-checkbox
            v-model="isAllChecked"
            label="全选"
            size="large"
            style="margin-left: 10px"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="addCountryFormData.status" class="ml-4">
            <el-radio :label="1" size="large">生效</el-radio>
            <el-radio :label="2" size="large">未生效</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="reset">取消</el-button>
          <el-button type="primary" @click="submitAddCountry">
            {{ `${addCountryFormData.id ? "修改" : "添加"}` }}
          </el-button>
        </span>
      </template>
    </el-dialog>
  </div>
</template>

<script lang="ts">
export default {
  name: "XCountry",
};
</script>

<script lang="ts" setup>
import { reactive, ref, onMounted, watch } from "vue";
import {
  sourceCountryMachineListApi,
  sourceCountryMachineAddApi,
} from "@/api/system/country";
import { getCountryListApi } from "@/api/acl/user";
import { Search, FolderAdd } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";

//获取国家
const isAllChecked = ref(false);

watch(
  () => isAllChecked.value,
  () => {
    if (isAllChecked.value) {
      countryList.value.forEach((element) => {
        if (
          !addCountryFormData.country_code.includes(element.id) &&
          element.id !== "AA"
        ) {
          addCountryFormData.country_code.push(element.id);
        }
      });
    } else {
      addCountryFormData.country_code = [];
    }
  }
);

const countryList = ref([]);
const getCountryList = async () => {
  const res = await getCountryListApi({ is_used: 1 });
  countryList.value = res.data;
};

//新增或修改渠道
const channelRef = ref();
const dialogVisible = ref(false);
const addCountryFormData = reactive<any>({
  id: "",
  country_code: [],
  machine_id: "",
  source_type: "",
  status: 1,
});
const showDialog = (row) => {
  channelRef.value?.clearValidate();
  isAllChecked.value = false;
  addCountryFormData.id = row.id;
  if (row.country) {
    addCountryFormData.country_code = row.country.split(",");
  }
  addCountryFormData.machine_id = row.machine_id;
  addCountryFormData.source_type = row.source_type;
  addCountryFormData.status = row.status;

  getCountryList();
  dialogVisible.value = true;
};
const submitAddCountry = async () => {
  await channelRef.value.validate();
  try {
    const country_code = addCountryFormData.country_code.join();
    await sourceCountryMachineAddApi({ ...addCountryFormData, country_code });
    ElMessage({
      type: "success",
      message: `${addCountryFormData.id ? "修改" : "新增"}机器国家配置成功`,
    });
    reset();
    getSourceCountryMachineList();
  } catch (error) {}
};
const poolFormRules = reactive<any>({
  country_code: [{ required: true, message: "请选择国家", trigger: "blur" }],
  source_type: [{ required: true, message: "请输入资源方ID", trigger: "blur" }],
  machine_id: [{ required: true, message: "请输入机器ID", trigger: "blur" }],
});

const reset = () => {
  isAllChecked.value = false;
  addCountryFormData.id = "";
  addCountryFormData.country_code = [];
  addCountryFormData.machine_id = "";
  addCountryFormData.source_type = "";
  addCountryFormData.status = 1;
  dialogVisible.value = false;
};

//分页查询
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const isLoading = ref(false);
const sourceCountryMachineList = ref([]);
const formData = reactive({
  status: 0,
});
const handleSelectionChange = () => {};
const getSourceCountryMachineList = async () => {
  isLoading.value = true;
  try {
    const res = await sourceCountryMachineListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    sourceCountryMachineList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};
onMounted(getSourceCountryMachineList);

const channelOption = ref([
  {
    id: 0,
    value: "全部",
  },
  {
    id: 1,
    value: "生效",
  },
  {
    id: 2,
    value: "未生效",
  },
]);
</script>

<style lang="scss" scoped>
.channel_table {
  margin: 20px 0;
}
</style>
