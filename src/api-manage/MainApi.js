import axios from "axios";
import { dispatchCustomerSessionExpired } from "utils/dispatchCustomerSessionExpired";

export const baseUrl = process.env.NEXT_PUBLIC_BASE_URL;
const MainApi = axios.create({
  baseURL: baseUrl,
  withCredentials: true,
});

MainApi.interceptors.request.use(function (config) {
  let zoneid;
  let token;
  let language;
  let currentLocation;
  let moduleid;
  const software_id = 33571750;
  const hostname = process.env.NEXT_CLIENT_HOST_URL;

  if (typeof window !== "undefined") {
    try {
      zoneid = window.localStorage.getItem("zoneid");
      token = window.localStorage.getItem("token");
      language = JSON.parse(window.localStorage.getItem("language-setting"));
      currentLocation = JSON.parse(window.localStorage.getItem("currentLatLng"));
      moduleid = JSON.parse(window.localStorage.getItem("module"))?.id;
    } catch (error) {
      // Optional browser preferences must not prevent public API requests.
    }
  }

  config.headers = config.headers || {};
  if (currentLocation?.lat != null) config.headers.latitude = currentLocation.lat;
  if (currentLocation?.lng != null) config.headers.longitude = currentLocation.lng;
  if (zoneid) config.headers.zoneid = zoneid;
  // A caller may pin a module for one request (a product opened from another
  // module); otherwise the currently selected module is used.
  const pinnedModule =
    typeof config.headers.has === "function"
      ? config.headers.has("moduleId")
      : config.headers.moduleId !== undefined;
  if (moduleid && !pinnedModule) config.headers.moduleId = moduleid;
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  } else {
    // Do not allow a stale per-request/default credential to leak into a public request.
    if (typeof config.headers.delete === "function") {
      config.headers.delete("Authorization");
      config.headers.delete("authorization");
    } else {
      delete config.headers.Authorization;
      delete config.headers.authorization;
    }
  }
  if (language) config.headers["X-localization"] = language;
  if (hostname) config.headers.origin = hostname;
  config.headers["X-software-id"] = software_id;
  config.headers.Accept = "application/json";
  return config;
});

MainApi.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status;
    const requestHadBearerToken =
      Boolean(error?.config?.headers?.Authorization) ||
      Boolean(error?.config?.headers?.authorization);

    // A 401 from an authenticated request expires the customer session.
    // 403 is intentionally not treated as token expiry.
    if (status === 401 && requestHadBearerToken) {
      dispatchCustomerSessionExpired();
    }
    return Promise.reject(error);
  }
);

export default MainApi;
