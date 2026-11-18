<template>
  <el-card v-permission="73">
    <el-form>
      <el-row>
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
        <el-form-item label="	国家筛选">
          <el-select
            v-model="formData.country_code"
            placeholder="请选择国家"
            filterable
          >
            <el-option
              v-for="item in countryOpiton"
              :key="item.id"
              :value="item.id"
              :label="item.name"
            ></el-option>
          </el-select>
        </el-form-item>
        <el-button
          type="primary"
          :icon="Search"
          @click="getCountryStatsList"
          style="margin-left: 20px"
          >查询</el-button
        >
        <el-button :icon="Refresh" @click="reset">重置</el-button>
      </el-row>
    </el-form>
    <el-table
      :data="countryStatsList"
      v-loading="isLoading"
      :row-style="{ height: '80px' }"
    >
      <el-table-column type="selection" width="55" />
      <el-table-column prop="country_code" label="国家编号"></el-table-column>
      <el-table-column prop="country_name" label="国家"></el-table-column>
      <el-table-column prop="num" label="可用号码数"></el-table-column>
    </el-table>
    <el-pagination
      v-model:current-page="currentPage"
      v-model:page-size="pageSize"
      :page-sizes="[10, 20, 50, 100]"
      layout="prev, pager, next, jumper,->,total, sizes"
      :total="total"
      @size-change="getCountryStatsList"
      @current-change="getCountryStatsList"
    />
  </el-card>
</template>

<script lang="ts">
export default {
  name: "XStatistics",
};
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue";
import { Search } from "@element-plus/icons-vue";
import { countryStatsListApi } from "@/api/phone/countryStatsList";
import { getCountryListApi } from "@/api/acl/user";
import { ElMessage } from "element-plus";
import { downloadFile } from "@/utils/download";
import { getProductListApi } from "@/api/phone/phoneList";
import { Refresh } from "@element-plus/icons-vue";

const BASE_URL = import.meta.env.VITE_API_URL;

//多选事件
const handleSelectionChange = () => {};

//重置
const reset = () => {
  formData.product_id = 2;
  formData.country_code = "";
  getCountryStatsList();
};

//下载文件
const downloadRecord = (url, username, type) => {
  const fileType = url.split(".").pop();
  if (type === 1) {
    downloadFile(BASE_URL + url, `${username}注册成功记录.${fileType}`);
  } else if (type === 2) {
    downloadFile(BASE_URL + url, `${username}注册失败记录.${fileType}`);
  }
};

//分页展示注册数据
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const productOpiton = ref([]);
const countryOpiton = ref();
const formData = reactive({
  product_id: 2,
  country_code: "",
});
const countryStatsList = ref<any>([]);
const isLoading = ref(false);

//获取产品列表
const getProductList = async () => {
  const res = await getProductListApi();
  productOpiton.value = res.data;
};

onMounted(getProductList);

const getCountryList = async () => {
  const res = await getCountryListApi({});
  countryOpiton.value = res.data;
};

const getCountryStatsList = async () => {
  isLoading.value = true;
  try {
    const res = await countryStatsListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    countryStatsList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};

onMounted(getCountryStatsList);
onMounted(getCountryList);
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
