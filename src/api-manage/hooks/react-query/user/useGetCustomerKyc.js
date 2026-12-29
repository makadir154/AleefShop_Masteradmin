import { useQuery } from "react-query";
import MainApi from "../../../MainApi";
import { getToken } from "helper-functions/getToken";

const getCustomerKyc = async () => {
  if (!getToken()) return null;
  const { data } = await MainApi.get("/api/v1/customer/kyc");
  return data?.kyc || null;
};

export default function useGetCustomerKyc() {
  return useQuery("customer-kyc-profile", getCustomerKyc, {
    enabled: Boolean(getToken()),
    staleTime: 10000,
    cacheTime: 30000,
    retry: 1,
  });
}
