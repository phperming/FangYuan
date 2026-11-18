<template>
  <div>
    <el-card v-permission="107">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="任务名称">
            <el-input
              v-model="formData.name"
              placeholder="请输入任务名称"
            ></el-input>
          </el-form-item>
          <el-form-item label="任务类型" style="margin-left: 20px">
            <el-select v-model="formData.task_type" placeholder="任务类型">
              <el-option
                v-for="item in taskTypeOptions"
                :key="item.value"
                :value="item.value"
                :label="item.label"
              >
              </el-option>
            </el-select>
          </el-form-item>
          <el-form-item label="状态" style="margin-left: 20px">
            <el-select v-model="formData.status" placeholder="状态">
              <el-option
                v-for="item in statusOptions"
                :key="item.value"
                :value="item.value"
                :label="item.label"
              >
              </el-option>
            </el-select>
          </el-form-item>
        </el-row>
      </el-form>
      <el-row>
        <el-button type="primary" :icon="Search" @click="getTaskList"
          >查询</el-button
        >
        <el-button :icon="Refresh" @click="reset">重置</el-button>
      </el-row>
      <el-table
        class="task__table"
        :data="taskList"
        style="width: 100%"
        :row-style="{ height: '60px' }"
        v-loading="isLoading"
      >
        <el-table-column property="id" label="ID" width="70" />
        <el-table-column property="name" label="任务名称" min-width="180" />
        <el-table-column label="任务类型" width="110">
          <template v-slot="{ row }">
            <el-tag v-if="row.task_type === 'poll'" type="primary"
              >轮询取码</el-tag
            >
            <el-tag v-else-if="row.task_type === 'expire'" type="warning"
              >过期处理</el-tag
            >
            <el-tag v-else-if="row.task_type === 'cron'" type="success"
              >定时脚本</el-tag
            >
            <span v-else>{{ row.task_type }}</span>
          </template>
        </el-table-column>
        <el-table-column property="source_types" label="资源方" min-width="140">
          <template v-slot="{ row }">
            <span class="source-types">{{ row.source_types }}</span>
          </template>
        </el-table-column>
        <el-table-column property="interval_sec" label="间隔(秒)" width="90" />
        <el-table-column
          property="period_valid"
          label="订单窗口(秒)"
          width="110"
        />
        <el-table-column label="状态" width="90">
          <template v-slot="{ row }">
            <el-switch
              :model-value="row.status === 1"
              @change="(val: any) => toggleStatus(row, !!val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="无单也记日志" width="105">
          <template v-slot="{ row }">
            <el-switch
              :model-value="row.is_empty_log === 1"
              @change="(val: any) => toggleEmptyLog(row, !!val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="上次执行" width="160">
          <template v-slot="{ row }">
            {{ row.last_run_at ? formatTime(row.last_run_at) : "-" }}
          </template>
        </el-table-column>
        <el-table-column label="下次执行" width="160">
          <template v-slot="{ row }">
            {{ row.next_run_at ? formatTime(row.next_run_at) : "-" }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="220" fixed="right">
          <template v-slot="{ row }">
            <el-button
              size="small"
              text
              style="color: #409eff"
              v-permission="109"
              @click="showDialog(row)"
              >编辑</el-button
            >
            <el-popconfirm
              title="确定立即执行一次该任务吗?"
              width="220"
              @confirm="triggerTask(row)"
            >
              <template #reference>
                <el-button
                  size="small"
                  text
                  style="color: #409eff"
                  v-permission="110"
                  >执行一次</el-button
                >
              </template>
            </el-popconfirm>
            <el-button
              size="small"
              text
              style="color: #409eff"
              v-permission="111"
              @click="showLogs(row)"
              >运行记录</el-button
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
        @size-change="getTaskList"
        @current-change="getTaskList"
      />
    </el-card>

    <el-dialog title="修改任务" width="600px" v-model="dialogVisible">
      <el-form
        label-width="120"
        ref="taskRef"
        :model="taskFormData"
        :rules="taskFormRules"
      >
        <el-form-item label="任务名称" prop="name">
          <el-input
            style="width: 300px"
            v-model="taskFormData.name"
            placeholder="请输入任务名称"
          ></el-input>
        </el-form-item>
        <el-form-item label="资源方" prop="source_types" v-if="taskFormData.task_type !== 'cron'">
          <el-input
            style="width: 300px"
            v-model="taskFormData.source_types"
            placeholder="逗号分隔，如：3,4,11"
          ></el-input>
        </el-form-item>
        <el-form-item label="执行间隔(秒)" prop="interval_sec">
          <el-input-number
            v-model="taskFormData.interval_sec"
            :min="5"
            :max="3600"
          />
        </el-form-item>
        <el-form-item
          label="订单窗口(秒)"
          v-if="taskFormData.task_type === 'poll'"
        >
          <el-input-number
            v-model="taskFormData.period_valid"
            :min="60"
            :max="86400"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="taskFormData.status" class="ml-4">
            <el-radio :label="1" size="large">启用</el-radio>
            <el-radio :label="2" size="large">停用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="dialogVisible = false">取消</el-button>
          <el-button type="primary" @click="submitTask">修改</el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog
      :title="`运行记录 - ${logTaskName}`"
      width="900px"
      v-model="logDialogVisible"
    >
      <el-table
        :data="logList"
        style="width: 100%"
        v-loading="logLoading"
        :row-style="{ height: '50px' }"
      >
        <el-table-column property="id" label="ID" width="80" />
        <el-table-column label="触发方式" width="90">
          <template v-slot="{ row }">
            <el-tag v-if="row.trigger_type === 1" type="info">自动</el-tag>
            <el-tag v-else type="warning">手动</el-tag>
          </template>
        </el-table-column>
        <el-table-column property="found_num" label="查到订单" width="90" />
        <el-table-column property="success_num" label="成功" width="80" />
        <el-table-column property="fail_num" label="失败" width="80" />
        <el-table-column property="cost_millis" label="耗时(ms)" width="90" />
        <el-table-column label="执行时间" width="160">
          <template v-slot="{ row }">
            {{ row.create_time ? formatTime(row.create_time) : "-" }}
          </template>
        </el-table-column>
        <el-table-column
          property="error"
          label="错误信息"
          show-overflow-tooltip
        />
      </el-table>
      <el-pagination
        v-model:current-page="logPage"
        v-model:page-size="logSize"
        :page-sizes="[10, 20, 50]"
        layout="prev, pager, next, jumper,->,total, sizes"
        :total="logTotal"
        @size-change="getTaskLogs"
        @current-change="getTaskLogs"
      />
    </el-dialog>
  </div>
</template>

<script lang="ts">
export default {
  name: "TaskManage",
};
</script>

<script lang="ts" setup>
import { reactive, ref, onMounted } from "vue";
import {
  getTaskListApi,
  updateTaskApi,
  triggerTaskApi,
  getTaskLogsApi,
} from "@/api/system/task";
import { Search, Refresh } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";

const formatTime = (ts: number) => {
  if (!ts) return "-";
  const d = new Date(ts * 1000);
  const p = (n: number) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(
    d.getHours()
  )}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
};

