import defaultSettings from "@/settings";

const title = import.meta.env.VITE_TITLE || "Vue Admin Template";

export default function getPageTitle(pageTitle: string) {
  if (pageTitle) {
    return `${pageTitle} - ${title}`;
  }
  return `${title}`;
}
