import {
  BASE_CAPABILITIES,
  BASE_HOME_SECTIONS,
  defaultNormalizeProduct,
  defaultNormalizeStore,
  hasProductOptions,
} from "./contract";

// Each module is its own engine. To integrate a new module later, add one
// entry here (capabilities + home sections + normalizers) and nothing in the
// page components needs to change.
const defineEngine = (engine) => ({
  id: "default",
  label: "AleefShop",
  homeSections: BASE_HOME_SECTIONS,
  capabilities: BASE_CAPABILITIES,
  normalizeProduct: defaultNormalizeProduct,
  normalizeStore: defaultNormalizeStore,
  supportsQuickAdd: (item) => !hasProductOptions(item),
  ...engine,
  capabilities: { ...BASE_CAPABILITIES, ...(engine.capabilities || {}) },
  homeSections: engine.homeSections || BASE_HOME_SECTIONS,
});

const ENGINES = {
  grocery: defineEngine({
    id: "grocery",
    label: "Grocery",
    homeSections: [
      "banners",
      "modules",
      "categories",
      "coupons",
      "popular",
      "stores",
      "reviewed",
    ],
    capabilities: { variants: true, deals: true },
  }),
  food: defineEngine({
    id: "food",
    label: "Food",
    homeSections: [
      "banners",
      "modules",
      "categories",
      "coupons",
      "popular",
      "stores",
      "reviewed",
    ],
    capabilities: { variants: true, toppings: true, storeCoupons: true },
  }),
  ecommerce: defineEngine({
    id: "ecommerce",
    label: "eCommerce",
    homeSections: [
      "banners",
      "modules",
      "categories",
      "coupons",
      "popular",
      "reviewed",
      "stores",
    ],
    capabilities: { variants: true, storeCoupons: true },
  }),
  pharmacy: defineEngine({
    id: "pharmacy",
    label: "Pharmacy",
    homeSections: [
      "banners",
      "modules",
      "categories",
      "popular",
      "stores",
      "reviewed",
    ],
    capabilities: { prescription: true, coupons: false },
  }),
  parcel: defineEngine({
    id: "parcel",
    label: "Parcel",
    homeSections: ["banners", "modules", "stores"],
    capabilities: {
      coupons: false,
      loyalty: false,
      wallet: true,
      deals: false,
    },
  }),
};

export const DEFAULT_ENGINE = defineEngine({
  id: "default",
  label: "AleefShop",
});

export const ENGINES_LIST = Object.values(ENGINES);

export const getEngine = (moduleType) => {
  const key = String(moduleType || "").trim().toLowerCase();
  return ENGINES[key] || DEFAULT_ENGINE;
};