const taskTypeOptions = [
  { value: "", label: "全部" },
  { value: "poll", label: "轮询取码" },
  { value: "expire", label: "过期处理" },
];
const statusOptions = [
  { value: 0, label: "全部" },
  { value: 1, label: "启用" },
  { value: 2, label: "停用" },
];

// 查询
const formData = reactive({
  name: "",
  task_type: "",
  status: 0,
});
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const isLoading = ref(false);
const taskList = ref<any[]>([]);

const getTaskList = async () => {
  isLoading.value = true;
  try {
    const res = await getTaskListApi({
      name: formData.name,
      task_type: formData.task_type,
      status: formData.status,
      page: currentPage.value,
      size: pageSize.value,
    });
    taskList.value = res.data.data || [];
    total.value = res.data.total || 0;
  } catch (error) {}
  isLoading.value = false;
};
const reset = () => {
  formData.name = "";
  formData.task_type = "";
  formData.status = 0;
  currentPage.value = 1;
  getTaskList();
};
onMounted(getTaskList);

// 启停
const toggleStatus = async (row: any, val: boolean) => {
  try {
    await updateTaskApi({ id: row.id, status: val ? 1 : 2 });
    row.status = val ? 1 : 2;
    ElMessage({ type: "success", message: val ? "已启用" : "已停用" });
  } catch (error) {}
};

