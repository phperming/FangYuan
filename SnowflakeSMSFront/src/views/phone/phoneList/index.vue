<template>
  <div>
    <el-card v-permission="66">
      <el-form>
        <el-row>
          <el-form-item label="国家">
            <el-input
              v-model="formData.country_code"
              placeholder="请输入国家"
            ></el-input>
          </el-form-item>
          <el-form-item label="产品ID">
            <el-select v-model="formData.product_id" placeholder="请选择产品">
              <el-option
                v-for="item in productOpiton"
                :key="item.id"
                :value="item.id"
                :label="`${item.id}-${item.name}`"
              ></el-option>
            </el-select>
          </el-form-item>
          <el-form-item label="状态">
            <el-select v-model="formData.status" placeholder="请选择状态">
              <el-option
                v-for="item in statusOpiton"
                :key="item.value"
                :value="item.value"
                :label="item.label"
              ></el-option>
            </el-select>
          </el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            @click="getPhoneList"
            style="margin-left: 20px"
            >查询</el-button
          >
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button
            type="success"
            :icon="FolderAdd"
            @click="showImportLogListDialog"
            v-permission="65"
            >导入号码</el-button
          >
        </el-row>
      </el-form>

      <el-table
        :data="phoneList"
        :row-style="{ height: '80px' }"
        v-loading="isLoading"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column
          type="index"
          label="序号"
          width="80"
          align="center"
        ></el-table-column>
        <el-table-column prop="country_code" label="国家"></el-table-column>
        <el-table-column prop="phone" label="手机号"></el-table-column>
        <el-table-column prop="used1_name" label="使用人1"></el-table-column>
        <el-table-column prop="used2_name" label="使用人2"></el-table-column>
        <el-table-column prop="used3_name" label="使用人3"></el-table-column>
        <el-table-column prop="status" label="状态">
          <template v-slot="{ row }">
            <el-tag
              size="large"
              v-if="row.status === 0"
              class="ml-2"
              type="danger"
              >未使用</el-tag
            >
            <el-tag
              size="large"
              v-if="row.status === 1"
              class="ml-2"
              type="success"
              >使用中</el-tag
            >
            <el-tag
              size="large"
              v-if="row.status === 2"
              class="ml-2"
              type="success"
              >已完成</el-tag
            >
            <el-tag
              size="large"
              v-if="row.status === 3"
              class="ml-2"
              type="info"
              >已删除</el-tag
            >
          </template>
        </el-table-column>
        <el-table-column
          prop="create_time"
          label="创建时间"
          width="100"
        ></el-table-column>
      </el-table>
      <el-pagination
        v-model:current-page="currentPage"
        v-model:page-size="pageSize"
        :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes"
        :total="total"
        @size-change="getPhoneList"
        @current-change="getPhoneList"
      />
    </el-card>

    <el-dialog v-model="importLogListVisable" title="上传号码" width="600">
      <el-form label-width="80">
        <el-form-item label="产品ID">
          <el-select
            v-model="phoneImportFormData.product_id"
            placeholder="请选择产品"
          >
            <el-option
              v-for="item in productOpiton"
              :key="item.id"
              :value="item.id"
              :label="`${item.id}-${item.name}`"
            ></el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="上传文件">
          <el-upload
            ref="uploadRef"
            v-model:file-list="fileList"
            class="upload-demo"
            :action="`${BASE_URL}/api/upload/fileUpload`"
            :on-preview="handlePreview"
            :on-remove="handleRemove"
            :before-remove="beforeRemove"
            :before-upload="beforeUpload"
            :limit="1"
            :on-exceed="handleExceed"
            :on-success="handleAvatarSuccess"
            :headers="headers"
            accept="text/plain"
          >
            <el-button type="primary" :icon="Upload">点击上传</el-button>
            <template #tip>
              <div class="el-upload__tip">上传文件只支持txt格式</div>
            </template>
          </el-upload>
        </el-form-item>
      </el-form>

      <template #footer>
        <span class="dialog-footer">
          <el-button @click="importLogListVisable = false">取消</el-button>
          <el-button type="primary" @click="importPhone"> 添加 </el-button>
        </span>
      </template>
    </el-dialog>
  </div>
</template>

