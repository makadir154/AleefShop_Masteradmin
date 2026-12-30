import { useEffect, useMemo, useState } from "react";
import { getCurrentModuleType } from "helper-functions/getCurrentModuleType";
import { DEFAULT_ENGINE, ENGINES_LIST, getEngine } from "./registry";

export { DEFAULT_ENGINE, ENGINES_LIST, getEngine };

// Reads the currently selected module (localStorage, written by the header
// module switcher) and returns its engine. Before mount / without a module
// the default engine answers, so no page ever renders "undefined".
export const useModuleEngine = () => {
  const [moduleType, setModuleType] = useState("");
  useEffect(() => {
    try {
      setModuleType(getCurrentModuleType() || "");
    } catch (error) {
      setModuleType("");
    }
  }, []);
  return useMemo(() => getEngine(moduleType), [moduleType]);
};

export const engineHasSection = (engine, section) =>
  Array.isArray(engine?.homeSections) && engine.homeSections.includes(section);

export const engineHasCapability = (engine, capability) =>
  Boolean(engine?.capabilities?.[capability]);
