import { useMutation, useQuery, useQueryClient } from "react-query";
import MainApi from "api-manage/MainApi";

// Additive My Account V1 endpoints (Laravel Api\V1\Customer*Controller).
// Older servers answer 404; the UI treats that as "feature not deployed yet".
export const ACCOUNT_ENDPOINTS = {
  overview: "/api/v1/customer/account/overview",
  walletLedger: "/api/v1/customer/account/wallet-ledger",
  rewards: "/api/v1/customer/rewards",
  referrals: "/api/v1/customer/referrals",
  rankJourney: "/api/v1/customer/account/rank-journey",
  rankApply: "/api/v1/customer/account/rank-journey/apply",
  proPortfolio: "/api/v1/customer/account/pro-portfolio",
  collaboration: "/api/v1/customer/account/collaboration",
  vendorSubscriptions: "/api/v1/customer/account/vendor-subscriptions",
  khatabook: "/api/v1/customer/account/khatabook",
  returns: "/api/v1/customer/account/returns",
  support: "/api/v1/customer/account/support-cases",
  security: "/api/v1/customer/account/security",
  consents: "/api/v1/customer/account/security/consents",
  kyc: "/api/v1/customer/kyc",
};

export const khatabookStatementUrl = (accountId, params = {}) =>
  `/api/v1/customer/account/khatabook/${accountId}/statement?` +
  new URLSearchParams(params).toString();

export const isMissingEndpoint = (error) => error?.response?.status === 404;

// 404 = endpoint not deployed yet, 403 = feature disabled for this customer,
// 503 = storage migration not installed yet. Each degrades to an empty state.
export const isSectionUnavailable = (error) =>
  [403, 404, 503].includes(error?.response?.status);

export function useAccountSection(sectionId, params = {}, options = {}) {
  const url = ACCOUNT_ENDPOINTS[sectionId];
  return useQuery(
    ["account-section", sectionId, params],
    async () => {
      const { data } = await MainApi.get(url, { params });
      return data;
    },
    {
      enabled: Boolean(url) && options.enabled !== false,
      retry: false,
      staleTime: 15000,
      keepPreviousData: true,
    }
  );
}

export function useKhatabookStatement(accountId) {
  return useQuery(
    ["account-khatabook-statement", accountId],
    async () => {
      const { data } = await MainApi.get(khatabookStatementUrl(accountId));
      return data;
    },
    { enabled: Boolean(accountId), retry: false, staleTime: 15000 }
  );
}

// Mutations invalidate the whole account-section cache so every card stays in sync.
export function useAccountMutation(mutator) {
  const queryClient = useQueryClient();
  return useMutation(mutator, {
    onSuccess: () => queryClient.invalidateQueries("account-section"),
  });
}

export const accountApplyRank = (rankKey) =>
  MainApi.post(ACCOUNT_ENDPOINTS.rankApply, rankKey ? { rank_key: rankKey } : {});

export const accountUpdateConsents = (consents) =>
  MainApi.put(ACCOUNT_ENDPOINTS.consents, { consents });

export const accountRevokeDevice = (deviceId) =>
  MainApi.delete(`/api/v1/customer/account/security/devices/${deviceId}`);

export const accountSubmitKycDocuments = (payload) =>
  MainApi.post(`${ACCOUNT_ENDPOINTS.kyc}/documents`, payload);