<script lang="ts">
export default {
  name: "XStatistics",
};
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue";
import { Search, Refresh, FolderAdd, Upload } from "@element-plus/icons-vue";
import {
  getPhoneListApi,
  importApi,
  getProductListApi,
} from "@/api/phone/phoneList";
import { useUserInfoStore } from "@/stores/userInfo";
import moment from "moment";
import { getSign } from "@/utils/sign-utils";
import { ElMessage, ElMessageBox } from "element-plus";
import type { UploadProps, UploadUserFile } from "element-plus";

const BASE_URL = import.meta.env.VITE_API_URL;
const userInfoStore = useUserInfoStore();

//导入号码
const importLogListVisable = ref(false);
const fileList = ref<UploadUserFile[]>([]);
const phoneImportFormData = reactive({
  product_id: 2,
  file_url: "",
});
const headers = reactive({
  token: userInfoStore.token,
  sign: getSign(),
  appKey: import.meta.env.VITE_APP_KEY,
  t: sessionStorage.getItem("Stamp"),
});
const showImportLogListDialog = () => {
  fileList.value = [];
  phoneImportFormData.product_id = 2;
  phoneImportFormData.file_url = "";
  importLogListVisable.value = true;
};
const importPhone = async () => {
  try {
    const res = await importApi(phoneImportFormData);
    ElMessage({
      type: "success",
      message: res.tips,
    });
    importLogListVisable.value = false;
    getPhoneList();
  } catch (error) {}
};

const beforeUpload: UploadProps["beforeUpload"] = (rawFile) => {
  // rawFile 代表上传图片文件数据
  // rawFile.type 文件类型
  const fileTypes = ["text/plain"];
  if (!fileTypes.includes(rawFile.type)) {
    ElMessage.error("上传文件只能是txt格式!");
    // 返回false，上传失败（不会上传了）
    return false;
    // rawFile.size 文件大小，单位字节byte
  } else if (rawFile.size / 1024 > 50000) {
    ElMessage.error("文件大小不能超过50Mb!");
    return false;
  }
  headers.sign = getSign();
  headers.t = sessionStorage.getItem("Stamp");
  // 返回true，继续上传
  return true;
};
const handleAvatarSuccess: UploadProps["onSuccess"] = (response) => {
  phoneImportFormData.file_url = response.data.url;
  // 清除表单校验结果
  //   addOrderFormRef.value.clearValidate(["file"]);
};
const handleRemove: UploadProps["onRemove"] = (file, uploadFiles) => {
  console.log(file, uploadFiles);
};

const handlePreview: UploadProps["onPreview"] = (uploadFile) => {
  console.log(uploadFile);
};

const handleExceed: UploadProps["onExceed"] = (files, uploadFiles) => {
  ElMessage.warning(`最多只能添加一个txt文件`);
};
const beforeRemove: UploadProps["beforeRemove"] = (uploadFile, uploadFiles) => {
  return ElMessageBox.confirm(
    `Cancel the transfer of ${uploadFile.name} ?`
  ).then(
    () => true,
    () => false
  );
};
//重置
const reset = () => {
  (formData.country_code = ""), (formData.status = ""), getPhoneList();
};

//多选事件
const handleSelectionChange = () => {};
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const productOpiton = ref([]);
const formData = reactive({
  country_code: "",
  product_id: 2,
  status: "",
});
const phoneList = ref<any>([]);
const isLoading = ref(false);
const getProductList = async () => {
  const res = await getProductListApi();
  productOpiton.value = res.data;
};

onMounted(getProductList);

const statusOpiton = ref([
  {
    value: "",
    label: "全部",
  },
  {
    value: 0,
    label: "未使用",
  },
  {
    value: 1,
    label: "使用中",
  },
  {
    value: 2,
    label: "已完成",
  },
  {
    value: 3,
    label: "已删除",
  },
]);
const getPhoneList = async () => {
  isLoading.value = true;
  try {
    const res = await getPhoneListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    phoneList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};

onMounted(getPhoneList);
</script>

<style lang="scss" scoped>
.consumption__btn {
  margin-left: 20px;
}

.el-form-item {
  margin-left: 10px;
}

.el-table {
  margin: 20px 0;
}
</style>
