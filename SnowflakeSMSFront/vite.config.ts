import { defineConfig, loadEnv, type ConfigEnv } from "vite";
import { resolve } from "path";
import vue from "@vitejs/plugin-vue";
import vueJsx from "@vitejs/plugin-vue-jsx";
import tailwindcss from 'tailwindcss';
import autoprefixer from 'autoprefixer';
import versionUpdatePlugin from "./src/utils/versionUpdatePlugin";
// https://vitejs.dev/config/
export default defineConfig((mode: ConfigEnv) => {
  const CurrentTimeVersion = new Date().getTime();
  const env = loadEnv(mode.mode, process.cwd());
  return {
    plugins: [vue(), vueJsx(),
    // 版本更新插件
    versionUpdatePlugin({
      version: CurrentTimeVersion
    })],
    base: "/",
    resolve: {
      // 配置路径别名
      alias: {
        "@": resolve(__dirname, "src"),
      },
      // 配置文件扩展名
      extensions: [".ts", ".vue", ".js", ".jsx", ".tsx"], // 导入时想要省略的扩展名列表。
    },
    css: {
      preprocessorOptions: {
        scss: {
          // 引入 var.scss 这样就可以在全局中使用 var.scss中预定义的变量了
          // 给导入的路径最后加上 ;
          additionalData: `@import "./src/styles/variables.scss";\n
          @import "@/styles/theme.scss";\n`,
        },
      },
      postcss: {
        plugins: [
          {
            postcssPlugin: "internal:charset-removal",
            AtRule: {
              charset: (atRule) => {
                if (atRule.name === "charset") {
                  atRule.remove();
                }
              },
            },
          },
          tailwindcss(),
          autoprefixer(),
        ],
      },
    },
    server: {
      proxy: {
        [env.VITE_API_URL]: {
          target: env.VITE_BASE_URL,
          changeOrigin: true,
          rewrite: (path) =>
            path.replace(new RegExp("^" + env.VITE_API_URL), ""),
        },
      },
      [env.VITE_DOWN_URL]: {
        target: `${env.VITE_BASE_URL}${env.VITE_DOWN_URL}`,
        changeOrigin: true,
        rewrite: (path) =>
          path.replace(new RegExp("^" + env.VITE_DOWN_URL), ""),
      },
      port: +env.VITE_PORT,
      host: "0.0.0.0",
      open: env.VITE_OPEN === "true",
    },

    build: {
      outDir: "dist-5SMS", // 生成输出的根目录。如果该目录存在，则会在生成之前将其删除。 默认文件夹名称为dist
      target: "esnext",
      terserOptions: {
        compress: {
          drop_console: true, // 生产环境去掉控制台 console
          drop_debugger: true, // 生产环境去掉控制台 debugger 默认就是true
          dead_code: true, // 删除无法访问的代码 默认就是true
        },
      },
      chunkSizeWarningLimit: 2000, // 调整区块大小警告限制
    },
    define: {
      // 定义全局变量
      "process.env.VITE__APP_VERSION__": CurrentTimeVersion
    },
  };
});
