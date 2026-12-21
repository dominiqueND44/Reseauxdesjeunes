import { createContext, useContext, useMemo } from "react";
import { useApi } from "../../hooks/useApi.js";
import { isHiddenPath } from "../../config/features.js";

const SettingsContext = createContext(null);

/* Retire du menu les rubriques désactivées (src/config/features.js) */
function visibleMenu(menu) {
  return menu
    ?.filter((m) => !isHiddenPath(m.path))
    .map((m) => (m.children ? { ...m, children: m.children.filter((c) => !isHiddenPath(c.path)) } : m));
}

export function SettingsProvider({ children }) {
  const { data } = useApi("/settings");
  const value = useMemo(() => (data ? { ...data, menu: visibleMenu(data.menu) } : data), [data]);
  return <SettingsContext.Provider value={value}>{children}</SettingsContext.Provider>;
}

export const useSettings = () => useContext(SettingsContext);
