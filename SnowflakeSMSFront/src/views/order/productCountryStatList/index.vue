<template>
  <el-card v-permission="89">
    <el-form>
      <el-row>
        <el-form-item label="用户名称">
          <el-input v-model="formData.username" placeholder="请输入用户名称"></el-input>
        </el-form-item>
        <el-form-item label="产品ID">
          <el-select v-model="formData.product_id" placeholder="请选择产品">
            <el-option v-for="item in productOpiton" :key="item.product_id" :value="item.product_id"
              :label="`${item.product_id}-${item.productname}`"></el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="渠道名称">
          <el-input v-model="formData.channelname" placeholder="请输入渠道名称"></el-input>
        </el-form-item>
        <el-form-item label="国家编码">
          <el-input v-model="formData.country_code" placeholder="请输入国家编码"></el-input>
        </el-form-item>
        <el-form-item label="创建时间">
          <el-date-picker style="width: 240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
            end-placeholder="结束日期" @change="getStampDate" />
        </el-form-item>
        <el-form-item label="类型">
          <el-select v-model="formData.type" placeholder="请选择订单类型">
            <el-option :value="1" label="指定国家订单"></el-option>
            <el-option :value="2" label="混合国家订单"></el-option>
          </el-select>
        </el-form-item>
        <el-button type="primary" :icon="Search" @click="getChannelStatList" style="margin-left: 20px">查询</el-button>
        <el-button @click="channelStatListExport" type="success" v-permission="90">项目国家统计列表导出</el-button>
        <el-button :icon="Refresh" @click="reset">重置</el-button>
      </el-row>
    </el-form>
    <el-table :data="channelStatList" v-loading="isLoading" :row-style="{ height: '80px' }">
      <el-table-column type="selection" width="55" />
      <el-table-column prop="period" label="日期"></el-table-column>
      <el-table-column prop="username" label="用户名称"></el-table-column>
      <el-table-column prop="productname" label="产品名称"></el-table-column>
      <el-table-column prop="channelname" label="渠道名称"></el-table-column>
      <el-table-column prop="country_code" label="国家编码"></el-table-column>
      <el-table-column prop="country_name" label="国家名称"></el-table-column>
      <el-table-column prop="request_num" label="请求数"></el-table-column>
      <el-table-column prop="request_ok_num" label="响应请求数"></el-table-column>
      <el-table-column prop="request_ok_ratio" label="响应请求率"></el-table-column>
      <el-table-column prop="order_num" label="生成订单数"></el-table-column>
      <el-table-column prop="success_num" label="成功订单数"></el-table-column>
      <el-table-column prop="fail_num" label="未成功订单数"></el-table-column>
      <el-table-column prop="success_ratio" label="获码成功率"></el-table-column>
      <el-table-column prop="request_ratio" label="请求成功率"></el-table-column>
    </el-table>
    <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
      layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getChannelStatList"
      @current-change="getChannelStatList" />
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
import {
  getChannelStatListApi,
  channelStatListExportApi,
  getUsedProductListApi,
} from "@/api/order/productCountryStatList";
import { ElMessage } from "element-plus";
import { Refresh } from "@element-plus/icons-vue";

const BASE_URL = import.meta.env.VITE_API_URL;

//多选事件
const handleSelectionChange = () => { };

//重置
const reset = () => {
  formData.product_id = "";
  formData.country_code = "";
  getChannelStatList();
};

//分页展示注册数据
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const productOpiton = ref([]);
const formData = reactive<any>({
  product_id: "",
  country_code: "",
  begin_time: 0,
  end_time: 0,
  type: 1,
});

const getProductList = async () => {
  const res = await getUsedProductListApi();
  productOpiton.value = res.data;
};

onMounted(getProductList);

//导出列表
const channelStatListExport = async () => {
  if (channelStatList.value.length === 0) {
    ElMessage({
      type: "error",
      message: "请先获取需要导出的项目国家统计列表",
    });
    return;
  }
  try {
    await channelStatListExportApi(formData);
    ElMessage({
      type: "success",
      message: "导出项目国家统计列表成功",
    });
  } catch (error) { }
};

const timeList = ref<any>([]);
const getTime = () => {
  let starttime = new Date(new Date().setDate(new Date().getDate() - 1));
  let endtime = new Date();
  timeList.value.push(starttime);
  timeList.value.push(endtime);
  getStampDate();
};
// 中国标准时间 转换成 年月日
const getStampDate = () => {
  if (timeList.value === null) {
    formData.begin_time = 0;
    formData.end_time = 0;
    return;
  }
  const date = timeList;
  const stampList = date.value.map((item) => item.getTime());
  formData.begin_time = Math.floor(stampList[0] / 1000);
  formData.end_time = Math.floor(stampList[1] / 1000 + 86400);
};
const channelStatList = ref<any>([]);
const isLoading = ref(false);
const getChannelStatList = async () => {
  isLoading.value = true;
  try {
    const res = await getChannelStatListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    channelStatList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) { }
  isLoading.value = false;
};

onMounted(getTime);

onMounted(getChannelStatList);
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
]);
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