// 无订单时是否写运行日志：开=无订单也写（看任务是否执行）；关=无订单不写（日常防日志刷屏）
const toggleEmptyLog = async (row: any, val: boolean) => {
  try {
    await updateTaskApi({ id: row.id, is_empty_log: val ? 1 : 2 });
    row.is_empty_log = val ? 1 : 2;
    ElMessage({
      type: "success",
      message: val ? "已开启：无订单时也会写运行日志" : "已关闭：无订单时不写运行日志",
    });
  } catch (error) {}
};

// 编辑
const taskRef = ref();
const dialogVisible = ref(false);
const taskFormData = reactive<any>({
  id: "",
  name: "",
  task_type: "poll",
  source_types: "",
  interval_sec: 10,
  period_valid: 360,
  status: 1,
});
const showDialog = (row: any) => {
  dialogVisible.value = true;
  taskRef.value?.clearValidate();
  taskFormData.id = row.id;
  taskFormData.name = row.name;
  taskFormData.task_type = row.task_type;
  taskFormData.source_types = row.source_types;
  taskFormData.interval_sec = row.interval_sec;
  taskFormData.period_valid = row.period_valid;
  taskFormData.status = row.status;
};
const submitTask = async () => {
  try {
    await taskRef.value.validate();
    await updateTaskApi({
      id: taskFormData.id,
      name: taskFormData.name,
      source_types: taskFormData.source_types,
      interval_sec: taskFormData.interval_sec,
      period_valid: taskFormData.period_valid,
      status: taskFormData.status,
    });
    ElMessage({ type: "success", message: "修改任务成功" });
    dialogVisible.value = false;
    getTaskList();
  } catch (error) {}
};
const taskFormRules = reactive<any>({
  name: [{ required: true, message: "请输入任务名称", trigger: "blur" }],
  source_types: [
    { required: true, message: "请输入资源方ID", trigger: "blur" },
  ],
  interval_sec: [
    { required: true, message: "请输入执行间隔", trigger: "blur" },
  ],
});

// 手动触发
const triggerTask = async (row: any) => {
  try {
    await triggerTaskApi({ task_id: row.id });
    ElMessage({ type: "success", message: "已触发，稍后查看运行记录" });
  } catch (error) {}
};

// 运行记录
const logDialogVisible = ref(false);
const logLoading = ref(false);
const logList = ref<any[]>([]);
const logTaskId = ref(0);
const logTaskName = ref("");
const logPage = ref(1);
const logSize = ref(10);
const logTotal = ref(0);
const showLogs = (row: any) => {
  logTaskId.value = row.id;
  logTaskName.value = row.name;
  logPage.value = 1;
  logDialogVisible.value = true;
  getTaskLogs();
};
const getTaskLogs = async () => {
  logLoading.value = true;
  try {
    const res = await getTaskLogsApi({
      task_id: logTaskId.value,
      page: logPage.value,
      size: logSize.value,
    });
    logList.value = res.data.data || [];
    logTotal.value = res.data.total || 0;
  } catch (error) {}
  logLoading.value = false;
};
</script>

<style lang="scss" scoped>
.task__table {
  margin: 20px 0;
}
.source-types {
  word-break: break-all;
}
</style>
