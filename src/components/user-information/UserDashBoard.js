import { Box, Chip, Grid, Stack, Typography, useTheme } from "@mui/material";
import React from "react";
import { getAmountWithSign } from "../../helper-functions/CardHelpers";
import loyaltyImage from "./asset/loyalty.png";
import wallet from "./asset/newWallet.png";
import orderImage from "./asset/order.png";

import ProfileStatistics from "../profile/ProfileStatistics";
import useGetCustomerRankProgress from "../../api-manage/hooks/react-query/user/useGetCustomerRankProgress";
import useGetCustomerKyc from "../../api-manage/hooks/react-query/user/useGetCustomerKyc";

const StatusChip = ({ label, verified }) => (
  <Chip
    size="small"
    label={label}
    color={verified ? "success" : "warning"}
    variant="outlined"
    sx={{ height: 24, fontSize: "0.72rem" }}
  />
);

const UserDashBoard = ({ data, configData, isLoading, customerFeatures }) => {
  const theme = useTheme();
  const {
    data: rankData,
    isLoading: rankLoading,
    isError: rankError,
    refetch: refetchRankProgress,
  } = useGetCustomerRankProgress();
  const {
    data: kycData,
    isLoading: kycLoading,
    isError: kycError,
    refetch: refetchKyc,
  } = useGetCustomerKyc();
  const rankName = (rank) => {
    const names = rank?.name || {};
    return names?.en || names?.[Object.keys(names)[0]] || rank?.key || "Not assigned";
  };
  const emailVerificationRequired =
    configData?.centralize_login?.email_verification_status === 1;
  const phoneVerificationRequired =
    configData?.centralize_login?.phone_verification_status === 1;
  const kycStatus = kycData?.status || "incomplete";
  const kycStatusLabel = {
    incomplete: "Not submitted",
    pending: "Pending review",
    verified: "Verified",
    rejected: "Needs correction",
  }[kycStatus] || kycStatus;

  return (
    <Grid
      container
      item
      md={8}
      alignItems="center"
      spacing={{ xs: 2, sm: 3, md: 5 }}
      paddingTop={{ xs: "10px", sm: "15px", md: "40px" }}
      xs={12}
      sm={12}
    >
      <Grid item xs={6} sm={6} md={3}>
        <ProfileStatistics
          isLoading={isLoading}
          value={data?.member_since_days}
          title="Days Since Joining"
          image={data?.image_full_url}
          pathname="profile-settings"
          storage={data?.storage}
        />
      </Grid>
      {customerFeatures?.["customer.wallet"]?.enabled !== false && <Grid item xs={6} sm={6} md={3}>
        <ProfileStatistics
          isLoading={isLoading}
          value={getAmountWithSign(data?.wallet_balance)}
          title="Amount in Wallet"
          image={wallet.src}
          pathname="wallet"
          storage={data?.storage}
        />
      </Grid>}
      <Grid item xs={6} sm={6} md={3}>
        <ProfileStatistics
          isLoading={isLoading}
          value={data?.order_count}
          title="Total Orders"
          image={orderImage.src}
          pathname="my-orders"
          storage={data?.storage}
        />
      </Grid>
      {customerFeatures?.["customer.points"]?.enabled !== false && <Grid item xs={6} sm={6} md={3}>
        <ProfileStatistics
          isLoading={isLoading}
          value={data?.loyalty_point}
          title="loyalty points"
          image={loyaltyImage.src}
          pathname="loyalty-points"
          storage={data?.storage}
        />
      </Grid>}
      {customerFeatures?.["customer.rank"]?.enabled !== false && <Grid item xs={12}>
        <Box sx={{ width: "100%", p: 2, border: "1px solid " + theme.palette.divider, borderRadius: 2 }}>
          <Typography fontWeight={700} mb={1}>Rank progression</Typography>
          {rankLoading ? (
            <Typography variant="body2">Loading rank status...</Typography>
          ) : rankError ? (
            <Stack spacing={1} alignItems="flex-start">
              <Typography variant="body2" color="error">
                Rank status is temporarily unavailable. Your account data has not been changed.
              </Typography>
              <Chip size="small" label="Retry" clickable onClick={() => refetchRankProgress()} variant="outlined" />
            </Stack>
          ) : (
            <>
              <Typography variant="body2">
                Current rank: <strong>{rankName(rankData?.current_rank)}</strong>
              </Typography>
              <Typography variant="body2">
                Next rank: <strong>{rankName(rankData?.next_rank)}</strong>
              </Typography>
              {rankData?.progress ? (
                <>
                  <Box sx={{ mt: 1, height: 8, bgcolor: "action.hover", borderRadius: 8, overflow: "hidden" }}>
                    <Box
                      sx={{
                        width: Math.min(100, Math.max(0, Number(rankData.progress.progress_percent) || 0)) + "%",
                        height: "100%",
                        bgcolor: "primary.main",
                      }}
                    />
                  </Box>
                  <Typography variant="caption" color="text.secondary">
                    {Number(rankData.progress.progress_percent || 0).toFixed(1)}% -{" "}
                    {String(rankData.progress.evaluation_status || "").replace(/_/g, " ")}
                  </Typography>
                  {Array.isArray(rankData.progress.requirement_results) &&
                    rankData.progress.requirement_results.length > 0 && (
                      <Stack spacing={0.5} mt={1}>
                        {rankData.progress.requirement_results.map((requirement, index) => (
                          <Typography variant="caption" key={requirement.metric || index}>
                            {String(requirement.metric || "Requirement").replace(/_/g, " ")}:{" "}
                            {requirement.actual ?? "—"} / {requirement.target ?? "—"}{" "}
                            {requirement.passed ? "✓" : "•"}
                          </Typography>
                        ))}
                      </Stack>
                    )}
                </>
              ) : (
                <Typography variant="caption" color="text.secondary" display="block">
                  No rank evaluation has been recorded yet. Progress will appear after the rank engine evaluates verified business activity.
                </Typography>
              )}
              {rankData?.pending_request && (
                <Typography variant="caption" display="block" mt={1}>
                  Pending request: {rankName(rankData.pending_request.target_rank)} -{" "}
                  {String(rankData.pending_request.status).replace(/_/g, " ")}
                </Typography>
              )}
            </>
          )}
        </Box>
      </Grid>}
      <Grid item xs={12}>
        <Box
          sx={{
            width: "100%",
            p: { xs: 1.5, sm: 2 },
            border: "1px solid " + theme.palette.divider,
            borderRadius: 2,
          }}
        >
          <Typography fontWeight={700} fontSize="0.95rem" mb={1.25}>
            Account verification
          </Typography>
          <Stack direction={{ xs: "column", sm: "row" }} spacing={1.5}>
            {emailVerificationRequired && (
              <Stack direction="row" alignItems="center" spacing={1}>
                <Typography variant="body2">Email</Typography>
                <StatusChip
                  label={data?.is_email_verified === 1 ? "Verified" : "Pending"}
                  verified={data?.is_email_verified === 1}
                />
              </Stack>
            )}
            {phoneVerificationRequired && (
              <Stack direction="row" alignItems="center" spacing={1}>
                <Typography variant="body2">Phone</Typography>
                <StatusChip
                  label={data?.is_phone_verified === 1 ? "Verified" : "Pending"}
                  verified={data?.is_phone_verified === 1}
                />
              </Stack>
            )}
            {!emailVerificationRequired && !phoneVerificationRequired && (
              <Typography variant="body2" color="text.secondary">
                No email or phone verification requirement is enabled for this account configuration.
              </Typography>
            )}
          </Stack>
          <Stack direction={{ xs: "column", sm: "row" }} spacing={1} alignItems={{ sm: "center" }} mt={2}>
            <Typography variant="body2">Identity & address KYC</Typography>
            {kycLoading ? (
              <Typography variant="caption" color="text.secondary">Loading KYC status...</Typography>
            ) : kycError ? (
              <>
                <StatusChip label="Status unavailable" verified={false} />
                <Chip size="small" label="Retry" clickable onClick={() => refetchKyc()} variant="outlined" />
              </>
            ) : (
              <StatusChip label={kycStatusLabel} verified={kycStatus === "verified"} />
            )}
          </Stack>
          {!kycLoading && !kycError && kycData?.review_note && (
            <Typography variant="caption" color="warning.main" display="block" mt={1}>
              Review note: {kycData.review_note}
            </Typography>
          )}
        </Box>
      </Grid>
    </Grid>
  );
};

export default UserDashBoard;
